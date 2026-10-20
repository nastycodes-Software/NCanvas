/**
 * The editors for a goal and a funnel: what counts as reached, and the
 * steps a session has to walk in order.
 */
import { useEffect, useState } from 'react';
import { Plus, Trash2 } from 'lucide-react';
import { useTranslation } from '@/i18n/I18nProvider';
import { Button } from '@/components/ui/button';
import { Dialog, DialogBody, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Field, FieldRow, SwitchField } from '@/components/ui/field';
import { Switch } from '@/components/ui/switch';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { toast } from '@/components/ui/sonner';
import { analyticsApi, type Funnel, type FunnelStep, type Goal, type GoalMatch } from '../../lib/analyticsApi';
import { moneyInput, parseMoney } from '../../lib/money';
import { errorMessage } from '@/i18n/errors';

const GOAL_TYPES: Goal['type'][] = ['pageview', 'event', 'form_submit', 'purchase'];

function MatchFields({ type, match, onChange }: { type: Goal['type']; match: GoalMatch; onChange: (match: GoalMatch) => void }) {
  const { t } = useTranslation();
  if (type === 'pageview') {
    return (
      <Field label={t('web.analytics.goals.match_path')} hint={t('web.analytics.goals.match_path_hint')}>
        <Input value={String(match.path ?? '')} onChange={(event) => onChange({ ...match, path: event.target.value })} placeholder="/thank-you" />
      </Field>
    );
  }
  if (type === 'event') {
    return (
      <Field label={t('web.analytics.goals.match_event')} hint={t('web.analytics.goals.match_event_hint')}>
        <Input value={String(match.name ?? '')} onChange={(event) => onChange({ ...match, name: event.target.value })} placeholder="newsletter_signup" />
      </Field>
    );
  }
  if (type === 'form_submit') {
    return (
      <Field label={t('web.analytics.goals.match_form')} hint={t('web.analytics.goals.match_form_hint')}>
        {/* i18n-ignore: the placeholder is an id pattern */}
        <Input value={String(match.form_id ?? '')} onChange={(event) => onChange({ ...match, form_id: event.target.value })} placeholder="form_…" />
      </Field>
    );
  }
  return <p className="text-xs text-[var(--color-fg-muted)]">{t('web.analytics.goals.purchase_hint')}</p>;
}

export function GoalDialog({ websiteId, open, goal, onOpenChange, onSaved }: { websiteId: string; open: boolean; goal: Goal | null; onOpenChange: (open: boolean) => void; onSaved: (goal: Goal) => void }) {
  const { t } = useTranslation();
  const [name, setName] = useState('');
  const [type, setType] = useState<Goal['type']>('pageview');
  const [match, setMatch] = useState<GoalMatch>({});
  const [value, setValue] = useState('');
  const [active, setActive] = useState(true);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    if (!open) return;
    setName(goal?.name ?? '');
    setType(goal?.type ?? 'pageview');
    setMatch(goal?.match ?? {});
    setValue(moneyInput(goal?.value ?? null));
    setActive(goal?.active ?? true);
  }, [open, goal]);

  const save = async () => {
    if (!name.trim()) { toast.error(t('web.analytics.goals.name_required')); return; }
    setSaving(true);
    try {
      const result = await analyticsApi.saveGoal(websiteId, goal?.id ?? null, { name: name.trim(), type, match, value: parseMoney(value), active });
      toast.success(goal ? t('web.analytics.goals.updated') : t('web.analytics.goals.created'));
      onSaved(result.goal);
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'common.error' }));
    } finally {
      setSaving(false);
    }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader><DialogTitle>{goal ? t('web.analytics.goals.edit') : t('web.analytics.goals.new')}</DialogTitle></DialogHeader>
        <DialogBody className="space-y-4">
          <Field label={t('common.name')} required><Input value={name} onChange={(event) => setName(event.target.value)} autoFocus /></Field>
          <FieldRow>
            <Field label={t('web.analytics.goals.type')}>
              <Select value={type} onValueChange={(v) => { setType(v as Goal['type']); setMatch({}); }}>
                <SelectTrigger><SelectValue /></SelectTrigger>
                <SelectContent>{GOAL_TYPES.map((option) => <SelectItem key={option} value={option}>{t(`web.analytics.goal_type.${option}`)}</SelectItem>)}</SelectContent>
              </Select>
            </Field>
            <Field label={t('web.analytics.goals.value')} hint={t('web.analytics.goals.value_hint')}>
              <Input inputMode="decimal" value={value} onChange={(event) => setValue(event.target.value)} placeholder="0.00" />
            </Field>
          </FieldRow>
          <MatchFields type={type} match={match} onChange={setMatch} />
          <SwitchField label={t('common.active')}><Switch checked={active} onCheckedChange={setActive} /></SwitchField>
        </DialogBody>
        <DialogFooter>
          <Button variant="outline" onClick={() => onOpenChange(false)}>{t('common.cancel')}</Button>
          <Button onClick={() => void save()} disabled={saving}>{t('common.save')}</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

