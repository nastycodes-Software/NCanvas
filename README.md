<h1>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/logo/logo-dark.svg">
    <img src="docs/logo/logo.svg" alt="NCanvas" height="48">
  </picture>
</h1>

A visual website builder for WordPress. A studio that turns a few answers into a finished website,
a builder that edits it on the page, and themes, forms and analytics to go with it. Pages, menus,
pictures and users stay those of WordPress.

> **Version 0.1.1 is a preview.** Try it on a copy of your site first.
> [What works and what is missing](docs/ROADMAP.md)

## What it does

**Design**

- Website studio: name, trade and taste become a website with pages, menus, a contact form and a
  theme. Eighteen directions, and everything can be changed afterwards.
- Builder: edit texts and pictures on the page, arrange sections, preview each screen size, publish,
  undo, and go back to an earlier version.
- Themes with colours, fonts and light or dark appearance. Components and page templates that change
  everywhere at once.
- Designs for WordPress content: single posts, archives, search results, the 404 page, and products
  of WooCommerce.

**With AI**

- Describe a page and get it: fitting sections of your website in a good order, with texts and the search
  result. Or have the texts of a page or one section written anew. One step to undo.
- Uses the AI of WordPress 7.0 or later with the provider you connect there. Works with
  [Ollama](https://wordpress.org/plugins/ai-provider-for-ollama/) on your own computer.

**Operation**

- Forms with several steps, rules, uploads, e-mails, webhooks and protection against spam.
- Analytics on your own server: visits without cookies, clicks and scrolling only with consent,
  goals, funnels, heatmaps and session replays.
- Redirects, search result previews and SEO fields.
- An interface in English and German, light and dark.

**Together with WordPress**

- Every page is a normal page. Title, address, status and trash are the same on both sides.
- An existing page can be taken over and given back. Its original content is kept.
- Blocks, shortcodes, comments and sidebars can be placed in a design.
- Shortcodes work in every text, not only in their own element. Previews show their name; the `[ ]` button
  runs them there too.
- Published pages also store their text in WordPress, for the search, for feeds, and for the day you
  switch NCanvas off.
- Administrators design, editors change texts and pictures. A filter changes who may do what.
- SEO plugins and [Versolect](https://github.com/nastycodes-Software/Versolect) keep their part of
  the work.

## Install

Requires PHP 8.2, WordPress 6.6, MySQL 8.0.13 or MariaDB 10.2, each or later, and any permalink
structure except "Plain". Download the ZIP of a
[release](https://github.com/nastycodes-Software/NCanvas/releases), or build it yourself, which needs
Node 20 and the PHP extension `zip`:

```bash
bin/build.sh        # creates build/ncanvas-0.1.1.zip
```

Upload it under Plugins → Add New, activate it, and open **NCanvas → Website studio**. Or with WP-CLI:

```bash
wp plugin install build/ncanvas-0.1.1.zip --activate
```

New versions appear in NCanvas itself: open the dialog behind the version at the bottom and choose
**Install**. They are listed under Plugins as well.

**On nginx**, also choose a folder for files that visitors upload through forms, outside the web
root. Apache is told to refuse access to the default folder, but nginx ignores that rule:

```php
// wp-config.php
define('NCANVAS_PRIVATE_DIR', '/path/outside/webroot');
```

## Use it in code

```php
// Let editors work on the design as well.
add_filter('ncanvas_capability', fn (string $capability, string $permission): string =>
    $permission === 'web.pages.design' ? 'edit_others_pages' : $capability, 10, 2);

// Do something when a page goes live.
add_action('ncanvas_page_published', function (array $event): void {
    error_log('Published: ' . $event['page']['title']);
});
```

## Documentation

| For | Document | Content |
|-----|----------|---------|
| Themes and plugins | [PHP API](docs/PHP-API.md) | Filters, actions, constant, and data for designs |
| Applications | [REST API](docs/REST-API.md) | Access, areas and permissions |
| Contributors | [Development](docs/DEVELOPMENT.md) | Set up, commands, where things are, recipes, tests, release |
| Contributors | [Architecture](docs/ARCHITECTURE.md) | Layers, data model and the reasons behind them |
| Everybody | [Roadmap](docs/ROADMAP.md) | State, known limits, next steps |

[CONTRIBUTING.md](CONTRIBUTING.md) describes how to send a change, [SECURITY.md](SECURITY.md) how to
report a vulnerability.

## License

Copyright (C) 2026 nasty.codes Software

[GPLv2 or later](LICENSE). It contains work by others under licenses that fit it:

| Part | License |
|------|---------|
| [Lenis](plugin/resources/motion/LICENSE.md), [Flowbite](plugin/resources/flowbite/LICENSE.md) | MIT |
| Fonts of the interface: Bricolage Grotesque, Instrument Sans, Instrument Serif, JetBrains Mono | SIL Open Font License 1.1 |
| Packages in the compiled interface | Listed with their licenses in `dist/licenses.txt` of the ZIP |
