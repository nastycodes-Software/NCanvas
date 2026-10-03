import { Check, Fingerprint, Gauge, Globe, Hourglass, KeyRound, Repeat, ScanSearch, ShieldCheck, Sparkles } from 'lucide-react';

import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';

import type { FormCatalog, FormSecurityModel, ProtectionLevel } from '../../lib/forms/types';
import { useTranslation, type TranslateFn } from '@/i18n/I18nProvider';

const LEVELS: Array<{ level: ProtectionLevel; title: string; blurb: string }> = [
  { level: 'recommended', title: 'web.forms.studio.recommended', blurb: 'web.forms.studio.level_recommended_blurb' },
  { level: 'strict', title: 'web.forms.studio.strict', blurb: 'web.forms.studio.level_strict_blurb' },
  { level: 'custom', title: 'web.forms.studio.custom', blurb: 'web.forms.studio.level_custom_blurb' },
];

/** One line per layer, in the order a submission meets them. */
function layers(security: FormSecurityModel, t: TranslateFn) {
  return [
    { icon: ShieldCheck, label: t('web.forms.studio.hidden_trap_field'), on: security.honeypot, detail: t('web.forms.studio.layer_honeypot') },
    { icon: KeyRound, label: t('web.forms.studio.signed_submission_ticket'), on: security.challenge, detail: t('web.forms.studio.layer_ticket') },
    { icon: Repeat, label: t('web.forms.studio.replay_protection'), on: security.replay_protection, detail: t('web.forms.studio.layer_replay') },
    { icon: Hourglass, label: t('web.forms.studio.minimum_time_fill'), on: security.min_submit_seconds > 0, detail: t('web.forms.studio.layer_min_time', { seconds: security.min_submit_seconds, hours: Math.round(security.max_form_age_seconds / 3600) }) },
    { icon: Gauge, label: t('web.forms.studio.rate_limiting'), on: security.rate_limit.max > 0, detail: security.rate_limit.global_max > 0 ? t('web.forms.studio.layer_rate_limit_with_global', { max: security.rate_limit.max, minutes: Math.round(security.rate_limit.window_seconds / 60), globalMax: security.rate_limit.global_max }) : t('web.forms.studio.layer_rate_limit', { max: security.rate_limit.max, minutes: Math.round(security.rate_limit.window_seconds / 60) }) },
    { icon: Fingerprint, label: t('web.forms.studio.duplicate_detection'), on: security.duplicate_window_seconds > 0, detail: t('web.forms.studio.layer_duplicate', { seconds: security.duplicate_window_seconds }) },
    { icon: ScanSearch, label: t('web.forms.studio.content_checks'), on: security.content_heuristics.enabled, detail: t('web.forms.studio.layer_content_checks') },
    {
      icon: Sparkles,
      label: t('web.forms.studio.proof_work'),
      on: security.proof_of_work !== 'off',
      // Said per level, because "milliseconds" is true of `low` and generous
      // about `medium` on an old phone. The cost is paid once by a visitor and
      // on every request by a flood — that is the part worth stating.
      detail: {
        off: t('web.forms.studio.layer_pow_off'),
        low: t('web.forms.studio.layer_pow_low'),
        medium: t('web.forms.studio.layer_pow_medium'),
      }[security.proof_of_work] ?? t('web.forms.studio.layer_pow_off'),
    },
    { icon: Globe, label: t('web.forms.studio.origin_check'), on: security.origin_check, detail: security.require_origin ? t('web.forms.studio.layer_origin_required') : t('web.forms.studio.layer_origin_signal') },
  ];
}

function Row({ label, children, hint }: { label: string; children: React.ReactNode; hint?: string }) {
  return (
    <div className="space-y-0.5">
      <div className="flex items-center gap-2">
        <span className="min-w-0 flex-1 text-xs text-[var(--color-fg-muted)]">{label}</span>
        <div className="shrink-0">{children}</div>
      </div>
      {hint && <p className="text-xs text-[var(--color-fg-subtle)]">{hint}</p>}
    </div>
  );
}

/**
 * Spam protection, chosen as a level rather than as eight switches.
 *
 * The person configuring a contact form is configuring a contact form, not
 * building a threat model, and asking them to understand "replay protection"
 * before their form works is a way of getting it turned off. So there are three
 * choices, two of them compute everything, and what each one implies is shown
 * as the numbers it resolves to rather than described in prose. The numbers
 * themselves are in the inspector (`SpamLayersPanel`).
 *
 * Nothing here can require a CAPTCHA, because there is no CAPTCHA: every layer
 * is answered by the browser or by the server, never by the person. A form
 * stays usable with a keyboard, with a screen reader, and with no puzzle.
 */
