import { useState } from 'react';
import { Plus, Trash2 } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { BUILDER_CHROME, BuilderEmptyState } from '../builder/BuilderChrome';
import { InspectorField, InspectorSection } from '../builder/InspectorSection';
import { NativeSelect, PanelToolbar } from '../layout/ImmersiveChrome';
import {
  STYLE_FIELD_REGISTRY,
  STYLE_GROUP_LABELS,
  STYLE_GROUP_ORDER,
  StyleValueControl,
  styleFieldForProperty,
  tokensForStyleField,
  type StyleGroup,
} from '../builder/StyleControls';
import { tokenReference, type ThemeRule, type ThemeRuleSelector, type ThemeStyleValue, type ThemeTokenOption } from '../../lib/theme';
import { useTranslation } from '@/i18n/I18nProvider';

const SEMANTIC_TAGS = ['body', 'div', 'section', 'header', 'footer', 'main', 'nav', 'article', 'aside', 'h1', 'h2', 'h3', 'p', 'a', 'button', 'img', 'ul', 'li', 'form', 'input'];

export function GlobalRulesEditor({ rules, components, breakpoints, tokens, onChange }: { rules: ThemeRule[]; components: string[]; breakpoints: string[]; tokens: ThemeTokenOption[]; onChange: (rules: ThemeRule[]) => void }) {
  const { t } = useTranslation();
  const update = (index: number, patch: Partial<ThemeRule>) => onChange(rules.map((rule, itemIndex) => itemIndex === index ? { ...rule, ...patch } : rule));
  const add = () => {
    const rule: ThemeRule = { id: crypto.randomUUID(), selector: { target: { type: 'all_components' }, relation: 'self', position: 'none', state: 'none' }, declarations: {} };
    onChange([...rules, rule]);
  };
  // One rule is one section, like a token or a text style; its selector and
  // declarations are its sub-sections. The section title is the selector.
  return <div className="flex min-h-0 flex-1 flex-col">
    <PanelToolbar><Button size="xs" className="w-full" onClick={add}><Plus className="h-3.5 w-3.5" />{t('web.theme.studio.add_rule')}</Button></PanelToolbar>
    <div className="min-h-0 flex-1 overflow-y-auto">
      {rules.length === 0 && <div className={BUILDER_CHROME.panelPadding}><BuilderEmptyState title={t('web.theme.studio.no_global_rules')} description={t('web.theme.studio.tokens_remain_available_everywhere')} action={<Button size="xs" onClick={add}><Plus className="h-3.5 w-3.5" />{t('web.theme.studio.add_rule')}</Button>} /></div>}
      {rules.map((rule, index) => <InspectorSection
        key={rule.id}
        title={`${ruleLabel(rule)} · ${Object.keys(rule.declarations).length}`}
        defaultOpen={index === 0}
        persistKey={`theme-rule-${rule.id}`}
        action={<Button variant="ghost" size="icon-xs" className="!border-transparent text-[var(--color-fg-muted)] hover:text-[var(--color-danger)]" title={t('web.theme.studio.delete_rule')} aria-label={t('web.theme.studio.delete_rule')} onClick={() => onChange(rules.filter((_, itemIndex) => itemIndex !== index))}><Trash2 className="h-3.5 w-3.5" /></Button>}
      >
        <div className="space-y-2 pt-1">
          <InspectorSection nested title={t('web.theme.studio.target_scope')} defaultOpen persistKey={`theme-rule-target-${rule.id}`}><SelectorEditor selector={rule.selector} components={components} breakpoints={breakpoints} onChange={(selector) => update(index, { selector })} /></InspectorSection>
          <DeclarationEditor ruleId={rule.id} declarations={rule.declarations} tokens={tokens} onChange={(declarations) => update(index, { declarations })} />
        </div>
      </InspectorSection>)}
    </div>
  </div>;
}

