/**
 * The proposals: the owner's website in the looks that answer their taste,
 * the best one large. Another round brings others; all looks are one click away.
 */
import { useState } from 'react';
import { ArrowRight, Shuffle } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/I18nProvider';
import { cn } from '@/lib/utils';
import { suggestions, withLook, type Suggestion } from '../../lib/studio/brief';
import { StageHead, WideStage } from './Frame';
import { Still } from './Still';
import { useStudio } from './StudioContext';

export function LooksStage() {
  const { t } = useTranslation();
  const { catalog, brief, update, plan, goTo } = useStudio();
  const [round, setRound] = useState(0);
  const [all, setAll] = useState(false);
  const looks = catalog.signature.looks;
  const ranking = plan?.ranking ?? [];
  const shown: Suggestion[] = all ? ranking.map((look) => ({ look, seed: 0 })) : suggestions(ranking, round, 5);
  const choose = ({ look, seed }: Suggestion) => {
    // Going back to the look already being worked on keeps the work.
    if (brief.signature.look !== look || brief.signature.seed !== seed) update((b) => withLook(b, look, seed));
    goTo('draft');
  };

  return (
    <WideStage labelledBy="studio-looks" scroll>
      <StageHead
        id="studio-looks"
        title={t('web.studio.looks.title', { name: brief.project.name })}
        actions={<>
          {!all && <Button variant="outline" onClick={() => setRound((value) => value + 1)}><Shuffle />{t('web.studio.looks.others')}</Button>}
          <Button variant="ghost" onClick={() => setAll((value) => !value)}>{all ? t('web.studio.looks.best') : t('web.studio.looks.all', { count: looks.length })}</Button>
        </>}
      />
      <ul className={cn('mt-6 grid gap-x-4 gap-y-8 sm:grid-cols-2', all ? 'lg:grid-cols-3' : 'lg:grid-cols-4')}>
        {shown.map((suggestion, index) => {
          const look = looks.find((l) => l.id === suggestion.look);
          if (!look) return null;
          const large = !all && index === 0;

          return (
            <li key={`${suggestion.look}-${suggestion.seed}`} className={cn(large && 'sm:col-span-2 lg:row-span-2')}>
              <button type="button" onClick={() => choose(suggestion)} className="group flex h-full w-full flex-col text-left outline-none">
                <Still
                  brief={withLook(brief, suggestion.look, suggestion.seed)}
                  className={cn('w-full rounded-[var(--radius-lg)] shadow-sm transition-shadow duration-300 group-hover:shadow-[0_0_0_3px_var(--color-fg)] group-focus-visible:shadow-[0_0_0_3px_var(--color-accent)]', large ? 'aspect-[4/3] lg:aspect-auto lg:min-h-[34rem] lg:flex-1' : 'aspect-[4/3]')}
                />
                <span className="mt-4 flex items-baseline justify-between gap-4">
                  <span className={cn('font-medium tracking-[-0.02em]', large ? 'text-2xl' : 'text-lg')}>{look.name}</span>
                  <ArrowRight className="size-5 shrink-0 -translate-x-1 opacity-0 transition duration-300 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden />
                </span>
                <span className="mt-1 max-w-[52ch] text-sm text-[var(--color-fg-muted)]">{look.summary}</span>
              </button>
            </li>
          );
        })}
      </ul>
    </WideStage>
  );
}
