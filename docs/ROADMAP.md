# Roadmap

What NCanvas 0.1.1 can do, what is missing, and what comes next. It is a preview: tested by hand and
with a self-check, but not yet on many sites.

## State

- [x] Website studio: drafts, preview, creation with pages, menus, form and theme
- [x] Builder: editing on the page, structure, screen sizes, undo, publishing
- [x] Versions: restore as draft, roll back
- [x] AI of WordPress 7.0: creates a page from the components of the website, and writes texts anew
- [x] Themes, components, page templates, fonts
- [x] Designs for posts, archives, search, 404 and WooCommerce products
- [x] Forms: steps, rules, uploads, e-mail, webhooks, protection against spam, export
- [x] Analytics: visits, sources, goals, funnels, heatmaps, replays
- [x] Pages, menus, media and rights shared with WordPress
- [x] Interface in English and German, light and dark
- [x] Clean removal

## Next

- [ ] Self-check on every change in GitHub Actions
- [ ] Tests for the interface
- [ ] Translations of the interface through WordPress, for more languages

## Known limits

- **AI** is tested with Ollama and `qwen3:8b` only. A small model writes usable drafts, but mixes up forms of address now
  and then. It does not choose pictures or links, and does not fill the website studio.
- **Shortcodes in previews** run in an isolated frame. One that needs the visitor's session, such as a cart,
  can look different there than on the website.
- **One website per WordPress site.** In a network, every site has its own.
- **Networks** are supported in the code for installation and removal, but not tested.
- **nginx** does not protect the default folder for uploads from forms. Set
  [`NCANVAS_PRIVATE_DIR`](PHP-API.md#constant).
- **Permalinks:** "Plain" does not work.
- **After removal** pages keep their text and pictures, but not their design. The theme takes over.
- **Two people on one page** cannot work at the same moment. The second one to save gets a message, and
  nothing is overwritten.
- **Webhooks** are sent once, while the visitor waits, and need the PHP extension `curl`.
