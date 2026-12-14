# Manual merchandise orders with PayPal

The eight approved merchandise cards previously required a current, published
Yoycol custom design and manufacturing SKU to open checkout. Reny confirmed on
December 11, 2026 that orders will be fulfilled manually and the website should
only collect payment through PayPal.

The independent checkout uses the approved design codes, prices and size ranges.
It collects quantity and delivery details, calculates the amount on the server,
and sends the selected size, quantity and address to PayPal. It creates no supplier
order and requires no Yoycol credentials or product mappings. The checkout uses the existing destination list without making a shipping API request. Activating
manual mode disables new Yoycol checkouts, including old direct product URLs;
existing supplier orders retain their reconciliation process.

Delivery quotes expire after 15 minutes, belong to the current browser session and
can be used once. The address is encrypted at rest. Price, size or shipping policy
changes require a new confirmation. Local-payment references and mixed carts are
not accepted for these products. Existing Royal Pass benefits are retained.

## Standard shipping approved December 12, 2026

Reny chose Yoycol Standard Shipping for manual orders. The site charges for one
design and size per checkout. It adds the first item fee plus the additional item
fee for every unit after the first. The customer sees both rates when selecting
a country and the total before authorizing PayPal. The server calculates the
amount in USD cents and checks the quote again before creating a PayPal order.

