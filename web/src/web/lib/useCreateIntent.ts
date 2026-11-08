import { useEffect, useRef } from 'react';
import { useSearchParams } from 'react-router-dom';

/**
 * `?new=1` on a list screen opens its create dialog.
 *
 * The dashboard's quick actions lead here: "New website" is a link to the
 * websites list with the dialog already open, not a second create flow. The
 * parameter is consumed once and removed from the address, so reloading the
 * page or going back does not reopen the dialog.
 */
export function useCreateIntent(open: () => void): void {
  const [searchParams, setSearchParams] = useSearchParams();
  const consumed = useRef(false);
  const wanted = searchParams.get('new') === '1';

  useEffect(() => {
    if (!wanted || consumed.current) return;
    consumed.current = true;
    open();
    const next = new URLSearchParams(searchParams);
    next.delete('new');
    setSearchParams(next, { replace: true });
  }, [wanted, open, searchParams, setSearchParams]);
}