function SelectorEditor({ selector, components, breakpoints, onChange }: { selector: ThemeRuleSelector; components: string[]; breakpoints: string[]; onChange: (selector: ThemeRuleSelector) => void }) {
  const { t } = useTranslation();
  const targetType = selector.target.type;
  return <div className="space-y-2 pt-1">
    <InspectorField label={t('web.theme.studio.target')}><OptionSelect value={targetType} options={['all_components', 'component', 'semantic_tag']} labels={[t('web.theme.studio.all_components'), t('common.component'), t('web.theme.studio.semantic_tag')]} onChange={(type) => onChange({ ...selector, target: type === 'component' ? { type, component: components[0] ?? 'section' } : type === 'semantic_tag' ? { type, tag: 'div' } : { type: 'all_components' } })} /></InspectorField>
    {targetType === 'component' && <InspectorField label={t('common.component')}><OptionSelect value={selector.target.type === 'component' ? selector.target.component : ''} options={components} onChange={(component) => onChange({ ...selector, target: { type: 'component', component } })} /></InspectorField>}
    {targetType === 'semantic_tag' && <InspectorField label={t('web.theme.studio.tag')}><OptionSelect value={selector.target.type === 'semantic_tag' ? selector.target.tag : ''} options={SEMANTIC_TAGS} onChange={(tag) => onChange({ ...selector, target: { type: 'semantic_tag', tag } })} /></InspectorField>}
    {targetType !== 'semantic_tag' && <><InspectorField label={t('web.theme.studio.relation')}><OptionSelect value={selector.relation} options={['self', 'direct', 'descendant']} labels={[t('web.theme.studio.component_root'), t('web.theme.studio.direct_child'), t('web.theme.studio.descendant')]} onChange={(relation) => onChange({ ...selector, relation: relation as ThemeRuleSelector['relation'] })} /></InspectorField><InspectorField label={t('web.theme.studio.element')}><OptionSelect value={selector.semantic_tag ?? 'none'} options={['none', ...SEMANTIC_TAGS]} onChange={(semantic_tag) => onChange({ ...selector, semantic_tag: semantic_tag === 'none' ? undefined : semantic_tag })} /></InspectorField></>}
    <InspectorField label={t('web.theme.studio.state')}><OptionSelect value={selector.state ?? 'none'} options={['none', 'hover', 'focus', 'focus-visible', 'active', 'disabled', 'checked']} onChange={(state) => onChange({ ...selector, state: state as ThemeRuleSelector['state'] })} /></InspectorField>
    <InspectorField label={t('web.theme.studio.breakpoint')}><OptionSelect value={selector.breakpoint ?? 'all'} options={['all', ...breakpoints]} onChange={(breakpoint) => onChange({ ...selector, breakpoint: breakpoint === 'all' ? undefined : breakpoint })} /></InspectorField>
    <InspectorField label={t('common.position')}><OptionSelect value={selector.position ?? 'none'} options={['none', 'first', 'last', 'nth']} onChange={(position) => onChange({ ...selector, position: position as ThemeRuleSelector['position'] })} /></InspectorField>
    {selector.position === 'nth' && <InspectorField label={t('web.theme.studio.nth')}><Input className="h-7 text-xs" value={selector.nth ?? ''} onChange={(event) => onChange({ ...selector, nth: event.target.value.replace(/[^0-9n+\- ]/gi, '').slice(0, 20) })} placeholder="2n+1" /></InspectorField>}
    <InspectorField label={t('web.theme.studio.part')}><Input className="h-7 text-xs" value={selector.part ?? ''} onChange={(event) => onChange({ ...selector, part: safeIdentifier(event.target.value) || undefined })} placeholder="media" /></InspectorField>
    <InspectorField label={t('common.role')}><Input className="h-7 text-xs" value={selector.role ?? ''} onChange={(event) => onChange({ ...selector, role: safeIdentifier(event.target.value) || undefined })} placeholder="navigation" /></InspectorField>
    <InspectorField label={t('web.theme.studio.attribute')}><Input className="h-7 text-xs" value={selector.attribute?.name ?? ''} onChange={(event) => { const name = event.target.value.toLowerCase().replace(/[^a-z0-9_.:-]/g, ''); onChange({ ...selector, attribute: name ? { name, value: selector.attribute?.value } : undefined }); }} placeholder="data-variant" /></InspectorField>
    {selector.attribute && <InspectorField label={t('web.theme.studio.attr_value')}><Input className="h-7 text-xs" value={selector.attribute.value ?? ''} onChange={(event) => onChange({ ...selector, attribute: { ...selector.attribute!, value: event.target.value.replace(/[^a-zA-Z0-9 _.-]/g, '').slice(0, 100) || undefined } })} /></InspectorField>}
    {selector.attribute?.name && !/^(aria|data)-[a-z0-9_.:-]+$/.test(selector.attribute.name) && <p className="text-2xs text-[var(--color-danger)]">{t('web.theme.studio.attributes_must_start_data')}</p>}
  </div>;
}

