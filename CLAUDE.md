# CLAUDE.md

@AGENTS.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What This Is

An opinionated Symfony 8.x project template for user management with Google login. In `dev` it uses a form-based login; in `prod` it uses social login only.

## Commands

### Setup
```bash
bin/install   # Full setup: Docker, migrations, fixtures
bin/start     # Start dev environment (Docker + Symfony server)
bin/stop      # Stop Docker containers
```

`bin/install`, `bin/start`, `bin/stop` and `bin/deploy` are stubs installed by the `elkuku/symfony-utils` Flex recipe (custom endpoint `elkuku/recipes`, configured in `composer.json`); they run the scripts in `vendor/elkuku/symfony-utils/resources/scripts/`, which `composer update` keeps current. Change them in `elkuku/symfony-utils`, not here. `bin/deploy` runs on the server; `PHP_BIN`/`COMPOSER_BIN` override the PHP and Composer binaries.

### Testing & Quality (run via `symfony php` / `symfony console` to pick up correct PHP)
```bash
make tests                              # Full test suite: PHPUnit + PHPStan + Rector (dry-run) + PHP-CS-Fixer
vendor/bin/phpunit --testdox tests/Path/To/SomeTest.php  # Single test file
vendor/bin/phpstan --memory-limit=256M  # Static analysis (level 8+)
vendor/bin/rector process --dry-run     # Check modernization suggestions
vendor/bin/php-cs-fixer check --diff    # Check code style
vendor/bin/php-cs-fixer fix             # Auto-fix code style
```

`make tests` drops and recreates the test database before running PHPUnit (uses `APP_ENV=test`). Run it after every code change; running PHPUnit alone against a reused test database gives false failures.

### Maintenance
```bash
composer check       # Check outdated assets, PHP deps, and recipes
composer db-diagram  # Regenerate assets/docs/database.svg
symfony console user-admin  # Interactive user management CLI
```

## Known Pitfalls

- PHPStan: fix the reported error. Never add entries to the baseline or `@phpstan-ignore` comments to make it pass.
- Migrations: after `doctrine:migrations:diff`, remove the "Auto-generated Migration" docblock, fill in `getDescription()`, and check that the migration contains only the schema changes of the current task.

## Architecture

### Entities & Enums
- **`User`** (`user` table, always quoted in raw SQL because `USER` is reserved in PostgreSQL) — single entity, implements `UserInterface`. Uses `identifier` (unique string) as the username. OAuth IDs (`googleId`, `gitHubId`, `gitLabId`) are nullable. Role is stored via `UserRole` enum.
- **`UserRole`** enum — `ROLE_USER` (default), `ROLE_EDITOR` (maintains the business directory) and `ROLE_ADMIN` (includes `ROLE_EDITOR`, see `role_hierarchy`).
- **`Business`** — entry of the public directory, with a `BusinessCategory` enum. The slug is set once on creation.
- **`BusinessPhoto`** — photo of a business, sorted by `position`; the first one is the cover. `BusinessPhotoStorage` stores the files and deletes a file when its entity is removed.
- **`LunchMenu`** — the picture of the daily menu of one restaurant ("Almuerzos"). The public page `/{_locale}/almuerzos` shows only the pictures. `LunchMenuStorage` replaces and deletes the files.

### Controllers
Single-action controller pattern under `src/Controller/`:
- `User/` — CRUD (Index, Create, Read, Update, Delete), each in its own class
- `Business/` — CRUD for editors below `/{_locale}/editor/businesses`, plus the public pages `Directory` and `Read`; all translated
- `LunchMenu/` — CRUD for editors below `/{_locale}/editor/almuerzos`, plus the public page `Gallery`
- `Security/` — `GoogleIdentityController` (return address of the Google login), `LoginFormController` and `Logout`
- `System/` — `AboutController`, `LogviewController`
- `ProfileController`, `DefaultController`

Access control uses `#[IsGranted()]` attributes.

### Security
Multi-authenticator: form login (dev only) + `GoogleIdentityAuthenticator` (Sign in with Google, verified with `google/apiclient`). Remember-me is enabled.

`league/oauth2-google` is only needed for its `GoogleUser` class.

### Frontend
Asset Mapper (no Webpack), Bootstrap, Stimulus, Twig Components, UX Icons.

### Database
PostgreSQL via Docker Compose. Doctrine ORM with migrations. Fixtures in `src/DataFixtures/` create one regular user, one editor, one admin and three example businesses.

### Custom Bundle
`ElkukuSymfonyUtilsBundle` (elkuku/symfony-utils) — provides `/system/info/`, the About and deploy log pages, `git_commit()` for templates and a Git panel in the profiler; configured in `config/packages/elkuku_symfony_utils.yaml`.

## Environment Variables
OAuth credentials go in `.env.local` (gitignored):
- `OAUTH_GOOGLE_ID`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_API_KEY`, `GOOGLE_AUTH_CONFIG`
