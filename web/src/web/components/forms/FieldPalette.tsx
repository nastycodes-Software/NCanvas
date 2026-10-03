import { useMemo, useState } from 'react';
import {
  AlignLeft, AtSign, Calendar, CalendarClock, CheckSquare, ChevronDownSquare, Clock, EyeOff,
  Hash, Link2, ListChecks, Phone, Plus, SquareCheckBig, Type, Upload,
} from 'lucide-react';

import { BUILDER_CHROME, LIBRARY_ENTRY, PanelSearch } from '../builder/BuilderChrome';
import { FIELD_TYPE_GROUP_LABELS } from '../../lib/forms/schema';
import type { FieldTypeDefinition, FieldTypeName } from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';

const FIELD_ICONS: Record<FieldTypeName, typeof Type> = {
  text: Type,
  email: AtSign,
  tel: Phone,
  url: Link2,
  number: Hash,
  textarea: AlignLeft,
  date: Calendar,
  time: Clock,
  datetime: CalendarClock,
  select: ChevronDownSquare,
  radio: ListChecks,
  checkbox: CheckSquare,
  checkbox_group: SquareCheckBig,
  file: Upload,
  hidden: EyeOff,
};

/** The drag payload type a field travels as — a new type from the palette, or an existing field. */
export const FIELD_DRAG_TYPE = 'application/x-nc-form-field';

export interface FieldDragPayload {
  fieldType?: FieldTypeName;
  fieldId?: string;
}

export function writeFieldDrag(event: React.DragEvent, payload: FieldDragPayload): void {
  event.dataTransfer.setData(FIELD_DRAG_TYPE, JSON.stringify(payload));
  event.dataTransfer.effectAllowed = payload.fieldId ? 'move' : 'copy';
}

export function readFieldDrag(event: React.DragEvent): FieldDragPayload | null {
  try {
    const raw = event.dataTransfer.getData(FIELD_DRAG_TYPE);
    return raw ? (JSON.parse(raw) as FieldDragPayload) : null;
  } catch {
    return null;
  }
}

/**
 * The field library. Like the Builder's Elements and Components: a search,
 * grouped rows, click to add at the selection, drag to place exactly.
 */
export function FieldPalette({
  fieldTypes,
  disabled,
  onAdd,
}: {
  fieldTypes: FieldTypeDefinition[];
  disabled?: boolean;
  onAdd: (type: FieldTypeName) => void;
}) {
  const { t } = useTranslation();
  const [search, setSearch] = useState('');

  const grouped = useMemo(() => {
    const needle = search.trim().toLowerCase();
    const matching = fieldTypes.filter((type) => !needle || type.label.toLowerCase().includes(needle) || type.type.includes(needle));
    const groups = new Map<string, FieldTypeDefinition[]>();
    for (const type of matching) {
      groups.set(type.group, [...(groups.get(type.group) ?? []), type]);
    }
    return [...groups.entries()];
  }, [fieldTypes, search]);

  return (
    <div className={`min-h-0 flex-1 space-y-3 overflow-y-auto ${BUILDER_CHROME.panelPadding}`}>
      <PanelSearch value={search} onChange={setSearch} placeholder={t('web.forms.studio.find_field_type')} label={t('web.forms.studio.search_field_types')} />

      {grouped.length === 0 && (
        <p className="rounded-[var(--radius-md)] border border-dashed border-[var(--color-border-subtle)] p-3 text-center text-2xs text-[var(--color-fg-muted)]">{t('web.forms.studio.no_field_type_matches')}</p>
      )}
      {grouped.map(([group, types]) => (
        <section key={group}>
          <h4 className={`mb-1 ${BUILDER_CHROME.sectionLabel}`}>{FIELD_TYPE_GROUP_LABELS[group] ? t(FIELD_TYPE_GROUP_LABELS[group]) : group}</h4>
          <div className="space-y-1">
            {types.map((type) => {
              const Icon = FIELD_ICONS[type.type] ?? Type;
              return (
                <button
                  type="button"
                  key={type.type}
                  disabled={disabled}
                  draggable={!disabled}
                  onDragStart={(event) => writeFieldDrag(event, { fieldType: type.type })}
                  onClick={() => onAdd(type.type)}
                  title={t('web.forms.studio.add_value_field_click', { value: type.label.toLowerCase() })}
                  className={LIBRARY_ENTRY}
                >
                  <Icon className="h-3.5 w-3.5 shrink-0 text-[var(--color-fg-muted)]" />
                  <span className="min-w-0 flex-1 truncate text-xs font-medium">{type.label}</span>
                  <code className="rounded bg-[var(--color-bg-subtle)] px-1 py-0.5 text-2xs text-[var(--color-fg-muted)]">{type.type}</code>
                  <Plus className="h-3 w-3 shrink-0 text-[var(--color-accent-text)] opacity-40 group-hover:opacity-100" />
                </button>
              );
            })}
          </div>
        </section>
      ))}
    </div>
  );
}

export { FIELD_ICONS };
