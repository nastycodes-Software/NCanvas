import { runsShortcodes, withShortcodes } from './shortcodes';
import { api } from '@/lib/api';
import { host, restUrl } from '@/lib/host';
import type { ComponentDefinition, DocumentNode, PageDocument } from './document/types';
import type {
  FormActionModel,
  FormCatalog,
  FormSchemaModel,
  FormSettingsModel,
  FormSubmission,
  FormUsage,
  MailPreview,
  FormMailTestResult,
  MailTokenCatalog,
  SubmissionListing,
  WebForm,
  WebFormSummary,
} from './forms/types';
import type { ThemeDefinition } from './theme';

export interface Website {
  id: string;
  workspace_id: string;
  owner_id: number;
  name: string;
  slug: string;
  description: string | null;
  logo_url: string | null;
  favicon_url: string | null;
  status: 'draft' | 'active' | 'archived';
  primary_domain: string | null;
  default_language: string;
  supported_languages: string[];
  seo_title: string | null;
  seo_description: string | null;
  seo_meta: Record<string, unknown>;
  seo_indexing: boolean;
  template_id: string | null;
  current_version: string;
  deployment_status: 'none' | 'pending' | 'deploying' | 'deployed' | 'failed';
  last_deployed_at: string | null;
  build_config: Record<string, unknown>;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
  deleted_at: string | null;
  /** Present on list responses, so the overview can show size without a request per row. */
  page_count?: number;
  published_page_count?: number;
  /** On a single website (show, update): the optional areas it has switched on. */
  features?: WebsiteFeatures;
}

/** The optional areas of a website; its Shop and Analytics tabs show only when on. */
export interface WebsiteFeatures {
  shop: boolean;
  analytics: boolean;
}

export interface WebPage {
  id: string;
  website_id: string;
  workspace_id: string;
  parent_id: string | null;
  title: string;
  slug: string;
  path: string | null;
  description: string | null;
  template_id: string | null;
  theme_id: string | null;
  status: 'draft' | 'published';
  position: number;
  seo_title: string | null;
  seo_description: string | null;
  seo_meta: Record<string, unknown>;
  routing_meta: Record<string, unknown>;
  published_at: string | null;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
  deleted_at: string | null;
  /** The WordPress post the page is stored as. */
  post_id: number | null;
}

/**
 * Which library a file lives in.
 *
 * `website` files belong to one site. `shared` files belong to the workspace
 * and are the only ones a Page Template or a Component may reference, since
 * those are reused across websites.
 */
export type AssetScope = 'website' | 'shared';

/**
 * A file in the asset library.
 *
 * `website_id` is null for a *shared* file: one owned by the workspace and
 * usable from every website in it, and from the artifacts that are themselves
 * workspace-wide — Page Templates and Components.
 */
export interface WebAsset {
  id: string;
  website_id: string | null;
  /** Derived from `website_id`; sent by the API so the UI never has to infer it. */
  scope: AssetScope;
  workspace_id: string;
  folder_id: string | null;
  filename: string;
  original_filename: string;
  mime_type: string;
  file_size: number;
  path: string | null;
  alt: string | null;
  title: string | null;
  width: number;
  height: number;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
  deleted_at: string | null;
  /** How many pages, templates and components reference this file. */
  usage_count?: number;
}

/** Where an artifact is referenced, shared by components, forms and assets. */
export interface ArtifactUsage {
  type: string;
  id: string;
  name: string;
  status: string | null;
  website_id: string | null;
  editable: boolean;
}

export interface WebAssetFolder {
  id: string;
  website_id: string;
  workspace_id: string;
  parent_id: string | null;
  name: string;
  slug: string;
  position: number;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
  deleted_at: string | null;
}


export interface WebTemplate {
  id: string;
  workspace_id: string;
  name: string;
  identifier: string;
  description: string | null;
  thumbnail_url: string | null;
  configuration: Record<string, unknown>;
  metadata: Record<string, unknown>;
  revision: number;
  theme_id: string | null;
  is_default: boolean;
  created_at: string;
  updated_at: string | null;
  deleted_at: string | null;
  /** Present on list responses: how many artifacts were started from this template. */
  usage_count?: number;
}


/**
 * What creating a website accepts.
 *
 * A website is created from a name, and optionally from a Page Template that
 * becomes its home page — that is the whole contract. Everything else a website
 * carries (domain, languages, SEO, chrome) is edited afterwards in its own
 * settings, where the values can be real.
 */
export interface CreateWebsiteInput {
  name: string;
  slug?: string;
  description?: string | null;
  /** A real `WebTemplate` id; its document is copied onto the new home page. */
  home_template_id?: string;
}

/** A website as the module dashboard lists it: its size, publication and deployment state. */
export interface DashboardWebsite {
  id: string;
  name: string;
  slug: string;
  status: Website['status'];
  primary_domain: string | null;
  created_at: string;
  updated_at: string | null;
  page_count: number;
  published_page_count: number;
  /** Published pages whose draft moved on since they were published. */
  pages_with_unpublished_changes: number;
  webspace_count: number;
  last_deployment: { id: string; webspace_id: string; webspace_name: string; status: DeploymentStatus; at: string } | null;
  /** A webspace serves an older release than what is published. */
  release_behind: boolean;
  /** Pages never published. */
  draft_page_count: number;
  last_published_at: string | null;
  /** The last successful deployment to any enabled webspace: what visitors see. */
  live: { at: string; webspace_name: string; pages: number } | null;
  /** Where the website stands with its visitors, in one word. */
  deploy_state: 'live' | 'behind' | 'failed' | 'running' | 'never' | 'no_target';
  /** Unread submissions sent from its pages. */
  new_submissions: number;
  /** Visitors of the last 14 days (oldest first), when the website collects analytics. */
  traffic: { series: number[]; visitors: number; previous_visitors: number; pageviews: number } | null;
  /** What its shop asks of the owner, when it has one. Amounts in minor units. */
  shop: { currency: string; to_fulfil: number; awaiting_payment: number; orders_30d: number; revenue_30d: number } | null;
}

export type DashboardAttentionKind =
  | 'deployment_failed' | 'deployment_stalled' | 'webspace_test_failed' | 'release_behind' | 'no_published_pages' | 'unread_submissions'
  | 'orders_to_fulfil';

/** One thing the dashboard says needs a person; the client words it by `kind`. */
export interface DashboardAttention {
  kind: DashboardAttentionKind;
  severity: 'danger' | 'warning' | 'info';
  link: string;
  website_id?: string;
  website_name?: string;
  webspace_name?: string;
  deployment_id?: string;
  message?: string | null;
  count?: number;
}

export interface DashboardRecentPage {
  id: string;
  website_id: string;
  website_name: string;
  title: string;
  path: string;
  status: WebPage['status'];
  updated_at: string;
  has_unpublished_changes: boolean;
}

export interface DashboardRecentPublish {
  id: string;
  website_id: string;
  website_name: string;
  page_id: string | null;
  page_title: string | null;
  action: WebPublishHistory['action'];
  new_status: string;
  created_at: string;
}

export interface DashboardRecentDeployment {
  id: string;
  website_id: string;
  website_name: string;
  webspace_id: string;
  webspace_name: string;
  status: DeploymentStatus;
  files_uploaded: number;
  pages_deployed: number;
  error_message: string | null;
  at: string;
}

export interface DashboardForm {
  id: string;
  name: string;
  status: string;
  submission_count: number;
  unread_count: number;
  last_submission_at: string | null;
}

/**
 * The module dashboard in one response. The first three counts and
 * `recent_websites` are what the shell's dashboard card reads; the rest is
 * the module's own screen.
 */
