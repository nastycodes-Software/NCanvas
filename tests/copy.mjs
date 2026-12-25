/** Self-check of the texts the AI reads and replaces in a section: node tests/copy.mjs */
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { join } from 'node:path';

const web = join(import.meta.dirname, '../web');
const { buildSync } = createRequire(createRequire(join(web, 'package.json')).resolve('vite'))('esbuild');
const { outputFiles } = buildSync({ entryPoints: [join(web, 'src/web/lib/document/copy.ts')], bundle: true, write: false, format: 'esm', platform: 'node', tsconfig: join(web, 'tsconfig.json') });
const { copyOf, withCopy } = await import(`data:text/javascript;base64,${Buffer.from(outputFiles[0].text).toString('base64')}`);

const node = (id, type, props, children = []) => ({ id, type, name: id, children, props, classes: '', styles: {}, responsiveStyles: {}, visibility: { desktop: true, tablet: true, mobile: true }, bindings: {}, metadata: {} });
const element = (id, tag, text, children, attributes = {}) => node(id, 'element', { tag, text, attributes }, children);
const prop = (name, target, path = 'text', type = 'string') => ({ name, label: name, type, targets: [{ node_id: target, prop: path }] });
const component = {
  id: 'hero', name: 'Hero', variants: [{ id: 'default', name: 'Default', node_overrides: {} }], slots: [], metadata: {},
  document: { version: 1, root: node('page', 'page', {}, [element('root', 'section', '', [
    element('title', 'h1', 'Old heading'), element('lead', 'p', 'Old lead of the page'), element('fixed', 'p', 'Not a public prop'), element('number', 'span', '01'),
    element('mail', 'a', 'mail@example.org', [], { href: 'mailto:mail@example.org' }),
  ])]) },
  public_props: [prop('heading', 'title'), prop('lead', 'lead', 'text', 'text'), prop('mail_href', 'mail', 'attributes.href', 'url')],
};
const instance = node('one', 'component_instance', { component_id: 'hero', variant_id: 'default', public_props: { heading: 'My heading' }, slots: {}, local_overrides: {} });
const elements = ['section', 'h1', 'p', 'span', 'a'].map((tag) => ({ tag, category: tag === 'section' ? 'structure' : 'typography', attributes: ['href'], void: false }));
const context = { components: [component], elementCatalog: elements, definitions: new Map(), wording: { missing: '', cycle: '', noRoot: '', name: '' }, locale: 'en', defaultLocale: 'en' };

const copy = copyOf(instance, context);
assert.deepEqual(copy.map(({ text }) => text), ['My heading', 'Old lead of the page', 'Not a public prop'], 'words only: no numbers, addresses or links, each one once');

const all = new Map(copy.map(({ id }, index) => [id, `New ${index} text`]));
const changed = withCopy(instance, all, context);
assert.deepEqual(copyOf(changed, context).map(({ text }) => text), ['New 0 text', 'New 1 text', 'New 2 text'], 'every text arrives, none undoes another');
assert.deepEqual(changed.props.public_props, { heading: 'New 0 text', lead: 'New 1 text' });
assert.equal(instance.props.public_props.heading, 'My heading', 'the section before stays as it was, for undo');

const german = withCopy(instance, all, { ...context, locale: 'de' });
assert.equal(copyOf(german, context)[0].text, 'My heading', 'another language is a translation');
assert.equal(copyOf(german, { ...context, locale: 'de' })[0].text, 'New 0 text');
console.log('All checks passed.');