export function FunnelDialog({ websiteId, open, funnel, onOpenChange, onSaved }: { websiteId: string; open: boolean; funnel: Funnel | null; onOpenChange: (open: boolean) => void; onSaved: (funnel: Funnel) => void }) {
  const { t } = useTranslation();
  const [name, setName] = useState('');
  const [steps, setSteps] = useState<FunnelStep[]>([]);
  const [windowHours, setWindowHours] = useState(24);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    if (!open) return;
    setName(funnel?.name ?? '');
    setSteps(funnel?.steps?.length ? funnel.steps : [{ name: '', type: 'pageview', match: { path: '/' } }, { name: '', type: 'pageview', match: { path: '' } }]);
    setWindowHours(funnel?.window_hours ?? 24);
  }, [open, funnel]);

  const update = (index: number, patch: Partial<FunnelStep>) => setSteps((current) => current.map((step, i) => (i === index ? { ...step, ...patch } : step)));

  const save = async () => {
    if (!name.trim()) { toast.error(t('web.analytics.funnels.name_required')); return; }
    if (steps.length < 2) { toast.error(t('web.analytics.funnels.steps_required')); return; }
    setSaving(true);
    try {
      const result = await analyticsApi.saveFunnel(websiteId, funnel?.id ?? null, { name: name.trim(), steps, window_hours: windowHours });
      toast.success(funnel ? t('web.analytics.funnels.updated') : t('web.analytics.funnels.created'));
      onSaved(result.funnel);
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'common.error' }));
    } finally {
      setSaving(false);
    }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-2xl">
        <DialogHeader><DialogTitle>{funnel ? t('web.analytics.funnels.edit') : t('web.analytics.funnels.new')}</DialogTitle></DialogHeader>
        <DialogBody className="space-y-4">
          <FieldRow>
            <Field label={t('common.name')} required><Input value={name} onChange={(event) => setName(event.target.value)} autoFocus /></Field>
            <Field label={t('web.analytics.funnels.window')} hint={t('web.analytics.funnels.window_hint')}>
              <Input type="number" min={1} max={720} value={windowHours} onChange={(event) => setWindowHours(Math.max(1, Number(event.target.value) || 1))} />
            </Field>
          </FieldRow>
          <div className="space-y-3">
            {steps.map((step, index) => (
              <div key={index} className="rounded-md border border-[var(--color-border)] p-3">
                <div className="mb-3 flex items-center justify-between">
                  <span className="mono-label text-[var(--color-fg-subtle)]">{t('web.analytics.funnels.step', { number: index + 1 })}</span>
                  <Button variant="ghost" size="icon-xs" onClick={() => setSteps((current) => current.filter((_, i) => i !== index))} disabled={steps.length <= 2} aria-label={t('common.remove')}><Trash2 /></Button>
                </div>
                <FieldRow>
                  <Field label={t('web.analytics.funnels.step_name')}><Input value={step.name} onChange={(event) => update(index, { name: event.target.value })} /></Field>
                  <Field label={t('web.analytics.goals.type')}>
                    <Select value={step.type} onValueChange={(v) => update(index, { type: v as Goal['type'], match: {} })}>
                      <SelectTrigger><SelectValue /></SelectTrigger>
                      <SelectContent>{GOAL_TYPES.map((option) => <SelectItem key={option} value={option}>{t(`web.analytics.goal_type.${option}`)}</SelectItem>)}</SelectContent>
                    </Select>
                  </Field>
                </FieldRow>
                <div className="mt-3"><MatchFields type={step.type} match={step.match} onChange={(match) => update(index, { match })} /></div>
              </div>
            ))}
            <Button variant="outline" size="sm" onClick={() => setSteps((current) => [...current, { name: '', type: 'pageview', match: { path: '' } }])} disabled={steps.length >= 10}><Plus />{t('web.analytics.funnels.add_step')}</Button>
          </div>
        </DialogBody>
        <DialogFooter>
          <Button variant="outline" onClick={() => onOpenChange(false)}>{t('common.cancel')}</Button>
          <Button onClick={() => void save()} disabled={saving}>{t('common.save')}</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
