import { useState, type ReactNode } from 'react';
import { Check, Copy } from 'lucide-react';
import { Logo } from '@/components/Logo';
import { Update } from '@/components/Update';
import { Button } from '@/components/ui/button';
import { Dialog, DialogBody, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { useTranslation } from '@/i18n/I18nProvider';
import { build } from '@/lib/build';
import { host } from '@/lib/host';

const RELEASES = 'https://github.com/nastycodes-Software/NCanvas/releases/tag';
const LICENSE = 'https://www.gnu.org/licenses/gpl-2.0.html';
const LINK = 'underline underline-offset-4';

/** The version, which opens a dialog that tells exactly what is installed. */
export function About() {
  const { t } = useTranslation();
  const { version, system } = host;
  const [copied, setCopied] = useState(false);
  const name = build && (build.number ? `#${build.number} (${build.commit})` : build.commit);

  const copy = async () => {
    // In English, because it is for reports of errors.
    const lines = [
      `NCanvas ${version}`,
      build && `Build ${name}${build.isModified ? ', modified' : ''}, ${build.date}`,
      system && `WordPress ${system.wordpress}`,
      system && `PHP ${system.php}`,
    ];
    await navigator.clipboard.writeText(lines.filter(Boolean).join('\n'));
    setCopied(true);
  };

  return (
    <Dialog onOpenChange={() => setCopied(false)}>
      <DialogTrigger className="cursor-pointer rounded-sm underline-offset-4 outline-none hover:text-[var(--color-fg)] hover:underline focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]">
        {t('ncanvas.version_number', { version })}
      </DialogTrigger>
      <DialogContent size="sm">
        <DialogHeader>
          <div className="flex items-center gap-3">
            <Logo className="size-10 shrink-0" />
            <div className="min-w-0">
              <DialogTitle>{t('ncanvas.about')}</DialogTitle>
              <DialogDescription>{t('ncanvas.tagline')}</DialogDescription>
            </div>
          </div>
        </DialogHeader>
        <DialogBody>
          <dl className="grid grid-cols-[auto_minmax(0,1fr)] gap-x-6 gap-y-2 text-sm">
            <Fact name={t('ncanvas.version')}>{version}</Fact>
            {build && (
              <>
                <Fact name={t('ncanvas.build')}>
                  {build.number ? (
                    <a href={`${RELEASES}/v${version}`} target="_blank" rel="noreferrer" className={`font-mono text-xs ${LINK}`}>{name}</a>
                  ) : (
                    // Nobody else has what was built here, so there is no release.
                    <span className="font-mono text-xs">{build.isModified ? t('ncanvas.build_modified', { commit: build.commit }) : name}</span>
                  )}
                  <span className="block text-xs text-[var(--color-fg-muted)]" lang="en">{build.subject}</span>
                </Fact>
                <Fact name={t('ncanvas.build_date')}>
                  {new Date(build.date).toLocaleString(document.documentElement.lang || undefined, { dateStyle: 'medium', timeStyle: 'short' })}
                </Fact>
              </>
            )}
            {system && (
              <>
                <Fact name="WordPress">{system.wordpress}</Fact>
                <Fact name="PHP">{system.php}</Fact>
              </>
            )}
            <Fact name={t('ncanvas.license')}>
              <a href={LICENSE} target="_blank" rel="noreferrer" className={LINK}>GPLv2 or later</a>
            </Fact>
          </dl>
          {host.update && <Update config={host.update} />}
        </DialogBody>
        {/* Browsers only allow it on pages with HTTPS. */}
        {'clipboard' in navigator && (
          <DialogFooter>
            <Button variant="outline" onClick={() => void copy()}>
              {copied ? <Check /> : <Copy />} {copied ? t('ncanvas.copied') : t('ncanvas.copy_details')}
            </Button>
          </DialogFooter>
        )}
      </DialogContent>
    </Dialog>
  );
}

function Fact({ name, children }: { name: string; children: ReactNode }) {
  return (
    <>
      <dt className="text-[var(--color-fg-muted)]">{name}</dt>
      <dd className="break-words">{children}</dd>
    </>
  );
}
