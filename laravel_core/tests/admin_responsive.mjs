import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
const root = new URL('../../public_html/', import.meta.url);
const read = p => readFile(new URL(p, root), 'utf8');
const admin = await read('assets/AdminPortal-BKax7xXy.js');
const css = await read('assets/ux-overrides.css');
const shell = await read('spa-shell.html');
for (const id of ['admin-layout','admin-workspace-content','section-editor-grid','section-list-panel','section-page-filters','section-status-filters','editable-sections-list','section-customization-panel','section-live-preview-scroll-wrapper']) {
  assert.ok(admin.includes('"data-testid":`' + id + '`'), id + ' is missing');
  assert.ok(css.includes('[data-testid="' + id + '"]'), id + ' has no scoped responsive rule');
}
assert.ok(css.includes('contain: inline-size'));
assert.ok(css.includes('grid-template-columns: minmax(0, 1fr)'));
assert.ok(css.includes('@media (min-width: 1024px)'));
assert.ok(css.includes('max-block-size: none; overflow: visible'));
assert.ok(admin.includes('setActivatorNodeRef:dragRef'));
assert.ok(admin.includes('ref:dragRef,...b,...x,style:{touchAction:`none`}'));
assert.ok(admin.includes('touchAction:`pan-y`'));
assert.ok(!admin.includes('children:`ARASH LUXURY`'));
assert.ok(!admin.includes('children:`ARASH KAZEMI`'));
assert.ok(shell.includes('ux-overrides.css?v=20261210-gym-brand2'));
console.log('Admin responsive structure regression checks passed');
