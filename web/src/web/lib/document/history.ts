import type { DocumentOperation } from './types';

/** How long two edits may lie apart and still count as one typing burst. */
export const EDIT_BURST_MS = 1500;

/**
 * What makes two operations "the same edit continued": a value written to the
 * same node through the same field. Typing into an inspector field arrives as
 * one operation per keystroke; folding a burst of them into one undo step is
 * what lets Undo take back the word that was typed rather than its last letter.
 *
 * Structural operations never coalesce — every one of them is its own step.
 */
export function coalescingKey(op: DocumentOperation): string | null {
  switch (op.type) {
    case 'updateProps': return `props:${op.node_id}:${Object.keys(op.props).sort().join(',')}`;
    case 'updateClasses': return `classes:${op.node_id}`;
    case 'renameNode': return `name:${op.node_id}`;
    case 'updateBindings': return `bindings:${op.node_id}`;
    default: return null;
  }
}

export interface EditBurst {
  key: string;
  at: number;
}

/**
 * Whether `op` continues the burst that `previous` started, and the burst
 * record to remember for the next operation. A structural operation ends any
 * burst; so does a pause longer than `EDIT_BURST_MS`.
 */
export function continueBurst(previous: EditBurst | null, op: DocumentOperation, now: number): { continues: boolean; next: EditBurst | null } {
  const key = coalescingKey(op);
  if (key === null) return { continues: false, next: null };
  const continues = previous !== null && previous.key === key && now - previous.at < EDIT_BURST_MS;
  return { continues, next: { key, at: now } };
}
