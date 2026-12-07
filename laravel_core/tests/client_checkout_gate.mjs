// Node-only auth gate regression. Does not send requests or touch user data.
import assert from 'node:assert/strict';
import vm from 'node:vm';
import fs from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
const folder = path.dirname(fileURLToPath(import.meta.url));
const source = fs.readFileSync(path.resolve(folder, '../../public_html/assets/secure-checkout.js'), 'utf8');
const test = async (phone, expected) => {
  let calls = 0;
  const ctx = {
    window: {},
    fetch: async (url, options) => {
      calls++;
      assert.equal(url, '/api/v1/athlete/me');
      assert.equal(options.credentials, 'same-origin');
      return {ok:true, json:async()=>({athlete:{phone:'09121234567', phone_verified:true},csrfToken:'safe-csrf-test'})};
    },
    console,
  };
  vm.runInNewContext(source, ctx);
  try {
    const result = await ctx.window.FitnessCheckoutAuth.requireVerified(phone);
    assert.equal(expected, true);
    assert.equal(result.csrfToken, 'safe-csrf-test');
  } catch (error) {
    if (expected) throw error;
    assert.match(error.message, /شماره موبایل سفارش/);
  }
  assert.equal(calls, 1);
};
await test('09121234567', true);
await test('+989121234567', true);
await test('۰۹۱۲۱۲۳۴۵۶۷', true);
await test('09129999999', false);

const storage = new Map();
const cartSource = fs.readFileSync(path.resolve(folder, '../../public_html/assets/storefront-cart.js'), 'utf8');
const loadCart = () => {
  const ctx = {
    window: {},
    sessionStorage: {
      getItem: key => storage.get(key) ?? null,
      setItem: (key, value) => storage.set(key, value),
      removeItem: key => storage.delete(key),
    },
  };
  vm.runInNewContext(cartSource, ctx);
  return ctx.window.GymStorefrontCart;
};

const order = { orderId: 'ordered-id', items: [{ productId: 'ordered-product', qty: 1 }] };
const cart = [{ productId: 'ordered-product', quantity: 1 }];
const initialCart = loadCart();
assert.equal(initialCart.canRetry(order, cart), false);
initialCart.recordCheckout(order.orderId, order.items);
const returnedCart = loadCart();
assert.equal(returnedCart.canRetry(order, cart), true);
assert.equal(returnedCart.canRetry(order, []), false);
assert.equal(returnedCart.canRetry(order, [{ ...cart[0], quantity: 2 }]), false);
assert.equal(returnedCart.canRetry({ ...order, orderId: 'historical-order' }, cart), false);
assert.equal(returnedCart.canRetry({ ...order, items: [{ productId: 'different-product', qty: 1 }] }, cart), false);
assert.equal(returnedCart.completeCheckout(order.orderId), returnedCart.fingerprint(cart));
assert.equal(returnedCart.canRetry(order, cart), false);
console.log('OK: client checkout phone matching, payment retry and cart completion checks passed');


