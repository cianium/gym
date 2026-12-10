import { readdir, readFile } from 'node:fs/promises';
import { SourceTextModule } from 'node:vm';
import { fileURLToPath } from 'node:url';
import { join } from 'node:path';

const assets = fileURLToPath(new URL('../../public_html/assets/', import.meta.url));
let failed = false;
for (const name of (await readdir(assets)).filter(name => name.endsWith('.js')).sort()) {
  try {
    new SourceTextModule(await readFile(join(assets, name), 'utf8'), { identifier: name });
    console.log('OK ' + name);
  } catch (error) {
    failed = true;
    console.error(name + ': ' + error.message);
  }
}
if (failed) process.exitCode = 1;
