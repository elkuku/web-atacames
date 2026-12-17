# Atacames

A website about Atacames, the beach town on the Pacific coast of Esmeraldas, Ecuador, with a large
webcam image on the home page.

Live: https://atacames.elkuku.dev

Built from the [Symfony Playground "two"](https://github.com/elkuku/symfony-playground-two) template:
Symfony 8, PostgreSQL in Docker, Bootstrap, Google login in `prod`, a form login in `dev`.

## Installation

```shell
bin/install
```

It needs Composer, the [Symfony CLI](https://symfony.com/download) and Docker with Compose v2.

```shell
bin/start
bin/stop
```

## Languages

The site is in English, German and Spanish: `/en`, `/de`, `/es`. `/` redirects to the language of
the browser (English if it is none of them). The texts are in `translations/messages.*.yaml`, the
languages in `enabled_locales` (`config/packages/translation.yaml`) and `app.locales`
(`config/services.yaml`).

## Webcam

The home page shows the image at `WEBCAM_IMAGE_URL`, full width in 16:9. Set it in `.env.local`
(on the server too); while it is empty, the page shows `assets/images/webcam.jpg`.

```dotenv
WEBCAM_IMAGE_URL=https://example.com/webcam/current.jpg
```

## Business directory

`/{locale}/businesses` lists the published businesses, with a filter by category. Users with the role
"Editor" (or "Administrator") maintain them at `/{locale}/editor/businesses`. An administrator gives a user this role at
`/user`, or with `symfony console user-admin`.

A business can have several photos. Editors add, sort and remove them in the form of the business. The first photo is
the cover in the directory. The browser shrinks photos larger than
1600 pixels and uploads them in the background, before the form is saved. `config/packages/ux_upload.yaml` sets the
limits.

The form uses [UX Upload](https://symfony.com/bundles/ux-upload/current/index.html) for the photos, which is still
experimental: read its changelog before an update. Uploaded photos stay in `var/uploads` until a cron job deletes the
expired ones. Set it up on the server:

```
*/15 * * * * cd /path/to/app && php bin/console ux:upload:cleanup --age=24h
```

The form uses
[UX Map](https://symfony.com/bundles/ux-map/current/index.html) with Leaflet to pick the location. The map tiles come
from OpenStreetMap, without an API key.

The photos are stored in `public/uploads/businesses`, which is not in Git. Include the folder in the backups
of the server, and keep it between deploys (see [Deployment](#deployment)).

## Deployment

The document root is `public`. Before the first deploy, create `.env.local` on the server with `APP_ENV=prod`,
`APP_SECRET`, `DATABASE_URL`, `DEFAULT_URI`, `OAUTH_GOOGLE_ID` and `WEBCAM_IMAGE_URL`.

If the server creates a new folder for each release, these must be shared between the releases:

- `.env.local`
- `var/log`
- `public/uploads`: otherwise the business photos are lost with the next deploy

A server with its own deploy script must install the Composer packages, compile the assets and run the migrations.
Otherwise, run `bin/deploy` on the server after updating the code. Set the paths in `bin/deploy.env` if the right
PHP and Composer are not on the `PATH`:

```shell
PHP_BIN=/path/to/php
COMPOSER_BIN=/path/to/composer
```

`bin/deploy` turns maintenance mode on before `composer install` and off after the migrations, but only if
`bin/console about` succeeds. If a step fails, the site stays in maintenance mode; fix the problem and deploy again.

While maintenance mode is on, `public/index.php` answers every request with the static page
`templates/maintenance.html` (Spanish, English and German at once) and status 503, except requests from the
IP addresses or CIDR ranges given to `on`, e.g. your own, to check the site. Turn it on or off by hand, or show its status:

```shell
bin/maintenance on [IP|CIDR ...]
bin/maintenance off
bin/maintenance status
```

If maintenance mode was turned on with `bin/maintenance`, `bin/deploy` leaves it on.
`bin/deploy`, `bin/maintenance` and `bin/maintenance.php` come from [elkuku/symfony-utils](https://github.com/elkuku/symfony-utils);
don't edit them here. `bin/deploy`, `bin/install`, `bin/start` and `bin/stop` run the scripts of that package from `vendor/`, so `composer update elkuku/symfony-utils` updates them (a new deploy script takes effect one deploy later). Only when a release changes the stubs or the maintenance scripts, get them with `composer recipes:install elkuku/symfony-utils --force --reset`.

## Testing

```shell
make tests
```
