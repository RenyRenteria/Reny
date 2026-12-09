# Royal Pass hero and two-model merch campaign

Reny requested replacing the concert-focused header on `/newlanding` with Royal Pass and replacing “Lleva el Takeover contigo.” with a new merch headline and a woman and man together.

Royal Pass now leads the page with “Más cerca. Más Reny.” and an editorial adaptation of Reny's existing photograph. “Descubrir Royal Pass” opens the public `/royals` landing page, where guests can discover the content before purchasing; “Ya soy Royal” also opens the member area at `/royals`. The old final Royal section is promoted rather than duplicated. Navigation keeps its five destinations and the `#royal-pass` anchor; the skip link now targets `#royal-title`. The concert countdown initializer is removed so it cannot prevent the merch dialogs and navigation from initializing after its DOM is gone. Shows remains in navigation and the FAQ.

The merch campaign reads “Tu estilo. Tu era.” and uses a generated editorial image of two fictional adult models with the approved Marfil vivo and Dragón sombra designs as references. This is generated campaign imagery, not a photograph of manufactured samples. At Reny's follow-up request, the photograph is on the left and the text on the right above 700 px. On phones the image comes before the text, keeping both people visible. CSS reframes the same artwork without mirroring the garments or their designs. The existing eight-product grid, prices, sizes and purchase availability remain intact. The ivory/ink/ruby palette, DM Sans, open grid and 8 px buttons are preserved.

## Image provenance

Generated with the native `image_gen` tool, using the previous `collection-banner.webp` for mood and the official `camiseta-marfil-vivo-1536.webp` and `camiseta-dragon-sombra-1536.webp` files as garment references. Inspected visually, then encoded as WebP at full resolution and 960 px without changing the composition. Source PNG is retained with the thread's deliverables as `reny-merch-chica-chico.png`.

- `public/newlanding-assets/merch/collection-duo.webp`: 1897 × 829.
- `public/newlanding-assets/merch/collection-duo-960.webp`: responsive 960 px export.
- Copy stays in HTML. Both assets have new filenames and the CSS/JS version is updated.

## Final generation prompt

Use case: product-mockup. Asset: photorealistic fashion editorial banner for Reny Renteria merch, replacing the single male model in reference 1 with an adult woman and an adult man together. Reference 1 sets only the dark cinematic setting, restrained ruby rim lighting, ink shadows, natural skin and relaxed streetwear mood. Reference 2 is the exact ivory Marfil vivo T-shirt design for the woman. Reference 3 is the exact black Dragón sombra T-shirt design for the man. Preserve their small dragon chest marks and tonal feather/scale artwork along the right shoulder and side, oversized sleeves, fabric colors and front design placement; no added wording. Both fictional models in their twenties, confident natural expressions, woman with dark wavy shoulder-length hair, man with short textured curls, standing close side by side, visible heads and upper thighs. Natural proportions, fully clothed, unposed independent energy. Wide horizontal image, about 2.3:1. Both people grouped together in the right half, woman nearer center and man on the right, both faces well within frame with clear space above heads, and around 42 percent quiet dark empty wall on the left for HTML headline. Both must also fit together in a portrait crop of the right-hand portion. Dark warm concrete wall, faint ruby light on the far right, premium subtle photography. No text overlay, no watermark, no additional people or graphics. Output only the photographic campaign artwork.

## Royal Pass image provenance and final prompt

The native `image_gen` tool edited `public/images/artist/reny-live-portrait.webp`, an existing photograph of Reny. This is an AI-assisted editorial adaptation, not a new documentary photograph. The output preserves his recognizable singing pose and smile, replaces the blue stage/signage with an ink/ruby backdrop, and supplies a larger responsive image in place of the 399 px studio screenshot. The original photograph is retained. Text remains in HTML.

- `public/newlanding-assets/royal/reny-royal-editorial.webp`: 1448 × 1086.
- `public/newlanding-assets/royal/reny-royal-editorial-768.webp`: 768 × 576.
- Source PNG delivered as `reny-royal-pass-banner.png`, with this prompt and provenance also in `royal-pass-imagen-procedencia.txt`.

Use case: identity-preserve. Asset type: premium Royal Pass artist website hero photograph, replacing a low-resolution studio screenshot. Edit the provided real photograph of Reny Renteria. Preserve his exact recognizable face, skin tone, smile, facial hair, hairstyle with front braids, body proportions, black satin outfit, original singing pose, handheld microphone and hand anatomy. Create a polished waist-up editorial crop with the entire hair silhouette visible and generous 15 percent headroom. Keep the face and shoulders in the middle third so this works inside responsive desktop and phone crops. Replace only the blue stage environment with a quiet ink-black photographic backstage background, warm charcoal shadows and subtle ruby-red glow at the far right, understated atmospheric depth. Remove the RNF stage sign and all lettering. Color-grade the existing subject naturally with soft warm ivory key light, realistic skin and restrained ruby edge light, retain photographic authenticity and fine texture. This is an intimate artist-membership campaign, welcoming, confident, refined. Landscape 4:3 image, sharp high quality, no text, no logos, no overlays, no crown, no pass card, no extra people, no invented jewelry. Do not change facial structure or replace him with another man. Output only the final photographic artwork.

## Scope

This updates the existing `/newlanding` preview. It keeps its `noindex, nofollow` metadata and does not replace `/`, create products, change checkout behavior, or require a migration or environment variable.

## Validation

- 462 PHP tests / 5,424 assertions, 38 JavaScript tests, Pint, Vite build and `git diff --check` passed after the follow-up changes.
- Playwright MCP UAT against the isolated local app passed at 320, 390, 600, 700, 701, 768, 900, 901, 1440 and 1920 px: correct left-image/right-copy desktop order and image-first phone order, loaded imagery, eight products, collection anchor, product image dialog, Escape/focus return, mobile menu and Royal anchor, and no horizontal overflow or page errors.
- “Descubrir Royal Pass” opened `/royals` as a guest, displaying “Más cerca de Reny” and “Videos y novedades”, without a checkout redirect. The same discovery link worked with JavaScript disabled; reduced-motion mode also exercised. No purchase was made.
- Before/after desktop and phone screenshots were captured and visually inspected, including both models and complete faces in the merch crop.
- The Chromium CLI browser was installed in `/private/tmp`, but macOS sandbox restrictions prevented it from launching (`MachPortRendezvousServer: Permission denied`). Browser regression tests are included for CI; running-app UAT completed through the available Playwright MCP browser.
