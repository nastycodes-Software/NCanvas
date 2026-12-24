# Security

Please do not open a public issue for a vulnerability.
[Report it privately on GitHub](https://github.com/nastycodes-Software/NCanvas/security/advisories/new)
instead, with:

- the versions of NCanvas, WordPress and PHP. They are in the dialog behind the version at the
  bottom of the interface,
- the steps that lead to the problem,
- the role a user needs for it, or whether it works without an account.

Only the latest version gets fixes.

## Not a vulnerability

- Administrators can place HTML and shortcodes in a design. On a normal WordPress site they may do
  that everywhere.
- On nginx, the default folder for files from forms is protected by its secret name only. Set
  [`NCANVAS_PRIVATE_DIR`](docs/PHP-API.md#constant).
