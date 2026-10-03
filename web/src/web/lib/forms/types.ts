/**
 * Frontend mirror of the canonical managed form schema (PHP `Forms\*`).
 *
 * This is the wire format shared by Form Studio, the interactive preview and the
 * public renderer. The server is always the authority: these types describe what
 * it accepts and returns, never a second source of truth.
 */

export const FIELD_TYPES = [
  'text', 'email', 'tel', 'url', 'number', 'textarea',
  'date', 'time', 'datetime',
  'select', 'radio', 'checkbox', 'checkbox_group',
  'file', 'hidden',
] as const;
export type FieldTypeName = (typeof FIELD_TYPES)[number];

export type FieldCapability =
  | 'placeholder' | 'default' | 'options' | 'length' | 'range' | 'step' | 'pattern'
  | 'rows' | 'autocomplete' | 'multiple' | 'files' | 'date_range' | 'selection_count' | 'hidden_source';

export type ConditionOperator =
  | 'equals' | 'not_equals' | 'contains' | 'not_contains' | 'one_of'
  | 'greater_than' | 'less_than' | 'is_empty' | 'is_not_empty'
  | 'is_checked' | 'is_not_checked';

export interface Condition {
  field: string;
  operator: ConditionOperator;
  value?: unknown;
}

export interface ConditionGroup {
  operator: 'all' | 'any';
  conditions: Condition[];
}

export interface FieldOption {
  value: string;
  label: string;
  /** A second line under the label, shown where choices are drawn as cards. */
  description?: string;
}

export interface FieldValidation {
  min_length?: number | null;
  max_length?: number | null;
  min?: number | string | null;
  max?: number | string | null;
  step?: number | null;
  pattern?: string | null;
  min_selected?: number | null;
  max_selected?: number | null;
  accept?: string[];
  max_file_size?: number;
  max_files?: number;
  messages?: Record<string, string>;
}

export interface FieldLayout {
  width: 'full' | 'half' | 'third' | 'two-thirds';
  rows?: number;
  direction?: 'vertical' | 'horizontal';
  multiple?: boolean;
  source?: 'static' | 'query' | 'page_url' | 'page_title' | 'referrer';
  source_key?: string | null;
}

export interface FieldAccessibility {
  aria_label?: string | null;
  autocomplete?: string | null;
}

export interface FormFieldModel {
  id: string;
  key: string;
  type: FieldTypeName;
  label: string;
  description: string | null;
  placeholder: string | null;
  default: unknown;
  required: boolean;
  required_when: ConditionGroup;
  visible_when: ConditionGroup;
  options: FieldOption[];
  validation: FieldValidation;
  accessibility: FieldAccessibility;
  layout: FieldLayout;
}

/** Sentinel branch destination meaning "finish and submit". */
export const SUBMIT_TARGET = '@submit';

export interface BranchRule {
  id: string;
  condition: ConditionGroup;
  target: string;
}

export interface FormStepModel {
  id: string;
  key: string;
  title: string;
  description: string | null;
  fields: FormFieldModel[];
  next: { rules: BranchRule[]; default: string | null };
  /** The step opens with the answers given so far, each a way back to its question. */
  review?: boolean;
}

export interface FormSchemaModel {
  version: number;
  steps: FormStepModel[];
}

export interface FormSettingsModel {
  submit_label: string;
  processing_label: string;
  success: {
    mode: 'message' | 'redirect';
    message: string;
    heading: string | null;
    redirect_url: string | null;
  };
  steps: {
    indicator: 'none' | 'counter' | 'progress' | 'titles';
    next_label: string;
    back_label: string;
    allow_back: boolean;
    /** `conversation`: one question per step, choices as cards, Enter moves on. */
    presentation?: 'classic' | 'conversation';
  };
  security: FormSecurityModel;
  store_ip_address: boolean;
  /** A link may answer questions in advance: `?<field key>=<value>`. */
  prefill_from_query?: boolean;
}

export type ProtectionLevel = 'recommended' | 'strict' | 'custom';
export type ProofOfWorkLevel = 'off' | 'low' | 'medium';

/**
 * Spam protection, as the server resolves it.
 *
 * Every value is present under every level: `recommended` and `strict` compute
 * them from the level itself, so the UI can show the numbers a choice implies
 * rather than describing them in prose that drifts from the code.
 */
export interface FormSecurityModel {
  level: ProtectionLevel;
  honeypot: boolean;
  challenge: boolean;
  replay_protection: boolean;
  min_submit_seconds: number;
  max_form_age_seconds: number;
  rate_limit: {
    max: number;
    window_seconds: number;
    global_max: number;
    global_window_seconds: number;
  };
  duplicate_window_seconds: number;
  content_heuristics: {
    enabled: boolean;
    max_urls: number;
    max_length: number;
    block_html: boolean;
  };
  proof_of_work: ProofOfWorkLevel;
  origin_check: boolean;
  require_origin: boolean;
  silent_reject: boolean;
  log_retention_days: number;
  max_payload_bytes: number;
  allowed_origins: string[];
}

export type FormActionType = 'store' | 'email' | 'notify' | 'webhook' | 'action_flow';

/**
 * One recipient of a form e-mail.
 *
 * Either an address the author typed, or a field of this form. The second is
 * only ever offered for fields typed as an e-mail address — anything else would
 * let a visitor choose where their own submission is mailed.
 */
