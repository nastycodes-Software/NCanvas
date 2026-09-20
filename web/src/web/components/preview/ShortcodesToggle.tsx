import { Brackets } from 'lucide-react';
import { ShellTooltip } from '../shell/EditorShell';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/I18nProvider';
import { toggleShortcodes, useShortcodes } from '../../lib/shortcodes';

/** Run the shortcodes of a preview, or show their names. */
export function ShortcodesToggle() {
  const { t } = useTranslation();
  const on = useShortcodes();
  return (
    <ShellTooltip label={t(on ? 'ncanvas.shortcodes.hide' : 'ncanvas.shortcodes.show')} description={t('ncanvas.shortcodes.hint')}>
      <Button variant="ghost" size="icon-sm" className="!rounded-[var(--radius-md)]" aria-pressed={on} data-active={on ? 'true' : undefined} aria-label={t('ncanvas.shortcodes.show')} onClick={toggleShortcodes}>
        <Brackets className="h-4 w-4" />
      </Button>
    </ShellTooltip>
  );
}