export interface DashboardData {
  website_count: number;
  page_count: number;
  asset_count: number;
  recent_websites: DashboardWebsite[];
  active_website_count: number;
  published_page_count: number;
  pages_with_unpublished_changes: number;
  asset_bytes: number;
  shared_asset_count: number;
  form_count: number;
  published_form_count: number;
  submission_count: number;
  unread_submission_count: number;
  webspace_count: number;
  websites: DashboardWebsite[];
  forms: DashboardForm[];
  attention: DashboardAttention[];
  recent_pages: DashboardRecentPage[];
  recent_publishes: DashboardRecentPublish[];
  recent_deployments: DashboardRecentDeployment[];
}

/** The module's workspace-wide settings (Web → Settings). */
export interface WebModuleSettings {
  website_defaults: {
    default_language: string;
    supported_languages: string[];
    seo_indexing: boolean;
  };
  /** Where deployed pages reach this installation; empty means APP_URL. */
  runtime: {
    public_url: string;
  };
}

export interface WebComponent {
  id: string;
  workspace_id: string;
  name: string;
  identifier: string;
  category: string | null;
  description: string | null;
  icon: string | null;
  document: PageDocument;
  public_props: ComponentPublicProp[];
  slots: ComponentSlot[];
  variants: ComponentVariant[];
  revision: number;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
  deleted_at: string | null;
  /** Present on list/show responses: how many artifacts depend on this Component. */
  usage_count?: number;
}

/** An artifact that depends on a Component — what makes deletion and change safe. */
export interface ComponentUsage {
  type: 'component' | 'template' | 'page' | 'published_page';
  id: string;
  name: string;
  status: string | null;
  website_id: string | null;
  editable: boolean;
  /** How often the artifact places the Component. */
  instances?: number;
  /** The variants those instances use (`default` for the base). */
  variant_ids?: string[];
  /** For a page: its website's name and its slug. */
  website_name?: string | null;
  slug?: string | null;
}

/**
 * Where each artifact is rendered by the production renderer.
 *
 * These are navigated to, not fetched, so they live beside the API client
 * rather than in it — but they belong here so that every Builder opens the same
 * URLs and nobody has to re-derive them.
 */
function render(path: string): string {
  const url = new URL(restUrl(path));
  // A frame or a tab cannot send the nonce as a header.
  url.searchParams.set('_wpnonce', host.nonce);
  return url.toString();
}

export const webRenderUrls = {
  page: (websiteId: string, pageId: string) =>
    render(`/websites/${websiteId}/pages/${pageId}/document/render`),
  template: (templateId: string) =>
    render(withShortcodes(`/templates/${templateId}/document/render`)),
  component: (componentId: string, themeId?: string | null) =>
    render(withShortcodes(`/components/${componentId}/definition/render${themeId ? `?theme_id=${encodeURIComponent(themeId)}` : ''}`)),
  /**
   * The Component as a *still* — rendered in a theme and language without any
   * runtime script — which is what a library preview frame shows.
   */
  componentStill: (componentId: string, themeId?: string | null, locale?: string | null) => {
    const query = new URLSearchParams({ still: '1' });
    if (themeId) query.set('theme_id', themeId);
    if (locale) query.set('locale', locale);
    return render(`/components/${componentId}/definition/render?${query.toString()}`);
  },
  /** A form as a still, in the theme of the website named, else the workspace's default. */
  formStill: (formId: string, websiteId?: string | null) =>
    render(`/forms/${formId}/render${websiteId ? `?website_id=${encodeURIComponent(websiteId)}` : ''}`),
  /** The live page as the public sees it — only meaningful once published. */
  publishedPage: (page: Pick<WebPage, 'path' | 'slug'>) => new URL(page.path ?? `/${page.slug}`, host.home).toString(),
};

/**
 * An artifact that was created from a Page Template.
 *
 * Deliberately not a `ComponentUsage`: a Component is a live dependency, while
 * a template is a starting point that has already been copied. This records
 * where something came from, so the Builder can say a change reaches nothing.
 */
export interface TemplateUsage {
  type: 'page' | 'website';
  id: string;
  name: string;
  status: string | null;
  website_id: string | null;
  website_name?: string | null;
  slug?: string | null;
}

export type ComponentPublicPropType = 'string' | 'text' | 'number' | 'boolean' | 'url' | 'media' | 'enum' | 'object' | 'array' | 'json';
/**
 * Which editing mode a value belongs to.
 *
 * `content` is what an editor changes on a page — copy, links, images.
 * `design` is what a designer decides — layout, motion, geometry. A prop
 * without an explicit role is classified by what it targets (see
 * `contentModel.ts` / `ContentRole.php`).
 */
export type ContentRole = 'content' | 'design';

export interface ComponentPropSchema {
  type: ComponentPublicPropType;
  label?: string;
  role?: ContentRole;
  default?: unknown;
  options?: string[];
  properties?: Array<ComponentPropSchema & { name: string }>;
  items?: ComponentPropSchema;
}
export interface ComponentPublicProp extends ComponentPropSchema {
  name: string;
  targets: Array<{ node_id: string; prop: string }>;
}

export interface ComponentSlot { id: string; name: string; target_node_id: string }
export interface ComponentVariant {
  id: string;
  name: string;
  node_overrides: Record<string, { props?: Record<string, unknown>; styles?: Record<string, string | number> }>;
}

export interface ComponentInstanceProps {
  component_id: string;
  variant_id: string;
  public_props: Record<string, unknown>;
  slots: Record<string, DocumentNode[]>;
  local_overrides: Record<string, ComponentNodeOverride>;
}

export interface ComponentNodeOverride {
  name?: string;
  props?: Record<string, unknown>;
  /** A class string layered over the master's, as `WebComponentResolver::mergeClasses` does. */
  classes?: string;
  styles?: Record<string, string | number>;
  responsiveStyles?: DocumentNode['responsiveStyles'];
  visibility?: Partial<DocumentNode['visibility']>;
  bindings?: Record<string, unknown>;
  metadata?: Record<string, unknown>;
}

/** One named JSON document of structured content a website owns (`data.<identifier>`). */
export interface WebDataSet {
  id: string;
  website_id: string;
  workspace_id: string;
  identifier: string;
  name: string;
  description: string | null;
  data: unknown;
  schema: Record<string, unknown> | null;
  revision: number;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
}

export interface WebRedirect {
  id: string;
  website_id: string;
  workspace_id: string;
  source_path: string;
  target_path: string;
  status_code: number;
  is_active: boolean;
  hit_count: number;
  last_hit_at: string | null;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
  deleted_at: string | null;
}


/**
 * A website's external deployment target.
 *
 * The password is represented by `has_credential` and by nothing else: the API
 * has no shape that returns one, so the client has nothing to accidentally
 * render, log or send back. An empty password field on save means "keep the
 * stored one".
 */
export type WebspaceProtocol = 'ftp' | 'ftps' | 'sftp';

/**
 * SSH can authenticate with a key or an agent; the FTP family is always a
 * password. With `agent` the key never reaches NCanvas at all — it stays in
 * the operator's own SSH agent, so there is nothing here to store or to leak.
 */
export type WebspaceAuthType = 'password' | 'private_key' | 'agent' | 'certificate';

/**
 * Which engine carries SFTP.
 *
 * `phpseclib` is pure PHP and covers passwords and private keys. `openssh` is
 * the system's own `ssh`/`sftp`, and the only one that can present an OpenSSH
 * user certificate — no PHP SSH library implements those. `auto` picks the
 * pure-PHP path unless the configuration needs the other one.
 */
export type SftpEngine = 'auto' | 'phpseclib' | 'openssh';

/** How a deployed site hands a submission on. */
export type MailTransport = 'none' | 'sendmail' | 'smtp';

