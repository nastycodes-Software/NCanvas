import { useEffect, useState } from 'react';

/** Whether a CSS media query currently matches; re-renders when it changes. */
export function useMediaQuery(query: string): boolean {
  const [matches, setMatches] = useState<boolean>(() =>
    typeof window !== 'undefined' && typeof window.matchMedia === 'function' ? window.matchMedia(query).matches : false,
  );

  useEffect(() => {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') return;
    const media = window.matchMedia(query);
    const update = () => setMatches(media.matches);
    update();
    media.addEventListener('change', update);
    return () => media.removeEventListener('change', update);
  }, [query]);

  return matches;
}

/** The shell's breakpoints, named once. */
export const BREAKPOINTS = {
  /** Sidebar becomes an overlay below this. */
  desktop: '(min-width: 1024px)',
  /** Anything narrower than a tablet in portrait. */
  phone: '(max-width: 639px)',
} as const;
