import assert from 'node:assert/strict';
import { readFileSync, readdirSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
const root = fileURLToPath(new URL('../../', import.meta.url));
for (const dir of ['public_html/assets','docs/assets']) {
  const assets = join(root, dir);
  for (const name of ['gym-logo.svg','gym-logo-dark.svg','gym-mark.svg','gym-favicon.png','gym-share.png','gym-brand.css']) {
    assert.ok(existsSync(join(assets,name)), 'Missing brand asset: '+dir+'/'+name);
  }
  for (const name of ['gym-favicon.png','gym-share.png']) {
    const bytes=readFileSync(join(assets,name));
    assert.equal(bytes.subarray(0,8).toString('hex'),'89504e470d0a1a0a');
    assert.ok(bytes.readUInt32BE(16)>=48 && bytes.readUInt32BE(20)>=48);
  }
  for (const name of readdirSync(assets).filter(n=>n.endsWith('.js'))) {
    const code=readFileSync(join(assets,name),'utf8');
    for (const m of code.matchAll(/(?:from\s*|import\s*\()\s*["'`](\.\/[^"'`]+\.js)["'`]/g)) {
      assert.ok(existsSync(join(assets,m[1])), name+' imports missing '+m[1]);
    }
  }
  const main=readFileSync(join(assets,'index-e0f6d038bb.js'),'utf8');
  assert.ok(main.includes('gym-logo-dark.svg')&&main.includes('gym-favicon.png'));
  const css=readFileSync(join(assets,'gym-brand.css'),'utf8');
  assert.ok(css.includes('#FF581F')&&css.includes('#101013')&&css.includes('Vazirmatn'));
}
const shell=readFileSync(join(root,'laravel_core/resources/views/spa.html'),'utf8');
assert.ok(shell.includes('GYM')&&shell.includes('gym-favicon.png')&&shell.includes('gym-brand.css'));
assert.ok(shell.includes('https://gym.shayran.ir'));
console.log('PASS: GYM brand assets, palette, metadata and local module references');
