import { createContext, useCallback, useContext, useLayoutEffect, useMemo, type MouseEvent, type ReactNode } from 'react';
import { Outlet, useNavigate } from 'react-router-dom';

/**
 * The application shell, stepping back for a page that needs the room.
 *
 * A route with `layout: 'focus'` renders inside the ordinary shell, but the
 * shell gives up its header and folds its sidebar to the rail: the person is
 * still in the application — every area is one click away — and the page gets
 * the whole height and all but 56px of the width. The rail's preference is
 * not touched; leaving the page brings the shell back as it was.
 *
 * The page draws its own top bar, as high as the shell's header, and puts the
 * button that opens the full navigation over the page into it
 * (`useShellNavigation`).
 */
/** What a focus page asks of the shell around it while it is open. */
export interface FocusPage {
  /** Asked before the shell's own navigation leaves the page: save, or let the person decide. */
  beforeLeave?: () => boolean | Promise<boolean>;
  /** The page has a command palette of its own on ⌘K; the global search keeps its button. */
  ownsCommandKey?: boolean;
}

interface ShellFocusValue {
  /** Asks the shell to step back; returns its release. */
  claim: () => () => void;
  navigationOpen: boolean;
  toggleNavigation: () => void;
  /** The page's wishes, read at the moment they matter. */
  page: { current: FocusPage | null };
}

const ShellFocusContext = createContext<ShellFocusValue | null>(null);

export function ShellFocusProvider({ claim, navigationOpen, toggleNavigation, page, children }: ShellFocusValue & { children: ReactNode }) {
  const value = useMemo(() => ({ claim, navigationOpen, toggleNavigation, page }), [claim, navigationOpen, toggleNavigation, page]);

  return <ShellFocusContext.Provider value={value}>{children}</ShellFocusContext.Provider>;
}

/** The route element above every `focus` page; the claim lands before the first paint. */
export function FocusedOutlet() {
  const claim = useContext(ShellFocusContext)?.claim;
  useLayoutEffect(() => claim?.(), [claim]);

  return <div className="flex h-full min-h-0 flex-col"><Outlet /></div>;
}

/** The full navigation, for the button in the page's own top bar; null outside the shell. */
export function useShellNavigation(): { open: boolean; toggle: () => void } | null {
  const shell = useContext(ShellFocusContext);

  return useMemo(() => (shell ? { open: shell.navigationOpen, toggle: shell.toggleNavigation } : null), [shell]);
}

/** Tells the shell how to treat the page while it is open. */
export function useFocusPage(wishes: FocusPage): void {
  const page = useContext(ShellFocusContext)?.page;
  useLayoutEffect(() => { if (page) page.current = wishes; });
  useLayoutEffect(() => () => { if (page) page.current = null; }, [page]);
}

/** Asks the open page whether the shell may leave it; without a page that cares, it may. */
export function useMayLeave(): () => Promise<boolean> {
  const page = useContext(ShellFocusContext)?.page;

  return useCallback(async () => page?.current?.beforeLeave?.() ?? true, [page]);
}

/** `navigate` for the shell's own menus: a page with unsaved work is asked first. */
export function useShellNavigate(): (to: string) => void {
  const navigate = useNavigate();
  const mayLeave = useMayLeave();

  return useCallback((to) => { void mayLeave().then((go) => { if (go) navigate(to); }); }, [navigate, mayLeave]);
}

/**
 * The shell's links, asked the same way. Goes on the element around them as
 * `onClickCapture`: the click is taken before the link acts on it, while the
 * link's own handlers (closing the drawer) still run.
 */
export function useGuardedLinks(): (event: MouseEvent) => void {
  const page = useContext(ShellFocusContext)?.page;
  const go = useShellNavigate();

  return useCallback((event) => {
    if (!page?.current?.beforeLeave || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = (event.target as Element).closest('a');
    if (!link || link.target === '_blank' || link.origin !== window.location.origin) return;
    event.preventDefault();
    go(link.pathname + link.search + link.hash);
  }, [page, go]);
}

/** Whether ⌘K belongs to the open page. */
export function useCommandKeyTaken(): () => boolean {
  const page = useContext(ShellFocusContext)?.page;

  return useCallback(() => page?.current?.ownsCommandKey ?? false, [page]);
}
