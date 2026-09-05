/**
 * Managed forms on the Builder canvas.
 *
 * A `form` element bound to a managed form (`props.form_id`) is drawn on the
 * editing canvas as visitors will see it: the server's own form markup — the
 * HTML `FormRenderer` emits, the same Form Studio's themed preview shows —
 * with the element's classes and editor attributes on the `<form>` itself,
 * exactly where `WebDocumentRenderer::renderManagedForm()` puts them. The
 * canvas runs no form runtime and keeps the controls inert, so it is a picture
 * of the form, never something that submits.
 *
 * Styling needs nothing extra: the canvas stylesheet always compiles the whole
 * form class surface (`renderForCanvas`), as the PHP renderer does once a
 * managed form renders, and the theme CSS reaches `nc-html-*` and `data-part`.
 *
 * Form markup carries no locale — the locale picks the form through the
 * localized `form_id`, the form speaks its own language — so one copy per form
 * (and per form revision) serves every locale of the document.
 */

/** A managed form as the canvas knows it, keyed by form id in `nc:setDocument.managedForms`. */
export interface CanvasManagedForm {
  name: string;
  field_count: number;
  step_count: number;
  status: string;
  revision?: number;
  updated_at?: string | null;
  /** The form as visitors see it; absent until loaded, and where it cannot be — the canvas then draws a placeholder. */
  markup?: CanvasFormMarkup | null;
}

/** A rendered form split at its root, so the canvas can put the node's classes and attributes on it. */
export interface CanvasFormMarkup {
  /** The root `<form>`'s own classes, as rendered (HTML-escaped). */
  classes: string;
  /** Every other attribute of the root `<form>`, with its leading space. */
  attributes: string;
  /** What the `<form>` contains. */
  body: string;
}

/** The root `<form>` and its content; the server escapes attribute values, so `>` only ever closes the tag. */
const FORM_MARKUP = /^\s*<form\b([^>]*)>([\s\S]*)<\/form>\s*$/i;

/**
 * Split the server's form markup into its root's classes, its other attributes
 * and its content — or null when the markup is not one `<form>`, in which case
 * the canvas keeps its placeholder.
 */
export function canvasFormMarkup(html: unknown): CanvasFormMarkup | null {
  if (typeof html !== 'string') return null;
  const match = FORM_MARKUP.exec(html);
  if (!match) return null;
  let classes = '';
  const attributes = match[1].replace(/\s+class="([^"]*)"/i, (_whole, list: string) => {
    classes = list.trim();
    return '';
  }).replace(/\s+$/, '');

  return { classes, attributes, body: match[2] };
}

/** Loads a form's canvas markup, once per form revision. */
export type FormMarkupLoader = (form: { id: string; revision?: number | null; updated_at?: string | null }) => Promise<CanvasFormMarkup | null>;

/**
 * A cached loader around `fetchHtml` (the form's rendered HTML). A form is
 * fetched once per revision however often the canvas redraws or the Builder
 * switches pages; a failed request is forgotten, so the next document that
 * names the form asks again, and resolves to null meanwhile.
 */
export function formMarkupLoader(fetchHtml: (formId: string) => Promise<unknown>): FormMarkupLoader {
  const cache = new Map<string, Promise<CanvasFormMarkup | null>>();
  return (form) => {
    const key = `${form.id}@${form.updated_at ?? form.revision ?? ''}`;
    let pending = cache.get(key);
    if (!pending) {
      pending = fetchHtml(form.id).then(canvasFormMarkup, () => {
        cache.delete(key);
        return null;
      });
      cache.set(key, pending);
    }
    return pending;
  };
}

interface FormReferenceNode {
  type?: unknown;
  props?: Record<string, unknown> | null;
  children?: unknown;
}

/** The managed forms a document's `form` elements reference, each once, in document order. */
export function referencedFormIds(root: unknown): string[] {
  const ids: string[] = [];
  const seen = new Set<string>();
  const visit = (node: unknown) => {
    if (!node || typeof node !== 'object') return;
    const { type, props, children } = node as FormReferenceNode;
    const formId = props?.form_id;
    if (type === 'element' && String(props?.tag ?? '').toLowerCase() === 'form' && typeof formId === 'string' && formId !== '' && !seen.has(formId)) {
      seen.add(formId);
      ids.push(formId);
    }
    if (Array.isArray(children)) children.forEach(visit);
  };
  visit(root);

  return ids;
}
