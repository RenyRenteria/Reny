# Official collection in Shop

Reny requested the eight approved pieces in Shop and PayPal sales. This change completes the display work on `/store` and `/merch`: the seven apparel/accessory designs and the approved Wings composition, at USD 40/70/20/179. The generic Signature Merch card is removed, including its CMS alias. The existing landing reads the same approved price/name configuration.

## Payment activation still outstanding

This PR does not enable sales or claim a successful payment. Apparel sizes, destination coverage and shipping charges have been requested from Reny in the originating thread. Wings sizes US3–US13 and the eight product prices are already confirmed. Reny will order/pay the supplier manually in phase 1.

Physical checkout recovery/notification work remains in #291, and real PayPal sandbox validation and deployment/provider configuration remain tracked in #292. The repository currently exposes only the `staging` environment. No new PayPal order, charge, refund or supplier order was created. No server connection or secret change was attempted. This presentation catalog does not register purchasable product keys or invent variants/shipping.

The old generic `/store/checkout/merch` endpoint is an existing path; this PR removes its storefront card, not the underlying checkout implementation. Its retirement is part of #291. Do not interpret removal of the visible button as completion of the payment activation work.

## UAT

Playwright MCP verified the running worktree on `127.0.0.1:8096`, using a fresh local SQLite database with no production credentials:

- `/store` and `/merch` at 320, 390, 768 and 1440 px: exactly eight pieces, approved prices, all artwork loaded, no horizontal overflow, two columns on phones and three on larger screens.
- Wings remains one ordinary grid card. Image enlargement, keyboard Enter/Escape, close button, backdrop and return of focus passed.
- Navigation from Shop to Shows and back preserves the gallery. Shows excludes the collection. A mobile navigation selector initially targeted the hidden desktop menu; the desktop navigation check subsequently passed.
- With JavaScript disabled, Wings opens the full approved image.
- No page JavaScript errors were observed during the eight viewport/page combinations.
- The public `/store` baseline still displayed Signature Merch at USD 48. Before/after screenshots at 390 and 1440 px are retained in the Slack task output.

The local browser test CLI could not launch because its downloaded Chromium executable is absent. UAT completed through the available Playwright MCP browser; the committed regression tests also run in CI, where Chromium is installed by the workflow.
