import { useCallback, useEffect, useRef, useState, useSyncExternalStore } from 'react';
import { ChevronRight } from 'lucide-react';
import { BUILDER_CHROME } from './BuilderChrome';

interface InspectorSectionProps {
  title: string;
  defaultOpen?: boolean;
  persistKey?: string;
  action?: React.ReactNode;
  /** Before the title: what the section holds, at a glance — a colour swatch. */
  leading?: React.ReactNode;
  /** After the title, folded or not: the value the section holds, in short. */
  summary?: React.ReactNode;
  /** A title that is an identifier (a token's name) reads as written, not as a label. */
  code?: boolean;
  /**
   * A section inside a section — the custom messages under Validation, the
   * declarations of one rule. One level only: a nested section never nests.
   */
  nested?: boolean;
  children: React.ReactNode;
}

const sectionState = new Map<string, boolean>();

// ── Opening a section from elsewhere ──────────────────────────

/** The sections on screen: whether each is open, and how to change that. */
const mounted = new Map<string, { open: boolean; set: (open: boolean) => void }>();
/** Opened from elsewhere, still to be scrolled to once it is drawn. */
let revealing: string | null = null;
let openSections: ReadonlySet<string> = new Set();
const watchers = new Set<() => void>();

function publishOpenSections() {
  openSections = new Set([...mounted].filter(([, section]) => section.open).map(([key]) => key));
  watchers.forEach((notify) => notify());
}

/** The keys (`persistKey`) of the sections that are on screen and open. */
export function useOpenInspectorSections(): ReadonlySet<string> {
  return useSyncExternalStore((notify) => { watchers.add(notify); return () => watchers.delete(notify); }, () => openSections);
}

/** Opens a section and brings it into view, also one whose panel is only about to be shown. */
export function revealInspectorSection(key: string) {
  sectionState.set(key, true);
  revealing = key;
  mounted.get(key)?.set(true);
}

export function closeInspectorSection(key: string) {
  sectionState.set(key, false);
  mounted.get(key)?.set(false);
}

/**
 * Collapsible inspector section. Provides a consistent visual grammar
 * across all builder inspectors: identical padding, header alignment,
 * separator, and compact density.
 */
export function InspectorSection({ title, defaultOpen = false, persistKey, action, leading, summary, code = false, nested = false, children }: InspectorSectionProps) {
  const stateKey = persistKey ?? title;
  const [open, setOpen] = useState(() => sectionState.get(stateKey) ?? defaultOpen);
  const [revealed, setRevealed] = useState(0);
  const root = useRef<HTMLDivElement>(null);
  const toggle = () => setOpen((value) => {
    sectionState.set(stateKey, !value);
    return !value;
  });
  useEffect(() => {
    // Only a section with a key of its own can be told apart from another.
    if (!persistKey) return;
    const entry = { open, set: (next: boolean) => { setOpen(next); if (next) setRevealed((count) => count + 1); } };
    mounted.set(persistKey, entry);
    publishOpenSections();
    return () => {
      if (mounted.get(persistKey) !== entry) return;
      mounted.delete(persistKey);
      publishOpenSections();
    };
  }, [persistKey, open]);
  useEffect(() => {
    if (!persistKey || !open || revealing !== persistKey) return;
    revealing = null;
    root.current?.scrollIntoView({ block: 'start' });
  }, [persistKey, open, revealed]);

  if (nested) {
    return (
      <div className="rounded-[var(--radius-md)] border border-[var(--color-border-subtle)]">
        <div className={`flex h-7 w-full items-center px-2 ${BUILDER_CHROME.sectionLabel} transition-colors hover:bg-[var(--color-bg-muted)]`}>
          <button type="button" onClick={toggle} className="flex min-w-0 flex-1 items-center gap-1.5 text-left" aria-expanded={open}>
            <ChevronRight className={`h-3 w-3 shrink-0 text-[var(--color-fg-muted)] transition-transform duration-150 ${open ? 'rotate-90' : ''}`} />
            <span className="flex-1 truncate">{title}</span>
          </button>
          {action}
        </div>
        {open && <div className="space-y-2 border-t border-[var(--color-border-subtle)] px-2 pb-2 pt-2">{children}</div>}
      </div>
    );
  }

  return (
    <div ref={root} className="border-b border-[var(--color-border)]">
      <div className={`flex h-10 w-full items-center pl-4 pr-3 ${code ? 'font-mono text-[11px]' : 'text-[13px] font-medium'} text-[var(--color-fg)] transition-colors hover:bg-[var(--color-bg-muted)]`}>
        <button type="button" onClick={toggle} className="flex min-w-0 flex-1 items-center gap-1.5 text-left" aria-expanded={open}>
          <ChevronRight className={`h-3 w-3 shrink-0 text-[var(--color-fg-muted)] transition-transform duration-150 ${open ? 'rotate-90' : ''}`} />
          {leading}
          <span className="min-w-0 flex-1 truncate">{title}</span>
          {summary && <span className="ml-2 max-w-[45%] shrink-0 truncate font-mono text-[10px] normal-case tracking-normal text-[var(--color-fg-muted)]">{summary}</span>}
        </button>
        {action}
      </div>
      {open && (
        <div className="space-y-2 px-4 pb-4">
          {children}
        </div>
      )}
    </div>
  );
}

