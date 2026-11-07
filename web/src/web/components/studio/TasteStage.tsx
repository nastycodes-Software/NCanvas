/**
 * "Geschmack": a few questions, one at a time, each answered with a look at
 * the owner's own website. The panels are doors: the one pointed at opens.
 */
import { useState } from 'react';
import { ArrowLeft, Check } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/I18nProvider';
import { useMediaQuery } from '@/lib/useMediaQuery';
import { cn } from '@/lib/utils';
import { withLook, withTaste } from '../../lib/studio/brief';
import { StageHead, WideStage } from './Frame';
import { Still } from './Still';
import { useStudio } from './StudioContext';

export function TasteStage() {
  const { t } = useTranslation();
  const { catalog, brief, update, goTo } = useStudio();
  const wide = useMediaQuery('(min-width: 900px)');
  const questions = catalog.signature.questions;
  const [at, setAt] = useState(0);
  const question = questions[at];
  const answer = brief.signature.taste[question.id] ?? null;
  const next = () => { if (at + 1 < questions.length) setAt(at + 1); else goTo('looks'); };

  return (
    <WideStage labelledBy="studio-question">
      <StageHead
        id="studio-question"
        live
        title={question.name}
        actions={<>
          <span className="mr-2 text-sm tabular-nums text-[var(--color-fg-muted)]">{t('web.studio.taste.step', { step: at + 1, count: questions.length })}</span>
          {at > 0 && <Button variant="ghost" onClick={() => setAt(at - 1)}><ArrowLeft />{t('common.back')}</Button>}
          <Button variant="outline" onClick={() => { if (answer !== null) update((b) => withTaste(b, question.id, null)); next(); }}>{t('web.studio.taste.any')}</Button>
        </>}
      />
      <div key={question.id} className={cn('mt-6 min-h-0 flex-1', wide ? 'flex gap-4' : 'grid auto-rows-[15rem] gap-4 overflow-y-auto')} role="group" aria-labelledby="studio-question">
        {question.answers.map((option) => {
          const chosen = answer === option.id;

          return (
            <button
              key={option.id}
              type="button"
              aria-pressed={chosen}
              onClick={() => { update((b) => withTaste(b, question.id, option.id)); next(); }}
              className={cn(
                'group relative min-w-0 flex-1 basis-0 overflow-hidden rounded-[var(--radius-lg)] bg-[var(--color-bg-muted)] text-left outline-none transition-[flex-grow,box-shadow] duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] motion-reduce:transition-none',
                'focus-visible:shadow-[0_0_0_3px_var(--color-accent)]', wide && 'hover:grow-[1.7] focus-visible:grow-[1.7]', chosen && 'shadow-[0_0_0_3px_var(--color-accent)]',
              )}
            >
              {/* The picture keeps its width while the door moves: it is uncovered, not squeezed. */}
              <Still brief={withLook(brief, option.look, 0)} className="absolute left-0 top-0 h-full w-[max(100%,40rem)]" />
              <span className="absolute inset-x-0 bottom-0 flex items-end justify-between gap-3 bg-gradient-to-t from-black from-15% via-black/75 to-transparent px-5 pb-5 pt-28 text-white sm:px-6 sm:pb-6">
                <span className="text-xl font-medium leading-tight tracking-[-0.02em] sm:text-2xl">{option.name}</span>
                {chosen && <Check className="size-6 shrink-0" aria-hidden />}
              </span>
            </button>
          );
        })}
      </div>
    </WideStage>
  );
}