The prices in `config/yoycol_standard.php` are a dated copy of the **Standard
Shipping** rows retrieved from the public product pages on December 12. All
approved sizes had identical fees within each base. For [Panama (zone A)](https://www.yoycol.com/helpcenter/4/228/Yoycol-Shipping-Zone-Explanation)
the [first and additional item fees](https://www.yoycol.com/helpcenter/4/64/How-Yoycol-calculates-shipping-rates)
were as follows.

| Product | First (USD) | Additional (USD) |
| --- | ---: | ---: |
| [T-shirts](https://www.yoycol.com/product_detail/3MTXZB23) | 11.92 | 5.95 |
| [Hoodies](https://www.yoycol.com/product_detail/3MHZDM16) | 22.11 | 16.14 |
| [Ceniza jacket](https://www.yoycol.com/product_detail/3MJKJM03) | 22.29 | 16.89 |
| [Cap](https://www.yoycol.com/product_detail/3AMSYS15) | 8.95 | 2.97 |

Yoycol can [change rates](https://www.yoycol.com/shipping). Recheck the product
pages and the zone mapping before launch and when rates change. Update the
integer pairs, tests and verification date, then deploy and refresh the config
cache. If sizes start differing, pause the affected base by removing its rates
until size-specific pricing is available. The site does not check individual
postal codes or include import duties.

Seven designs have rates across 147 destinations. China has no Standard rate
for these bases. A missing rate still closes checkout for that item and destination.

Dragon Wing is the sole exception in standard mode. A pair costs USD 179
(whole sizes US3 through US13). Until the shoe base and its rates are confirmed,
PayPal collects the product subtotal only. The buyer must acknowledge separate
shipping before payment. Quote and collect shipping manually before dispatch,
using the order details in the CMS. No supplier order is placed automatically.

## Activation in Laravel Forge

With PayPal configured and supplier checkout off, all eight pieces
offer **Comprar** by default. Missing or blank shipping mode
selects `yoycol_standard`. No extra environment entries are required in this case.
An explicit `MANUAL_MERCH_ENABLED=false` still pauses manual sales. Other shipping
modes require explicit enablement. A missing PayPal client ID or secret, or an
invalid shipping policy, keeps the manual checkout and quote endpoints closed.

1. Check migrations, PayPal configuration, webhook and scheduler before launch.
   Retain `APP_KEY`. Test a purchase and refund in an isolated PayPal sandbox first.
   Deploy the reviewed release using the site's normal deployment process.
2. If an existing setting pauses sales or enables supplier checkout, use
   [Forge → renyrenteria.com → Settings → Environment](https://laravel.com/forge/docs/sites/environment-variables)
   to select manual checkout explicitly. Keep all other values intact.

   ```dotenv
   YOYCOL_ENABLED=false
   MANUAL_MERCH_SHIPPING_MODE=yoycol_standard
   MANUAL_MERCH_ENABLED=true
   ```

3. Save with `php artisan config:cache` selected. The repository's normal
   deployment script also refreshes the cache via `php artisan optimize`.
4. Check `/merch` for eight **Comprar** links. Dragon Wing should show USD 179.00
   per pair and shipping payable separately. Two Marfil vivo T-shirts to
   Panama should show USD 80.00 plus USD 17.87 shipping, USD 97.87 in total.
   Stop before approving a live payment. To pause sales, set both enabled
   flags to false and refresh the cache again.

The existing `included`, `separate` and `fixed` modes remain available for other
policies. Only `fixed` reads `MANUAL_MERCH_SHIPPING_CENTS`.

## Validation, December 12

Local Playwright UAT checked the seven purchase links on home, store, merch
and newlanding at 320, 390, 768 and 1440 px. Changing destination and quantity
cleared the old quote. The simulated PayPal capture for Panama matched the
breakdown above and created a completed manual order and zero supplier orders.
The local browser CLI was unable to launch Chromium on this Mac. The CI
browser suite runs separately. The real PayPal sandbox test remains open.

## Operations

The CMS Store editor links to **Merch · Pedidos manuales**. Administrators and artist
administrators can see payment status, product, size, quantity, delivery contact,
address and shipping-payment arrangement. Guests, fans and editors cannot access
the page. Only dispatch a paid order after checking any separate shipping payment.
Refunds continue through the existing verified PayPal refund webhook. The page
warns against dispatching a pending, cancelled or refunded order.

The scheduled `merch:recover-payments` command checks ambiguous payments through
read-only PayPal lookups. It continues when new sales are paused and never issues
a replacement capture or supplier request. Manual capture cannot be cancelled or
repeated once confirmation starts. Existing account purchase history shows the
confirmed purchase; delivery coordination remains manual. This change does not
add shipment tracking or automatic customer/operator email.

## Validation, December 11

475 PHP tests (5,519 assertions), 38 JavaScript tests, Pint, Vite and diff checks passed.
The full local PHP run used `php -d memory_limit=512M vendor/bin/phpunit` after the
128 MB CLI limit was exhausted during a repeated suite run.

PHP feature tests exercise all eight buy links with Yoycol disabled, approved
sizes and prices, shipping modes, required delivery acknowledgment, encrypted
addresses, session ownership, single use, expiry, changed prices/policy, rejected
mixed/local checkout, PayPal item/address/amount payloads, successful capture,
cancellation after capture starts, lost-response recovery, incorrect capture
amounts, refunded orders and operator permissions.

Headless Playwright MCP UAT against the isolated running app passed at
320/390/768/1440 pixels: home/store/merch links, images and overflow; form validation,
total confirmation, quantity-change invalidation, cancellation and successful
checkout. Two shirts total USD 80; changing to three totals USD 120. The simulated
cancelled order has no capture, the completed order has the size and quantity,
and neither creates a supplier fulfillment. A local admin login verifies both
orders and their delivery details. The PayPal SDK and provider were simulated;
real local controllers, validation, transactions and persistence were exercised.

Before screenshots show the live disabled cards. After screenshots show the
local manual-checkout fixture. Both desktop and mobile images were inspected.
The local CLI browser suite cannot launch because its Chromium executable is not
installed; MCP browser UAT is complete, and GitHub CI runs the browser suite.

No real PayPal sandbox/live purchase or refund was performed. This runtime has no
PayPal, Yoycol or Forge integration credentials and SSH is disabled. Production
deployment and activation are not completed by this PR. A real sandbox purchase,
including a refund and capture-recovery check, remains a release validation step.

Evidence: [before, mobile](qa/manual-merch-paypal-20261211/merch-antes-390.png),
[after, local mobile](qa/manual-merch-paypal-20261211/merch-despues-local-390.png),
[simulated checkout, desktop](qa/manual-merch-paypal-20261211/checkout-manual-simulado-1440.png).
