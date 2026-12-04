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
