/**
 * "Entwurf": the page itself, large, edited where it stands. What it consists
 * of is on the left, how it looks and what it says on the right; both columns
 * resize and fold away, and looking at the page as a visitor hides them.
 */
import { useState } from 'react';
import { Eye, Moon, PanelLeftClose, PanelLeftOpen, PanelRightClose, PanelRightOpen, Pencil, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/I18nProvider';
import { useMediaQuery } from '@/lib/useMediaQuery';
import type { CanvasMessage } from '../../lib/studio/canvas';
import { moveSection, withLook, withSections, withSignature, withText, type ListKey } from '../../lib/studio/brief';
import { DEVICE_META, NativeSelect } from '../layout/ImmersiveChrome';
import { SidePane, usePane } from '../layout/SplitPane';
import { ShellIconButton } from '../shell/EditorShell';
import { Canvas, DEVICE_WIDTH, type Device } from './Canvas';
import { PaneHead, PaneTitle, Segments } from '../layout/Chrome';
import { Inspector, type InspectorTab } from './Inspector';
import { Outline } from './Outline';
import { PicturePicker } from './PicturePicker';
import { useStudio } from './StudioContext';

export function DraftStage({ revision }: { revision: number }) {
  const { t } = useTranslation();
  const { catalog, brief, update, plan } = useStudio();
  const beside = useMediaQuery('(min-width: 1024px)');
  const [tab, setTab] = useState<InspectorTab>('style');
  const outline = usePane('studio.outline', { initial: 248, min: 200, max: 420, folds: true }, window.innerWidth >= 1280);
  const design = usePane('studio.design', { initial: 336, min: 288, max: 640, folds: true });
  const [sheet, setSheet] = useState(false);
  const [wanted, setPage] = useState('home');
  const [selected, setSelected] = useState<string | null>(null);
  const [list, setList] = useState<ListKey | null>(null);
  const [picture, setPicture] = useState<string | null>(null);
  const [editing, setEditing] = useState(true);
  const [device, setDevice] = useState<Device>(() => (window.innerWidth < 640 ? 'mobile' : 'desktop'));
  const [appearance, setAppearance] = useState<'light' | 'dark'>('light');
  const [language, setLanguage] = useState(brief.languages.default);
  const pages = plan?.pages ?? [];
  const page = pages.length === 0 || pages.some((p) => p.key === wanted) ? wanted : 'home';
  const locales = [brief.languages.default, ...brief.languages.additional];
  const locale = locales.includes(language) ? language : locales[0];

  const goPage = (next: string) => { setPage(next); setSelected(null); };
  const select = (place: string | null) => {
    setSelected(place);
    if (place !== null) setTab('style');
  };
  const openContent = (next: ListKey) => {
    setSelected(null);
    setList(next);
    setTab('content');
    if (beside) design.set({ open: true });
  };
  const onMessage = (message: CanvasMessage) => {
    if (message.type === 'scroll') return;
    if (message.type === 'select') { select(message.place); return; }
    if (message.type === 'text') { update((b) => withText(b, message.place, locale, message.text), { quiet: true }); return; }
    if (message.type === 'picture') { setPicture(message.place); return; }
    const [at, id] = message.place.split('/');
    const kinds = catalog.signature.kinds;
    if (at === 'frame') {
      if (message.type !== 'layout' || (id !== 'header' && id !== 'footer')) return;
      const layouts = kinds.find((k) => k.id === id)?.layouts ?? [];
      const now = layouts.findIndex((l) => l.id === plan?.[id]);
      update((b) => withSignature(b, { [id]: layouts[(now + message.by + layouts.length) % layouts.length].id }));
      return;
    }
    const sections = pages.find((p) => p.key === at)?.sections ?? [];
    const index = sections.findIndex((s) => s.id === id);
    if (index < 0) return;
    if (message.type === 'move') update((b) => moveSection(b, pages, at, id, index + message.by));
    if (message.type === 'remove') { update((b) => withSections(b, pages, at, (all) => all.filter((s) => s.id !== id))); setSelected(null); }
    if (message.type === 'layout') {
      const layouts = kinds.find((k) => k.id === sections[index].kind)?.layouts ?? [];
      const now = layouts.findIndex((l) => l.id === sections[index].layout);
      if (layouts.length > 1) update((b) => withSections(b, pages, at, (all) => all.map((s) => (s.id === id ? { ...s, layout: layouts[(now + message.by + layouts.length) % layouts.length].id } : s))));
    }
  };
  const surprise = () => {
    const ranking = plan?.ranking ?? [];
    const others = ranking.slice(0, 8).filter((look) => look !== plan?.look);
    if (others.length > 0) update((b) => withLook(b, others[Math.floor(Math.random() * others.length)], Math.floor(Math.random() * 40)));
    setSelected(null);
  };

  const inspector = (
    <Inspector tab={tab} onTab={(next) => { setTab(next); setList(null); }} page={page} onPage={goPage} selected={selected} onSelect={select} list={list} onContent={openContent} onSurprise={surprise} withStructure={!beside} />
  );
  const outlineShown = beside && editing && outline.open;
  const designShown = beside ? design.open : sheet;

  return (
    <div className="flex h-full min-h-0">
      {beside && editing && (
        <SidePane pane={outline} side="left" label={t('web.studio.outline')} className="max-w-[28%]">
          <PaneHead>
            <PaneTitle>{t('web.studio.tab.structure')}</PaneTitle>
            <ShellIconButton icon={PanelLeftClose} label={t('web.studio.outline_hide')} onClick={() => outline.set({ open: false })} />
          </PaneHead>
          <div className="min-h-0 flex-1 overflow-y-auto"><Outline page={page} onPage={goPage} selected={selected} onSelect={select} onContent={openContent} /></div>
        </SidePane>
      )}
      <div className="relative flex min-w-0 flex-1 flex-col">
        <div className="grid h-12 shrink-0 grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2 border-b border-[var(--color-border)] bg-[var(--color-bg)] px-2">
          <div className="flex min-w-0 items-center gap-1">
            {beside && editing && !outline.open && <ShellIconButton icon={PanelLeftOpen} label={t('web.studio.outline')} onClick={() => outline.set({ open: true })} />}
            {/* The outline names the page; without it, this does. */}
            {!outlineShown && (
              <NativeSelect aria-label={t('web.studio.draft.page')} className="h-8 w-40 max-w-full text-sm" value={page} onChange={(event) => goPage(event.target.value)}>
                {pages.map((p) => <option key={p.key} value={p.key}>{p.title}</option>)}
              </NativeSelect>
            )}
          </div>
          <Segments
            label={t('web.layout.viewport')}
            className="w-32 max-sm:hidden"
            value={device}
            items={(Object.keys(DEVICE_WIDTH) as Device[]).map((key) => ({ key, icon: DEVICE_META[key].icon, label: `${t(DEVICE_META[key].label)}, ${DEVICE_WIDTH[key]} px` }))}
            onChange={setDevice}
          />
          <div className="col-start-3 flex items-center justify-end gap-1">
            {locales.length > 1 && <Segments value={locale} label={t('web.studio.draft.language')} items={locales.map((code) => ({ key: code, label: code.toUpperCase() }))} onChange={setLanguage} />}
            {plan?.scheme === 'both' && <ShellIconButton icon={appearance === 'light' ? Moon : Sun} label={t('web.studio.draft.appearance')} onClick={() => setAppearance(appearance === 'light' ? 'dark' : 'light')} />}
            <Button variant={editing ? 'ghost' : 'primary'} size="sm" aria-pressed={!editing} onClick={() => { setEditing(!editing); setSelected(null); }}>
              {editing ? <Eye /> : <Pencil />}{editing ? t('web.studio.draft.view') : t('web.studio.draft.edit')}
            </Button>
            {editing && !(beside && design.open) && <ShellIconButton icon={PanelRightOpen} label={t('web.studio.inspector')} onClick={() => { if (beside) design.set({ open: true }); else setSheet(!sheet); }} active={designShown} />}
            {editing && beside && design.open && <ShellIconButton icon={PanelRightClose} label={t('web.studio.inspector_hide')} onClick={() => design.set({ open: false })} />}
          </div>
        </div>
        <div className="relative min-h-0 flex-1">
          <Canvas
            brief={brief} revision={revision} page={page} locale={locale} appearance={appearance} device={device} editing={editing} selected={selected}
            onMessage={onMessage}
            onNavigate={(path) => {
              const bare = path.replace(/^\/(de|en)(?=\/|$)/, '') || '/';
              const target = pages.find((p) => p.path === bare || p.path === path);
              if (target) goPage(target.key);
            }}
          />
          {!beside && editing && sheet && (
            <div className="absolute inset-x-0 bottom-0 z-30 h-[62%] overflow-hidden rounded-t-[var(--radius-lg)] border-t border-[var(--color-border)] shadow-xl">{inspector}</div>
          )}
        </div>
      </div>
      {beside && editing && <SidePane pane={design} side="right" label={t('web.studio.inspector')} className="max-w-[42%]">{inspector}</SidePane>}
      <PicturePicker place={picture} onClose={() => setPicture(null)} />
    </div>
  );
}
