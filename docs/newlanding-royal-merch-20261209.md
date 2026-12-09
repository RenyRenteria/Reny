# Royal Pass hero and two-model merch campaign

Reny requested replacing the concert-focused header on `/newlanding` with Royal Pass and replacing “Lleva el Takeover contigo.” with a new merch headline and a woman and man together.

Royal Pass now leads the page with “Más cerca. Más Reny.”, the existing approved studio portrait, and links to the existing Royal checkout and member area. The old final Royal section is promoted rather than duplicated. Navigation keeps its five destinations and the `#royal-pass` anchor; the skip link now targets `#royal-title`. The concert countdown initializer is removed so it cannot prevent the merch dialogs and navigation from initializing after its DOM is gone. Shows remains in navigation and the FAQ.

The merch campaign reads “Tu estilo. Tu era.” and uses a generated editorial image of two fictional adult models with the approved Marfil vivo and Dragón sombra designs as references. This is generated campaign imagery, not a photograph of manufactured samples. Both people remain together in the mobile crop. The existing eight-product grid, prices, sizes and purchase availability remain intact. The ivory/ink/ruby palette, DM Sans, open grid and 8 px buttons are preserved.

## Image provenance

Generated with the native `image_gen` tool, using the previous `collection-banner.webp` for mood and the official `camiseta-marfil-vivo-1536.webp` and `camiseta-dragon-sombra-1536.webp` files as garment references. Inspected visually, then encoded as WebP at full resolution and 960 px without changing the composition. Source PNG is retained with the thread's deliverables as `reny-merch-chica-chico.png`.

- `public/newlanding-assets/merch/collection-duo.webp`: 1897 × 829.
- `public/newlanding-assets/merch/collection-duo-960.webp`: responsive 960 px export.
- Copy stays in HTML. Both assets have new filenames and the CSS/JS version is updated.

## Final generation prompt

Use case: product-mockup. Asset: photorealistic fashion editorial banner for Reny Renteria merch, replacing the single male model in reference 1 with an adult woman and an adult man together. Reference 1 sets only the dark cinematic setting, restrained ruby rim lighting, ink shadows, natural skin and relaxed streetwear mood. Reference 2 is the exact ivory Marfil vivo T-shirt design for the woman. Reference 3 is the exact black Dragón sombra T-shirt design for the man. Preserve their small dragon chest marks and tonal feather/scale artwork along the right shoulder and side, oversized sleeves, fabric colors and front design placement; no added wording. Both fictional models in their twenties, confident natural expressions, woman with dark wavy shoulder-length hair, man with short textured curls, standing close side by side, visible heads and upper thighs. Natural proportions, fully clothed, unposed independent energy. Wide horizontal image, about 2.3:1. Both people grouped together in the right half, woman nearer center and man on the right, both faces well within frame with clear space above heads, and around 42 percent quiet dark empty wall on the left for HTML headline. Both must also fit together in a portrait crop of the right-hand portion. Dark warm concrete wall, faint ruby light on the far right, premium subtle photography. No text overlay, no watermark, no additional people or graphics. Output only the photographic campaign artwork.

## Scope

This updates the existing `/newlanding` preview. It keeps its `noindex, nofollow` metadata and does not replace `/`, create products, change checkout behavior, or require a migration or environment variable.

## Validation

- 462 PHP tests / 5,422 assertions, 38 JavaScript tests, Pint, Vite build and `git diff --check` passed.
- Playwright MCP UAT against the isolated local app passed at 320, 390, 600, 768, 900, 901 and 1440 px: one Royal hero/H1, no concert timer, loaded imagery, eight products, collection anchor, product image dialog, Escape/focus return, mobile menu and Royal anchor, and no horizontal overflow or page errors.
- Royal checkout and member destinations opened successfully with and without JavaScript; reduced-motion mode also exercised. No purchase was made.
- Before/after desktop and phone screenshots were captured and visually inspected, including both models and complete faces in the merch crop.
- The local Playwright CLI runner cannot launch because its Chromium headless-shell executable is not installed. Browser regression tests are included for CI; interactive UAT completed through the available Playwright MCP browser.
