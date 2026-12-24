# Contributing

[docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) explains how to set up the project and where things are.
This page is about what a change has to fulfil.

## Before you send a change

1. Start a branch from `main`.
2. Extend `tests/check.php` if the change contains a rule: a right, a condition, a conversion.
3. Update the documentation. New filters and actions belong in [docs/PHP-API.md](docs/PHP-API.md).
4. Add new texts in English and German. Run `bin/i18n.sh` if they are in `plugin/app`.
5. Run `bin/check.sh --site`.
6. Look at the changed screens in light, dark, and at the width of a phone.

`main` contains only code that works: no commit with a known defect, a stub, or a disabled test.

## Commits

One subject per commit, together with its tests and documentation. Messages follow
[Conventional Commits](https://www.conventionalcommits.org):

```
fix(preview): load web fonts in isolated frames

- Serve fonts through the REST API with a CORS header
```

- **Types:** `feat`, `fix`, `perf`, `refactor`, `test`, `docs`, `build`, `ci`, `chore`.
- **Scope:** the part of the plugin, such as `builder`, `studio`, `forms`, `analytics` or `rest`.
  Leave it out if the change concerns the whole project.
- **Subject:** imperative, lower case, no period, at most 72 characters with type and scope.
- **Body:** optional. Bullet points for what the subject does not say, wrapped at 72 characters.

## Code

**PHP**

- PSR-12 and `declare(strict_types=1);`.
- What knows WordPress belongs in `plugin/app`. The engine reaches WordPress through a repository or
  a service that is bound in `Plugin::factories()`.
- Every action of a controller checks a permission. The route alone only asks for `edit_pages`.
- Every SQL statement with a value is prepared.
- Input is validated where it enters, output is escaped where it is written.

**TypeScript**

- `strict`. `npm run typecheck` has to pass.
- Use the components in `web/src/components` and `web/src/web/components` before you write a new one.
- Every view shows a state for loading, for errors, and for nothing to show.
- Everything works with the keyboard and has a name for screen readers.
- Texts for people come from `t()`.

**Comments** say why something is done, not what the code does.
