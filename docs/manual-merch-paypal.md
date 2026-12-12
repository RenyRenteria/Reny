# Manual merchandise orders with PayPal

The eight approved merchandise cards previously required a current, published
Yoycol custom design and manufacturing SKU to open checkout. Reny confirmed on
December 11, 2026 that orders will be fulfilled manually and the website should
only collect payment through PayPal.

The independent checkout uses the approved design codes, prices and size ranges.
It collects quantity and delivery details, calculates the amount on the server,
and sends the selected size, quantity and address to PayPal. It creates no supplier
order and requires no Yoycol credentials or product mappings. The existing 148
destination names are reused without making a shipping API request. Activating
manual mode disables new Yoycol checkouts, including old direct product URLs;
existing supplier orders retain their reconciliation process.

Delivery quotes expire after 15 minutes, belong to the current browser session and
can be used once. The address is encrypted at rest. Price, size or shipping policy
changes require a new confirmation. Local-payment references and mixed carts are
not accepted for these products. Existing Royal Pass benefits are retained.

## Shipping decision and activation

The earlier commercial agreement was to add a destination-based Yoycol shipping
quote. Removing that integration does **not** authorize free shipping or a new
flat price. Reny's choice of the independent shipping policy is still pending.
The code defaults to `MANUAL_MERCH_ENABLED=false`, with no shipping mode selected.
The `separate` screenshots and browser checks are explicitly local fixtures,
not a selected policy or production activation.

After the merchant confirms the policy, configure exactly one of:

- `MANUAL_MERCH_SHIPPING_MODE=included`: the approved retail prices include shipping.
- `MANUAL_MERCH_SHIPPING_MODE=separate`: charge only for products now, then the team
  quotes and collects shipping manually before dispatch. The storefront, required
  acknowledgment, payment breakdown and success message all disclose the extra
  payment. No second charge is created automatically.
- `MANUAL_MERCH_SHIPPING_MODE=fixed` and `MANUAL_MERCH_SHIPPING_CENTS=<approved USD cents>`:
  add that flat shipping charge once per checkout, regardless of quantity.

Apply migrations through the normal deployment process, retain `APP_KEY`, configure
the existing PayPal integration and verify the scheduler. Do not enable sales with
an unconfirmed policy. After reviewing and validating the release, set
`MANUAL_MERCH_ENABLED=true` and refresh the Laravel configuration cache. A missing
or invalid policy blocks new manual checkout. Setting the flag to false pauses
manual sales; keep `YOYCOL_ENABLED=false` when all merchandise sales should be paused.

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
