import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { ComponentPropSchema, ComponentPublicPropType } from '../../lib/webApi';
import { AssetPickerButton } from '../editor/AssetPicker';
import { NativeSelect } from '../layout/ImmersiveChrome';
import { InspectorLabel } from './InspectorSection';
import { INSPECTOR_INPUT_CLASS } from './ValueControls';
import { useTranslation } from '@/i18n/I18nProvider';

const TYPES: ComponentPublicPropType[] = ['string', 'number', 'boolean', 'url', 'media', 'enum', 'object', 'array', 'json'];

/** A small icon action inside a nested editor. */
function IconAction({ label, icon: Icon, disabled, destructive, onClick }: { label: string; icon: typeof Plus; disabled?: boolean; destructive?: boolean; onClick: () => void }) {
  return <Button type="button" variant="ghost" size="icon-xs" className={`!border-transparent ${destructive ? 'text-[var(--color-fg-muted)] hover:text-[var(--color-danger)]' : ''}`} aria-label={label} title={label} disabled={disabled} onClick={onClick}><Icon className="h-3 w-3" /></Button>;
}

export function ComponentPropSchemaEditor({ schema, onChange, depth = 0, showDefault = true }: { schema: ComponentPropSchema; onChange: (schema: ComponentPropSchema) => void; depth?: number; showDefault?: boolean }) {
  const { t } = useTranslation();
  const type = !schema.type || schema.type === 'text' ? 'string' : schema.type;
  return <div className="space-y-1.5">
    <div className="grid grid-cols-2 gap-1">
      <Input className={INSPECTOR_INPUT_CLASS} placeholder={t('common.label')} value={schema.label ?? ''} onChange={(event) => onChange({ ...schema, label: event.target.value })} />
      <NativeSelect aria-label={t('common.type')} value={type} onChange={(event) => onChange(changeType(schema, event.target.value as ComponentPublicPropType))}>{TYPES.map((item) => <option key={item} value={item}>{item}</option>)}</NativeSelect>
    </div>
    {type === 'enum' && <Textarea rows={2} className="text-xs" placeholder={t('web.components.builder.options_per_line')} value={(schema.options ?? []).join('\n')} onChange={(event) => onChange({ ...schema, options: event.target.value.split('\n').map((item) => item.trim()).filter(Boolean) })} />}
    {type === 'array' && <div className="rounded-[var(--radius-md)] border border-dashed border-[var(--color-border)] p-1.5"><p className="mono-label mb-1 text-[var(--color-fg-muted)]">{t('web.components.builder.item_schema')}</p><ComponentPropSchemaEditor schema={schema.items ?? { type: 'string' }} onChange={(items) => onChange({ ...schema, items })} depth={depth + 1} /></div>}
    {type === 'object' && <ObjectSchemaEditor properties={schema.properties ?? []} onChange={(properties) => onChange({ ...schema, properties })} depth={depth} />}
    {depth === 0 && showDefault && <div><InspectorLabel className="mb-0.5">{t('web.components.builder.default_value')}</InspectorLabel><ComponentPropValueEditor schema={schema} value={schema.default ?? defaultValue(schema)} onChange={(value) => onChange({ ...schema, default: value })} /></div>}
  </div>;
}

function ObjectSchemaEditor({ properties, onChange, depth }: { properties: Array<ComponentPropSchema & { name: string }>; onChange: (value: Array<ComponentPropSchema & { name: string }>) => void; depth: number }) {
  const { t } = useTranslation();
  return <div className="space-y-1 rounded-[var(--radius-md)] border border-dashed border-[var(--color-border)] p-1.5">
    {properties.map((property, index) => <div key={index} className="rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] p-1.5"><div className="mb-1 flex gap-1"><Input className={`${INSPECTOR_INPUT_CLASS} flex-1 font-mono`} placeholder="field_name" value={property.name} onChange={(event) => onChange(replace(properties, index, { ...property, name: event.target.value }))} /><IconAction label={t('web.components.builder.remove_field')} icon={Trash2} destructive onClick={() => onChange(properties.filter((_, i) => i !== index))} /></div><ComponentPropSchemaEditor schema={property} onChange={(updated) => onChange(replace(properties, index, { ...updated, name: property.name }))} depth={depth + 1} /></div>)}
    <Button type="button" variant="outline" size="xs" className="w-full" onClick={() => onChange([...properties, { name: `field_${properties.length + 1}`, type: 'string', label: '' }])}><Plus className="h-3 w-3" /> {t('web.components.builder.add_field')}</Button>
  </div>;
}

