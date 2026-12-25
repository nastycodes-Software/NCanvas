/**
 * Has the AI write a page: put together from the site's own sections, or with
 * new words in the sections it has. Asks section by section and hands over one
 * finished document, which is one step to undo.
 */
import { useEffect, useRef, useState } from 'react';
import { Sparkles } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogBody, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Field, SwitchField } from '@/components/ui/field';
import { toast } from '@/components/ui/sonner';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/i18n/I18nProvider';
import { api } from '@/lib/api';
import { copyOf, withCopy, type CopyContext, type CopyText } from '../../lib/document/copy';
import { contentEndIndex, templateOriginOf } from '../../lib/document/hierarchy';
import { publicPropTargetsOf } from '../../lib/document/componentAuthoring';
import type { DocumentNode, PageDocument } from '../../lib/document/types';
import type { WebComponent } from '../../lib/webApi';

export interface PageSeo { title: string; description: string }

/** What is asked for in one go: question and answer have to fit in the small context of a local model. */
const MOST_TEXTS = 18;
const MOST_CHARACTERS = 2200;

/** Built-in components that make a plain page where a site has no sections of its own, by their identifier. */
const PLAIN = ['jumbotron', 'heading', 'paragraph', 'blockquote', 'image-with-caption', 'latest-posts'];
const textProps = (component: WebComponent) => component.public_props.filter((prop) => publicPropTargetsOf(prop).some((target) => target.prop === 'text'));

/** The components a page may be built from: sections with words in them, without the frame of the site. */
function sectionsOf(components: WebComponent[]): WebComponent[] {
  const own = components.filter((component) => {
    const root = component.document.root.children[0];
    const kind = (component.metadata.blueprint as { kind?: string } | undefined)?.kind ?? '';
    return !!root && !component.metadata.built_in && !['header', 'footer', 'nav'].includes(String(root.props.tag)) && !['header', 'footer'].includes(kind) && textProps(component).length > 0;
  });
  return own.length > 0 ? own : components.filter((component) => component.metadata.built_in && PLAIN.some((name) => component.identifier.endsWith(name)));
}

function portions(texts: CopyText[]): CopyText[][] {
  const parts: CopyText[][] = [];
  let size = 0;
  for (const entry of texts) {
    const last = parts.at(-1);
    if (!last || last.length >= MOST_TEXTS || size + entry.text.length > MOST_CHARACTERS) { parts.push([entry]); size = entry.text.length; } else { last.push(entry); size += entry.text.length; }
  }
  return parts;
}

