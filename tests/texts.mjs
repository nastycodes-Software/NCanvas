/** Self-check of the texts in English and German: node tests/texts.mjs */
import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';

const root = join(import.meta.dirname, '..');
const json = (file) => JSON.parse(readFileSync(join(root, file), 'utf8'));
const code = (folder, extension) => readdirSync(join(root, folder), { recursive: true })
  .filter((file) => extension.test(file) && !file.startsWith('dist')).map((file) => readFileSync(join(root, folder, file), 'utf8')).join('\n');
const values = (text) => [...new Set(JSON.stringify(text).match(/:[a-z][a-z_]*/gi) ?? [])].sort();

for (const [folder, source, call] of [
  ['web/src/i18n/locales', code('web/src', /\.tsx?$/), /\bt\(\s*'([a-z][\w-]*(?:\.[\w-]+)+)'/g],
  ['plugin/resources/lang', code('plugin', /\.php$/), /\\NCanvas\\t\(\s*'([a-z][\w-]*(?:\.[\w-]+)+)'/g],
]) {
  const [en, de] = [json(`${folder}/en.json`), json(`${folder}/de.json`)];
  assert.deepEqual(Object.keys(de).sort(), Object.keys(en).sort(), `${folder}: the languages have different texts`);
  for (const key in en) assert.deepEqual(values(de[key]), values(en[key]), `${folder}: ${key} has different placeholders`);
  const used = new Set([...source.matchAll(call)].map((match) => match[1]));
  assert.ok(used.size > 50, `${folder}: found only ${used.size} texts in the code`);
  assert.deepEqual([...used].filter((key) => !(key in en)), [], `${folder}: texts are missing`);
}
console.log('All texts are there.');
