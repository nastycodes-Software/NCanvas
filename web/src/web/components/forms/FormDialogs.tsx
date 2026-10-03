/** The dialogs a list of forms needs, shared by the form library and a website's Forms area. */
import { useEffect, useState } from 'react';
import { AlertTriangle } from 'lucide-react';

import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
  Dialog, DialogBody, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle,
} from '@/components/ui/dialog';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import { toast } from '@/components/ui/sonner';
import { Textarea } from '@/components/ui/textarea';
import { errorMessage } from '@/i18n/errors';
import { useTranslation } from '@/i18n/I18nProvider';
import { cn } from '@/lib/utils';

import type { FormBlueprint, FormUsage, WebFormSummary } from '../../lib/forms/types';
import { webApi } from '../../lib/webApi';

export function CreateFormDialog({
  open, websiteId = null, blueprints, onOpenChange, onCreated,
}: {
  open: boolean;
  /** The website the form is for; without one it is created in the library. */
  websiteId?: string | null;
  blueprints: FormBlueprint[];
  onOpenChange: (open: boolean) => void;
  onCreated: (form: WebFormSummary) => void;
}) {
  const { t } = useTranslation();
  const [name, setName] = useState('');
  const [description, setDescription] = useState('');
  const [blueprint, setBlueprint] = useState('blank');
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    if (open) { setName(''); setDescription(''); setBlueprint('blank'); }
  }, [open]);

  const submit = async () => {
    if (!name.trim()) return;
    setSaving(true);
    try {
      const result = await webApi.createForm({ name: name.trim(), description: description.trim() || null, blueprint, website_id: websiteId });
      toast.success(t('web.forms.name_created', { name: result.form.name }));
      onOpenChange(false);
      onCreated(result.form);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.forms.form_not_created' }));
    } finally {
      setSaving(false);
    }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent size="md">
        <DialogHeader>
          <DialogTitle>{websiteId ? t('web.forms.create_form') : t('web.forms.library.create')}</DialogTitle>
          <DialogDescription>
            {t('web.forms.every_starting_point_produces')}
          </DialogDescription>
        </DialogHeader>
        <DialogBody>
          <form
            id="web-form-create"
            className="space-y-4"
            onSubmit={(event) => { event.preventDefault(); void submit(); }}
          >
            <Field label={t('common.name')} htmlFor="form-name" required>
              <Input
                id="form-name"
                value={name}
                autoFocus
                onChange={(event) => setName(event.target.value)}
                placeholder={t('web.forms.contact_us')}
              />
            </Field>
            <Field label={t('common.description')} htmlFor="form-description">
              <Textarea
                id="form-description"
                value={description}
                rows={2}
                onChange={(event) => setDescription(event.target.value)}
                placeholder={t('web.forms.form')}
              />
            </Field>
            {blueprints.length > 0 && (
              <fieldset className="space-y-1.5">
                <legend className="mb-1.5 text-sm font-medium leading-none text-[var(--color-fg)]">{t('web.forms.start')}</legend>
                <div className="grid gap-2 sm:grid-cols-2">
                  {blueprints.map((item) => (
                    <button
                      type="button"
                      key={item.key}
                      aria-pressed={blueprint === item.key}
                      onClick={() => setBlueprint(item.key)}
                      className={cn(
                        'rounded-md border bg-[var(--color-bg)] p-2.5 text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] focus-visible:ring-offset-1',
                        blueprint === item.key
                          ? 'border-[var(--color-accent)] bg-[var(--color-accent-subtle)]'
                          : 'border-[var(--color-border)] hover:border-[var(--color-border-strong)]',
                      )}
                    >
                      <p className={cn('text-xs font-medium', blueprint === item.key ? 'text-[var(--color-accent-text)]' : 'text-[var(--color-fg)]')}>{item.name}</p>
                      <p className="mt-0.5 text-2xs leading-relaxed text-[var(--color-fg-muted)]">{item.description}</p>
                    </button>
                  ))}
                </div>
              </fieldset>
            )}
          </form>
        </DialogBody>
        <DialogFooter>
          <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>{t('common.cancel')}</Button>
          <Button type="submit" form="web-form-create" loading={saving} disabled={!name.trim()}>
            {t('web.forms.create_open_studio')}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

export function RenameFormDialog({
  form, onOpenChange, onRenamed,
}: {
  form: WebFormSummary | null;
  onOpenChange: (open: boolean) => void;
  onRenamed: () => Promise<void> | void;
}) {
  const { t } = useTranslation();
  const [name, setName] = useState('');
  const [saving, setSaving] = useState(false);

  useEffect(() => { if (form) setName(form.name); }, [form]);

  const submit = async () => {
    if (!form || !name.trim()) return;
    setSaving(true);
    try {
      await webApi.updateForm(form.id, { name: name.trim() });
      toast.success(t('web.forms.form_renamed'));
      onOpenChange(false);
      await onRenamed();
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.forms.form_not_renamed' }));
    } finally {
      setSaving(false);
    }
  };

  return (
    <Dialog open={!!form} onOpenChange={onOpenChange}>
      <DialogContent size="sm">
        <DialogHeader>
          <DialogTitle>{t('web.forms.rename_form')}</DialogTitle>
          <DialogDescription>{t('web.forms.key_stays_same_existing')}</DialogDescription>
        </DialogHeader>
        <DialogBody>
          <form id="web-form-rename" onSubmit={(event) => { event.preventDefault(); void submit(); }}>
            <Field label={t('common.name')} htmlFor="form-rename-name" required>
              <Input id="form-rename-name" value={name} autoFocus onChange={(event) => setName(event.target.value)} />
            </Field>
          </form>
        </DialogBody>
        <DialogFooter>
          <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>{t('common.cancel')}</Button>
          <Button type="submit" form="web-form-rename" loading={saving} disabled={!name.trim()}>
            {t('common.save')}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

export function DeleteFormDialog({
  form, onOpenChange, onDeleted,
}: {
  form: WebFormSummary | null;
  onOpenChange: (open: boolean) => void;
  onDeleted: () => Promise<void> | void;
}) {
  const { t } = useTranslation();
  const [usages, setUsages] = useState<FormUsage[] | null>(null);
  const [confirmSubmissions, setConfirmSubmissions] = useState(false);
  const [deleting, setDeleting] = useState(false);

  useEffect(() => {
    setUsages(null);
    setConfirmSubmissions(false);
    if (!form) return;
    void webApi.getFormUsages(form.id).then((result) => setUsages(result.usages)).catch(() => setUsages([]));
  }, [form]);

  const blocked = (usages?.length ?? 0) > 0;
  const hasSubmissions = (form?.submission_count ?? 0) > 0;

  const remove = async () => {
    if (!form) return;
    setDeleting(true);
    try {
      await webApi.deleteForm(form.id, confirmSubmissions);
      toast.success(t('web.forms.name_deleted', { name: form.name }));
      onOpenChange(false);
      await onDeleted();
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.forms.form_not_deleted' }));
    } finally {
      setDeleting(false);
    }
  };

  return (
    <Dialog open={!!form} onOpenChange={onOpenChange}>
      <DialogContent size="sm">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2">
            <AlertTriangle className="h-4 w-4 shrink-0 text-[var(--color-danger)]" />
            {t('web.forms.delete_name', { name: form?.name })}
          </DialogTitle>
          <DialogDescription>{t('web.forms.cannot_undone')}</DialogDescription>
        </DialogHeader>
        <DialogBody>
          {usages === null ? (
            <Skeleton className="h-16 w-full" />
          ) : blocked ? (
            <Alert variant="warning">
              <AlertDescription>
                <p className="font-medium text-[var(--color-fg)]">{t('web.forms.form_use')}</p>
                <ul className="mt-1.5 space-y-0.5 text-xs text-[var(--color-fg-muted)]">
                  {usages.map((usage) => (
                    <li key={`${usage.type}-${usage.id}`}>
                      {usage.name} <span className="opacity-70">({usage.type.replace('_', ' ')})</span>
                    </li>
                  ))}
                </ul>
                <p className="mt-2 text-xs text-[var(--color-fg-muted)]">{t('web.forms.remove_those_first')}</p>
              </AlertDescription>
            </Alert>
          ) : (
            <div className="space-y-3 text-sm text-[var(--color-fg-muted)]">
              <p>{t('web.forms.form_not_referenced_anywhere')}</p>
              {hasSubmissions && (
                <label className="flex cursor-pointer items-start gap-2.5 rounded-md border border-[var(--color-border)] p-2.5">
                  <Checkbox
                    className="mt-0.5"
                    checked={confirmSubmissions}
                    onCheckedChange={(checked) => setConfirmSubmissions(checked === true)}
                  />
                  <span className="text-xs text-[var(--color-fg)]">
                    {t('web.forms.also_delete_submissions', { count: form?.submission_count ?? 0 })}
                  </span>
                </label>
              )}
            </div>
          )}
        </DialogBody>
        <DialogFooter>
          <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>{t('common.cancel')}</Button>
          <Button
            type="button"
            variant="danger"
            loading={deleting}
            disabled={blocked || (hasSubmissions && !confirmSubmissions)}
            onClick={() => void remove()}
          >
            {t('web.forms.delete_form')}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