/** STARTTLS on the ordinary port, implicit TLS, or — deliberately — neither. */
export type SmtpEncryption = 'tls' | 'smtps' | 'none';

/**
 * What the target server can run.
 *
 * `auto` lets NCanvas decide, from what the release needs and what the server
 * was tested to do — the default, and the reason a website that gains its first
 * form still deploys without anybody reconfiguring the target.
 *
 * `static` is a deliberate refusal: this target takes file-only releases, and a
 * release needing more is blocked on purpose. `php` always builds the small,
 * dependency-free runtime a deployed form needs, whether this release uses it
 * or not.
 */
export type WebspaceRuntime = 'auto' | 'static' | 'php';

/** One thing a server either does or does not do, as the probe found it. */
export interface ServerCapability {
  capability: string;
  label: string;
  available: boolean;
  detail: string;
}

/** What a release needs from the server that will host it. */
export interface RuntimeRequirements {
  requires_php: boolean;
  requires_private_runtime: boolean;
  requires_pdo_sqlite: boolean;
  requires_mail: boolean;
  requires_file_uploads: boolean;
  form_ids: string[];
  form_count: number;
  reasons: string[];
  summary: string;
  /** What the pages call this installation for once deployed: `analytics`, `commerce`. */
  connected_services: string[];
  /** The installation address the pages will call, or null when none is configured. */
  runtime_origin: string | null;
  requires_runtime_origin: boolean;
}

/**
 * The runtime a deployment resolved to, and — when it cannot proceed — what is
 * in the way and which single action clears it.
 *
 * `blocker` distinguishes the three ways this can fail, because they need three
 * different answers: a target deliberately set to static, a server nobody has
 * checked yet, and a server that was checked and is missing something.
 */
export interface RuntimeResolution {
  mode: WebspaceRuntime;
  resolved: 'static' | 'php';
  allowed: boolean;
  blocker: 'static_only' | 'untested' | 'insufficient' | 'no_private_root' | 'no_mail_transport' | 'no_runtime_origin' | null;
  message: string | null;
  shortfall: Array<{ capability: string; label: string; detail: string }>;
  actions: Array<'test' | 'switch_auto' | 'switch_php' | 'configure_mail' | 'configure_runtime_origin'>;
  requirements: RuntimeRequirements;
  capabilities: Record<string, unknown> | null;
  capability_checklist: ServerCapability[];
}

/**
 * How much the SSH host key is trusted.
 *
 * `accept_new` is trust-on-first-use: the first key seen is pinned and any
 * later change is refused. `strict` requires the pin up front. `off` accepts
 * anything and says so.
 */
export type WebspaceHostKeyPolicy = 'strict' | 'accept_new' | 'off';

/** Whether this installation can speak a protocol, and what is missing if not. */
export interface TransportCapability {
  protocol: WebspaceProtocol;
  label: string;
  available: boolean;
  secure: boolean;
  /** Which library carries it: `ext-ftp`, `curl`, or `phpseclib` for SFTP. */
  driver: string | null;
  /**
   * Whether the transport proves who it connected to.
   *
   * False for plain FTP, which is unencrypted, and the reason FTPS runs over
   * libcurl: PHP's own FTP extension encrypts but cannot verify a certificate.
   */
  verifies_certificates: boolean;
  reasons: string[];
  remedies: string[];
}

export interface Webspace {
  id: string;
  website_id: string;
  workspace_id: string;
  name: string;
  description: string | null;
  protocol: WebspaceProtocol;
  host: string;
  port: number;
  username: string;
  authentication_type: WebspaceAuthType;
  has_credential: boolean;
  has_private_key: boolean;
  has_private_key_passphrase: boolean;
  host_key_policy: WebspaceHostKeyPolicy;
  host_key_fingerprint: string | null;
  connection_root: string;
  public_root: string;
  deployment_path: string;
  public_url: string | null;
  hosting_runtime: WebspaceRuntime;
  /** Where the deployed runtime keeps its configuration and its submissions. */
  private_root: string | null;
  /** That directory as an operator reads it; always outside the public root. */
  private_path: string | null;
  /**
   * What the server was last observed to do, from the connection test.
   *
   * Empty until somebody has looked — which is a different state from "the
   * server cannot do it", and the UI says so.
   */
  capability_checklist: ServerCapability[];
  capabilities_tested_at: string | null;
  /** A deployment the live site does not serve is a failed deployment. */
  require_verification: boolean;
  tls_verify_peer: boolean;
  tls_verify_host: boolean;
  /** Whether a private certificate authority is configured for FTPS. */
  has_tls_ca: boolean;
  /** `sha256//…` public key pin, or null. Public by nature. */
  tls_pinned_key: string | null;
  sftp_engine: SftpEngine;
  /** Whether an OpenSSH user certificate is stored for this webspace. */
  has_ssh_certificate: boolean;
  /** Whether a notification address is configured. Never the address itself. */
  has_form_delivery: boolean;
  /** Whether SMTP credentials are stored. Never the credentials. */
  has_smtp: boolean;
  /** 0 keeps uploaded files indefinitely; anything else is a retention window. */
  upload_retention_days: number;
  /** Where a deployment would write, computed from the three paths above. */
  target_path: string | null;
  passive_mode: boolean;
  write_htaccess: boolean;
  enabled: boolean;
  is_default: boolean;
  last_tested_at: string | null;
  last_test_status: 'success' | 'failed' | null;
  last_test_message: string | null;
  last_deployment_at: string | null;
  last_deployment_status: 'success' | 'failed' | null;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
}

export interface WebspacePayload {
  name: string;
  description?: string | null;
  protocol: WebspaceProtocol;
  host: string;
  port: number;
  username: string;
  authentication_type?: WebspaceAuthType;
  /** Omitted or empty keeps whatever is stored. Same for the two below. */
  password?: string;
  remove_credential?: boolean;
  private_key?: string;
  remove_private_key?: boolean;
  private_key_passphrase?: string;
  remove_private_key_passphrase?: boolean;
  host_key_policy?: WebspaceHostKeyPolicy;
  host_key_fingerprint?: string | null;
  connection_root?: string;
  public_root: string;
  deployment_path?: string;
  public_url?: string | null;
  hosting_runtime?: WebspaceRuntime;
  private_root?: string | null;
  require_verification?: boolean;
  tls_verify_peer?: boolean;
  tls_verify_host?: boolean;
  /** A PEM bundle to verify FTPS against. Omitted keeps what is stored. */
  tls_ca_certificate?: string;
  remove_tls_ca?: boolean;
  tls_pinned_key?: string | null;
  sftp_engine?: SftpEngine;
  /** The OpenSSH user certificate that goes with the private key. */
  ssh_certificate?: string;
  remove_ssh_certificate?: boolean;
  upload_retention_days?: number;
  /** Recipients are fixed here, at save time. Nothing a browser sends adds one. */
  /**
   * How this webspace sends mail — never who receives it.
   *
   * Recipients, subject and templates belong to a form's e-mail actions. The
   * server still preserves an older per-webspace recipient list so already
   * deployed sites keep working, but nothing writes one any more.
   */
  form_delivery?: {
    transport: MailTransport;
    from?: string;
    from_name?: string;
    attach_uploads?: boolean;
    max_attachment_bytes?: number;
  } | null;
  remove_form_delivery?: boolean;
  /**
   * SMTP for the deployed site's own form runtime.
   *
   * A deployment secret like every other one here: encrypted on arrival, never
   * returned, and written only into the private runtime root. An empty
   * password on an update keeps the stored one.
   */
  smtp?: {
    host: string;
    port?: number;
    encryption?: SmtpEncryption;
    username?: string;
    password?: string;
    from?: string;
    from_name?: string;
    verify_peer?: boolean;
    local_domain?: string;
  } | null;
  remove_smtp?: boolean;
  passive_mode?: boolean;
  write_htaccess?: boolean;
  enabled?: boolean;
  is_default?: boolean;
}

