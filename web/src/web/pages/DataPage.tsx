import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react';
import { useParams } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { Tabs, TabsList, TabsTrigger, TabsContent } from '@/components/ui/tabs';
import { Dialog, DialogBody, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Field } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import { Switch } from '@/components/ui/switch';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { cn } from '@/lib/utils';
import { webApi, type WebDataSet } from '../lib/webApi';
import {
  ChevronDown, ChevronRight, ChevronUp, Copy, Database, Plus, Save, Trash2,
} from 'lucide-react';
import { SettingsSection } from '@/components/SettingsSection';
import {
  EmptyState, ListSkeleton, Mono, NoResults, ResourceError, SearchField, Toolbar,
} from '@/components/layout/ResourceLayout';
import { WebsiteSettingsFrame } from '../components/layout/WebsiteSettingsFrame';
import { slugify } from '../lib/utils';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

/*
 * Website data sets.
 *
 * A data set is one JSON document a website owns once and every page reads
 * through the `data.<identifier>` binding source. This screen edits the
 * document two ways: as a form derived from the value itself (objects become
 * field groups, lists become repeatable rows) and as raw JSON. Neither knows
 * what the document means — a menu, an address block and a notice are all
 * just shapes.
 */

type Json = string | number | boolean | null | Json[] | { [key: string]: Json };
type ValueKind = 'text' | 'number' | 'boolean' | 'object' | 'list';

const VALUE_KINDS: Array<{ value: ValueKind; label: string }> = [
  { value: 'text', label: 'common.text' },
  { value: 'number', label: 'web.data.number' },
  { value: 'boolean', label: 'web.data.yes_no' },
  { value: 'object', label: 'web.data.group' },
  { value: 'list', label: 'web.data.list' },
];

