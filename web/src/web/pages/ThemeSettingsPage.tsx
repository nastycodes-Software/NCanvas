import { useCallback, useEffect, useRef, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input, inputClassName } from '@/components/ui/input';
import { StatusBadge } from '@/components/StatusBadge';
import { SectionHeading } from '@/components/PageHeader';
import { EmptyState, ListSkeleton, ResourceError } from '@/components/layout/ResourceLayout';
import { SettingsSection } from '@/components/SettingsSection';
import { WebsiteSettingsFrame } from '../components/layout/WebsiteSettingsFrame';
import { toast } from '@/components/ui/sonner';
import { Check, Palette, Save } from 'lucide-react';
import { cn } from '@/lib/utils';
import { webApi, type WebTheme, type WebWebsiteTheme } from '../lib/webApi';
import { flattenThemeTokens, themeDefinitionFromStorage, tokenReference, type ThemeCssValue, type ThemeTokenType } from '../lib/theme';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

type TokenOverrides = Record<string, { type: ThemeTokenType; value: ThemeCssValue }>;

export default function ThemeSettingsPage() {
  const { t } = useTranslation();
  const { id: websiteId = '' } = useParams<{ id: string }>();
  const [themes, setThemes] = useState<WebTheme[]>([]);
  const [assignment, setAssignment] = useState<WebWebsiteTheme | null>(null);
  const [overrides, setOverrideState] = useState<TokenOverrides>({});
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [applying, setApplying] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const revision = useRef(0);
  const actionInFlight = useRef(false);
  const setOverrides = useCallback<React.Dispatch<React.SetStateAction<TokenOverrides>>>((value) => {
    revision.current += 1;
    setOverrideState(value);
  }, []);

  const load = useCallback(async () => {
    setLoading(true);
    setLoadError(null);
    try {
      const [themeResult, assignmentResult] = await Promise.all([webApi.listEnabledThemes(), webApi.getWebsiteTheme(websiteId)]);
      setThemes(themeResult.themes ?? []); setAssignment(assignmentResult.website_theme);
      const stored = assignmentResult.website_theme?.overrides?.tokens;
      setOverrides(isRecord(stored) ? stored as TokenOverrides : {});
    } catch (error) { setLoadError(errorMessage(error, t, { fallback: 'web.theme.failed_load_themes' })); }
    finally { setLoading(false); }
  }, [websiteId, setOverrides]);
  useEffect(() => { void load(); }, [load]);

  const active = themes.find((theme) => theme.id === assignment?.theme_id);
  const activeModel = active ? themeDefinitionFromStorage(active) : null;
  const tokens = activeModel ? flattenThemeTokens(activeModel.tokens, { tokens: overrides }, activeModel.token_types) : [];
  const apply = async (themeId: string) => {
    if (actionInFlight.current) return;
    actionInFlight.current = true;
    setApplying(themeId);
    try { const result = await webApi.applyTheme(websiteId, themeId); setAssignment(result.website_theme); setOverrides({}); toast.success(t('web.theme.website_theme_updated')); }
    catch (error) { toast.error(errorMessage(error, t, { fallback: 'web.theme.failed_apply_theme' })); }
    finally { actionInFlight.current = false; setApplying(null); }
  };
  const saveOverrides = async () => {
    if (actionInFlight.current) return;
    actionInFlight.current = true;
    const savedRevision = revision.current;
    setSaving(true);
    try { const result = await webApi.updateWebsiteTheme(websiteId, { overrides: { ...(assignment?.overrides ?? {}), tokens: overrides } }); setAssignment(result.website_theme); if (revision.current === savedRevision) toast.success(t('web.theme.website_overrides_saved')); else toast.info(t('web.theme.earlier_changes_saved_newer')); }
    catch (error) { toast.error(errorMessage(error, t, { fallback: 'web.theme.failed_save_overrides' })); }
    finally { actionInFlight.current = false; setSaving(false); }
  };

  return (
    <WebsiteSettingsFrame
      websiteId={websiteId ?? ''}
      section="theme"
      title={t('common.theme')}
      description={t('web.theme.choose_published_foundation_website')}
      actions={active ? (
        <Button loading={saving} onClick={() => void saveOverrides()}>
          {!saving && <Save />}
          {saving ? t('common.saving') : t('web.theme.save_overrides')}
        </Button>
      ) : undefined}
    >

      {loading ? (
        <ListSkeleton bare rows={3} />
      ) : loadError ? (
        <ResourceError icon={Palette} title={t('web.theme.themes_not_loaded')} message={loadError} onRetry={() => void load()} />
      ) : themes.length === 0 ? (
        <EmptyState
          icon={Palette}
          title={t('web.theme.no_enabled_themes')}
          description={t('web.theme.theme_enabled_theme_library')}
          action={<Button asChild variant="outline" size="sm"><Link to="/web/themes">{t('web.theme.open_themes')}</Link></Button>}
        />
      ) : (
        <>
          <div className="space-y-3">
            <SectionHeading title={t('web.theme.foundation')} description={t('web.theme.every_enabled_theme_workspace')} />
            <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
              {themes.map((theme) => {
                const selected = assignment?.theme_id === theme.id;
                return (
                  <article
                    key={theme.id}
                    aria-current={selected ? 'true' : undefined}
                    className={cn(
                      'flex flex-col gap-2 rounded-lg border bg-[var(--color-bg)] p-3 shadow-xs',
                      selected ? 'border-[var(--color-accent)]' : 'border-[var(--color-border)]',
                    )}
                  >
                    <div className="flex items-start gap-2.5">
                      <span className={cn(
                        'flex h-8 w-8 shrink-0 items-center justify-center rounded-md border',
                        selected
                          ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-accent-foreground)]'
                          : 'border-[var(--color-border)] bg-[var(--color-bg-subtle)] text-[var(--color-fg-muted)]',
                      )}>
                        <Palette className="h-4 w-4" />
                      </span>
                      <div className="min-w-0 flex-1">
                        <div className="flex items-center gap-1.5 text-sm font-medium text-[var(--color-fg)]">
                          <span className="truncate">{theme.name}</span>
                          {selected && <StatusBadge status="active" />}
                        </div>
                        <code className="block truncate font-mono text-2xs text-[var(--color-fg-muted)]">{theme.identifier}</code>
                      </div>
                    </div>
                    {theme.description && (
                      <p className="line-clamp-2 text-xs text-[var(--color-fg-muted)]">{theme.description}</p>
                    )}
                    <div className="mt-auto flex items-center gap-1 pt-1">
                      {!selected && (
                        <Button variant="outline" size="xs" loading={applying === theme.id} onClick={() => void apply(theme.id)}>
                          {applying !== theme.id && <Check />}
                          {t('web.theme.use_theme')}
                        </Button>
                      )}
                      <Button asChild variant="ghost" size="xs">
                        <Link to={`/web/themes/${theme.id}/studio`}>{t('web.theme.open_studio')}</Link>
                      </Button>
                    </div>
                  </article>
                );
              })}
            </div>
          </div>

          {active && (
            <SettingsSection
              title={t('web.theme.token_overrides')}
              description={t('web.theme.empty_values_inherit_name', { name: active.name })}
            >
              <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                {tokens.map((token) => (
                  <label key={token.path} className="rounded-md border border-[var(--color-border-subtle)] p-2">
                    <span className="mb-1.5 flex items-center justify-between gap-2 font-mono text-2xs text-[var(--color-fg-muted)]">
                      <span className="truncate">{token.path}</span>
                      <Badge variant={token.provenance === 'website override' ? 'accent' : 'neutral'}>{token.provenance}</Badge>
                    </span>
                    <div className="flex gap-1">
                      {token.category === 'colors' && (
                        <input
                          type="color"
                          aria-label={`${token.path} colour`}
                          className={cn(inputClassName, 'h-8 w-10 shrink-0 cursor-pointer p-1')}
                          value={/^#[0-9a-f]{6}$/i.test(String(token.value)) ? String(token.value) : '#000000'}
                          onChange={(event) => setTokenOverride(setOverrides, token.path, token.type, event.target.value)}
                        />
                      )}
                      <Input
                        className="h-8 font-mono text-xs"
                        value={overrideValue(overrides[token.path]?.value)}
                        placeholder={String(token.value)}
                        onChange={(event) => setTokenOverride(setOverrides, token.path, token.type, event.target.value)}
                      />
                    </div>
                  </label>
                ))}
              </div>
            </SettingsSection>
          )}
        </>
      )}
    </WebsiteSettingsFrame>
  );
}

function setTokenOverride(setter: React.Dispatch<React.SetStateAction<TokenOverrides>>, key: string, type: ThemeTokenType, value: string) {
  setter((current) => { if (value.startsWith('var(')) return current; const next = { ...current }; if (value === '') delete next[key]; else next[key] = { type, value }; return next; });
}
function overrideValue(value: ThemeCssValue | undefined): string { return isRecord(value) && typeof value.token === 'string' ? tokenReference(value.token) : String(value ?? ''); }
function isRecord(value: unknown): value is Record<string, unknown> { return !!value && typeof value === 'object' && !Array.isArray(value); }