export function SpamProtectionPanel({
  security,
  catalog,
  onChange,
}: {
  security: FormSecurityModel;
  catalog: FormCatalog;
  onChange: (next: FormSecurityModel) => void;
}) {
  const { t } = useTranslation();

  const setLevel = (level: ProtectionLevel) => {
    if (level === 'custom') {
      // Carry the resolved numbers across, so switching to custom starts from
      // what was actually in force rather than from a set of defaults nobody
      // chose. Nothing changes until something is edited.
      onChange({ ...security, level: 'custom' });
      return;
    }
    const preset = catalog.spam.presets[level];
    onChange({
      ...security,
      ...preset,
      level,
      // Where the form may be posted from belongs to the site, not to how
      // strict the form is.
      allowed_origins: security.allowed_origins,
      max_payload_bytes: security.max_payload_bytes,
    });
  };

  return (
    <div className="@container space-y-5">
      <p className="text-xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.forms.studio.every_layer_runs_deployed')}</p>

      <div className="grid gap-2 @lg:grid-cols-3" role="group" aria-label={t('web.forms.studio.spam_protection')}>
        {LEVELS.map((option) => {
          const active = security.level === option.level;
          return (
            <button
              key={option.level}
              type="button"
              onClick={() => setLevel(option.level)}
              aria-pressed={active}
              className={`rounded-[var(--radius-md)] p-3 text-left transition-shadow focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] ${
                active
                  ? 'shadow-[0_0_0_2px_var(--color-accent)]'
                  : 'shadow-[0_0_0_1px_var(--color-border)] hover:shadow-[0_0_0_1px_var(--color-fg)]'
              }`}
            >
              <span className="flex items-center gap-1.5">
                <span className="text-[13px] font-medium text-[var(--color-fg)]">{t(option.title)}</span>
                {active && <Check className="h-3 w-3 text-[var(--color-fg)]" />}
              </span>
              <span className="mt-1 block text-xs leading-relaxed text-[var(--color-fg-muted)]">{t(option.blurb)}</span>
            </button>
          );
        })}
      </div>

      <div>
        <h3 className="font-sans text-xs font-medium tracking-normal text-[var(--color-fg-muted)]">{t('web.forms.studio.force')}</h3>
        <ul className="mt-1 divide-y divide-[var(--color-border)]">
          {layers(security, t).map((layer) => (
            <li key={layer.label} className="flex items-start gap-2 py-2.5">
              <layer.icon className={`mt-0.5 h-3.5 w-3.5 shrink-0 ${layer.on ? 'text-[var(--color-fg)]' : 'text-[var(--color-fg-subtle)]'}`} />
              <span className="min-w-0 flex-1">
                <span className={`block text-[13px] ${layer.on ? 'text-[var(--color-fg)]' : 'text-[var(--color-fg-subtle)] line-through'}`}>
                  {layer.label}
                </span>
                <span className="block text-xs leading-relaxed text-[var(--color-fg-muted)]">{layer.detail}</span>
              </span>
              {layer.on && <Check className="mt-0.5 h-3 w-3 shrink-0 text-[var(--color-success)]" />}
            </li>
          ))}
        </ul>
      </div>

    </div>
  );
}

/**
 * Every layer with the value in force, in the inspector. Changing one makes
 * the level "custom": from then on the numbers are the author's own.
 */