async function exerciseCustomerAccess(runSource, assert) {
  function control(value = '') {
    return {value, hidden:false, disabled:false, textContent:'', isConnected:true, focus(){}, select(){},
      setAttribute(){}, removeAttribute(){}, closest(){ return null; }};
  }
  function form(fields) {
    const input=Object.fromEntries(fields.map(key=>[key,control()])), submit=control();
    const node=Object.assign(control(),{elements:input,reset(){for(const field of Object.values(input))field.value='';},
      querySelector(key){return key==='input'?Object.values(input)[0]:submit;}});
    submit.closest=()=>node;
    return node;
  }
  function harness(queue, checkout=false) {
    const phone=form(['phone']), code=form(['code']), profile=form(['firstName','lastName']);
    code.hidden=profile.hidden=true;
    const elements={'[data-phone-step]':phone,'[data-code-step]':code,'[data-profile-step]':profile};
    for(const name of ['edit','resend','restart','mobile','access-error','access-status'])elements['[data-'+name+']']=control();
    const host={dataset:{},classList:{add(){}},querySelector:key=>elements[key],isConnected:true,closest(){return null;}};
    const window={},completed=[],calls=[];
    runSource({window,document:{readyState:'loading',addEventListener(){}},
      fetch:async(url,options)=>{
        calls.push([url,options.body?JSON.parse(options.body):undefined,options.headers['X-CSRF-Token']]);
        assert.equal(options.credentials,'same-origin');
        const next=queue.shift();
        if(!next)throw Error('Unexpected request '+url);
        assert.equal(url,'/api/v1/'+next.path);
        if(next.wait)await next.wait;
        return {ok:!next.status,status:next.status||200,headers:{get:()=>next.retry||null},json:async()=>next.data};
      },
      FormData:class{constructor(node){return Object.entries(node.elements).map(([k,v])=>[k,v.value]);}},
      setTimeout:()=>1,clearTimeout:()=>{},Date});
    window.FitnessAccess.mountCustomer(host,{checkout,initialPhone:checkout?'09123456789':'',onDone:result=>completed.push(result)});
    return {phone,code,profile,elements,completed,calls,submit:node=>node.onsubmit({preventDefault(){}})};
  }
  const session={path:'auth/session',data:{csrfToken:'start'}};
  const request={path:'athlete/signin/request',data:{ok:true}};
  const existing={path:'athlete/signin/verify',data:{authenticated:true,csrfToken:'rotated'}};
  const a=harness([session,request,existing]);
  a.phone.elements.phone.value='123';
  await a.submit(a.phone);
  assert.equal(a.calls.length,0);
  a.phone.elements.phone.value='+۹۸۹۱۲۳۴۵۶۷۸۹';
  await a.submit(a.phone);
  assert.equal(a.calls[1][1].phone,'09123456789');
  assert.equal(a.code.hidden,false);
  assert.equal(a.elements['[data-resend]'].disabled,true);
  a.code.elements.code.value='۱۲۳۴۵۶';
  await a.submit(a.code);
  assert.equal(a.calls[2][1].code,'123456');
  assert.equal(a.completed.length,1);
  assert.equal(a.profile.hidden,true);

  let finish;
  const wait=new Promise(resolve=>{finish=resolve;});
  const b=harness([session,request,{path:'athlete/signin/verify',wait,data:{requiresProfile:true,csrfToken:'new-proof'}},
    {path:'athlete/signin/profile',data:{authenticated:true,csrfToken:'logged-in'}}],true);
  await b.submit(b.phone);
  b.code.elements.code.value='123456';
  const verifying=b.submit(b.code);
  b.elements['[data-edit]'].onclick();
  b.elements['[data-resend]'].disabled=false;
  await b.elements['[data-resend]'].onclick({preventDefault(){}});
  assert.equal(b.calls.length,3);
  assert.equal(b.code.hidden,false);
  finish();
  await verifying;
  assert.equal(b.profile.hidden,false);
  b.profile.elements.firstName.value='  Ali ';
  b.profile.elements.lastName.value='  Test ';
  await b.submit(b.profile);
  assert.equal(b.calls[3][2],'new-proof');
  assert.equal(b.calls[3][1].firstName,'Ali');
  assert.equal(b.completed.length,1);

  const c=harness([session,{path:'athlete/signin/request',status:429,retry:'240',data:{error:'rate limited'}},existing]);
  c.phone.elements.phone.value='09123456789';
  await c.submit(c.phone);
  assert.equal(c.code.hidden,false);
  assert.equal(c.elements['[data-resend]'].disabled,true);
  c.code.elements.code.value='123456';
  await c.submit(c.code);
  assert.equal(c.completed.length,1);

  const d=harness([session,request,{path:'athlete/signin/verify',status:419,data:{}},
    {path:'auth/session',data:{csrfToken:'renewed'}},existing]);
  d.phone.elements.phone.value='09123456789';
  await d.submit(d.phone);
  d.code.elements.code.value='123456';
  await d.submit(d.code);
  assert.equal(d.phone.hidden,false);
  await d.submit(d.phone);
  assert.equal(d.code.hidden,false);
  await d.submit(d.code);
  assert.equal(d.calls[4][2],'renewed');
  assert.equal(d.completed.length,1);
}

const accessSource = fs.readFileSync(path.resolve(folder, '../../public_html/assets/account-access.js'), 'utf8');
await exerciseCustomerAccess(ctx => vm.runInNewContext(accessSource, ctx), assert);
console.log('OK: customer access flow, OTP concurrency, cooldown and CSRF recovery checks passed');