export function ComponentPropValueEditor({ schema, value, onChange }: { schema: ComponentPropSchema; value: unknown; onChange: (value: unknown) => void }) {
  const { t } = useTranslation();
  const type = !schema.type || schema.type === 'text' ? 'string' : schema.type;
  if (type === 'boolean') return <NativeSelect aria-label={schema.label ?? t('common.value')} value={value === true ? 'true' : 'false'} onChange={(event) => onChange(event.target.value === 'true')}><option value="false">{t('web.components.builder.false')}</option><option value="true">{t('web.components.builder.true')}</option></NativeSelect>;
  if (type === 'number') return <Input type="number" className={INSPECTOR_INPUT_CLASS} value={typeof value === 'number' ? value : 0} onChange={(event) => onChange(Number(event.target.value))} />;
  if (type === 'enum') return <NativeSelect aria-label={schema.label ?? t('common.value')} value={String(value ?? '')} onChange={(event) => onChange(event.target.value)}>{(schema.options ?? []).map((option) => <option key={option}>{option}</option>)}</NativeSelect>;
  if (type === 'array') {
    const items = Array.isArray(value) ? value : [];
    return <div className="space-y-1.5">{items.map((item, index) => <div key={index} className="rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] p-1.5"><div className="mb-1 flex justify-end gap-0.5"><IconAction label={t('common.move_up')} icon={ArrowUp} disabled={index === 0} onClick={() => onChange(move(items, index, index - 1))} /><IconAction label={t('common.move_down')} icon={ArrowDown} disabled={index === items.length - 1} onClick={() => onChange(move(items, index, index + 1))} /><IconAction label={t('web.components.builder.remove_item')} icon={Trash2} destructive onClick={() => onChange(items.filter((_, i) => i !== index))} /></div><ComponentPropValueEditor schema={schema.items ?? { type: 'string' }} value={item} onChange={(updated) => onChange(replace(items, index, updated))} /></div>)}<Button type="button" variant="outline" size="xs" className="w-full" onClick={() => onChange([...items, defaultValue(schema.items ?? { type: 'string' })])}><Plus className="h-3.5 w-3.5" />{t('web.components.builder.add_item')}</Button></div>;
  }
  if (type === 'object') {
    const record = isRecord(value) ? value : {};
    return <div className="space-y-1.5">{(schema.properties ?? []).map((property) => <div key={property.name}><InspectorLabel className="mb-0.5">{property.label || property.name}</InspectorLabel><ComponentPropValueEditor schema={property} value={record[property.name] ?? defaultValue(property)} onChange={(updated) => onChange({ ...record, [property.name]: updated })} /></div>)}</div>;
  }
  if (type === 'json') return <Textarea className="min-h-20 font-mono text-xs" value={JSON.stringify(value, null, 2)} onChange={(event) => { try { onChange(JSON.parse(event.target.value)); } catch { /* keep draft invalidity local */ } }} />;
  if (type === 'media') {
    // A media prop names a file, so it browses the one asset library rather
    // than asking an author to remember a path.
    return <div className="flex gap-1"><Input className={`${INSPECTOR_INPUT_CLASS} min-w-0 flex-1`} value={String(value ?? '')} placeholder={t('web.components.builder.pick_asset_paste_url')} onChange={(event) => onChange(event.target.value)} /><AssetPickerButton onSelect={onChange} /></div>;
  }
  return <Input type={type === 'url' ? 'url' : 'text'} className={INSPECTOR_INPUT_CLASS} value={String(value ?? '')} onChange={(event) => onChange(event.target.value)} />;
}

export function defaultValue(schema: ComponentPropSchema): unknown {
  if (schema.default !== undefined) return structuredClone(schema.default);
  const type = !schema.type || schema.type === 'text' ? 'string' : schema.type;
  if (type === 'number') return 0;
  if (type === 'boolean') return false;
  if (type === 'array') return [];
  if (type === 'object') return Object.fromEntries((schema.properties ?? []).map((property) => [property.name, defaultValue(property)]));
  if (type === 'enum') return schema.options?.[0] ?? '';
  return '';
}

function changeType(schema: ComponentPropSchema, type: ComponentPublicPropType): ComponentPropSchema {
  return { type, label: schema.label, default: defaultValue({ type }), ...(type === 'array' ? { items: { type: 'string' } } : {}), ...(type === 'object' ? { properties: [] } : {}), ...(type === 'enum' ? { options: ['Option'] } : {}) };
}
function replace<T>(items: T[], index: number, value: T): T[] { return items.map((item, i) => i === index ? value : item); }
function move<T>(items: T[], from: number, to: number): T[] { const next = [...items]; const [item] = next.splice(from, 1); next.splice(to, 0, item); return next; }
function isRecord(value: unknown): value is Record<string, unknown> { return !!value && typeof value === 'object' && !Array.isArray(value); }