// ── InspectorField ────────────────────────────────────────────

interface InspectorFieldProps {
  label: string;
  className?: string;
  /** Label above the control instead of beside it — for a textarea or a stack of controls. */
  stacked?: boolean;
  children: React.ReactNode;
}

/**
 * Consistent label + control row for inspector fields.
 * Label is fixed-width, control fills remaining space.
 */
export function InspectorField({ label, className, stacked = false, children }: InspectorFieldProps) {
  if (stacked) {
    return (
      <div className={`space-y-1 ${className ?? ''}`}>
        <InspectorLabel>{label}</InspectorLabel>
        <div className="min-w-0">{children}</div>
      </div>
    );
  }
  return (
    <div className={`flex items-center gap-2 ${className ?? ''}`}>
      <span className={`w-20 shrink-0 truncate ${BUILDER_CHROME.label}`} title={label}>{label}</span>
      <div className="min-w-0 flex-1">{children}</div>
    </div>
  );
}

// ── InspectorRow ──────────────────────────────────────────────

interface InspectorRowProps {
  children: React.ReactNode;
  className?: string;
}

/**
 * Full-width field row (label above control).
 */
export function InspectorRow({ children, className }: InspectorRowProps) {
  return (
    <div className={`space-y-1 ${className ?? ''}`}>
      {children}
    </div>
  );
}

// ── InspectorLabel ────────────────────────────────────────────

interface InspectorLabelProps {
  children: React.ReactNode;
  className?: string;
}

export function InspectorLabel({ children, className }: InspectorLabelProps) {
  return (
    <span className={`block ${BUILDER_CHROME.label} ${className ?? ''}`}>
      {children}
    </span>
  );
}

/** One line of explanation under a control. */
export function InspectorHint({ children, tone = 'muted', className = '' }: { children: React.ReactNode; tone?: 'muted' | 'error' | 'warning'; className?: string }) {
  const color = tone === 'error' ? 'text-[var(--color-danger)]' : tone === 'warning' ? 'text-[var(--color-warning)]' : 'text-[var(--color-fg-muted)]';
  return <p className={`text-2xs leading-relaxed ${color} ${className}`}>{children}</p>;
}

// ── InspectorDivider ──────────────────────────────────────────

export function InspectorDivider() {
  return <div className="h-px bg-[var(--color-border-subtle)]" />;
}

// ── useInspectorSection ───────────────────────────────────────

/**
 * Hook for persisting section open/close state within an inspector.
 * Uses a simple key-based map pattern.
 */
export function useInspectorSection(key: string, defaultValue = true): [boolean, (open: boolean) => void] {
  const current = sectionState.get(key) ?? defaultValue;
  const setOpen = useCallback((open: boolean) => { sectionState.set(key, open); }, [key]);
  return [current, setOpen];
}