export type ConnectionTestStepKey =
  | 'resolve' | 'connect' | 'host_key' | 'tls' | 'authenticate'
  | 'public_root' | 'deployment_target' | 'write' | 'rename' | 'delete'
  | 'php_runtime' | 'private_root';

/**
 * What testing a mail configuration found.
 *
 * The stages are the ones that actually fail, in the order they fail in.
 * Credentials are never in the message.
 */
export interface MailTestResult {
  ok: boolean;
  stage: 'configuration' | 'transport' | 'connect' | 'tls' | 'authenticate' | 'sender' | 'recipient' | 'deliver';
  message: string;
  transport: MailTransport;
}

export interface OpenSshStatus {
  available: boolean;
  driver: string | null;
  reasons: string[];
  remedies: string[];
}

export interface ConnectionTestStep {
  key: ConnectionTestStepKey;
  label: string;
  status: 'pending' | 'ok' | 'failed' | 'skipped' | 'warning';
  message: string | null;
}

export interface ConnectionTestResult {
  ok: boolean;
  reason: string | null;
  message: string;
  detail: string | null;
  /** A changed host key is a security failure, not an outage; the UI says so. */
  security: boolean;
  host_key: { fingerprint: string; algorithm: string } | null;
  target_path: string | null;
  steps: ConnectionTestStep[];
}

export interface DeploymentStep {
  key: string;
  label: string;
  status: 'running' | 'ok' | 'failed';
  message: string | null;
  started_at: string | null;
  finished_at: string | null;
}

/**
 * How a deployment ended.
 *
 * `failed_verification` is its own outcome on purpose: the files reached the
 * server but the live site did not answer with them, which is not a success
 * with a footnote — it means nobody has seen the new release.
 */
export type DeploymentStatus =
  | 'queued' | 'pending' | 'running' | 'success' | 'failed' | 'failed_verification' | 'cancelled';

/** What the deployed URL answered when it was asked for this release. */
export interface DeploymentVerification {
  url: string;
  status: number | null;
  ok: boolean;
  message: string;
  /** The release marker is compared by content: a 200 alone proves nothing. */
  marker_matched: boolean;
}

/**
 * Real progress, in files.
 *
 * `total` is null until the release has been built and compared with what the
 * server already has — until then nobody knows how many files there are, so
 * the UI says "preparing" rather than inventing a percentage.
 */
export interface DeploymentProgress {
  done: number;
  total: number | null;
  phase: string;
}

export interface WebspaceDeployment {
  id: string;
  webspace_id: string;
  website_id: string;
  workspace_id: string;
  author_id: string | null;
  status: DeploymentStatus;
  started_at: string | null;
  finished_at: string | null;
  files_uploaded: number;
  files_deleted: number;
  /** Files the server already had, byte for byte, and which were not re-sent. */
  files_skipped: number;
  bytes_uploaded: number;
  pages_deployed: number;
  revision_fingerprint: string | null;
  /** The identity of the transferred bytes; identical builds share it. */
  artifact_fingerprint: string | null;
  /**
   * Which build of the standalone runtime this deployment left on the webspace.
   *
   * Null for a static target, which has no runtime. A later release can compare
   * it to tell "the website changed" from "the runtime changed".
   */
  runtime_version: string | null;
  revisions: Array<{ page_id: string; revision_id: string; path: string; title: string }>;
  steps: DeploymentStep[];
  verification: DeploymentVerification | Record<string, never>;
  attempts: number;
  heartbeat_at: string | null;
  progress: DeploymentProgress;
  error_message: string | null;
  target_path: string | null;
  public_url: string | null;
  metadata: Record<string, unknown>;
  created_at: string;
}

/** Whether the website has anything published that a deployment could carry. */
export interface PublishedState {
  deployable: boolean;
  reason: string | null;
  published_pages: number;
  total_pages: number;
  revision_fingerprint: string | null;
}

export interface WebPublishHistory {
  id: string;
  website_id: string;
  workspace_id: string;
  page_id: string | null;
  document_revision_id: string | null;
  author_id: string;
  action: 'publish' | 'unpublish' | 'restore' | 'rollback';
  previous_status: string | null;
  new_status: string;
  published_at: string | null;
  scheduled_at: string | null;
  metadata: Record<string, unknown>;
  created_at: string;
}

// Managed forms own their canonical schema in lib/forms; the API surface simply
// re-exports it so callers have one definition of the wire format.
export type {
  FormActionModel,
  FormActionType,
  FormBlueprint,
  FormCatalog,
  FormFieldModel,
  FormSchemaModel,
  FormSettingsModel,
  FormStepModel,
  FormSubmission,
  FormUsage,
  SubmissionEntry,
  SubmissionListing,
  WebForm,
  WebFormSummary,
} from './forms/types';

export interface RenderedPage {
  website: Website;
  page: WebPage;
  html: string;
}

export interface WebTheme {
  id: string;
  workspace_id: string;
  name: string;
  identifier: string;
  description: string | null;
  thumbnail_url: string | null;
  version: string;
  definition: ThemeDefinition;
  resolved_definition?: ThemeDefinition;
  is_default: boolean;
  enabled: boolean;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
  deleted_at: string | null;
}

export interface WebThemeInput {
  name?: string;
  identifier?: string;
  description?: string | null;
  version?: string;
  definition?: ThemeDefinition;
}

export interface WebFontFace {
  id: string;
  workspace_id: string;
  family_id: string;
  family: string;
  weight: number;
  style: 'normal' | 'italic' | 'oblique';
  format: string;
  storage_path: string;
  public_url: string;
  subset: string;
  unicode_range: string | null;
  source_metadata: Record<string, unknown>;
  metadata: Record<string, unknown>;
  hash: string;
  size: number;
  mime: string;
  created_at: string;
  updated_at: string | null;
}

export interface WebFontFamily {
  id: string;
  workspace_id: string;
  source: 'google' | 'upload' | string;
  family: string;
  fallback_stack: string;
  status: string;
  license: Record<string, unknown>;
  provider: Record<string, unknown>;
  metadata: Record<string, unknown>;
  faces: WebFontFace[];
  created_at: string;
  updated_at: string | null;
}

export interface GoogleFontCatalogEntry {
  family: string;
  category: string;
  variants: string[];
  subsets: string[];
}

export interface WebFontUploadInput {
  family: string;
  weight: number;
  style: WebFontFace['style'];
  subset?: string;
  fallback_stack?: string;
  license?: Record<string, unknown>;
  metadata?: Record<string, unknown>;
}

export interface WebWebsiteTheme {
  id: string;
  website_id: string;
  workspace_id: string;
  theme_id: string;
  overrides: Record<string, unknown>;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
}

export interface WebMenu {
  id: string;
  website_id: string;
  workspace_id: string;
  name: string;
  identifier: string;
  description: string | null;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
  deleted_at: string | null;
}

export interface WebMenuItem {
  id: string;
  menu_id: string;
  website_id: string;
  workspace_id: string;
  parent_id: string | null;
  label: string;
  url: string | null;
  page_id: string | null;
  position: number;
  target: string;
  css_class: string | null;
  is_active: boolean;
  metadata: Record<string, unknown>;
  created_at: string;
  updated_at: string | null;
  deleted_at: string | null;
}

/** The page a menu item points at, as the tree endpoint resolves it. */
export interface MenuItemPageRef {
  id: string;
  title: string;
  slug: string;
  path: string;
  status: string;
}

