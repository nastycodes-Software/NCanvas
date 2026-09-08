import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

import { BUILDER_CHROME } from './BuilderChrome';
import type { NodeAction } from './InspectorHeader';
import { ShortcutKeys } from '../shell/EditorShell';

export interface ContextMenuState {
  /** Page coordinates the menu opens at. */
  x: number;
  y: number;
  /** What the menu is about — shown as its title. */
  title: string;
  actions: NodeAction[];
}

/**
 * The right-click menu of a selected node.
 *
 * The canvas is an iframe and Layers is a panel, so the menu cannot be a
 * context-menu primitive attached to either. It opens at the point the shell
 * is told about, and offers exactly the actions the inspector header offers —
 * one list, two doors. The Form Studio's structure panel opens the same menu
 * for a field or a step.
 */
export function CanvasContextMenu({ state, onClose }: { state: ContextMenuState | null; onClose: () => void }) {
  if (!state) return null;
  const groups: NodeAction[][] = [];
  for (const action of state.actions) {
    const last = groups[groups.length - 1];
    if (!last || !!last[0].destructive !== !!action.destructive) groups.push([action]);
    else last.push(action);
  }
  return (
    <DropdownMenu open onOpenChange={(open) => { if (!open) onClose(); }}>
      <DropdownMenuTrigger asChild>
        <span aria-hidden className="fixed h-px w-px" style={{ left: state.x, top: state.y }} />
      </DropdownMenuTrigger>
      <DropdownMenuContent align="start" sideOffset={0} className="min-w-52" onCloseAutoFocus={(event) => event.preventDefault()}>
        <DropdownMenuLabel className={`truncate ${BUILDER_CHROME.sectionLabel}`}>{state.title}</DropdownMenuLabel>
        {groups.map((group, index) => (
          <div key={index}>
            {index > 0 && <DropdownMenuSeparator />}
            {group.map((action) => (
              <DropdownMenuItem
                key={action.key}
                disabled={action.disabled}
                destructive={action.destructive}
                className="text-xs"
                title={action.disabled ? action.reason : undefined}
                onSelect={action.run}
              >
                {action.label}
                {action.shortcut && <span className="ml-auto pl-4"><ShortcutKeys shortcut={action.shortcut} /></span>}
              </DropdownMenuItem>
            ))}
          </div>
        ))}
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