function isObject(value: unknown): value is { [key: string]: Json } {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function clone<T>(value: T): T {
  return JSON.parse(JSON.stringify(value)) as T;
}

function emptyOf(kind: ValueKind): Json {
  switch (kind) {
    case 'number': return 0;
    case 'boolean': return false;
    case 'object': return {};
    case 'list': return [];
    default: return '';
  }
}

/** A short caption for a list row: its first non-empty string, else its index. */
function rowCaption(value: Json, index: number): string {
  if (isObject(value)) {
    for (const key of ['name', 'title', 'label', 'key', 'id']) {
      const candidate = value[key];
      if (typeof candidate === 'string' && candidate.trim() !== '') return candidate;
    }
    for (const candidate of Object.values(value)) {
      if (typeof candidate === 'string' && candidate.trim() !== '') return candidate;
    }
    return `Entry ${index + 1}`;
  }
  if (typeof value === 'string') return value || `Entry ${index + 1}`;
  return String(value);
}

interface EditorProps {
  value: Json;
  onChange: (next: Json) => void;
  depth: number;
}

function ValueEditor({ value, onChange, depth }: EditorProps) {
  const { t } = useTranslation();
  if (Array.isArray(value)) return <ListEditor value={value} onChange={onChange} depth={depth} />;
  if (isObject(value)) return <ObjectEditor value={value} onChange={onChange} depth={depth} />;
  if (typeof value === 'boolean') {
    return (
      <div className="flex items-center gap-2">
        <Switch checked={value} onCheckedChange={(checked: boolean) => onChange(checked)} />
        <span className="text-xs text-[var(--color-fg-muted)]">{value ? t('common.yes') : t('common.no')}</span>
      </div>
    );
  }
  if (typeof value === 'number') {
    return <Input type="number" value={Number.isFinite(value) ? String(value) : ''} onChange={(e) => onChange(e.target.value === '' ? 0 : Number(e.target.value))} />;
  }
  if (value === null) {
    return (
      <div className="flex items-center gap-2 text-xs text-[var(--color-fg-muted)]">
        <span>empty</span>
        <Button size="xs" variant="ghost" onClick={() => onChange('')}>{t('web.data.set_text')}</Button>
      </div>
    );
  }
  const long = value.length > 72 || value.includes('\n');
  return long
    ? <Textarea rows={Math.min(8, Math.max(2, value.split('\n').length + 1))} value={value} onChange={(e) => onChange(e.target.value)} />
    : <Input value={value} onChange={(e) => onChange(e.target.value)} />;
}

function AddValueControl({ onAdd, withKey }: { onAdd: (key: string, kind: ValueKind) => void; withKey: boolean }) {
  const { t } = useTranslation();
  const [open, setOpen] = useState(false);
  const [key, setKey] = useState('');
  const [kind, setKind] = useState<ValueKind>('text');
  if (!open) {
    return (
      <Button size="xs" variant="ghost" onClick={() => setOpen(true)}>
        <Plus />{withKey ? t('web.data.add_field') : t('web.data.add_entry')}
      </Button>
    );
  }
  return (
    <div className="flex flex-wrap items-end gap-2 rounded-md border border-dashed border-[var(--color-border-strong)] p-2">
      {withKey && (
        <div className="grid gap-1">
          <Label className="text-xs">{t('web.data.field_name')}</Label>
          <Input className="h-8 w-40" value={key} onChange={(e) => setKey(e.target.value)} placeholder={t('web.data.field_name_placeholder')} />
        </div>
      )}
      <div className="grid gap-1">
        <Label className="text-xs">{t('common.type')}</Label>
        <Select value={kind} onValueChange={(value) => setKind(value as ValueKind)}>
          <SelectTrigger aria-label={t('common.type')} className="h-8 w-36 text-xs"><SelectValue /></SelectTrigger>
          <SelectContent>
            {VALUE_KINDS.map((option) => <SelectItem key={option.value} value={option.value}>{t(option.label)}</SelectItem>)}
          </SelectContent>
        </Select>
      </div>
      <Button size="sm" disabled={withKey && key.trim() === ''} onClick={() => { onAdd(key.trim(), kind); setKey(''); setOpen(false); }}>{t('common.add')}</Button>
      <Button size="sm" variant="ghost" onClick={() => setOpen(false)}>{t('common.cancel')}</Button>
    </div>
  );
}

function ObjectEditor({ value, onChange, depth }: { value: { [key: string]: Json }; onChange: (next: Json) => void; depth: number }) {
  const { t } = useTranslation();
  const entries = Object.entries(value);
  const set = (key: string, next: Json) => onChange({ ...value, [key]: next });
  const remove = (key: string) => { const copy = { ...value }; delete copy[key]; onChange(copy); };
  return (
    <div className={depth === 0 ? 'grid gap-4' : 'grid gap-3 border-l border-[var(--color-border)] pl-3'}>
      {entries.map(([key, entry]) => (
        <div key={key} className="grid gap-1.5">
          <div className="flex items-center justify-between gap-2">
            <Label className="mono-label text-[var(--color-fg-muted)]">{key}</Label>
            <Button variant="ghost" size="icon-xs" aria-label={t('web.data.remove_key', { key })} title={t('web.data.remove_key', { key })} onClick={() => remove(key)}>
              <Trash2 />
            </Button>
          </div>
          <ValueEditor value={entry} onChange={(next) => set(key, next)} depth={depth + 1} />
        </div>
      ))}
      <AddValueControl withKey onAdd={(key, kind) => { if (!(key in value)) set(key, emptyOf(kind)); }} />
    </div>
  );
}

function ListEditor({ value, onChange, depth }: { value: Json[]; onChange: (next: Json) => void; depth: number }) {
  const { t } = useTranslation();
  const [open, setOpen] = useState<Record<number, boolean>>({});
  const update = (index: number, next: Json) => onChange(value.map((entry, i) => (i === index ? next : entry)));
  const remove = (index: number) => onChange(value.filter((_, i) => i !== index));
  const move = (index: number, direction: -1 | 1) => {
    const target = index + direction;
    if (target < 0 || target >= value.length) return;
    const copy = [...value];
    [copy[index], copy[target]] = [copy[target], copy[index]];
    onChange(copy);
  };
  const duplicate = (index: number) => { const copy = [...value]; copy.splice(index + 1, 0, clone(value[index])); onChange(copy); };
  const template = value.find((entry) => isObject(entry));
  const blankEntry = (): Json => {
    if (isObject(template)) {
      const blank: { [key: string]: Json } = {};
      for (const [key, entry] of Object.entries(template)) {
        blank[key] = Array.isArray(entry) ? [] : isObject(entry) ? {} : typeof entry === 'number' ? 0 : typeof entry === 'boolean' ? false : '';
      }
      return blank;
    }
    return '';
  };
  return (
    <div className="grid gap-2">
      {value.map((entry, index) => {
        const nested = Array.isArray(entry) || isObject(entry);
        const expanded = open[index] ?? depth < 1;
        const caption = rowCaption(entry, index);
        return (
          <div key={index} className="rounded-md border border-[var(--color-border)] bg-[var(--color-bg-subtle)]">
            <div className="flex items-center gap-1 px-2 py-1.5">
              {nested ? (
                <button
                  type="button"
                  aria-expanded={expanded}
                  className="flex min-w-0 flex-1 items-center gap-1.5 rounded-sm text-left text-sm text-[var(--color-fg)] focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-[var(--color-accent)]"
                  onClick={() => setOpen({ ...open, [index]: !expanded })}
                >
                  {expanded ? <ChevronDown className="h-3.5 w-3.5 shrink-0" /> : <ChevronRight className="h-3.5 w-3.5 shrink-0" />}
                  <span className="truncate font-medium">{caption}</span>
                  {Array.isArray(entry) && <span className="text-xs text-[var(--color-fg-muted)]">{t('web.data.entries_count', { count: entry.length })}</span>}
                </button>
              ) : (
                <div className="min-w-0 flex-1"><ValueEditor value={entry} onChange={(next) => update(index, next)} depth={depth + 1} /></div>
              )}
              <div className="flex shrink-0 items-center gap-0.5">
                <Button variant="ghost" size="icon-xs" disabled={index === 0} aria-label={t('web.data.move_caption', { caption })} title={t('common.move_up')} onClick={() => move(index, -1)}><ChevronUp /></Button>
                <Button variant="ghost" size="icon-xs" disabled={index === value.length - 1} aria-label={t('web.data.move_caption_down', { caption })} title={t('common.move_down')} onClick={() => move(index, 1)}><ChevronDown /></Button>
                <Button variant="ghost" size="icon-xs" aria-label={t('web.data.duplicate_caption', { caption })} title={t('common.duplicate')} onClick={() => duplicate(index)}><Copy /></Button>
                <Button variant="ghost" size="icon-xs" aria-label={t('web.data.remove_caption', { caption })} title={t('common.remove')} onClick={() => remove(index)}><Trash2 /></Button>
              </div>
            </div>
            {nested && expanded && (
              <div className="border-t border-[var(--color-border)] bg-[var(--color-bg)] p-3">
                <ValueEditor value={entry} onChange={(next) => update(index, next)} depth={depth + 1} />
              </div>
            )}
          </div>
        );
      })}
      <div className="flex items-center gap-2">
        {template !== undefined || value.length === 0 ? (
          <Button size="xs" variant="ghost" onClick={() => onChange([...value, blankEntry()])}>
            <Plus />{t('web.data.add_entry')}
          </Button>
        ) : (
          <AddValueControl withKey={false} onAdd={(_, kind) => onChange([...value, emptyOf(kind)])} />
        )}
        {value.length === 0 && template === undefined && (
          <AddValueControl withKey={false} onAdd={(_, kind) => onChange([...value, emptyOf(kind)])} />
        )}
      </div>
    </div>
  );
}

interface CreateFormValues { name: string; identifier: string; description: string; shape: 'object' | 'list' }
const EMPTY_CREATE: CreateFormValues = { name: '', identifier: '', description: '', shape: 'object' };


export default function DataPage() {
  const { t } = useTranslation();
  const { id: websiteId } = useParams<{ id: string }>();

  const [sets, setSets] = useState<WebDataSet[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [search, setSearch] = useState('');
  const [selectedId, setSelectedId] = useState<string | null>(null);
  const [draft, setDraft] = useState<Json>({});
  const [name, setName] = useState('');
  const [description, setDescription] = useState('');
  const [jsonText, setJsonText] = useState('{}');
  const [jsonError, setJsonError] = useState<string | null>(null);
  const [mode, setMode] = useState<'fields' | 'json'>('fields');
  const [dirty, setDirty] = useState(false);
  const [saving, setSaving] = useState(false);
  const [createOpen, setCreateOpen] = useState(false);
  const [createValues, setCreateValues] = useState<CreateFormValues>(EMPTY_CREATE);
  const [creating, setCreating] = useState(false);
  const [deleteConfirm, setDeleteConfirm] = useState(false);
  const [deleting, setDeleting] = useState(false);
  /** A data set chosen while another one has unsaved edits, awaiting the answer. */
  const [pendingSelect, setPendingSelect] = useState<WebDataSet | null>(null);

  const selected = useMemo(() => sets.find((set) => set.id === selectedId) ?? null, [sets, selectedId]);

  const filteredSets = useMemo(() => {
    const query = search.trim().toLowerCase();
    if (!query) return sets;
    return sets.filter((set) => set.name.toLowerCase().includes(query) || set.identifier.toLowerCase().includes(query));
  }, [sets, search]);

  const load = useCallback(async () => {
    if (!websiteId) return;
    setLoading(true);
    setLoadError(null);
    try {
      const response = await webApi.listDataSets(websiteId);
      setSets(response.data_sets ?? []);
    } catch (e) {
      setLoadError(errorMessage(e, t, { fallback: 'web.data.failed_load_data_sets' }));
    } finally {
      setLoading(false);
    }
  }, [websiteId]);

  useEffect(() => { void load(); }, [load]);

  const select = useCallback((set: WebDataSet) => {
    setSelectedId(set.id);
    const value = (set.data ?? {}) as Json;
    setDraft(clone(value));
    setJsonText(JSON.stringify(value, null, 2));
    setJsonError(null);
    setName(set.name);
    setDescription(set.description ?? '');
    setDirty(false);
  }, []);

  useEffect(() => {
    if (!selectedId && sets.length > 0) select(sets[0]);
  }, [sets, selectedId, select]);

  const changeDraft = (next: Json) => {
    setDraft(next);
    setJsonText(JSON.stringify(next, null, 2));
    setJsonError(null);
    setDirty(true);
  };

  const changeJson = (text: string) => {
    setJsonText(text);
    setDirty(true);
    try {
      const parsed = JSON.parse(text) as Json;
      if (!Array.isArray(parsed) && !isObject(parsed)) {
        setJsonError(t('web.data.document_must_json_object'));
        return;
      }
      setDraft(parsed);
      setJsonError(null);
    } catch (e) {
      setJsonError(errorMessage(e, t, { fallback: 'web.data.invalid_json' }));
    }
  };

  const save = async () => {
    if (!websiteId || !selected) return;
    if (jsonError) { toast.error(t('web.data.fix_json_before_saving')); return; }
    setSaving(true);
    try {
      const response = await webApi.updateDataSet(websiteId, selected.id, {
        name: name.trim() || selected.name,
        description: description.trim() === '' ? null : description.trim(),
        data: draft,
        expected_revision: selected.revision,
      });
      setSets((current) => current.map((set) => (set.id === response.data_set.id ? response.data_set : set)));
      setDirty(false);
      toast.success(t('web.data.saved_name_revision_revision', { name: response.data_set.name, revision: response.data_set.revision }));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.data.failed_save_data_set' }));
    } finally {
      setSaving(false);
    }
  };

  const create = async () => {
    if (!websiteId) return;
    setCreating(true);
    try {
      const response = await webApi.createDataSet(websiteId, {
        name: createValues.name.trim(),
        identifier: createValues.identifier.trim() || slugify(createValues.name),
        description: createValues.description.trim() === '' ? null : createValues.description.trim(),
        data: createValues.shape === 'list' ? [] : {},
      });
      setSets((current) => [...current, response.data_set].sort((a, b) => a.name.localeCompare(b.name)));
      select(response.data_set);
      setCreateOpen(false);
      setCreateValues(EMPTY_CREATE);
      toast.success(t('web.data.created_data_set_name', { name: response.data_set.name }));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.data.failed_create_data_set' }));
    } finally {
      setCreating(false);
    }
  };

  const remove = async () => {
    if (!websiteId || !selected) return;
    setDeleting(true);
    try {
      await webApi.deleteDataSet(websiteId, selected.id);
      setSets((current) => current.filter((set) => set.id !== selected.id));
      setSelectedId(null);
      setDeleteConfirm(false);
      toast.success(t('web.data.data_set_deleted'));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.data.failed_delete_data_set' }));
    } finally {
      setDeleting(false);
    }
  };

  const createButton = (
    <Button variant={selected ? 'outline' : 'primary'} onClick={() => setCreateOpen(true)}>
      <Plus />{t('web.data.create_data_set')}
    </Button>
  );

  let body: ReactNode;
  if (loading) {
    body = <ListSkeleton bare rows={4} />;
  } else if (loadError) {
    body = <ResourceError icon={Database} title={t('web.data.data_sets_not_loaded')} message={loadError} onRetry={() => void load()} />;
  } else if (sets.length === 0) {
    body = (
      <EmptyState
        icon={Database}
        title={t('web.data.no_data_sets')}
        description={t('web.data.data_set_structured_content')}
        action={createButton}
      />
    );
  } else {
    body = (
      <div className="grid gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside className="grid content-start gap-2">
          <Toolbar>
            <SearchField label={t('web.data.search_data_sets')} placeholder={t('web.data.search_data_sets')} value={search} onChange={setSearch} className="sm:max-w-none" />
          </Toolbar>
          {filteredSets.length === 0 ? (
            <NoResults message={t('web.data.no_data_sets_match')} onClear={() => setSearch('')} />
          ) : (
            <nav aria-label={t('web.data.data_sets')} className="grid gap-0.5">
              {filteredSets.map((set) => (
                <button
                  key={set.id}
                  type="button"
                  aria-current={set.id === selectedId ? 'true' : undefined}
                  onClick={() => { if (dirty && set.id !== selectedId) { setPendingSelect(set); return; } select(set); }}
                  className={cn(
                    'rounded-md border px-3 py-2 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]',
                    set.id === selectedId
                      ? 'border-[var(--color-border)] bg-[var(--color-bg-muted)]'
                      : 'border-transparent hover:bg-[var(--color-bg-subtle)]',
                  )}
                >
                  <div className="truncate text-sm font-medium text-[var(--color-fg)]">{set.name}</div>
                  <div className="truncate font-mono text-2xs text-[var(--color-fg-muted)]">data.{set.identifier}</div>
                </button>
              ))}
            </nav>
          )}
        </aside>
        {selected && (
          <section className="grid content-start gap-4">
            <SettingsSection
              title={selected.name}
              description={t('web.data.pages_read_document_through')}
              actions={<Mono>rev {selected.revision}</Mono>}
            >
              <div className="grid gap-4 md:grid-cols-2">
                <Field label={t('common.name')} htmlFor="data-set-name">
                  <Input id="data-set-name" value={name} onChange={(e) => { setName(e.target.value); setDirty(true); }} />
                </Field>
                <Field label={t('web.data.binding_source')}>
                  <div className="flex h-9 items-center">
                    <Mono className="text-xs">data.{selected.identifier}</Mono>
                  </div>
                </Field>
                <Field label={t('common.description')} htmlFor="data-set-description" className="md:col-span-2">
                  <Input id="data-set-description" value={description} onChange={(e) => { setDescription(e.target.value); setDirty(true); }} placeholder={t('web.data.content_where_appears')} />
                </Field>
              </div>
            </SettingsSection>
            <Tabs value={mode} onValueChange={(value) => setMode(value as 'fields' | 'json')}>
              <TabsList variant="segment">
                <TabsTrigger value="fields">{t('web.data.fields')}</TabsTrigger>
                <TabsTrigger value="json">JSON</TabsTrigger>
              </TabsList>
              <TabsContent value="fields">
                <div className="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-4">
                  {jsonError
                    ? <p role="alert" className="text-sm text-[var(--color-danger)]">{t('web.data.json_tab_holds_invalid', { jsonError })}</p>
                    : <ValueEditor value={draft} onChange={changeDraft} depth={0} />}
                </div>
              </TabsContent>
              <TabsContent value="json">
                <div className="grid gap-2">
                  <Textarea aria-label={t('web.data.document_json')} className="min-h-[28rem] font-mono text-xs" value={jsonText} onChange={(e) => changeJson(e.target.value)} spellCheck={false} aria-invalid={!!jsonError} />
                  <div className="flex items-center justify-between gap-2">
                    <span className={cn('text-xs', jsonError ? 'text-[var(--color-danger)]' : 'text-[var(--color-fg-muted)]')}>{jsonError ?? t('web.data.valid_json')}</span>
                    <Button size="xs" variant="ghost" disabled={!!jsonError} onClick={() => setJsonText(JSON.stringify(draft, null, 2))}>{t('web.data.format')}</Button>
                  </div>
                </div>
              </TabsContent>
            </Tabs>
          </section>
        )}
      </div>
    );
  }

  return (
    <WebsiteSettingsFrame
      websiteId={websiteId ?? ''}
      section="content"
      title={t('web.data.content')}
      description={t('web.data.structured_content_website_owns')}
      actions={
        <>
          {createButton}
          {selected && (
            <>
              <Button variant="outline" onClick={() => setDeleteConfirm(true)}>
                <Trash2 />{t('common.delete')}
              </Button>
              <Button onClick={save} loading={saving} disabled={!dirty || !!jsonError}>
                {!saving && <Save />}
                {saving ? t('common.saving') : t('common.save')}
              </Button>
            </>
          )}
        </>
      }
    >
      {body}

      <Dialog open={createOpen} onOpenChange={setCreateOpen}>
        <DialogContent>
          <DialogHeader><DialogTitle>{t('web.data.create_data_set')}</DialogTitle></DialogHeader>
          <DialogBody>
            <form id="web-data-set-form" className="space-y-4" onSubmit={(event) => { event.preventDefault(); if (!creating && createValues.name.trim() !== '') void create(); }}>
              <Field label={t('common.name')} htmlFor="data-set-create-name" required>
                <Input id="data-set-create-name" autoFocus value={createValues.name} onChange={(e) => setCreateValues({ ...createValues, name: e.target.value, identifier: createValues.identifier === slugify(createValues.name) || createValues.identifier === '' ? slugify(e.target.value) : createValues.identifier })} placeholder={t('web.data.menu')} />
              </Field>
              <Field
                label={t('web.data.identifier')}
                htmlFor="data-set-create-identifier"
                hint={<>{t('web.data.pages_bind')} <code className="font-mono">data.{createValues.identifier || 'identifier'}</code>. Lower-case letters, digits, hyphens; no dots.</>}
              >
                <Input id="data-set-create-identifier" className="font-mono text-xs" value={createValues.identifier} onChange={(e) => setCreateValues({ ...createValues, identifier: slugify(e.target.value) })} placeholder="menu" />
              </Field>
              <Field label={t('common.description')} htmlFor="data-set-create-description">
                <Input id="data-set-create-description" value={createValues.description} onChange={(e) => setCreateValues({ ...createValues, description: e.target.value })} />
              </Field>
              <Field label={t('web.data.shape')} htmlFor="data-set-create-shape">
                <Select value={createValues.shape} onValueChange={(value) => setCreateValues({ ...createValues, shape: value as 'object' | 'list' })}>
                  <SelectTrigger id="data-set-create-shape"><SelectValue /></SelectTrigger>
                  <SelectContent>
                    <SelectItem value="object">{t('web.data.group_fields_object')}</SelectItem>
                    <SelectItem value="list">{t('web.data.list_entries_array')}</SelectItem>
                  </SelectContent>
                </Select>
              </Field>
            </form>
          </DialogBody>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setCreateOpen(false)}>{t('common.cancel')}</Button>
            <Button type="submit" form="web-data-set-form" loading={creating} disabled={createValues.name.trim() === ''}>
              {creating ? t('web.data.creating') : t('common.create')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <ConfirmDialog
        open={pendingSelect !== null}
        onOpenChange={(open) => { if (!open) setPendingSelect(null); }}
        title={t('web.data.discard_unsaved_changes')}
        description={t('web.data.switching_value_loses_edits', { value: pendingSelect?.name ?? "another data set", value2: selected?.name ?? "this data set" })}
        confirmLabel={t('web.data.discard')}
        onConfirm={() => { if (pendingSelect) select(pendingSelect); setPendingSelect(null); }}
      />

      <ConfirmDialog
        open={deleteConfirm}
        onOpenChange={setDeleteConfirm}
        title={t('web.data.delete_data_set')}
        description={selected ? t('web.data.every_page_binding_data', { identifier: selected.identifier }) : ''}
        confirmLabel={t('common.delete')}
        onConfirm={remove}
        loading={deleting}
      />
    </WebsiteSettingsFrame>
  );
}
