/** A canvas with its corner turned over: docs/logo/mark.svg, in the colour of the text. */
export function Logo({ className }: { className?: string }) {
  return (
    <svg viewBox="6 6 52 52" className={className} aria-hidden="true">
      <path fill="currentColor" d="M20 6H58V26H42A16 16 0 0 0 26 42V58H6V20A14 14 0 0 1 20 6Z" />
      <path fill="#ff4f1f" d="M58 29.5L29.5 58V42A12.5 12.5 0 0 1 42 29.5Z" />
    </svg>
  );
}
