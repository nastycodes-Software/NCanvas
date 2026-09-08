import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/i18n/I18nProvider';
import { pickImage } from '@/lib/host';
import { Image as ImageIcon, X } from 'lucide-react';

/** Opens the WordPress media library from the Builder's narrow inspector. */
export function AssetPickerButton({ onSelect }: { onSelect: (url: string) => void }) {
  const { t } = useTranslation();

  return (
      <Button
        type="button"
        variant="outline"
        size="icon"
        className="h-7 w-7 shrink-0"
        onClick={() => void pickImage(t('web.assets.choose_asset')).then((url) => { if (url) onSelect(url); })}
        title={t('web.assets.browse_assets')}
        aria-label={t('web.assets.browse_assets')}
      >
        <ImageIcon className="h-3.5 w-3.5" />
      </Button>
  );
}

/**
 * URL/image field with integrated asset library browsing.
 */
export function ImageFieldWithPicker({
  fieldKey,
  label,
  value,
  onChange,
}: {
  fieldKey: string;
  label?: string;
  value: unknown;
  onChange: (key: string, value: unknown) => void;
}) {
  const { t } = useTranslation();
  const stringValue = typeof value === 'string' ? value : '';
  const id = `field-${fieldKey}`;

  return (
    <div>
      <Label htmlFor={id}>{label ?? fieldKey}</Label>
      <div className="mt-1 flex gap-1.5">
        <Input
          id={id}
          inputMode="url"
          value={stringValue}
          onChange={(e) => onChange(fieldKey, e.target.value)}
          placeholder={t('web.assets.pick_asset_paste_url')}
          className="flex-1"
        />
        <Button
          type="button"
          variant="outline"
          size="icon"
          className="h-9 w-9 shrink-0"
          onClick={() => void pickImage(t('web.assets.choose_asset')).then((url) => { if (url) onChange(fieldKey, url); })}
          title={t('web.assets.browse_assets')}
        >
          <ImageIcon className="h-4 w-4" />
        </Button>
        {stringValue && (
          <Button
            type="button"
            variant="ghost"
            size="icon"
            className="h-9 w-9 shrink-0"
            onClick={() => onChange(fieldKey, '')}
            title={t('web.assets.clear')}
          >
            <X className="h-4 w-4" />
          </Button>
        )}
      </div>
      {stringValue && (
        <img
          src={stringValue}
          alt=""
          onError={(e) => {
            (e.target as HTMLImageElement).style.display = 'none';
          }}
          onLoad={(e) => {
            (e.target as HTMLImageElement).style.display = '';
          }}
          className="mt-2 h-20 w-auto max-w-full rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] object-cover"
        />
      )}
    </div>
  );
}