function DeclarationEditor({ ruleId, declarations, tokens, onChange }: { ruleId: string; declarations: Record<string, ThemeStyleValue>; tokens: ThemeTokenOption[]; onChange: (declarations: Record<string, ThemeStyleValue>) => void }) {
  const { t } = useTranslation();
  const [group, setGroup] = useState<StyleGroup>('typography');
  const available = STYLE_FIELD_REGISTRY.filter((field) => field.themeRule !== false && field.group === group && !(field.cssProperty in declarations));
  const [property, setProperty] = useState('');
  const addProperty = available.find((field) => field.cssProperty === property) ?? available[0];
  const entriesByGroup = STYLE_GROUP_ORDER.map((item) => ({ group: item, entries: Object.entries(declarations).filter(([key]) => styleFieldForProperty(key)?.group === item) })).filter((item) => item.entries.length);
  return <>
    <InspectorSection nested title={t('web.theme.studio.add_declaration')} defaultOpen persistKey={`theme-rule-add-${ruleId}`}>
      <div className="grid grid-cols-2 gap-1 pt-1"><OptionSelect value={group} options={[...STYLE_GROUP_ORDER]} labels={STYLE_GROUP_ORDER.map((item) => t(STYLE_GROUP_LABELS[item]))} onChange={(value) => { setGroup(value as StyleGroup); setProperty(''); }} /><OptionSelect value={addProperty?.cssProperty ?? ''} options={available.map((field) => field.cssProperty)} labels={available.map((field) => t(field.label))} onChange={setProperty} /></div>
      <Button variant="outline" size="xs" className="w-full" disabled={!addProperty} onClick={() => addProperty && onChange({ ...declarations, [addProperty.cssProperty]: { type: 'literal', value: defaultStyleValue(addProperty.control) } })}><Plus className="h-3.5 w-3.5" />{t('web.theme.studio.add_property', { property: addProperty ? t(addProperty.label) : t('web.theme.studio.property') })}</Button>
    </InspectorSection>
    {entriesByGroup.map(({ group: itemGroup, entries }, groupIndex) => <InspectorSection nested key={itemGroup} title={`${t(STYLE_GROUP_LABELS[itemGroup])} · ${entries.length}`} defaultOpen={groupIndex === 0} persistKey={`theme-rule-${ruleId}-${itemGroup}`}>
      <div className="space-y-3 pt-1">{entries.map(([propertyName, declaration]) => {
        const definition = styleFieldForProperty(propertyName);
        if (!definition) return null;
        const allowedTokens = tokensForStyleField(definition, tokens);
        const value = declaration.type === 'token' ? tokenReference(declaration.token) : declaration.value;
        return <div key={propertyName} className="space-y-1 rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] p-2"><div className="flex items-center justify-between"><span className="text-2xs font-medium">{t(definition.label)}</span><button type="button" className="text-[var(--color-fg-muted)] hover:text-[var(--color-danger)]" title={t('web.theme.studio.remove_label', { label: definition.label })} onClick={() => { const next = { ...declarations }; delete next[propertyName]; onChange(next); }}><Trash2 className="h-3 w-3" /></button></div><StyleValueControl definition={definition} value={value} inherited={undefined} device="desktop" source={`${t('web.theme.studio.global_rule')} · ${definition.cssProperty}`} tokens={allowedTokens} onChange={(nextValue) => {
          const reference = allowedTokens.find((token) => token.cssValue === nextValue);
          onChange({ ...declarations, [propertyName]: reference ? { type: 'token', token: reference.path } : { type: 'literal', value: nextValue } });
        }} onReset={() => { const next = { ...declarations }; delete next[propertyName]; onChange(next); }} /></div>;
      })}</div>
    </InspectorSection>)}
  </>;
}

/** The kit's 28px select, taking the plain string options this editor deals in. */
function OptionSelect({ value, options, labels, onChange, label }: { value: string; options: string[]; labels?: string[]; onChange: (value: string) => void; label?: string }) { const { t } = useTranslation(); return <NativeSelect aria-label={label} className="min-w-0" value={value} onChange={(event) => onChange(event.target.value)}>{options.length === 0 && <option value="">{t('web.theme.studio.none_available')}</option>}{options.map((option, index) => <option key={option} value={option}>{labels?.[index] ?? option.replaceAll('_', ' ')}</option>)}</NativeSelect>; }
/** A rule by what it applies to. */
export function ruleLabel(rule: ThemeRule) { return `${selectorLabel(rule.selector)}${rule.selector.state && rule.selector.state !== 'none' ? `:${rule.selector.state}` : ''}`; }
function selectorLabel(selector: ThemeRuleSelector) { return selector.target.type === 'component' ? `.${selector.target.component}` : selector.target.type === 'semantic_tag' ? selector.target.tag : 'all components'; }
function safeIdentifier(value: string) { return value.toLowerCase().replace(/[^a-z0-9_-]/g, ''); }
function defaultStyleValue(control: string) { return control === 'color' ? '#64748b' : control === 'length' ? '1rem' : control === 'border' ? '1px solid #cbd5e1' : control === 'shadow' ? '0px 4px 12px 0px rgba(0,0,0,0.15)' : control === 'opacity' ? '1' : ''; }