/**
 * One node of the management view of a menu.
 *
 * `page` is null both for a URL link and for a page link whose page no longer
 * exists — `item.page_id` tells the two apart, which is what lets the editor
 * flag a broken reference instead of showing a bare id.
 */
export interface MenuItemTree {
  item: WebMenuItem;
  children: MenuItemTree[];
  page: MenuItemPageRef | null;
}

/** A menu resolved for rendering: what a nav element actually shows. */
export interface RenderableMenuItem {
  id: string;
  label: string;
  url: string;
  page_id: string | null;
  target: string;
  css_class: string | null;
  children: RenderableMenuItem[];
}

export interface RenderableMenu {
  id: string;
  identifier: string;
  name: string;
  items: RenderableMenuItem[];
}


export interface RenderedPageHtml {
  html: string;
}

/**
 * A page's SEO as the renderer resolved it — the values that reach the
 * document's head, plus what a person reading them needs and a `<head>` has no
 * room for: where each value came from, and whether the page is indexable.
 */
export interface ResolvedPageSeo {
  /** What the `<title>` says: the page's SEO title, or its title. */
  title: string | null;
  description: string | null;
  /** The page's own title, so the overview can say when the SEO title is inherited from it. */
  page_title: string | null;
  /** Root-relative path of the page in the previewed language. */
  path: string;
  /** Absolute address when the website names a domain, the path otherwise. */
  url: string;
  canonical_url: string | null;
  robots: string | null;
  /** Published *and* allowed to be indexed by the website's own switch. */
  indexable: boolean;
  is_published: boolean;
  site_indexing: boolean;
  site_name: string | null;
  site_origin: string | null;
  site_host: string | null;
  favicon_url: string | null;
  og_title: string | null;
  og_description: string | null;
  /** Root-relative reference to the managed share image; resolve it before display. */
  og_image: string | null;
  og_image_source: 'page' | 'website' | 'none';
  title_source: 'page' | 'page_title';
  description_source: 'page' | 'page_description' | 'none';
  locale: string;
  alternates: Array<{ locale: string; url: string }>;
}

/** What an address inside a website resolves to. */
export interface RouteResolution {
  status: 'page' | 'not_found';
  /** The path that was looked up, after any redirect. */
  path: string;
  requested_path: string;
  /** The language prefix the address carried, when it carried one. */
  locale: string | null;
  hash: string;
  query: string;
  redirected_from: string | null;
  redirect_status: number | null;
  page: {
    id: string;
    title: string;
    slug: string;
    path: string;
    status: 'draft' | 'published';
    is_published: boolean;
  } | null;
}

export interface PublicationState {
  draft_revision: number;
  published_revision_id: string | null;
  published_source_revision: number | null;
  is_published: boolean;
  has_unpublished_changes: boolean;
}

export interface WebPageDocumentRevision {
  id: string;
  page_id: string;
  website_id: string;
  workspace_id: string;
  source_revision: number;
  document: { version: number; root: DocumentNode };
  author_id: string | null;
  created_at: string;
}

/**
 * The asset library endpoint for one scope.
 *
 * The shared library has no website in its address, which is exactly what makes
 * a shared file's URL reusable: nothing in it names a site.
 */
function assetScopeUrl(websiteId: string | null): string {
  return websiteId ? `/api/v1/web/websites/${websiteId}/assets` : '/api/v1/web/assets';
}