export interface EmailRecipient {
  kind: 'address' | 'field';
  value: string;
}

export interface EmailActionConfig {
  to: EmailRecipient[];
  cc: EmailRecipient[];
  bcc: EmailRecipient[];
  reply_to: EmailRecipient | null;
  from_name: string | null;
  from_address: string | null;
  subject: string;
  html_template: string;
  text_template: string;
  attach_uploads: boolean;
}

export interface FormActionModel {
  id: string;
  type: FormActionType;
  label: string;
  enabled: boolean;
  on_failure: 'continue' | 'fail';
  config: Record<string, unknown>;
}

/** A `FormActionModel` narrowed to an e-mail action. */
export interface EmailActionModel extends FormActionModel {
  type: 'email';
  config: EmailActionConfig & Record<string, unknown>;
}

export interface MailToken {
  token: string;
  label: string;
  group: 'fields' | 'meta';
}

export interface MailTokenCatalog {
  tokens: MailToken[];
  address_fields: Array<{ key: string; label: string }>;
}

export interface MailPreview {
  ok: boolean;
  reason: string | null;
  to: string[];
  cc: string[];
  bcc: string[];
  from: string;
  from_name: string;
  reply_to: string | null;
  subject: string;
  html: string | null;
  text: string;
  sample_values: Record<string, unknown>;
  warnings: string[];
}

export interface FormMailTestResult {
  ok: boolean;
  stage: string;
  message: string;
  transport: string;
  webspace: string | null;
}

export interface FormUsage {
  type: 'component' | 'template' | 'page' | 'published_page';
  id: string;
  name: string;
  status: string | null;
  website_id: string | null;
  editable: boolean;
}

export interface WebFormSummary {
  id: string;
  workspace_id: string;
  /** The website the form belongs to; null for a form of the library. */
  website_id: string | null;
  /** The key of the library form a website's form was copied from. */
  library_form?: string | null;
  name: string;
  identifier: string;
  description: string | null;
  status: 'draft' | 'published';
  revision: number;
  published_at: string | null;
  submission_count: number;
  unread_count: number;
  usage_count: number;
  step_count: number;
  field_count: number;
  created_at: string;
  updated_at: string | null;
}

export interface WebForm extends WebFormSummary {
  schema: FormSchemaModel;
  settings: FormSettingsModel;
  actions: FormActionModel[];
  metadata: Record<string, unknown>;
  usages?: FormUsage[];
}

export interface FieldTypeDefinition {
  type: FieldTypeName;
  label: string;
  group: 'input' | 'datetime' | 'choice' | 'upload' | 'system';
  capabilities: FieldCapability[];
  multi_value: boolean;
  hidden: boolean;
  boolean: boolean;
  input_type: string | null;
  condition_operators: ConditionOperator[];
  requires_options: boolean;
}

export interface FormBlueprint {
  key: string;
  name: string;
  description: string;
  field_count: number;
  step_count: number;
}

export interface FormCatalog {
  schema_version: number;
  field_types: FieldTypeDefinition[];
  condition: {
    match_modes: Array<'all' | 'any'>;
    operators: ConditionOperator[];
    valueless_operators: ConditionOperator[];
  };
  action_types: Array<{ type: FormActionType; label: string; description: string; unique: boolean }>;
  email: {
    defaults: EmailActionConfig;
    recipient_kinds: EmailRecipient['kind'][];
    recipient_field_type: FieldTypeName;
    max_recipients: number;
  };
  spam: {
    levels: ProtectionLevel[];
    proof_of_work: ProofOfWorkLevel[];
    presets: Record<'recommended' | 'strict', FormSecurityModel>;
  };
  field_widths: FieldLayout['width'][];
  hidden_sources: NonNullable<FieldLayout['source']>[];
  step_indicators: FormSettingsModel['steps']['indicator'][];
  submit_target: string;
  limits: {
    max_steps: number;
    max_fields: number;
    max_fields_per_step: number;
    max_file_bytes: number;
    default_file_bytes: number;
    max_files_per_field: number;
  };
  reserved_keys: string[];
  blueprints: FormBlueprint[];
}

export interface SubmissionEntry {
  key: string;
  label: string;
  type: string;
  display: string;
  value: unknown;
  removed: boolean;
  files: Array<{ field: string; name: string; stored_name: string; mime: string; size: number; uploaded_at: string }>;
}

export interface FormSubmission {
  id: string;
  form_id: string;
  workspace_id: string;
  website_id: string | null;
  page_id: string | null;
  values: Record<string, unknown>;
  files: SubmissionEntry['files'];
  schema_revision: number;
  status: 'new' | 'read' | 'archived' | 'spam';
  read_at: string | null;
  ip_address: string | null;
  user_agent: string | null;
  referrer: string | null;
  origin: string | null;
  action_results: Array<{
    action_id: string;
    type: FormActionType;
    label: string;
    status: 'ok' | 'failed' | 'skipped';
    detail: string;
    duration_ms: number;
    at: string;
  }>;
  created_at: string;
  entries: SubmissionEntry[];
  summary: string;
}

export interface SubmissionListing {
  submissions: FormSubmission[];
  total: number;
  limit: number;
  offset: number;
  counts: Record<string, number>;
}
