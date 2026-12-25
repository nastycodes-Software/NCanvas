# Architecture

How NCanvas is built, and why. For step-by-step instructions see [DEVELOPMENT.md](DEVELOPMENT.md).

- [Layers](#layers) and [life of a request](#life-of-a-request)
- [WordPress side](#wordpress-side-app), [engine](#engine-engine), [interface](#interface-web)
- [Who owns what](#who-owns-what)
- [Documents and publishing](#documents-and-publishing)
- [Data model](#data-model)
- [Security](#security)

## Layers

```
 Visitors              Interface (React)          Hooks of WordPress
 app/Front             web/ → REST → app/Api      app/PageSync, app/Admin
     │                        │                        │
     └────────────────────────┼────────────────────────┘
                              ▼
               Engine: documents, rendering, studio,
               themes, forms, analytics              engine/
                              │
                              ▼
               Contracts of the repositories
                              ▲
                              │ implemented by
        app/Pages, Menus, Media, Site        engine/Repositories/Database*
        (WordPress is the source)            (own tables)
```

The engine does not know that it runs in WordPress. This has two consequences:

- **`plugin/app` is the only place that connects both.** It implements contracts of the engine with
  posts, menus, attachments and options, and turns its events into actions.
- **`plugin/framework` is small on purpose.** It contains the few classes that the engine
  expects, such as `Request`, `Response` and a database `Connection` on top of `$wpdb`, so there is one
  database connection and one transaction.

There is no Composer: `ncanvas.php` loads classes by their namespace, and `Container` creates them by
the types in their constructor. Only what needs a folder or an adapter is listed in
`Plugin::factories()`.

## Life of a request

**A visitor opens a page.** WordPress resolves the address as always. `Front` hooks into
`template_include`. If the post belongs to a page of the builder, the engine renders its published
document, and `wp_head`, `wp_footer` and plugins take part in it. If it does not, the theme answers.
For posts, archives, the search and "not found", `Templates` looks for a design that fits.

**The interface saves something.** It is an iframe in `admin.php?page=ncanvas`, so styles of the admin
and of other plugins cannot reach it. Its requests go to `ncanvas/v1`. `Api` finds the controller in
`routes.php`, and the controller checks the permission.

**Somebody uses AI.** The builder sends the wish and the names of the components to `/ai/page`, and gets
sections with a brief for each. Then it asks `/ai/texts` for one section after the other, so every question
fits into the memory of a small model. `web/src/web/lib/document/copy.ts` picks the texts out of a section and
puts the new ones back: only words, never links, addresses or pictures. The AI writes no HTML and no design. The
result is one step to undo, and saved like any other change.

**Somebody changes a page in WordPress.** `PageSync` listens to the hooks for posts and updates the
page of the builder: title, address, parent, status, trash.

## WordPress side (`app/`)

| Class | Concern |
|-------|---------|
| `Plugin` | Starts everything; the factories of the container |
| `Installer` | Tables, on activation and with the first request after an update |
| `Front` | Pages for visitors, previews of drafts, redirects, languages |
| `Templates` | Designs for posts, archives, search, 404 and products |
| `Admin` | The screen, and the ways into it from pages and posts |
| `Api`, `routes.php` | REST |
| `Assistant`, `Ai` | What the AI is asked for: the plan of a page, and texts. The AI client of WordPress |
| `Updater` | New versions from the releases on GitHub, which WordPress installs |
| `Permissions` | Permissions of the engine as capabilities |
| `Pages`, `PageSync` | A page of the builder and a post are the same page |
| `Menus`, `MenuItems` | The menus under Appearance → Menus |
| `Media`, `MediaFolders` | The media library |
| `Site` | Name, description, front page and visibility for search engines from the settings |
| `Scopes` | What a design can read: site, posts, products |
| `WordPressElement` | Blocks, shortcodes, comments and sidebars inside a design; shortcodes in any text. Only text typed in the builder runs them, never bound data such as a post title |
| `Cache` | Transients, and so an object cache if there is one |
| `EventBus` | Events as actions |
| `PrivateFolder` | Files that visitors upload |

## Engine (`engine/`)

| Folder | Concern |
|--------|---------|
| `Document` | The tree a page consists of, its operations, elements, bindings and translations |
| `Services` | The rules: pages, publishing, components, themes, menus, forms, redirects |
| `Tailwind` | Compiles the classes a page uses to CSS, in PHP. No page loads a CSS framework |
| `Rendering`, `Runtime` | Data for a design; the scripts a page needs. A page without motion loads no script for it. Motion uses the Web Animations API of the browser, and Lenis for smooth scrolling |
| `Blueprints` | The studio: trades, directions, layouts, texts and colours become a plan, and the plan a website |
| `Components`, `Flowbite` | Built-in components from `resources/components` |
| `Forms` | Fields, steps, conditions, validation, actions |
| `Analytics` | Collecting, daily totals, reports, replays, deleting old data |
| `Controllers`, `Repositories`, `Domain` | HTTP, database, objects |

## Interface (`web/`)

React and TypeScript, built with Vite and Tailwind into `plugin/dist`. React itself is the copy of
WordPress: `web/vite.config.ts` replaces the imports, and `Admin::app()` prints the scripts.

- `web/src/web/pages` contains a file per screen, `web/src/web/components` its parts, and
  `web/src/web/lib` the access to the REST API and the logic without a view.
- `web/src/lib/host.ts` is the only connection to WordPress: addresses, nonce, and the media library in
  the surrounding page.
- **The canvas of the builder and the previews of the studio are frames without an origin.** A script in
  them can therefore not act with the rights of the person who edits. Such a frame may not load fonts
  from the site either, so `withFrameFonts()` sends their addresses through `/public/font`, which
  allows it. The preview of a whole page is like the page itself and has the origin of the site.
- `plugin/resources/admin.js` belongs to the surrounding page. It keeps the choice between light and
  dark.

## Who owns what

Where WordPress and NCanvas both have a value, WordPress wins.

| WordPress | NCanvas |
|-----------|---------|
| Title, address, parent, order, status and trash of a page | Its document, versions, SEO fields, theme |
| Menus and their entries | Icons and other extras of an entry |
| Media files and their texts | Which one is used where |
| Name, description, front page, visibility for search engines | Languages, default theme, settings |
| Users and capabilities | Which capability an action needs |

**Taking over a page.** Its content becomes one WordPress element in a new document, so nothing changes
for visitors until it is published from the builder. The original stays in `_ncanvas_original`, and
returns when the page is given back.

**A readable copy.** With every publication the text of the page is written to `post_content` as simple
HTML. The search and feeds use it, and it is what remains without the plugin.

## Documents and publishing

A page is a tree of nodes with a type, properties, classes and children. The interface sends the
document with the version it is based on; if somebody else has saved since, the answer is 409 and
nothing is lost.

Saving changes only the draft. Publishing writes an unchangeable version, and visitors see the latest
of them. *Restore* copies a version to the draft and *roll back* puts it online again; neither touches
the other side.

## Data model

Tables are called `<prefix>ncanvas_…`. The engine writes `web_…` in its statements, and `Connection`
translates that.

| Tables | Content |
|--------|---------|
| `websites`, `module_settings` | One row for the site, settings |
| `pages`, `page_documents`, `page_document_revisions`, `publish_history` | Pages with `post_id`, drafts, versions |
| `components`, `templates`, `data_sets` | Reusable parts |
| `themes`, `website_themes`, `font_families`, `font_faces`, `font_blobs` | Appearance |
| `forms`, `form_submissions` | Forms |
| `redirects`, `website_creations` | Redirects, drafts of the studio |
| `analytics_*` | Events, sessions, daily totals, goals, funnels, heatmap, replays |

Files are in `uploads/ncanvas` (fonts, pictures of the studio) and in the private folder (uploads from forms).
The tables are described in `plugin/app/schema.sql`.

Deleting the plugin removes all of it. Pages, menus and media stay, and `_ncanvas_original` too, since
nobody else has a copy of it.

## Security

- **Rights:** the REST API asks for `edit_pages`, and every action for its own permission. A document
  from somebody who may not design is compared with the stored one: only texts and pictures may differ.
- **Forms:** a token from the server, a hidden field, a minimum time and limits per visitor. Files are
  checked by type and size and are only sent to people who may read submissions.
- **Webhooks** go to public addresses only and do not follow redirects.
- **Analytics:** no cookies. Visitors are counted with a hash whose key changes every day. Clicks and
  scrolling need consent, replays are off. Old data is deleted daily.
