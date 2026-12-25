# Development

How to work on NCanvas itself. For themes and plugins that use it, see [PHP-API.md](PHP-API.md). How
the parts fit together is described in [ARCHITECTURE.md](ARCHITECTURE.md).

- [Set up](#set-up)
- [Commands](#commands)
- [Where things are](#where-things-are)
- [Recipes](#recipes)
- [Tests](#tests)
- [Release](#release)

## Set up

You need PHP 8.2 or later with `zip`, Node 20 or later, and a WordPress site for tests with
[LocalWP](https://localwp.com). There is no Composer.

```bash
# In web/
npm ci
npm run build

# From the root of the repository: make the plugin available to the site, and activate it
ln -s "$PWD/plugin" "/path/to/site/wp-content/plugins/ncanvas"
bin/local-wp.sh plugin activate ncanvas
```

Never delete the plugin in the admin of this site: WordPress would follow the link and delete your
source code. Test installation and deletion with the ZIP, on another site.

## Commands

Each script explains itself with `--help`; for `bin/local-wp.sh` it is `-h`.

| Command | Purpose |
|---------|---------|
| `bin/check.sh` | Syntax of PHP, types, the texts in both languages, and how texts of the AI get into a section. With `--site` also the self-check in WordPress |
| `bin/build.sh` | Builds the interface and packs `build/ncanvas-<version>.zip` |
| `bin/test-package.sh` | Runs [Plugin Check](https://wordpress.org/plugins/plugin-check/) on the ZIP. It has to be free of errors and warnings |
| `bin/i18n.sh` | Updates the German translation of `plugin/app` |
| `bin/local-wp.sh` | WP-CLI for the LocalWP site. `NCANVAS_WP_PATH` chooses another site |

In `web/`:

| Command | Purpose |
|---------|---------|
| `npm run build` | Checks the types and builds the interface into `plugin/dist` |
| `npm run watch` | Builds after every change. Reload the page to see it |
| `npm run typecheck` | Checks the types only |

There is no development server: the interface needs the login and the configuration of WordPress.

## Where things are

| You want to change | Look at |
|--------------------|---------|
| What a visitor gets | `plugin/app/Front.php`, `plugin/engine/Services/WebDocumentRenderer.php` |
| What happens when a page is saved in WordPress | `plugin/app/PageSync.php` |
| Designs for posts, archives and products | `plugin/app/Templates.php`, `plugin/app/Scopes.php` |
| Who may do what | `plugin/app/Permissions.php` |
| REST addresses | `plugin/app/routes.php`, `plugin/engine/Controllers` |
| Trades, directions and texts of the studio | `plugin/engine/Blueprints/Signature` |
| Built-in components | `plugin/resources/components` |
| Elements of a page | `plugin/engine/Document/ComponentRegistry.php` |
| Classes and their CSS | `plugin/engine/Tailwind`, `plugin/resources/tailwind` |
| Scripts on the website | `plugin/resources/runtime` |
| Forms | `plugin/engine/Forms`, `plugin/engine/Services/WebForm*` |
| Analytics | `plugin/engine/Analytics` |
| A screen of the interface | `web/src/web/pages` |
| Colours and base styles of the interface | `web/src/index.css` |
| The frame around the interface, the media library | `plugin/resources/admin.css`, `admin.js`, `media.css` |

## Recipes

### A text

| Where it appears | File |
|------------------|------|
| In the interface | `web/src/i18n/locales/en.json` and `de.json`, used with `t('…')` |
| In answers of the engine, and in forms and e-mails | `plugin/resources/lang/en.json` and `de.json`, used with `\NCanvas\t('…')` |
| In the WordPress admin, from `plugin/app` | `__('…', 'ncanvas')`, then run `bin/i18n.sh` and translate it in `plugin/languages/ncanvas-de_DE.po` |

### A REST address

1. Write the action in a controller in `plugin/engine/Controllers`. It checks its permission, calls a
   service and returns a `Response`.
2. Add a line to `plugin/app/routes.php`. The first match wins, so an address with a fixed word goes
   before one with a placeholder.
3. Add its area to [REST-API.md](REST-API.md) if it is new.

### A built-in component

Add an entry to a file in `plugin/resources/components`. A component is data: `identifier`, `name`,
`category`, `description`, `keywords`, and `node`, a tree of `[element, options, children]`. `repeat`
and `bind` connect it to [data](PHP-API.md#data-in-designs). A new file is found by itself.

### An event

Call `emit('web.<area>.<what happened>', […])` in the service. It becomes the action
`ncanvas_<area>_<what happened>`. Describe it in [PHP-API.md](PHP-API.md#actions).

### A table or column

Change `plugin/app/schema.sql` and raise `Installer::SCHEMA`. The file runs again on every site, but
`CREATE TABLE IF NOT EXISTS` does not touch a table that exists: a new column in an old table needs
its own `ALTER TABLE` in `Installer::install()`.

## Tests

`tests/check.php` runs inside a WordPress site and removes what it creates. It checks the rules that
would do harm unnoticed: rights, the connection of pages and posts, forms, and public addresses. It
prints `All checks passed.` or what differs.

`tests/texts.mjs` checks that every text of the interface and the engine exists in English and German,
with the same placeholders.

There are no tests of the interface yet. Before a release, click through this on a new site:

1. Install the ZIP, create a website with the studio, publish it, and open it signed out.
2. Change a text in the builder, publish, roll back.
3. Send a form with a file, and look at the submission.
4. Turn on analytics, visit the website in another browser, and look at the report.
5. Install the ZIP again over the old version. Deactivate, activate, delete: the pages are still there
   as simple text, and there is no table with `ncanvas` in its name.

Use a server other than LocalWP for the last round. Its nginx allows fonts to be loaded from anywhere,
which hides mistakes with [frames without an origin](ARCHITECTURE.md#interface-web).

## Release

1. Set the version in `plugin/ncanvas.php` (twice), `plugin/readme.txt` and `web/package.json`.
   `bin/build.sh` stops if they differ.
2. Add the changes to the changelog in `plugin/readme.txt`, and update [ROADMAP.md](ROADMAP.md).
3. Commit. Run `bin/check.sh --site`, `bin/build.sh`, `bin/test-package.sh` and the round above.
4. Push, and start the workflow "Release" on GitHub (Actions > Release > Run workflow). It builds the
   ZIP and publishes it as the release `v<version>`, before 1.0 as a pre-release.
   The dialog behind the version at the bottom of the interface shows the number of this build and its
   commit.

Every website with NCanvas then offers the new version, because `app/Updater.php` reads the
newest release: its tag has to be `v<version>`, and its ZIP `ncanvas-<version>.zip`. A plugin folder that
is a link, as in development, is not replaced.

WordPress.org does not allow updates from elsewhere. Before a submission there, remove that class and
the header `Update URI` in `ncanvas.php`.

`.wordpress-org` contains the icons, banners and screenshots for the page on WordPress.org. They are not
part of the ZIP. `readme.txt` has the captions of the screenshots.
