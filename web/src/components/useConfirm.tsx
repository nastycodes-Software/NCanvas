import { useCallback, useRef, useState, type ReactNode } from 'react';
import { ConfirmDialog } from '@/components/ConfirmDialog';

export interface ConfirmRequest {
  title: string;
  description: string;
  confirmLabel?: string;
  variant?: 'destructive' | 'default';
}

/**
 * `window.confirm` with the application's own dialog.
 *
 * `confirm(request)` resolves to the answer, so a handler reads exactly like
 * the native call it replaces — `if (!await confirm({...})) return;` — while
 * the question renders as the same ConfirmDialog every other destructive
 * action uses. Mount `dialog` once in the component's tree.
 */
export function useConfirm(): { confirm: (request: ConfirmRequest) => Promise<boolean>; dialog: ReactNode } {
  const [request, setRequest] = useState<ConfirmRequest | null>(null);
  const resolver = useRef<((answer: boolean) => void) | null>(null);

  const settle = useCallback((answer: boolean) => {
    resolver.current?.(answer);
    resolver.current = null;
    setRequest(null);
  }, []);

  const confirm = useCallback((next: ConfirmRequest) => new Promise<boolean>((resolve) => {
    // A second question while one is open answers the first with "no".
    resolver.current?.(false);
    resolver.current = resolve;
    setRequest(next);
  }), []);

  const dialog = (
    <ConfirmDialog
      open={request !== null}
      onOpenChange={(open) => { if (!open) settle(false); }}
      title={request?.title ?? ''}
      description={request?.description ?? ''}
      confirmLabel={request?.confirmLabel}
      variant={request?.variant ?? 'destructive'}
      onConfirm={() => settle(true)}
    />
  );

  return { confirm, dialog };
}