export const webApi = {
  // Dashboard
  getDashboard: () =>
    api.get<{ dashboard: DashboardData }>('/api/v1/web/dashboard'),

  // ── Module settings & data (Web → Settings) ───────────────
  getSettings: () => api.get<{ settings: WebModuleSettings }>('/api/v1/web/settings'),
  updateSettings: (data: Partial<{ [K in keyof WebModuleSettings]: Partial<WebModuleSettings[K]> }>) =>
    api.put<{ settings: WebModuleSettings }>('/api/v1/web/settings', data),

  /**
   * What the server knows about where the installation is reachable. The
   * Builder canvas resolves managed asset references against
   * `asset_base_url`; see `lib/assets.ts`.
   */
  getEnvironment: () =>
    api.get<{ asset_base_url: string | null; managed_asset_prefixes: string[] }>('/api/v1/web/environment'),

  // ── Document Engine ────────────────────────────────────────
  getDocumentCatalog: () =>
    api.get<{ components: ComponentDefinition[] }>('/api/v1/web/document/catalog'),

  getDocument: (websiteId: string, pageId: string) =>
    api.get<{
      document: { version: number; root: DocumentNode };
      revision: number;
      migrated_from_legacy: boolean;
      components: ComponentDefinition[];
      publication: Omit<PublicationState, 'draft_revision'>;
      theme_id: string | null;
      theme_definition: ThemeDefinition;
      binding_context: Record<string, unknown>;
    }>(`/api/v1/web/websites/${websiteId}/pages/${pageId}/document`),

  saveDocument: (
    websiteId: string,
    pageId: string,
    document: { version: number; root: DocumentNode },
    expectedRevision: number,
  ) =>
    api.put<{ revision: number; message: string }>(
      `/api/v1/web/websites/${websiteId}/pages/${pageId}/document`,
      { document, expected_revision: expectedRevision },
    ),

  renderDocumentPage: (websiteId: string, pageId: string) =>
    fetch(webRenderUrls.page(websiteId, pageId))
      .then((res) => (res.ok ? res.text() : Promise.reject(new Error(String(res.status))))),

  search: (query: string, limit = 10) =>
    api.get<{ results: Record<string, unknown[]> }>(`/api/v1/web/search?q=${encodeURIComponent(query)}&limit=${limit}`),

  // Websites
  listWebsites: () =>
    api.get<{ websites: Website[] }>('/api/v1/web/websites'),

  getWebsite: (id: string) =>
    api.get<{ website: Website }>(`/api/v1/web/websites/${id}`),

  /** The templates, components and forms a website uses (directly, through its templates, nested). */
  getWebsiteLibrary: (id: string) =>
    api.get<{ template_ids: string[]; component_ids: string[]; form_ids: string[] }>(`/api/v1/web/websites/${id}/library`),

  updateWebsite: (id: string, data: Partial<Website>) =>
    api.put<{ website: Website }>(`/api/v1/web/websites/${id}`, data),

  // Pages
  listPages: (websiteId: string) =>
    api.get<{ pages: WebPage[] }>(`/api/v1/web/websites/${websiteId}/pages`),

  getPage: (websiteId: string, id: string) =>
    api.get<{ page: WebPage }>(`/api/v1/web/websites/${websiteId}/pages/${id}`),

  createPage: (websiteId: string, data: Partial<WebPage>) =>
    api.post<{ page: WebPage }>(`/api/v1/web/websites/${websiteId}/pages`, data),

  updatePage: (websiteId: string, id: string, data: Partial<WebPage>) =>
    api.put<{ page: WebPage }>(`/api/v1/web/websites/${websiteId}/pages/${id}`, data),

  deletePage: (websiteId: string, id: string) =>
    api.del(`/api/v1/web/websites/${websiteId}/pages/${id}`),

  publishPage: (websiteId: string, id: string, expectedRevision?: number) =>
    api.post<{ publication: PublicationState }>(`/api/v1/web/websites/${websiteId}/pages/${id}/publish`, {
      expected_revision: expectedRevision,
    }),

  listPageRevisions: (websiteId: string, pageId: string) =>
    api.get<{ revisions: WebPageDocumentRevision[]; publication: PublicationState }>(`/api/v1/web/websites/${websiteId}/pages/${pageId}/revisions`),
  restorePageRevision: (websiteId: string, pageId: string, revisionId: string, expectedRevision: number) =>
    api.post<{ publication: PublicationState }>(`/api/v1/web/websites/${websiteId}/pages/${pageId}/revisions/${revisionId}/restore`, { expected_revision: expectedRevision }),
  rollbackPageRevision: (websiteId: string, pageId: string, revisionId: string, expectedPublishedRevisionId: string | null) =>
    api.post<{ publication: PublicationState }>(`/api/v1/web/websites/${websiteId}/pages/${pageId}/revisions/${revisionId}/rollback`, { expected_published_revision_id: expectedPublishedRevisionId }),

  duplicatePage: (websiteId: string, id: string) =>
    api.post<{ page: WebPage }>(`/api/v1/web/websites/${websiteId}/pages/${id}/duplicate`),

  movePage: (websiteId: string, id: string, data: { parent_id?: string; position: number }) =>
    api.post<{ page: WebPage }>(`/api/v1/web/websites/${websiteId}/pages/${id}/move`, data),

  // Assets. Every call takes the library to act on: a website id, or null for
  // the workspace's shared library.
  listAssets: (websiteId: string | null) =>
    api.get<{ assets: WebAsset[] }>(`${assetScopeUrl(websiteId)}`),

  /** Everything a document authored in this scope may reference. */
  listAvailableAssets: (websiteId: string | null) =>
    api.get<{ assets: WebAsset[] }>(`${assetScopeUrl(websiteId)}/available`),

  getAsset: (websiteId: string | null, id: string) =>
    api.get<{ asset: WebAsset; usages: ArtifactUsage[] }>(`${assetScopeUrl(websiteId)}/${id}`),

  getAssetUsages: (websiteId: string | null, id: string) =>
    api.get<{ usages: ArtifactUsage[] }>(`${assetScopeUrl(websiteId)}/${id}/usages`),

  uploadAsset: (
    websiteId: string | null,
    file: File,
    opts?: { folder_id?: string | null; alt?: string | null; title?: string | null },
  ) => {
    const formData = new FormData();
    formData.append('file', file);
    if (opts?.folder_id) formData.append('folder_id', opts.folder_id);
    if (opts?.alt) formData.append('alt', opts.alt);
    if (opts?.title) formData.append('title', opts.title);

    return api.upload<{ asset: WebAsset; url: string }>(`${assetScopeUrl(websiteId)}/upload`, formData);
  },

  updateAsset: (websiteId: string | null, id: string, data: Partial<WebAsset>) =>
    api.put<{ asset: WebAsset }>(`${assetScopeUrl(websiteId)}/${id}`, data),

  deleteAsset: (websiteId: string | null, id: string) =>
    api.del(`${assetScopeUrl(websiteId)}/${id}`),

  listFolders: (websiteId: string) =>
    api.get<{ folders: WebAssetFolder[] }>(`/api/v1/web/websites/${websiteId}/folders`),

  createFolder: (websiteId: string, data: Partial<WebAssetFolder>) =>
    api.post<{ folder: WebAssetFolder }>(`/api/v1/web/websites/${websiteId}/folders`, data),

  deleteFolder: (websiteId: string, folderId: string) =>
    api.del(`/api/v1/web/websites/${websiteId}/folders/${folderId}`),

  // Templates
  listTemplates: () =>
    api.get<{ templates: WebTemplate[] }>('/api/v1/web/templates'),

  getTemplate: (id: string) =>
    api.get<{ template: WebTemplate }>(`/api/v1/web/templates/${id}`),

  createTemplate: (data: Partial<WebTemplate>) =>
    api.post<{ template: WebTemplate }>('/api/v1/web/templates', data),

  updateTemplate: (id: string, data: Partial<WebTemplate>) =>
    api.put<{ template: WebTemplate }>(`/api/v1/web/templates/${id}`, data),

  deleteTemplate: (id: string) =>
    api.del(`/api/v1/web/templates/${id}`),

  duplicateTemplate: (id: string) =>
    api.post<{ template: WebTemplate }>(`/api/v1/web/templates/${id}/duplicate`),

  exportTemplate: (id: string) =>
    api.get<{ export: Record<string, unknown> }>(`/api/v1/web/templates/${id}/export`),

  importTemplate: (data: Record<string, unknown>) =>
    api.post<{ template: WebTemplate }>('/api/v1/web/templates/import', data),

  getTemplateDocument: (id: string) =>
    api.get<{ document: PageDocument; revision: number }>(`/api/v1/web/templates/${id}/document`),
  saveTemplateDocument: (id: string, document: PageDocument, expectedRevision: number) =>
    api.put<{ document: PageDocument; revision: number }>(`/api/v1/web/templates/${id}/document`, { document, expected_revision: expectedRevision }),
  getTemplateUsages: (id: string) =>
    api.get<{ usages: TemplateUsage[] }>(`/api/v1/web/templates/${id}/usages`),

  // Components
  listComponents: () => api.get<{ components: WebComponent[] }>('/api/v1/web/components'),
  getComponent: (id: string) => api.get<{ component: WebComponent; usages: ComponentUsage[] }>(`/api/v1/web/components/${id}`),
  getComponentUsages: (id: string) => api.get<{ usages: ComponentUsage[] }>(`/api/v1/web/components/${id}/usages`),
  duplicateComponent: (id: string, name?: string) =>
    api.post<{ component: WebComponent }>(`/api/v1/web/components/${id}/duplicate`, name ? { name } : {}),
  createComponent: (data: Partial<WebComponent>) => api.post<{ component: WebComponent }>('/api/v1/web/components', data),
  updateComponent: (id: string, data: Partial<WebComponent>) => api.put<{ component: WebComponent }>(`/api/v1/web/components/${id}`, data),
  deleteComponent: (id: string) => api.del(`/api/v1/web/components/${id}`),
  getComponentDefinition: (id: string) => api.get<{
    document: PageDocument;
    public_props: ComponentPublicProp[];
    slots: ComponentSlot[];
    variants: ComponentVariant[];
    revision: number;
  }>(`/api/v1/web/components/${id}/definition`),
  saveComponentDefinition: (id: string, data: {
    document: PageDocument;
    public_props: ComponentPublicProp[];
    slots: ComponentSlot[];
    variants: ComponentVariant[];
    expected_revision: number;
  }) => api.put<{ component: WebComponent; revision: number }>(`/api/v1/web/components/${id}/definition`, data),

  // Publishing
  unpublishPage: (websiteId: string, pageId: string) =>
    api.post<{ publication: PublicationState }>(`/api/v1/web/websites/${websiteId}/pages/${pageId}/unpublish`),
  publishWebsite: (websiteId: string) =>
    api.post<{ pages: PublicationState[]; message: string }>(`/api/v1/web/websites/${websiteId}/publish`),
  getPublishHistory: (websiteId: string) =>
    api.get<{ history: WebPublishHistory[] }>(`/api/v1/web/websites/${websiteId}/publish-history`),
  getPagePublishHistory: (websiteId: string, pageId: string) =>
    api.get<{ history: WebPublishHistory[] }>(`/api/v1/web/websites/${websiteId}/pages/${pageId}/publish-history`),

  // Routing
  // Data sets — structured content bound through `data.<identifier>`
  listDataSets: (websiteId: string) =>
    api.get<{ data_sets: WebDataSet[] }>(`/api/v1/web/websites/${websiteId}/data`),
  getDataSet: (websiteId: string, id: string) =>
    api.get<{ data_set: WebDataSet }>(`/api/v1/web/websites/${websiteId}/data/${id}`),
  createDataSet: (websiteId: string, data: { identifier: string; name: string; description?: string | null; data: unknown; schema?: unknown }) =>
    api.post<{ data_set: WebDataSet }>(`/api/v1/web/websites/${websiteId}/data`, data),
  updateDataSet: (websiteId: string, id: string, data: { name?: string; identifier?: string; description?: string | null; data?: unknown; schema?: unknown; expected_revision?: number }) =>
    api.put<{ data_set: WebDataSet }>(`/api/v1/web/websites/${websiteId}/data/${id}`, data),
  deleteDataSet: (websiteId: string, id: string) =>
    api.del(`/api/v1/web/websites/${websiteId}/data/${id}`),

  listRedirects: (websiteId: string) =>
    api.get<{ redirects: WebRedirect[] }>(`/api/v1/web/websites/${websiteId}/redirects`),
  createRedirect: (websiteId: string, data: Partial<WebRedirect>) =>
    api.post<{ redirect: WebRedirect }>(`/api/v1/web/websites/${websiteId}/redirects`, data),
  updateRedirect: (websiteId: string, id: string, data: Partial<WebRedirect>) =>
    api.put<{ redirect: WebRedirect }>(`/api/v1/web/websites/${websiteId}/redirects/${id}`, data),
  deleteRedirect: (websiteId: string, id: string) =>
    api.del(`/api/v1/web/websites/${websiteId}/redirects/${id}`),
  getSitemap: (websiteId: string) =>
    api.get<{ sitemap: Array<{ url: string; lastmod: string; changefreq: string; priority: number }> }>(`/api/v1/web/websites/${websiteId}/sitemap`),
  getRobots: (websiteId: string) =>
    api.get<{ robots: string }>(`/api/v1/web/websites/${websiteId}/robots`),

  // Forms — one website's own, or (without one) the form library's
  getFormCatalog: () => api.get<FormCatalog>('/api/v1/web/forms/catalog'),
  listForms: () => api.get<{ forms: WebFormSummary[] }>('/api/v1/web/forms'),
  getForm: (id: string) => api.get<{ form: WebForm }>(`/api/v1/web/forms/${id}`),
  createForm: (data: { name: string; description?: string | null; blueprint?: string; website_id?: string | null }) =>
    api.post<{ form: WebForm }>('/api/v1/web/forms', data),
  updateForm: (id: string, data: { name?: string; identifier?: string; description?: string | null }) =>
    api.put<{ form: WebForm }>(`/api/v1/web/forms/${id}`, data),
  saveFormDefinition: (
    id: string,
    data: { schema?: FormSchemaModel; settings?: FormSettingsModel; actions?: FormActionModel[]; expected_revision: number },
  ) => api.put<{ form: WebForm }>(`/api/v1/web/forms/${id}/definition`, data),
  // E-mail delivery. `previewEmail` renders and sends nothing; `sendTestEmail`
  // is the one call in the studio that reaches outside the installation, and it
  // goes only to the address the author typed.
  getFormEmailTokens: (id: string) => api.get<MailTokenCatalog>(`/api/v1/web/forms/${id}/email/tokens`),
  getFormMailWebspaces: (id: string) =>
    api.get<{ webspaces: Array<{ id: string; name: string; website_id: string; is_default: boolean }> }>(
      `/api/v1/web/forms/${id}/email/webspaces`,
    ),
  previewFormEmail: (id: string, action: Record<string, unknown>, sampleValues?: Record<string, unknown>) =>
    api.post<MailPreview>(`/api/v1/web/forms/${id}/email/preview`, { action, sample_values: sampleValues ?? {} }),
  sendTestFormEmail: (
    id: string,
    data: { action: Record<string, unknown>; recipient: string; webspace_id?: string; sample_values?: Record<string, unknown> },
  ) => api.post<FormMailTestResult>(`/api/v1/web/forms/${id}/email/test`, data),
  publishForm: (id: string) => api.post<{ form: WebForm }>(`/api/v1/web/forms/${id}/publish`, {}),
  unpublishForm: (id: string) => api.post<{ form: WebForm }>(`/api/v1/web/forms/${id}/unpublish`, {}),
  duplicateForm: (id: string, name?: string) => api.post<{ form: WebForm }>(`/api/v1/web/forms/${id}/duplicate`, name ? { name } : {}),
  /** Copy a form to a website, or with null into the library. */
  copyForm: (id: string, websiteId: string | null) =>
    api.post<{ form: WebForm }>(`/api/v1/web/forms/${id}/duplicate`, { website_id: websiteId }),
  deleteForm: (id: string, deleteSubmissions = false) =>
    api.del(`/api/v1/web/forms/${id}${deleteSubmissions ? '?delete_submissions=1' : ''}`),
  getFormUsages: (id: string) => api.get<{ usages: FormUsage[] }>(`/api/v1/web/forms/${id}/usages`),
  getFormPreview: (id: string, themeId?: string | null) =>
    api.get<{ html: string; css: string; theme_id: string | null }>(
      `/api/v1/web/forms/${id}/preview${themeId ? `?theme_id=${encodeURIComponent(themeId)}` : ''}`,
    ),

  renderWordPress: (kind: string, code: string) => api.post<{ html: string }>('/api/v1/web/wordpress-element', { kind, code, shortcodes: runsShortcodes() }),

  // Form submissions
  listFormSubmissions: (id: string, params: { status?: string | null; search?: string | null; limit?: number; offset?: number } = {}) => {
    const query = new URLSearchParams();
    if (params.status) query.set('status', params.status);
    if (params.search) query.set('search', params.search);
    if (params.limit != null) query.set('limit', String(params.limit));
    if (params.offset != null) query.set('offset', String(params.offset));
    const suffix = query.toString();
    return api.get<SubmissionListing>(`/api/v1/web/forms/${id}/submissions${suffix ? `?${suffix}` : ''}`);
  },
  getFormSubmission: (id: string, submissionId: string) =>
    api.get<{ submission: FormSubmission }>(`/api/v1/web/forms/${id}/submissions/${submissionId}`),
  updateFormSubmission: (id: string, submissionId: string, data: { status: FormSubmission['status'] }) =>
    api.put<{ submission: FormSubmission }>(`/api/v1/web/forms/${id}/submissions/${submissionId}`, data),
  deleteFormSubmission: (id: string, submissionId: string) =>
    api.del(`/api/v1/web/forms/${id}/submissions/${submissionId}`),
  deleteFormSubmissions: (id: string, ids: string[]) =>
    api.post<{ deleted: number }>(`/api/v1/web/forms/${id}/submissions/delete`, { ids }),
  exportFormSubmissions: (id: string) => api.download(`/api/v1/web/forms/${id}/submissions/export`),
  formSubmissionFileUrl: (id: string, submissionId: string, storedName: string) =>
    render(`/forms/${id}/submissions/${submissionId}/files/${encodeURIComponent(storedName)}`),

  // Rendering
  renderPage: (websiteId: string, pageId: string) =>
    api.get<{ rendered: RenderedPage }>(`/api/v1/web/websites/${websiteId}/render/pages/${pageId}`),
  renderWebsite: (websiteId: string) =>
    api.get<{ rendered: { pages: RenderedPage[]; sitemap: string; robots: string } }>(`/api/v1/web/websites/${websiteId}/render`),
  previewPage: (websiteId: string, pageId: string) =>
    api.get<{ preview: { html: string; css: string } }>(`/api/v1/web/websites/${websiteId}/preview/${pageId}`),

  // Public API (no auth)
  publicPageData: (websiteId: string, pageId: string) =>
    api.get<{ page: WebPage; document_revision: WebPageDocumentRevision }>(`/api/v1/web/public/websites/${websiteId}/pages/${pageId}`),
  publicWebsiteData: (websiteId: string) =>
    api.get<{ website: Website; pages: WebPage[] }>(`/api/v1/web/public/websites/${websiteId}`),
  publicRenderedPage: (websiteId: string, pageSlug: string) =>
    api.get<{ html: string; css: string }>(`/api/v1/web/public/websites/${websiteId}/pages/slug/${pageSlug}`),

  // Themes
  listThemes: () => api.get<{ themes: WebTheme[] }>('/api/v1/web/themes'),
  getTheme: (id: string) => api.get<{ theme: WebTheme }>(`/api/v1/web/themes/${id}`),
  createTheme: (data: WebThemeInput) => api.post<{ theme: WebTheme }>('/api/v1/web/themes', data),
  updateTheme: (id: string, data: WebThemeInput) => api.put<{ theme: WebTheme }>(`/api/v1/web/themes/${id}`, data),
  deleteTheme: (id: string) => api.del(`/api/v1/web/themes/${id}`),
  setDefaultTheme: (id: string) => api.post(`/api/v1/web/themes/${id}/default`),
  toggleThemeEnabled: (id: string) => api.post<{ theme: WebTheme }>(`/api/v1/web/themes/${id}/toggle-enabled`),
  exportTheme: (id: string) => api.get<{ export: Record<string, unknown> }>(`/api/v1/web/themes/${id}/export`),
  importTheme: (data: Record<string, unknown>) => api.post<{ theme: WebTheme }>('/api/v1/web/themes/import', data),
  listEnabledThemes: () => api.get<{ themes: WebTheme[] }>('/api/v1/web/themes/enabled'),
  seedThemes: () => api.post('/api/v1/web/themes/seed'),
  getWebsiteTheme: (websiteId: string) => api.get<{ website_theme: WebWebsiteTheme | null; effective_styles: Record<string, unknown> }>(`/api/v1/web/websites/${websiteId}/theme`),
  updateWebsiteTheme: (websiteId: string, data: { overrides: Record<string, unknown> }) => api.put<{ website_theme: WebWebsiteTheme }>(`/api/v1/web/websites/${websiteId}/theme`, data),
  applyTheme: (websiteId: string, themeId: string, overrides?: Record<string, unknown>) => api.post<{ website_theme: WebWebsiteTheme }>(`/api/v1/web/websites/${websiteId}/theme/${themeId}`, { overrides }),

  // Font library
  listFonts: () => api.get<{ fonts: WebFontFamily[] }>('/api/v1/web/fonts'),
  searchFontCatalog: (query = '', limit = 20) => api.get<{ fonts: GoogleFontCatalogEntry[] }>(`/api/v1/web/fonts/catalog?query=${encodeURIComponent(query)}&limit=${limit}`),
  importFont: (data: { family: string; variants: Array<string | { weight: number; style: WebFontFace['style'] }>; subset: string; fallback_stack?: string }) =>
    api.post<{ font: WebFontFamily }>('/api/v1/web/fonts/import', data),
  uploadFont: (file: File, data: WebFontUploadInput) => {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('family', data.family);
    formData.append('weight', String(data.weight));
    formData.append('style', data.style);
    if (data.subset) formData.append('subset', data.subset);
    if (data.fallback_stack) formData.append('fallback_stack', data.fallback_stack);
    if (data.license) formData.append('license', JSON.stringify(data.license));
    if (data.metadata) formData.append('metadata', JSON.stringify(data.metadata));
    return api.upload<{ font: WebFontFamily }>('/api/v1/web/fonts/upload', formData);
  },
  deleteFont: (familyId: string) => api.del(`/api/v1/web/fonts/${familyId}`),

  // Navigation
  listMenus: (websiteId: string) => api.get<{ menus: WebMenu[] }>(`/api/v1/web/websites/${websiteId}/menus`),
  getMenu: (websiteId: string, id: string) => api.get<{ menu: WebMenu }>(`/api/v1/web/websites/${websiteId}/menus/${id}`),
  createMenu: (websiteId: string, data: Partial<WebMenu>) => api.post<{ menu: WebMenu }>(`/api/v1/web/websites/${websiteId}/menus`, data),
  updateMenu: (websiteId: string, id: string, data: Partial<WebMenu>) => api.put<{ menu: WebMenu }>(`/api/v1/web/websites/${websiteId}/menus/${id}`, data),
  deleteMenu: (websiteId: string, id: string) => api.del(`/api/v1/web/websites/${websiteId}/menus/${id}`),
  listMenuItems: (websiteId: string, menuId: string) => api.get<{ items: WebMenuItem[] }>(`/api/v1/web/websites/${websiteId}/menus/${menuId}/items`),
  createMenuItem: (websiteId: string, menuId: string, data: Partial<WebMenuItem>) => api.post<{ item: WebMenuItem }>(`/api/v1/web/websites/${websiteId}/menus/${menuId}/items`, data),
  updateMenuItem: (websiteId: string, menuId: string, id: string, data: Partial<WebMenuItem>) => api.put<{ item: WebMenuItem }>(`/api/v1/web/websites/${websiteId}/menus/${menuId}/items/${id}`, data),
  deleteMenuItem: (websiteId: string, menuId: string, id: string) => api.del(`/api/v1/web/websites/${websiteId}/menus/${menuId}/items/${id}`),
  reorderMenuItems: (websiteId: string, menuId: string, itemIds: string[]) => api.post(`/api/v1/web/websites/${websiteId}/menus/${menuId}/items/reorder`, { item_ids: itemIds }),
  getMenuTree: (websiteId: string, menuId: string) => api.get<{ tree: MenuItemTree[] }>(`/api/v1/web/websites/${websiteId}/menus/${menuId}/tree`),
  generateMenuFromPages: (websiteId: string) => api.post<{ menu: WebMenu }>(`/api/v1/web/websites/${websiteId}/menus/generate`),
  /** Resolved items for one menu, in the shape the renderer uses. */
  getRenderedMenu: (websiteId: string, identifier: string) =>
    api.get<{ menu: RenderableMenu }>(`/api/v1/web/websites/${websiteId}/navigation/${identifier}`),
  /** Every menu of this website, resolved, keyed by identifier — what the canvas draws. */
  getRenderableMenus: (websiteId: string, locale?: string) =>
    api.get<{ menus: Record<string, RenderableMenu> }>(`/api/v1/web/websites/${websiteId}/navigation${locale ? `?locale=${encodeURIComponent(locale)}` : ''}`),

  // Rendering - HTML
  // `locale` renders one of the website's other languages; the preview stays on
  // its own route either way, because the document is rendered in preview mode.
  renderPageHtml: (websiteId: string, pageId: string, locale?: string) => api.get<RenderedPageHtml>(withShortcodes(`/api/v1/web/websites/${websiteId}/render/pages/${pageId}/html${locale ? `?locale=${encodeURIComponent(locale)}` : ''}`)),
  renderPageHtmlForEditor: (websiteId: string, pageId: string) => api.get<RenderedPageHtml>(`/api/v1/web/websites/${websiteId}/render/pages/${pageId}/editor`),

  /** The SEO a page resolves to, as the renderer resolves it. */
  getPageSeo: (websiteId: string, pageId: string, locale?: string) =>
    api.get<{ seo: ResolvedPageSeo }>(`/api/v1/web/websites/${websiteId}/render/pages/${pageId}/seo${locale ? `?locale=${encodeURIComponent(locale)}` : ''}`),

  /**
   * Which page of a website an address inside it names.
   *
   * The preview asks this before following a link, so that redirects, locale
   * prefixes and slug fallbacks are answered by the routing rules rather than
   * guessed from the path in the browser.
   */
  resolveRoute: (websiteId: string, path: string) =>
    api.get<{ resolution: RouteResolution }>(`/api/v1/web/websites/${websiteId}/routes/resolve?path=${encodeURIComponent(path)}`),
};
