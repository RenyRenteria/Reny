# Reny

Laravel application scaffold for the Reny web app.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

The app defaults to MySQL so the production environment can map cleanly to Laravel Forge. For a quick local SQLite setup, change `DB_CONNECTION=sqlite` in `.env` and create `database/database.sqlite`.

## Forge setup notes

Use this repository as the site repository in Laravel Forge:

- Repository: `RenyRenteria/Reny`
- Branch: `main`
- Web directory: `/public`
- PHP: `8.4+`
- Database: MySQL
- Queue driver: `database`
- Cache/session driver: `database`

Production `.env` values to set in Forge:

```env
APP_NAME=Reny
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
APP_TIMEZONE=America/Panama
ADMIN_CMS_ENABLED=true

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=reny
DB_USERNAME=forge
DB_PASSWORD=your-database-password
```

Recommended Forge deploy script:

```bash
cd /home/forge/your-domain.com
git pull origin main

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm install
npm run build

php artisan migrate --force
php artisan community:generate-video-thumbnails
php artisan storage:link
php artisan optimize:clear
php artisan optimize
php artisan royal:prepare-previews
php artisan queue:restart
```

`php artisan storage:link` is required anywhere public app-server media URLs are served, including QA smoke environments. Without the `public/storage` symlink, public media records can be created successfully while their URLs return `403` or `404`.

Royal post videos use FFmpeg to save a real JPEG thumbnail for iPhone and other mobile browsers. Install it once on the Forge server (`sudo apt-get update && sudo apt-get install -y ffmpeg`). The deploy command above backfills videos uploaded before thumbnail support was added; new uploads generate their thumbnail automatically.

Community videos are limited to 1 GB each by the browser and Laravel. The versioned `public/.user.ini` gives PHP-FPM enough headroom to return Laravel's clear validation error and supports all 12 allowed attachments in one request. Add the directives from `ops/forge/nginx-community-upload-limits.conf` to the site's Forge Nginx configuration, then reload Nginx and PHP-FPM. Without the Nginx change, Forge's default request limit will reject large videos before Laravel receives them.

After the first deploy, configure a queue worker in Forge:

```bash
php artisan queue:work database --sleep=3 --tries=3 --timeout=84 --max-time=3600
```

Run the Laravel scheduler every minute. Use the same `DB_QUEUE` for the worker
and web app. Keep `DB_QUEUE_RETRY_AFTER` at 90 seconds or more to cover the
84-second preview job and the 86-second lock. Share the cache and the private
storage directory across the web app, workers, scheduler and successive releases.
Verify that FFmpeg and ffprobe are available to all three processes. Configure
`VIDEO_THUMBNAIL_FFMPEG_BINARY` and `FFPROBE_BINARY` if they are outside PATH.

## Google Analytics

Public pages use GA4 measurement ID `G-VZW6QP0YSW` when `APP_ENV=production`.
The ID is built into the configuration, so deploying this code with the Forge
script above enables it without adding an environment variable. Override it with
`GOOGLE_ANALYTICS_MEASUREMENT_ID`, or set `GOOGLE_ANALYTICS_ENABLED=false` to disable
it. Local and test environments do not load the tag unless explicitly enabled.

The shared tag initializes before the existing frontend analytics adapter, which
forwards interaction events to GA4. GA4 handles page views automatically; the
adapter keeps its manual page views for the internal dashboard and other providers
without sending a second copy to GA4. Keep Enhanced Measurement's **Page changes
based on browser history events** enabled in the web stream: the site uses history
navigation to keep the music player running between pages. Admin pages, CMS
previews, and password reset pages do not load the tag. Existing custom events
retain their current names; this does not configure GA4 key events or standard
ecommerce purchase reporting.

After deploying, open the public site and confirm `G-VZW6QP0YSW` traffic in GA4
Realtime. See Google's [page view documentation](https://developers.google.com/analytics/devguides/collection/ga4/views).

## Checks

```bash
composer test
npm run build
```

## Royal Pass video library

`/royals` lists video thumbnails and opens a focused player. Guests, free accounts,
expired passes and failed/refunded payments receive a separate MP4, limited to
the first 15 seconds or the length of a shorter upload.
Active Royal members and staff receive the original through the same authenticated
media route. Every media request checks access and publication state, including
byte-range requests; responses use `private, no-store`.

The Royal video migration moves existing post attachments from public storage to
`MEDIA_PRIVATE_DISK` and removes their old public files. Back up the database and
media together before deployment. The public and private disks must differ and be
local app-server disks. Keep private storage outside the web root. The migration
can resume after an interrupted move when the private copy matches its checksum.
It intentionally does not make originals public on rollback. New uploads and
replacement uploads stay private. Uploads, replacements and links queue preview
preparation after commit. The guest gallery and public API check the current
version after reading the CMS payload. Only verified clips appear on the next
page load. Members keep access to the original during preparation.

Before switching traffic, run `php artisan royal:prepare-previews` and require
a zero exit status. This scans all Royal uploads, including drafts and detached
assets. It checks the duration and decodes existing clips before adopting them,
repairs missing or damaged clips and stores a validation record beside each MP4
in private `royal-previews/`. Keep both files together. A repeat run should show
zero prepared and zero failed. On failure, check the reported video IDs in the
application log, correct the source or environment and rerun the command.
Restart the workers after deployment, check `php artisan queue:failed` and
confirm that the five-minute repair task appears in `php artisan schedule:list`
and runs from the Forge scheduler. Verify a new upload with the worker running
before opening playback.

If a file disappears after the gallery loads, the player gets a temporary 503 and checks
readiness with HEAD. After the response, Laravel starts the same preparation
job in a separate PHP process, at most once per source per 90 seconds. This
requires PHP CLI and FFmpeg on the web host. A failed preparation never
returns the original to a visitor without a pass. Existing external
video embeds are member-only; upload the source file in the post editor to offer
a protected 15-second preview. Live chat is removed from this page; existing chat
records and dedicated API routes are retained.

For local browser checks, run `php artisan db:seed --class=RoyalVideoQaSeeder`
after `QaAccountStateSeeder` (set `APP_URL` to the browser server URL). This creates
three clearly scoped local fixtures with a real 24-second test video and never
runs in production.