export function AiDialog({ open, onOpenChange, document, context, title, selected, canDesign, instanceOf, onApply }: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  document: PageDocument;
  context: CopyContext;
  title: string;
  /** The section the selection is in. */
  selected: string | null;
  canDesign: boolean;
  instanceOf: (component: WebComponent) => DocumentNode;
  onApply: (document: PageDocument, seo?: PageSeo) => boolean;
}) {
  const { t } = useTranslation();
  // The header and footer come from the template and are the same on every page.
  const sections = document.root.children.filter((child) => !templateOriginOf(child));
  const [mode, setMode] = useState<'page' | 'texts'>('page');
  const [wish, setWish] = useState('');
  const [replace, setReplace] = useState(true);
  const [only, setOnly] = useState(false);
  const [progress, setProgress] = useState<string | null>(null);
  /** Counts the runs, so one that was closed does not go on in the next. */
  const turn = useRef(0);
  const scoped = sections.find(({ id }) => id === selected);
  useEffect(() => {
    if (!open) return;
    setMode(canDesign && sections.length === 0 ? 'page' : 'texts');
    setOnly(false);
  }, [open]); // eslint-disable-line react-hooks/exhaustive-deps
  useEffect(() => () => { turn.current++; }, []);

  /** New words for some sections. What was written before a failure is kept. */
  async function write(list: Array<{ node: DocumentNode; brief: string }>, using: CopyContext, fresh: boolean, stopped: () => boolean): Promise<{ nodes: Map<string, DocumentNode>; error: unknown }> {
    const nodes = new Map<string, DocumentNode>();
    const written: string[] = [];
    try {
      for (const [index, { node, brief }] of list.entries()) {
        setProgress(t('web.builder.ai.progress', { current: index + 1, total: list.length, name: node.name ?? '' }));
        const copy = copyOf(node, using);
        const texts = new Map<string, string>();
        for (const part of portions(copy)) {
          const { texts: answers } = await api.post<{ texts: string[] }>('/api/v1/web/ai/texts', {
            title, brief, fresh, section: node.name, language: using.locale, written: written.join(' | ').slice(-500),
            fields: part.map(({ label, text }) => ({ label: label.startsWith('common.') ? t(label) : label, text })),
          });
          if (stopped()) return { nodes, error: null };
          part.forEach(({ id, text }, at) => { const next = answers[at]; if (next && next !== text) texts.set(id, next); });
        }
        nodes.set(node.id, withCopy(node, texts, using));
        const heading = copy[0] && (texts.get(copy[0].id) ?? copy[0].text);
        if (heading) written.push(heading);
      }
      return { nodes, error: null };
    } catch (error) {
      return { nodes, error };
    }
  }

  async function run() {
    const mine = ++turn.current;
    const stopped = () => turn.current !== mine;
    setProgress(t('web.builder.ai.planning'));
    try {
      let next: PageDocument, seo: PageSeo | undefined, failure: unknown;
      if (mode === 'page') {
        const usable = sectionsOf(context.components);
        if (usable.length === 0) throw new Error(t('web.builder.ai.no_sections'));
        const plan = await api.post<{ sections: Array<{ component: string; brief: string }>; seo_title: string; seo_description: string }>('/api/v1/web/ai/page', {
          wish, title, language: context.defaultLocale,
          components: usable.map((component) => ({ id: component.id, name: component.name, hint: textProps(component).map(({ label, name }) => label || name).slice(0, 6).join(', ') })),
        });
        if (stopped()) return;
        const planned = plan.sections.flatMap(({ component, brief }) => {
          const found = usable.find(({ id }) => id === component);
          return found ? [{ node: plain(found, instanceOf(found)), brief: `${brief}\n${t('web.builder.ai.whole_wish')}: ${wish}` }] : [];
        });
        // A new page is written in the first language of the site; the others are translations of it.
        const { nodes, error } = await write(planned, { ...context, locale: context.defaultLocale }, true, stopped);
        if (stopped()) return;
        if (nodes.size === 0) throw error ?? new Error(t('web.builder.ai.nothing'));
        failure = error;
        const kept = replace ? document.root.children.filter((child) => templateOriginOf(child)) : document.root.children;
        const frame = { ...document, root: { ...document.root, children: kept } };
        const at = contentEndIndex(frame);
        next = { ...frame, root: { ...frame.root, children: [...kept.slice(0, at), ...planned.flatMap(({ node }) => nodes.get(node.id) ?? []), ...kept.slice(at)] } };
        seo = { title: plan.seo_title, description: plan.seo_description };
      } else {
        const { nodes, error } = await write((only && scoped ? [scoped] : sections).filter((node) => copyOf(node, context).length > 0).map((node) => ({ node, brief: wish })), context, false, stopped);
        if (stopped()) return;
        if (nodes.size === 0) throw error ?? new Error(t('web.builder.ai.nothing'));
        failure = error;
        next = { ...document, root: { ...document.root, children: document.root.children.map((child) => nodes.get(child.id) ?? child) } };
      }
      if (!onApply(next, seo)) return;
      if (failure) toast.warning(`${t('web.builder.ai.partly')} ${failure instanceof Error ? failure.message : ''}`);
      else toast.success(t('web.builder.ai.done'));
      setWish('');
      onOpenChange(false);
    } catch (error) {
      if (!stopped()) toast.error(error instanceof Error ? error.message : t('web.builder.ai.nothing'));
    } finally {
      if (!stopped()) setProgress(null);
    }
  }

  const busy = progress !== null;
  const close = () => { turn.current++; setProgress(null); onOpenChange(false); };
  return (
    <Dialog open={open} onOpenChange={(value) => { if (!value) close(); }}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('web.builder.ai.title')}</DialogTitle>
          <DialogDescription>{t(mode === 'page' ? 'web.builder.ai.page_description' : 'web.builder.ai.texts_description')}</DialogDescription>
        </DialogHeader>
        <DialogBody className="space-y-4">
          {canDesign && (
            <Tabs value={mode} onValueChange={(value) => setMode(value as typeof mode)}>
              <TabsList aria-label={t('web.builder.ai.title')}>
                <TabsTrigger value="page" disabled={busy}>{t('web.builder.ai.page')}</TabsTrigger>
                <TabsTrigger value="texts" disabled={busy || sections.length === 0}>{t('web.builder.ai.texts')}</TabsTrigger>
              </TabsList>
            </Tabs>
          )}
          <Field label={t(mode === 'page' ? 'web.builder.ai.page_wish' : 'web.builder.ai.texts_wish')} htmlFor="ai-wish" hint={t('web.builder.ai.facts')}>
            <Textarea id="ai-wish" rows={6} maxLength={1500} value={wish} disabled={busy} onChange={(event) => setWish(event.target.value)} placeholder={t(mode === 'page' ? 'web.builder.ai.page_example' : 'web.builder.ai.texts_example')} />
          </Field>
          {mode === 'page' && sections.length > 0 && (
            <SwitchField label={t('web.builder.ai.replace')} htmlFor="ai-replace" hint={t('web.builder.ai.replace_hint')}><Switch id="ai-replace" checked={replace} disabled={busy} onCheckedChange={setReplace} /></SwitchField>
          )}
          {mode === 'texts' && scoped && (
            <SwitchField label={t('web.builder.ai.only', { name: scoped.name ?? '' })} htmlFor="ai-only"><Switch id="ai-only" checked={only} disabled={busy} onCheckedChange={setOnly} /></SwitchField>
          )}
          <p role="status" className="text-[13px] text-[var(--color-fg-muted)]">{progress ?? t('web.builder.ai.privacy')}</p>
        </DialogBody>
        <DialogFooter>
          <Button variant="outline" onClick={close}>{t('common.cancel')}</Button>
          <Button loading={busy} disabled={!wish.trim() || (mode === 'texts' && sections.length === 0)} onClick={() => void run()}><Sparkles />{t(mode === 'page' ? 'web.builder.ai.create' : 'web.builder.ai.write')}</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

/** Built-in components are made to stand in a section. Directly on a page they need a column and some air. */
function plain(component: WebComponent, node: DocumentNode): DocumentNode {
  const root = component.document.root.children[0];
  return !root || !component.metadata.built_in || root.props.tag === 'section' ? node
    : { ...node, props: { ...node.props, local_overrides: { [root.id]: { classes: 'mx-auto w-full max-w-3xl px-6 py-4' } } } };
}
