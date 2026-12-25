=== NCanvas ===
Contributors: nastycodes
Tags: website builder, page builder, forms, analytics, templates
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A visual website builder that works with WordPress: its pages, menus, media library, users and WooCommerce products.

== Description ==

NCanvas builds websites on the page, and stays with WordPress: pages, menus, pictures and users are those you already have.

**Version 0.1.1 is a preview.** Try it on a copy of your site first.

= Design =

* The website studio turns a few answers into a finished website with pages, menus, a contact form and a theme.
* The builder edits texts and pictures on the page, arranges sections, publishes, and goes back to earlier versions.
* Themes, components and page templates change the design everywhere at once.
* Designs for single posts, archives, search results, the 404 page and WooCommerce products.

= AI =

* With the AI of WordPress 7.0 or later: describe a page and get its sections and texts, or have the texts of a page or section written anew.

= Operation =

* Forms with steps, uploads, e-mails, webhooks and protection against spam.
* Analytics on your own server, without cookies. Clicks and scrolling are recorded only with consent.
* Redirects, search result previews and SEO fields.

= Works with WordPress =

* Every page is a normal WordPress page. Title, address, status and trash are the same in both places.
* Menus and pictures are those of WordPress. Blocks and shortcodes can be placed in a design. Shortcodes work in every text and can be run in previews.
* An existing page can be taken over and given back; its original content is kept.
* Administrators design. Editors change texts and pictures. The filter `ncanvas_capability` changes that.
* Published pages also store their text in WordPress, for the search, feeds and the day you switch NCanvas off.
* SEO plugins and Versolect keep their part of the work.

= For developers =

* A REST API, filters and actions.

== External services ==

NCanvas sends nothing to its author and does not track anybody. Apart from the search for updates, it uses other services only when you ask it to:

* **Google Fonts.** When you choose a font from the catalog, or a design that uses one, your server downloads it once from fonts.googleapis.com and fonts.gstatic.com. The request contains the name of the font and the address of your server. Visitors load the font from your site. [Terms](https://developers.google.com/fonts/terms), [privacy](https://developers.google.com/fonts/faq/privacy)
* **Your AI provider.** When you create a page or texts with AI, your description, the name and tagline of the website, the title of the page, and the names and texts of its sections are sent through WordPress to the provider that you have connected there. Its terms and privacy policy apply.
* **GitHub.** When an administrator opens the dialog with the version, and twice a day together with the updates of other plugins, your server asks github.com for the newest release of NCanvas, and downloads it when you install it. GitHub receives the IP address of your server. [Terms](https://docs.github.com/en/site-policy/github-terms/github-terms-of-service), [privacy](https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement)
* **Your webhooks.** If you add a webhook to a form, its submissions are sent to the address that you enter.
* **Google Analytics.** Only if you enter your own measurement ID in a consent banner, and only after a visitor has agreed. The browser of the visitor then loads a script from www.googletagmanager.com. [Terms](https://marketingplatform.google.com/about/analytics/terms/), [privacy](https://policies.google.com/privacy)

The interface links to the website of the author and to a page for donations. Nothing is loaded from them.

== Source code ==

The scripts and styles in `dist` are compiled. Their sources are in the folder `source` of the plugin and on GitHub: [nastycodes-Software/NCanvas](https://github.com/nastycodes-Software/NCanvas). To build them, run `npm ci` and `npx vite build --outDir ../dist --emptyOutDir` there with Node 20 or later. React comes from WordPress. The licenses of the packages they contain are in `dist/licenses.txt`.

== Installation ==

1. Upload the ZIP file under Plugins → Add New and activate it.
2. Choose any permalink structure except "Plain".
3. Open NCanvas → Website studio.

NCanvas needs MySQL 8.0.13 or MariaDB 10.2, or later.

== Frequently Asked Questions ==

= What happens when I delete the plugin? =

Pages stay, with their text in simple HTML. Designs, forms, submissions and analytics are deleted.

= Where are files that visitors upload through a form? =

In a folder with a secret random name inside wp-content/uploads. Apache refuses direct access to it; nginx ignores that rule. On nginx, set a folder outside the web root in wp-config.php: define( 'NCANVAS_PRIVATE_DIR', '/path/outside/webroot' );

= Can I use it for some pages only? =

Yes. All other pages stay with your theme and the block editor. An existing page can be opened in NCanvas and given back later; its original content is kept.

= Who can change the design? =

Administrators. Editors change texts and pictures, publish pages and read submissions. The filter `ncanvas_capability` changes that.

= Does it work with my theme? =

Yes. Pages made with NCanvas bring their own design. Everything else is shown by your theme.

= Do I need a cookie banner for the analytics? =

Counting visits uses no cookies and stores no addresses. Clicks, scrolling and session replays need consent. What the law asks of your site is a question for a lawyer.

== Screenshots ==

1. The website studio with a finished draft: pages and sections, the website, directions and colours.
2. The builder: edit the page itself, with its layers and the content of a section.
3. All pages with their address and status.
4. The theme studio with colours, fonts and rules.
5. The form studio, in dark mode.

== Changelog ==

= 0.1.1 =
* New versions can be installed from the dialog behind the version, and under Plugins.
* Create pages and write texts with the AI of WordPress.

= 0.1.0 =
* First version.
