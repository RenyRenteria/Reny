# Royal preview preparation, 2026-12-09

Branch: `dos/previews-paypal-20261209`.

## Behavior

Royal uploads, replacements and previously public videos attached to posts queue
preview preparation after the database transaction commits. This job always uses
the durable `database` connection, including when the application's default is
`sync`. Editing the title alone does not enqueue work. Deleted or unprotected
assets are skipped by previously queued jobs.

Preview encoding is versioned, limited to 15 seconds, at most 720 pixels on
either dimension, 30 fps, H.264 CRF 28 with a 1200 kbit/s maximum rate, AAC
96 kbit/s stereo and MP4 faststart. The file is published by atomic rename under
a shared cache lock. Originals remain private and unchanged.

Playback only reads prepared files. A missing preview returns 503 immediately
with `Retry-After: 5`; it never starts FFmpeg or returns the original to a guest.
Membership and publication are still checked on every request, including ranges.
Hovering a preview starts loading only that clip, except with data saver enabled.
Closing the dialog clears its source; opening it again rechecks access.

## Deployment requirement

Before switching traffic to the reviewed release, run in its app directory:

```sh
php artisan royal:prepare-previews
```

The command prepares existing videos, skips already prepared versions, continues
past individual failures and exits nonzero if any video failed. A nonzero result
must be resolved before switching traffic. Do not skip this step: the previous
preview encoding is not used as a fallback.

Run a supervised database worker with `php artisan queue:work database
--tries=3 --timeout=75`; ensure its queue matches `DB_QUEUE` and
`DB_QUEUE_RETRY_AFTER` exceeds 75 seconds (default: 90). FFmpeg has a 60-second
timeout, below the 75-second job timeout and 80-second cache lock. Ensure the
existing scheduler runs every minute. Its five-minute `royal:prepare-previews`
task recovers missing clips even if the worker is unavailable. The scheduler and
worker need the same private storage and cache configuration as the web app.

These timeout/commit requirements follow the
[Laravel queue documentation](https://laravel.com/php/docs/13.x/queues).
No production deployment or server command was performed from this runtime.

## Verification

- Full PHP suite: 463 tests, 5,348 assertions. Use `APP_URL=http://localhost
  composer test`; the existing analytics origin test assumes localhost. The first
  run with the local preview URL failed that unrelated assertion, then passed
  with the expected test origin.
- JavaScript: 38 tests. Full Pint, Vite build and `git diff --check` passed.
- Preparation tests: commit/rollback, durable dispatch, replacement/title edits,
  deleted assets, short videos, 720x1280/60fps source with audio, bounded output,
  faststart, idempotence, backfill partial failure and no request-time encoding.
- Playwright MCP at 320/390/768/1440 px: no gallery-wide downloads, one selected
  preview loads on hover, 15-second cutoff, upgrade focus, Escape, source cleanup,
  restored trigger focus, reopening and no overflow. No JavaScript page errors.
- Active member: 24-second fixture plays beyond 16 seconds. Registered, expired,
  failed-payment and refunded fixtures: exactly 15 seconds.
- Local worker UAT: removed the three disposable prepared fixtures, confirmed
  immediate 503 and visible retry message, ran the actual database queue worker,
  then reopened the dialog successfully. The recovery command reported zero
  remaining preparations/failures. The intentional 503 appears in the browser
  console; it was an expected failure-path check.
- Cold local playback: 227–435 ms, with 705,016-byte clips. These are loopback
  measurements with a synthetic video, not production network timing guarantees.
- Before screenshots use the public page. After screenshots use a local database
  with synthetic media: `adelantos-{antes,despues}-{390,1440}.png`.

## PayPal request: externally blocked

Read-only browser verification on December 9 found a PayPal iframe on the public
Royal Pass checkout. This proves button loading only, not a successful capture.
The public store still shows eight unavailable official pieces. PR #305 is merged
and its destination-shipping copy is deployed, so merely redeploying it does not
populate the missing custom Yoycol products/SKUs.

Actual product mappings and real provider verification remain tracked in #292
and #260; the payment recovery changes in #291 are still open. This task has no
PayPal, Yoycol or Forge credentials configured. The user was asked whether the
custom Yoycol products exist and which payment flow they meant. No answer was
available during this verification. No purchase, supplier order, refund or
production configuration change was performed. Existing approval of global
shipping charged at Yoycol rates remains in force.
