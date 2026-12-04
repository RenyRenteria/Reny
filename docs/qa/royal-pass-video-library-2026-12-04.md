# Royal Pass video library UAT

Branch: `dos/royal-pass-videos-20261204`

Verified against an isolated SQLite database at `http://127.0.0.1:8124`, using
Playwright MCP. The local CLI browser was unavailable (Chromium headless shell
was not installed), so browser verification used the available Playwright browser.

- 320, 390, 768 and 1440 px: gallery renders without horizontal overflow, no live
  chat, dialogs open, Escape closes and returns focus to the selected thumbnail.
- Guest: the served file has duration exactly 15 seconds. Seeking to the end
  produces the Royal Pass prompt and focuses the checkout link. Reopening works.
- Active Royal: real 24-second fixture plays past 16 seconds, without an upsell.
- Registered, expired, payment-failed and refunded accounts: exactly 15 seconds
  and the Royal Pass prompt, with no JavaScript errors.
- Checkout link opens `/store/checkout/royal`. Persistent navigation from Music
  back to Royal Pass correctly initializes the player again.
- Before screenshots captured from the public Royal Pass page; after screenshots
  captured locally with the same five public titles/posters. Playback uses a
  synthetic 24-second fixture; no customer account or purchase was used.

Validation: 461 PHP tests, 38 JavaScript tests, Pint and Vite build passed.
New browser regression tests cover guests, active and expired accounts at all four
viewport widths; CI seeds an isolated video fixture for these tests.

Deployment: migration moves existing video attachments to private storage and
preserves their view counts. Back up database and media together. Both media disks
must use local storage and private originals must stay outside the web root.
External embeds have a member gate; a source upload is required for a secure
15-second preview. Production's current five videos are uploaded attachments.
