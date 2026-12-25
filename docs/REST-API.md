# REST API

The interface of NCanvas uses nothing but this API, so an application can do the same. It is a preview
like the plugin itself: addresses and fields may still change.

## Access

All addresses start with `/wp-json/ncanvas/v1`. Sign in as with every REST API of WordPress: with an
[application password](https://developer.wordpress.org/rest-api/using-the-rest-api/authentication/), or
in the browser with the cookie and the header `X-WP-Nonce`.

```bash
curl -u "name:application password" https://example.com/wp-json/ncanvas/v1/websites/site/pages
```

Every address needs `edit_pages`, and [the permission of its action](PHP-API.md#ncanvas_capability) on
top. The exceptions are `/public/…` and `/collect/…`, which visitors use.

A WordPress site is one website, and its id is always `site`.

## Answers

```json
{ "success": true, "data": { "pages": [] } }
{ "success": false, "error": "What went wrong, for people" }
```

| Status | Meaning |
|--------|---------|
| 401 | Not signed in |
| 403 | The permission is missing |
| 404 | The object or the address does not exist |
| 409 | Somebody else has saved in the meantime, or a website exists already |
| 422 | The data is not valid |

## Areas

`plugin/app/routes.php` lists every address with its controller. The first match wins.

| Area | Address | What it does |
|------|---------|--------------|
| Pages | `/websites/site/pages` | List, create, change, move, duplicate, delete |
| Document | `/websites/site/pages/{id}/document` | Structure and content of a page; `/operations` for single changes, `/render` for its HTML |
| Publishing | `/websites/site/pages/{id}/publish`, `/unpublish`, `/revisions` | Publish, withdraw, restore a version as draft, roll back; `/websites/site/publish` for the whole website |
| Studio | `/website-creations` | Drafts of new websites; `/plan`, `/preview`, `/{id}/create` |
| Components | `/components` | Your own and the built-in ones |
| AI | `/ai/page`, `/ai/texts` | The plan of a page from a wish and a list of components; new texts for one section. Neither stores anything |
| Page templates | `/templates` | With import and export |
| Themes | `/themes`, `/websites/site/theme` | Themes, and the one in use |
| Fonts | `/fonts` | Upload, or import from the catalog |
| Menus | `/websites/site/menus` | The menus of WordPress and their entries |
| Media | `/assets` | The media library |
| Data sets | `/websites/site/data` | Lists that designs repeat |
| Redirects | `/websites/site/redirects` | |
| Forms | `/forms` | Definition, publishing, e-mail previews, submissions with export |
| Analytics | `/websites/site/analytics` | Reports, goals, funnels, replays, settings |

### For visitors

| Address | What it does |
|---------|--------------|
| `POST /public/forms/{id}/ticket` | A token that a form needs before it can be sent |
| `POST /public/forms/{id}/submissions` | Sends a form |
| `GET /public/font?file=…` | A font of the website, for previews in isolated frames |
| `POST /collect/{key}`, `/collect/{key}/replay` | Records a visit, if analytics is on |
