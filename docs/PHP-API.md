# PHP API

Filters, actions and data for themes and plugins. Everything else in the plugin is internal and may
change with every version.

- [Filters](#filters): [`ncanvas_capability`](#ncanvas_capability), [`ncanvas_scope`](#ncanvas_scope),
  [`ncanvas_ai_prompt`](#ncanvas_ai_prompt)
- [Actions](#actions)
- [Constant](#constant)
- [Data in designs](#data-in-designs)

## Filters

### `ncanvas_capability`

Which capability of WordPress a permission of NCanvas needs.

| Parameter | Type | Meaning |
|-----------|------|---------|
| `$capability` | `string` | The capability that would be used |
| `$permission` | `string` | `web.<area>.<action>`, such as `web.themes.update` |

```php
// Only administrators may see the analytics.
add_filter('ncanvas_capability', function (string $capability, string $permission): string {
    return $permission === 'web.analytics.view' ? 'manage_options' : $capability;
}, 10, 2);
```

These are the defaults. An action is `view`, `create`, `update` or `delete`.

| Permission | Capability | Role, by default |
|------------|------------|------------------|
| `web.pages.design`: structure and styles, not only texts and pictures | `edit_theme_options` | Administrator |
| Changing `websites`, `components`, `templates`, `themes`, `fonts`, `navigation` | `edit_theme_options` | Administrator |
| `web.settings.manage`, `web.analytics.manage`, changing `redirects` | `manage_options` | Administrator |
| Changing `forms` and `data`, everything in `submissions`, `web.analytics.view` | `edit_others_pages` | Editor |
| `web.pages.publish`, `web.websites.publish` | `publish_pages` | Editor |
| `web.assets.create`, `web.assets.update` | `upload_files` | Author |
| `web.assets.delete` | `delete_others_posts` | Editor |
| Everything else, such as looking at an area or changing the text of a page | `edit_pages` | Editor |

`edit_pages` is always required to open NCanvas or to use its REST API. The filter cannot give access
to somebody without it.

### `ncanvas_scope`

The data a design can read. Use it to show content of your plugin.

| Parameter | Type | Meaning |
|-----------|------|---------|
| `$scope` | `array` | [Data in designs](#data-in-designs) |
| `$page` | `array` | The page that is rendered |
| `$locale` | `?string` | Its language, if NCanvas translates the page |

```php
add_filter('ncanvas_scope', function (array $scope): array {
    $scope['data']['events'] = [
        ['title' => 'Open day', 'url' => '/open-day/', 'date' => '3 May'],
    ];

    return $scope;
});
```

A design repeats an element for `data.events` and reads `title` in it. The filter runs whenever a page
is rendered, so cache what is slow. Visitors can see everything a design shows: pass on public data
only.

### `ncanvas_ai_prompt`

The question to the AI, before it is sent: a `WP_AI_Client_Prompt_Builder` of WordPress. NCanvas uses
Ollama if it is connected, with `qwen3:8b` if that model is installed, and otherwise lets WordPress choose.

```php
add_filter('ncanvas_ai_prompt', fn ($prompt) => $prompt->using_model_preference(['ollama', 'gemma3:12b']));
```

## Actions

Every event of the engine is an action with one parameter, an array. It contains the object
(`page`, `form` and so on), and `entity_type` and `entity_id`.

```php
add_action('ncanvas_form_submitted', function (array $event): void {
    // form, submission_id, stored (whether the submission is kept), action_results
    my_crm_import($event['submission_id']);
});
```

| Area | Actions |
|------|---------|
| Pages | `ncanvas_page_created`, `_updated`, `_deleted`, `_published`, `_unpublished`, `_revision_restored`, `_published_rollback` |
| Website | `ncanvas_website_published`, `ncanvas_website_updated` |
| Forms | `ncanvas_form_created`, `_updated`, `_definition_saved`, `_published`, `_unpublished`, `_duplicated`, `_deleted`, `_submitted`, `_submission_updated`, `_submission_deleted` |
| Menus | `ncanvas_menu_created`, `_updated`, `_deleted`, `_generated`; `ncanvas_menu_item_created`, `_updated`, `_moved` |
| Themes | `ncanvas_theme_created`, `_updated`, `_deleted`, `_set_default`; `ncanvas_website_theme_created`, `_updated`; `ncanvas_themes_seeded` |
| Components | `ncanvas_component_created`, `_updated`, `_definition_updated`, `_deleted` |
| Page templates | `ncanvas_template_created`, `_updated`, `_deleted` |
| Media | `ncanvas_asset_created`, `_updated`, `_deleted` |
| Data sets | `ncanvas_data_set_created`, `_updated`, `_deleted` |
| Redirects | `ncanvas_redirect_created`, `_updated`, `_deleted` |
| Analytics | `ncanvas_analytics_goal_completed`, `ncanvas_analytics_event_tracked`, `ncanvas_analytics_settings_updated` |

The actions report what happens in NCanvas. A change made in the WordPress admin fires the hooks of
WordPress, such as `save_post`. `ncanvas_daily` is the hook of the daily clean-up.

## Constant

| Constant | Meaning |
|----------|---------|
| `NCANVAS_PRIVATE_DIR` | Folder for files that visitors upload through forms. Set it in `wp-config.php`, and choose one outside the web root that PHP can write to |

Without it the files are in `wp-content/uploads`, in a folder with a secret random name. Apache is told
to refuse direct access. nginx ignores that rule.

## Data in designs

| Name | Content | Where |
|------|---------|-------|
| `site` | `name`, `tagline`, `url`, `logo`, `icon`, `year`, `privacy_url`, `login_url` | Everywhere |
| `posts` | The 12 latest posts | Everywhere |
| `shop` | `url`, `cart_url`, `checkout_url`, `account_url`, `latest`, `featured`, `on_sale`, `categories` | With WooCommerce |
| The post, product or archive that is shown | See below | In a design for WordPress content |

**A post** has `id`, `type`, `title`, `url`, `excerpt`, `date`, `date_iso`, `modified`, `image`,
`image_alt`, `author` (`name`, `url`, `avatar`), `category`, `categories`, `tags`, `comment_count` and
`meta`. `meta` contains custom fields, but none whose name starts with `_`. A post with a password shows
neither excerpt nor fields until the visitor has entered it.

**A product** has among others `title`, `url`, `sku`, `short_description`, `image`, `media`, `price`,
`regular_price`, `on_sale`, `available`, `stock`, `rating`, `cart_url`, `cart_label` and `attributes`.
`plugin/app/Scopes.php` contains the complete list.
