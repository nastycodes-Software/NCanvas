import { useCallback, useEffect, useState } from 'react';
import { useTranslation } from '@/i18n/I18nProvider';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Switch } from '@/components/ui/switch';
import { Field, FieldRow, SwitchField } from '@/components/ui/field';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { SettingsSection } from '@/components/SettingsSection';
import { toast } from '@/components/ui/sonner';
import { useConfirm } from '@/components/useConfirm';
import { analyticsApi, type AnalyticsEnvironment, type AnalyticsSettings, type ConsentPolicy } from '../../../lib/analyticsApi';
import { SectionSkeleton, ReportError, useAnalytics } from '../AnalyticsShared';
import { errorMessage } from '@/i18n/errors';
import { setWebsiteFeature } from '../../../lib/useWebsiteCrumb';

function bytes(value: number): string {
  if (value >= 1_073_741_824) return `${(value / 1_073_741_824).toFixed(1)} GB`;
  if (value >= 1_048_576) return `${(value / 1_048_576).toFixed(1)} MB`;
  if (value >= 1024) return `${Math.round(value / 1024)} KB`;
  return `${value} B`;
}

export default function AnalyticsSettingsSection({ onEnabledChange }: { onEnabledChange?: (enabled: boolean) => void }) {
  const { t } = useTranslation();
  const { websiteId } = useAnalytics();
  const [enabled, setEnabled] = useState(false);
  const [settings, setSettings] = useState<AnalyticsSettings | null>(null);
  const [usage, setUsage] = useState<{ count: number; bytes: number } | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const [dirty, setDirty] = useState(false);
  const { confirm, dialog } = useConfirm();

  const load = useCallback(() => analyticsApi.settings(websiteId).then((data) => { setEnabled(data.enabled); setSettings(data.settings); setUsage(data.replay_usage); setDirty(false); }).catch((e: Error) => setError(e.message)), [websiteId]);
  useEffect(() => { void load(); }, [load]);

  if (error) return <ReportError message={error} onRetry={() => void load()} />;
  if (!settings) return <SectionSkeleton />;

  const patch = <K extends keyof AnalyticsSettings>(section: K, value: Partial<AnalyticsSettings[K]> | AnalyticsSettings[K]) => {
    setSettings((current) => current ? { ...current, [section]: typeof current[section] === 'object' && !Array.isArray(current[section]) ? { ...(current[section] as object), ...(value as object) } : value } as AnalyticsSettings : current);
    setDirty(true);
  };

  const save = async () => {
    setSaving(true);
    try {
      const result = await analyticsApi.updateSettings(websiteId, { enabled, settings });
      setSettings(result.settings);
      setEnabled(result.enabled);
      setWebsiteFeature(websiteId, 'analytics', result.enabled);
      setDirty(false);
      onEnabledChange?.(result.enabled);
      toast.success(t('web.analytics.settings.saved'));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'common.error' }));
    } finally {
      setSaving(false);
    }
  };

  const purge = async () => {
    if (!(await confirm({ title: t('web.analytics.settings.purge_title'), description: t('web.analytics.settings.purge_description'), variant: 'destructive', confirmLabel: t('web.analytics.settings.purge_confirm') }))) return;
    try {
      await analyticsApi.purge(websiteId);
      toast.success(t('web.analytics.settings.purged'));
      void load();
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'common.error' }));
    }
  };

  const policySelect = (capability: 'analytics' | 'behavior' | 'replay', options: ConsentPolicy[]) => (
    <Select value={settings.policy[capability]} onValueChange={(value) => patch('policy', { [capability]: value as ConsentPolicy })}>
      <SelectTrigger><SelectValue /></SelectTrigger>
      <SelectContent>{options.map((option) => <SelectItem key={option} value={option}>{t(`web.analytics.policy.${option}`)}</SelectItem>)}</SelectContent>
    </Select>
  );
  const list = (value: string[]) => value.join('\n');
  const parseList = (raw: string) => raw.split(/[\n,]/).map((s) => s.trim()).filter(Boolean);

  return (
    <div className="space-y-6">
      <div className="sticky top-0 z-10 -mx-1 flex items-center justify-between gap-3 bg-[var(--color-bg)] px-1 py-2">
        <SwitchField label={t('web.analytics.settings.enabled')} hint={t('web.analytics.settings.enabled_hint')} className="py-0">
          <Switch checked={enabled} onCheckedChange={(value) => { setEnabled(value); setDirty(true); }} />
        </SwitchField>
        <Button onClick={() => void save()} disabled={saving || !dirty}>{t('common.save')}</Button>
      </div>

      <SettingsSection title={t('web.analytics.settings.policy_title')} description={t('web.analytics.settings.policy_description')}>
        <div className="grid gap-4 sm:grid-cols-3">
          <Field label={t('web.analytics.settings.policy_analytics')} hint={t('web.analytics.settings.policy_analytics_hint')}>{policySelect('analytics', ['necessary', 'consent', 'off'])}</Field>
          <Field label={t('web.analytics.settings.policy_behavior')} hint={t('web.analytics.settings.policy_behavior_hint')}>{policySelect('behavior', ['consent', 'necessary', 'off'])}</Field>
          <Field label={t('web.analytics.settings.policy_replay')} hint={t('web.analytics.settings.policy_replay_hint')}>{policySelect('replay', ['off', 'consent'])}</Field>
        </div>
        <p className="mt-3 text-xs text-[var(--color-fg-muted)]">{t('web.analytics.settings.consent_hint')}</p>
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          <SwitchField label={t('web.analytics.settings.respect_dnt')} hint={t('web.analytics.settings.respect_dnt_hint')}><Switch checked={settings.respect_dnt} onCheckedChange={(v) => patch('respect_dnt', v)} /></SwitchField>
          <SwitchField label={t('web.analytics.settings.track_forms')}><Switch checked={settings.track_forms} onCheckedChange={(v) => patch('track_forms', v)} /></SwitchField>
          <SwitchField label={t('web.analytics.settings.track_outbound')}><Switch checked={settings.track_outbound} onCheckedChange={(v) => patch('track_outbound', v)} /></SwitchField>
          <SwitchField label={t('web.analytics.settings.track_downloads')}><Switch checked={settings.track_downloads} onCheckedChange={(v) => patch('track_downloads', v)} /></SwitchField>
          <SwitchField label={t('web.analytics.settings.track_404')}><Switch checked={settings.track_404} onCheckedChange={(v) => patch('track_404', v)} /></SwitchField>
        </div>
      </SettingsSection>

      <SettingsSection title={t('web.analytics.settings.environments_title')} description={t('web.analytics.settings.environments_description')}>
        <div className="flex flex-wrap gap-4">
          {(['production', 'staging', 'preview'] as AnalyticsEnvironment[]).map((environment) => (
            <label key={environment} className="flex items-center gap-2 text-sm">
              <input type="checkbox" className="h-3.5 w-3.5 accent-[var(--color-accent)]" checked={settings.environments.includes(environment)} onChange={(event) => patch('environments', event.target.checked ? [...settings.environments, environment] : settings.environments.filter((e) => e !== environment))} />
              {t(`web.analytics.environment.${environment}`)}
            </label>
          ))}
        </div>
        <FieldRow className="mt-4">
          <Field label={t('web.analytics.settings.excluded_paths')} hint={t('web.analytics.settings.excluded_paths_hint')}>
            <Textarea rows={3} defaultValue={list(settings.exclusions.paths)} onBlur={(event) => patch('exclusions', { paths: parseList(event.target.value) })} />
          </Field>
          <Field label={t('web.analytics.settings.excluded_hostnames')} hint={t('web.analytics.settings.excluded_hostnames_hint')}>
            <Textarea rows={3} defaultValue={list(settings.exclusions.hostnames)} onBlur={(event) => patch('exclusions', { hostnames: parseList(event.target.value) })} />
          </Field>
        </FieldRow>
      </SettingsSection>

      <SettingsSection title={t('web.analytics.settings.sampling_title')} description={t('web.analytics.settings.sampling_description')}>
        <FieldRow>
          <Field label={t('web.analytics.settings.behavior_percent')}><Input type="number" min={1} max={100} value={settings.sampling.behavior_percent} onChange={(event) => patch('sampling', { behavior_percent: Number(event.target.value) })} /></Field>
          <Field label={t('web.analytics.settings.replay_percent')}><Input type="number" min={1} max={100} value={settings.sampling.replay_percent} onChange={(event) => patch('sampling', { replay_percent: Number(event.target.value) })} /></Field>
        </FieldRow>
      </SettingsSection>

      <SettingsSection title={t('web.analytics.settings.replay_title')} description={t('web.analytics.settings.replay_description')}>
        <div className="grid gap-4 sm:grid-cols-2">
          <SwitchField label={t('web.analytics.settings.mask_all_inputs')} hint={t('web.analytics.settings.mask_all_inputs_hint')}><Switch checked={settings.replay.mask_all_inputs} onCheckedChange={(v) => patch('replay', { mask_all_inputs: v })} /></SwitchField>
          <SwitchField label={t('web.analytics.settings.mask_text')} hint={t('web.analytics.settings.mask_text_hint')}><Switch checked={settings.replay.mask_text} onCheckedChange={(v) => patch('replay', { mask_text: v })} /></SwitchField>
        </div>
        <FieldRow className="mt-4">
          <Field label={t('web.analytics.settings.block_selectors')} hint={t('web.analytics.settings.block_selectors_hint')}>
            <Textarea rows={3} defaultValue={list(settings.replay.block_selectors)} onBlur={(event) => patch('replay', { block_selectors: parseList(event.target.value) })} />
          </Field>
          <Field label={t('web.analytics.settings.max_minutes')}><Input type="number" min={1} max={120} value={settings.replay.max_minutes} onChange={(event) => patch('replay', { max_minutes: Number(event.target.value) })} /></Field>
        </FieldRow>
        {usage && <p className="mt-3 text-xs text-[var(--color-fg-muted)]">{t('web.analytics.settings.replay_usage', { count: usage.count, size: bytes(usage.bytes) })}</p>}
      </SettingsSection>

      <SettingsSection title={t('web.analytics.settings.retention_title')} description={t('web.analytics.settings.retention_description')}>
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          <Field label={t('web.analytics.settings.events_days')}><Input type="number" min={1} max={3650} value={settings.retention.events_days} onChange={(event) => patch('retention', { events_days: Number(event.target.value) })} /></Field>
          <Field label={t('web.analytics.settings.sessions_days')}><Input type="number" min={1} max={3650} value={settings.retention.sessions_days} onChange={(event) => patch('retention', { sessions_days: Number(event.target.value) })} /></Field>
          <Field label={t('web.analytics.settings.daily_days')}><Input type="number" min={30} max={3650} value={settings.retention.daily_days} onChange={(event) => patch('retention', { daily_days: Number(event.target.value) })} /></Field>
          <Field label={t('web.analytics.settings.replays_days')}><Input type="number" min={1} max={365} value={settings.retention.replays_days} onChange={(event) => patch('retention', { replays_days: Number(event.target.value) })} /></Field>
        </div>
        <p className="mt-3 text-xs text-[var(--color-fg-muted)]">{t('web.analytics.settings.retention_hint')}</p>
      </SettingsSection>

      <SettingsSection title={t('web.analytics.settings.danger_title')} description={t('web.analytics.settings.danger_description')}>
        <Button variant="destructive" size="sm" onClick={() => void purge()}>{t('web.analytics.settings.purge')}</Button>
      </SettingsSection>
      {dialog}
    </div>
  );
}