export function SpamLayersPanel({ security, catalog, onChange }: {
  security: FormSecurityModel;
  catalog: FormCatalog;
  onChange: (next: FormSecurityModel) => void;
}) {
  const { t } = useTranslation();
  const patch = (changes: Partial<FormSecurityModel>) => onChange({ ...security, ...changes, level: 'custom' });

  return (
    <div className="space-y-4 p-4">
      <Row label={t('web.forms.studio.hidden_trap_field')}>
        <Switch checked={security.honeypot} onCheckedChange={(honeypot) => patch({ honeypot })} />
      </Row>
      <Row label={t('web.forms.studio.signed_submission_ticket')} hint={t('web.forms.studio.turning_off_lets_script')}>
        <Switch checked={security.challenge} onCheckedChange={(challenge) => patch({ challenge })} />
      </Row>
      <Row label={t('web.forms.studio.replay_protection')}>
        <Switch
          checked={security.replay_protection}
          disabled={!security.challenge}
          onCheckedChange={(replay_protection) => patch({ replay_protection })}
        />
      </Row>
      <Row label={t('web.forms.studio.proof_work')} hint={t('web.forms.studio.hash_puzzle_browser_solves')}>
        <Select value={security.proof_of_work} onValueChange={(value) => patch({ proof_of_work: value as FormSecurityModel['proof_of_work'] })}>
          <SelectTrigger className="h-7 w-24 text-xs"><SelectValue /></SelectTrigger>
          <SelectContent>
            {catalog.spam.proof_of_work.map((level) => (
              <SelectItem key={level} value={level} className="text-xs">{t(`ncanvas.pow_${level}`)}</SelectItem>
            ))}
          </SelectContent>
        </Select>
      </Row>
      <Row label={t('web.forms.studio.minimum_seconds_before_submitting')}>
        <Input
          type="number" min={0} max={120}
          value={security.min_submit_seconds}
          className="h-7 w-20 text-xs"
          onChange={(event) => patch({ min_submit_seconds: Number(event.target.value) })}
        />
      </Row>
      <Row label={t('web.forms.studio.form_expires_after_seconds')} hint={t('web.forms.studio.older_form_fetch_new')}>
        <Input
          type="number" min={300} max={21600} step={300}
          value={security.max_form_age_seconds}
          className="h-7 w-24 text-xs"
          onChange={(event) => patch({ max_form_age_seconds: Number(event.target.value) })}
        />
      </Row>
      <Row label={t('web.forms.studio.submissions_per_visitor_window')}>
        <span className="flex items-center gap-1">
          <Input
            type="number" min={1} max={500}
            value={security.rate_limit.max}
            className="h-7 w-16 text-xs"
            onChange={(event) => patch({ rate_limit: { ...security.rate_limit, max: Number(event.target.value) } })}
          />
          <Input
            type="number" min={10} max={86400}
            value={security.rate_limit.window_seconds}
            className="h-7 w-20 text-xs"
            onChange={(event) => patch({ rate_limit: { ...security.rate_limit, window_seconds: Number(event.target.value) } })}
          />
        </span>
      </Row>
      <Row label={t('web.forms.studio.form_wide_limit_per')} hint={t('web.forms.studio.n0_none_catches_flood')}>
        <Input
          type="number" min={0} max={100000}
          value={security.rate_limit.global_max}
          className="h-7 w-20 text-xs"
          onChange={(event) => patch({ rate_limit: { ...security.rate_limit, global_max: Number(event.target.value) } })}
        />
      </Row>
      <Row label={t('web.forms.studio.duplicate_window_seconds')}>
        <Input
          type="number" min={0} max={86400}
          value={security.duplicate_window_seconds}
          className="h-7 w-20 text-xs"
          onChange={(event) => patch({ duplicate_window_seconds: Number(event.target.value) })}
        />
      </Row>
      <Row label={t('web.forms.studio.content_checks')} hint={t('web.forms.studio.links_markup_repetition_scored')}>
        <Switch
          checked={security.content_heuristics.enabled}
          onCheckedChange={(enabled) => patch({ content_heuristics: { ...security.content_heuristics, enabled } })}
        />
      </Row>
      {security.content_heuristics.enabled && (
        <Row label={t('web.forms.studio.links_allowed_before_counts')}>
          <Input
            type="number" min={0} max={200}
            value={security.content_heuristics.max_urls}
            className="h-7 w-20 text-xs"
            onChange={(event) => patch({ content_heuristics: { ...security.content_heuristics, max_urls: Number(event.target.value) } })}
          />
        </Row>
      )}
      <Row label={t('web.forms.studio.require_origin_referer')} hint={t('web.forms.studio.privacy_tools_strip_both')}>
        <Switch checked={security.require_origin} onCheckedChange={(require_origin) => patch({ require_origin })} />
      </Row>
      <Row label={t('web.forms.studio.answer_bots_fake_success')} hint={t('web.forms.studio.robot_told_caught_learns')}>
        <Switch checked={security.silent_reject} onCheckedChange={(silent_reject) => patch({ silent_reject })} />
      </Row>
    </div>
  );
}
