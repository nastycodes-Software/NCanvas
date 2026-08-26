import { Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/I18nProvider';

/** Light or dark. The WordPress screen around this document keeps the choice (`resources/admin.js`). */
export function ThemeToggle() {
  const { t } = useTranslation();
  return (
    <Button variant="ghost" size="icon-sm" className="shrink-0" aria-label={t('ncanvas.theme_toggle')} title={t('ncanvas.theme_toggle')} onClick={() => (window.parent as Window).ncanvasFrame?.toggleTheme()}>
      <Moon className="dark:hidden" />
      <Sun className="hidden dark:block" />
    </Button>
  );
}
