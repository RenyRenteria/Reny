# Official merch checkout UAT — 2026-12-09

Branch: `dos/yoycol-global-checkout-20261209`. Local SQLite database, PHP servers on loopback only. No production changes, actual payment, provider order or outbound notification.

- Full PHP suite: 467 tests, 5,504 assertions. Includes unique official mapping, approved pricing, stale/disabled/unpublished rejection, quote invalidation after reassignment, representative A/B/C and standalone zone rates, missing rates and existing PayPal amount/address coverage.
- JavaScript: 38 tests passed. Full Pint, Vite build and git diff check passed.
- Headless Playwright MCP: `/store`, `/merch`, `/newlanding` at 320/390/768/1440 px, eight distinct purchase links, no horizontal overflow or JavaScript page errors. Existing gallery remains separate from the purchase action.
- Local checkout: selected L and two USD40 shirts; New Zealand produced USD80 merchandise + USD11.25 simulated shipping = USD91.25. Changing country to Japan invalidated the quote; selecting Express recomputed shipping to USD20 and total to USD100. Simulated PayPal create/capture completed at the exact USD91.25 total in a separate local order.
- CMS browser: all eight mapping selectors rendered; saving USD1 on the linked Marfil vivo shirt retained its approved USD40 price.
- Before/after screenshots: `compra-{antes,despues}-{390,1440}.png`; quote screenshots: `checkout-envio-prueba-local-{390,1440}.png`. Captures are local fixtures, not production availability or actual provider prices.

The first local capture fixture returned a line-item ID instead of the PayPal order ID and was correctly rejected. Corrected the test fixture; the subsequent simulated purchase passed. This was not a production charge.

Outstanding activation: connect actual Yoycol custom templates and their size SKUs, securely configure integration credentials, complete the real PayPal sandbox gate in #260/#292, and deploy the reviewed release. Global coverage and using Yoycol shipping are now approved; do not ask those commercial questions again.
