/**
 * The workspace's font library, managed where the workspace's settings are.
 *
 * Fonts belong to the workspace — every theme links faces out of one
 * library — but until now the library could only be reached from inside one
 * theme's studio. This section lists it on its own: which families are
 * here, where they came from, how many faces and bytes, and lets a person
 * add or remove a family. Linking faces to a theme stays in the Theme
 * Studio, where the theme is.
 *
 * What a person may do follows their keys, the way the Office settings do
 * it: adding offers Google (`web.fonts.import`) and upload
 * (`web.fonts.create`) only as far as they are granted, removing needs
 * `web.fonts.delete`, and someone who may only look is told so.
 */
import { useCallback, useEffect, useState } from 'react';
import { useTranslation, useFormat } from '@/i18n/I18nProvider';
import { useAuth } from '@/auth/AuthContext';
import { hasPermission } from '@/lib/auth';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Skeleton } from '@/components/ui/skeleton';
import { Dialog, DialogBody, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { toast } from '@/components/ui/sonner';
import { useConfirm } from '@/components/useConfirm';
import { EmptyState, ResourceError, TableHeadRow, TableRow, TableShell, Td, Th } from '@/components/layout/ResourceLayout';
import { Lock, Plus, Trash2, Type } from 'lucide-react';
import { FontUpload, GoogleImport, workspaceFontCss } from '../theme/FontLibraryPanel';
import { webApi, type WebFontFamily } from '../../lib/webApi';
import { errorMessage } from '@/i18n/errors';

export function FontLibrarySettings() {
  const { t } = useTranslation();
  const format = useFormat();
  const { confirm, dialog: confirmDialog } = useConfirm();
  const { user } = useAuth();
  const canImport = hasPermission(user, 'web.fonts.import');
  const canUpload = hasPermission(user, 'web.fonts.create');
  const canDelete = hasPermission(user, 'web.fonts.delete');
  const [library, setLibrary] = useState<WebFontFamily[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [addOpen, setAddOpen] = useState(false);
  const [deleting, setDeleting] = useState<string | null>(null);

  const load = useCallback(async () => {
    setLoadError(null);
    try {
      const result = await webApi.listFonts();
      setLibrary(result.fonts);
      return result.fonts;
    } catch (e) {
      setLoadError(errorMessage(e, t, { fallback: 'web.settings.fonts.load_error' }));
      return [];
    } finally {
      setLoading(false);
    }
  }, [t]);

  useEffect(() => { void load(); }, [load]);

  const remove = async (family: WebFontFamily) => {
    const ok = await confirm({
      title: t('web.settings.fonts.delete_title', { family: family.family }),
      description: t('web.settings.fonts.delete_description', { count: family.faces.length }),
      confirmLabel: t('common.delete'),
    });
    if (!ok) return;
    setDeleting(family.id);
    try {
      await webApi.deleteFont(family.id);
      setLibrary((current) => current.filter((item) => item.id !== family.id));
      toast.success(t('web.settings.fonts.deleted', { family: family.family }));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.settings.fonts.delete_error' }));
    } finally {
      setDeleting(null);
    }
  };

  const addButton = canImport || canUpload ? (
    <Button size="sm" onClick={() => setAddOpen(true)}>
      <Plus />{t('web.settings.fonts.add_font')}
    </Button>
  ) : undefined;

  return (
    <div className="space-y-4">
      <style>{workspaceFontCss(library)}</style>
      {!canImport && !canUpload && !canDelete && (
        <Alert icon={Lock}>
          <AlertDescription>{t('web.settings.fonts.read_only')}</AlertDescription>
        </Alert>
      )}
      <div className="flex items-center justify-between gap-3">
        <p className="text-xs text-[var(--color-fg-muted)]">{t('web.settings.fonts.count', { count: library.length })}</p>
        {addButton}
      </div>

      {loading ? (
        <div className="space-y-2" aria-busy="true">
          {Array.from({ length: 3 }).map((_, i) => <Skeleton key={i} className="h-10 w-full rounded-md" />)}
        </div>
      ) : loadError ? (
        <ResourceError icon={Type} title={t('web.settings.fonts.load_error')} message={loadError} onRetry={() => { setLoading(true); void load(); }} />
      ) : library.length === 0 ? (
        <EmptyState compact icon={Type} title={t('web.settings.fonts.empty')} description={t('web.settings.fonts.empty_hint')} action={addButton} />
      ) : (
        <TableShell>
          <TableHeadRow>
            <Th>{t('web.settings.fonts.family')}</Th>
            <Th className="hidden sm:table-cell">{t('web.settings.fonts.source')}</Th>
            <Th>{t('web.settings.fonts.faces')}</Th>
            <Th className="hidden md:table-cell">{t('web.settings.fonts.size')}</Th>
            <Th align="right"><span className="sr-only">{t('common.actions')}</span></Th>
          </TableHeadRow>
          <tbody>
            {library.map((family) => {
              const bytes = family.faces.reduce((sum, face) => sum + face.size, 0);
              const weights = [...new Set(family.faces.map((face) => face.weight))].sort((a, b) => a - b);
              return (
                <TableRow key={family.id}>
                  <Td>
                    <span className="block truncate text-sm font-medium text-[var(--color-fg)]" style={{ fontFamily: `${JSON.stringify(family.family)}, ${family.fallback_stack}` }}>{family.family}</span>
                    <span className="block truncate text-xs text-[var(--color-fg-muted)]">{family.fallback_stack}</span>
                  </Td>
                  <Td className="hidden sm:table-cell">
                    <Badge variant="neutral">{family.source === 'google' ? t('web.settings.fonts.source_google') : family.source === 'upload' ? t('web.settings.fonts.source_upload') : family.source}</Badge>
                  </Td>
                  <Td className="text-xs text-[var(--color-fg-muted)]">
                    {family.faces.length}
                    {weights.length > 0 && <span className="ml-1 font-mono text-2xs text-[var(--color-fg-subtle)]">{weights.join(' ')}</span>}
                  </Td>
                  <Td className="hidden font-mono text-2xs text-[var(--color-fg-muted)] md:table-cell">{format.bytes(bytes)}</Td>
                  <Td align="right">
                    {canDelete && (
                      <Button
                        variant="ghost"
                        size="icon-xs"
                        aria-label={t('web.settings.fonts.delete_title', { family: family.family })}
                        disabled={deleting === family.id}
                        onClick={() => void remove(family)}
                      >
                        <Trash2 />
                      </Button>
                    )}
                  </Td>
                </TableRow>
              );
            })}
          </tbody>
        </TableShell>
      )}

      <Dialog open={addOpen} onOpenChange={setAddOpen}>
        <DialogContent size="xl">
          <DialogHeader>
            <DialogTitle>{t('web.settings.fonts.add_font')}</DialogTitle>
            <DialogDescription>{t('web.settings.fonts.add_font_hint')}</DialogDescription>
          </DialogHeader>
          <DialogBody>
            <Tabs defaultValue={canImport ? 'google' : 'upload'}>
              {canImport && canUpload && (
                <TabsList variant="segment">
                  <TabsTrigger value="google">{t('web.settings.fonts.source_google')}</TabsTrigger>
                  <TabsTrigger value="upload">{t('common.upload')}</TabsTrigger>
                </TabsList>
              )}
              {canImport && (
                <TabsContent value="google">
                  <GoogleImport onImported={async (font) => { await load(); toast.success(t('web.settings.fonts.imported', { family: font.family })); setAddOpen(false); }} />
                </TabsContent>
              )}
              {canUpload && (
                <TabsContent value="upload">
                  <FontUpload onUploaded={async (font) => { await load(); toast.success(t('web.settings.fonts.imported', { family: font.family })); setAddOpen(false); }} />
                </TabsContent>
              )}
            </Tabs>
          </DialogBody>
          <DialogFooter>
            <Button variant="outline" onClick={() => setAddOpen(false)}>{t('common.close')}</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
      {confirmDialog}
    </div>
  );
}
