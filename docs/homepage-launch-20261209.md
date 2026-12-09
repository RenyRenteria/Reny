# Royal Pass homepage launch

The public `/` now renders the approved `/newlanding` campaign: Royal Pass first, discovery at `/royals`, the left-image/right-copy merch banner, and the eight approved products. `/newlanding` remains available, with noindex and a canonical pointing to `/`. The public homepage is indexable and retains the Reny Renteria title, sharing metadata, Google Analytics configuration and first-party page-view reporting.

Returning home from Music, Shop or Royals loads the standalone campaign document so its stylesheet, dialogs and menu initialize correctly. Other public tabs retain their existing persistent music navigation. The private Home preview uses the same campaign, and its editor explains that the older shared storefront settings control Shop and Shows. Legacy template and CMS payload coverage remain in the test suite; superseded homepage video/concert/album assertions were replaced with campaign coverage.

## Validation

- PHP: 452 tests, 5,233 assertions. JavaScript: 38 tests. Full Pint, Vite build and `git diff --check` pass.
- Fixed missing Playwright entries in the existing lockfile; clean `npm ci --ignore-scripts` succeeds.
- Playwright MCP UAT at 320/390/768/901/1440 px: all eight products and images, canonical and indexability, one homepage page-view event, no horizontal overflow or page errors. Captured and inspected before/after screenshots at 390 and 1440 px.
- At 320/390/768/1440 px: collection anchor, product enlargement, Escape/focus restoration, Wings size selection, Royal discovery, Shop navigation and browser Back pass. Royal discovery also works with JavaScript disabled.
- Local admin login and Home preview verified: current campaign, private no-store/noindex headers and no Google tag.
- CLI browser startup is blocked by the missing Chromium executable in this runtime. Running-app UAT completed using Playwright MCP; the browser regression suite runs in CI.

## Merch PayPal request remains pending

This change does not activate merch sales. Reny requested activation in the same conversation, but destination countries and shipping charges still need his answer. Previously approved prices, Yoycol bases and sizes are preserved. Phase 1 remains manual supplier purchasing by Reny.

The commerce activation work is tracked in PR #291 and issue #292. Neither has completed the real-provider gate. The eight display products are not mapped to configured custom supplier templates/SKUs, and this runtime has no PayPal sandbox or Yoycol credentials. The live Royal Pass checkout displays a PayPal iframe, which verifies SDK rendering only; it does not establish a successful merch purchase. No purchase, charge, refund, supplier order, production configuration change or deployment was performed.
