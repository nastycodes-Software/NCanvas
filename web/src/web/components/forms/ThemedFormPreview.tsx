import { withFrameFonts } from '@/lib/host';
import { useEffect, useMemo, useState } from 'react';
import { Loader2 } from 'lucide-react';

import { StudioFrame } from '../layout/StudioCanvas';
import { webApi } from '../../lib/webApi';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

/**
 * The published rendering, under a theme.
 *
 * This is the server's own output — the same HTML a visitor receives — shown in a
 * sandboxed frame so a theme's real effect on managed forms is visible before
 * anything is published. The theme here is for preview only; a live form always
 * inherits the theme of the page it appears on.
 */
export function ThemedFormPreview({
  formId,
  themeId,
  revision,
  width,
}: {
  formId: string;
  themeId: string | null;
  revision: number;
  width: number;
}) {
  const { t } = useTranslation();
  const [document, setDocument] = useState<{ html: string; css: string } | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let cancelled = false;
    setLoading(true);
    setError(null);
    webApi
      .getFormPreview(formId, themeId)
      .then((result) => { if (!cancelled) setDocument({ html: result.html, css: result.css }); })
      .catch((cause) => { if (!cancelled) setError(errorMessage(cause, t, { fallback: 'web.forms.studio.preview_not_rendered' })); })
      .finally(() => { if (!cancelled) setLoading(false); });
    return () => { cancelled = true; };
  }, [formId, revision, themeId]);

  const srcDoc = useMemo(() => {
    if (!document) return '';
    return `<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">`
      + `<style>*,*::before,*::after{box-sizing:border-box}body{margin:0;padding:32px;`
      + `font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;`
      + `color:var(--nc-colors-text-primary,#1f2937);background:var(--nc-colors-background,#ffffff)}</style>`
      + `<style>${withFrameFonts(document.css)}</style></head><body>${document.html}</body></html>`;
  }, [document]);

  if (loading) {
    return (
      <div className="flex h-40 items-center justify-center">
        <Loader2 className="h-5 w-5 animate-spin text-[var(--color-fg-muted)]" />
      </div>
    );
  }

  if (error) {
    return (
      <div className="rounded-[var(--radius-md)] border border-[var(--color-danger)]/40 bg-[var(--color-danger)]/5 p-4 text-xs text-[var(--color-danger)]">
        {error}
      </div>
    );
  }

  return (
    // The device width is a maximum, not a fixed size, so a narrow canvas keeps
    // the preview inside it instead of overflowing.
    <StudioFrame width={width}>
      <iframe
        title={t('web.forms.studio.themed_form_preview')}
        // The frame runs no scripts: this shows the published markup and styling,
        // while the interactive canvas is where behaviour is exercised.
        sandbox=""
        srcDoc={srcDoc}
        className="block min-h-120 w-full border-0 bg-white"
      />
    </StudioFrame>
  );
}
