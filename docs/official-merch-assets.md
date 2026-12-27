# Official collection assets — December 2, 2026

Reny selected these seven original mockups in the merchandise thread and approved USD 40 for each T-shirt, USD 70 for each hoodie and the Ceniza jacket, and USD 20 for the cap. This is the centered gray dragon cap correction, not the earlier cap design. The garment artwork and both views are preserved without cropping or regeneration.

Source: `Reny-assets-originales-tienda-2026-12-02.zip`, delivered in Slack thread `1796227481.104919`. The source inventory records the original archives and SHA-256 hashes. The files below were verified against those hashes before WebP conversion with Pillow (quality 90, method 6), at 768 × 512 and 1536 × 1024. Total exports: 1,141,946 bytes. Only the responsive exports are shipped; the source mockups stay in the supplied archive.

| Product code | Public file stem | Source PNG SHA-256 |
| --- | --- | --- |
| V3-T07 | `camiseta-marfil-vivo` | `9124103589f678cd65b2eb4172a068a3b94431626fa2badd44028dae99d72103` |
| V3-T02 | `camiseta-dragon-sombra` | `5cf195d9fe4146077903003e54d00429d69ffe8c6cbec43160d31f24019d3866` |
| V3-H07 | `hoodie-marfil-vivo` | `a6cb98030275640df23678c5d2f6a93a759bf98cbae2ddf4bb60aab02c0a4f01` |
| V3-J09 | `chaqueta-ceniza` | `74e20a567b45c7ed6aeaebed19af37cdc1e6a1ba61e33371f7c67d890945bb3f` |
| T02 | `camiseta-luna-roja` | `86b187a760846de16a557323646981a6491fd9cc7ce254c1a6e71aab68ef2adb` |
| GORRA-DRAGON-GRIS | `gorra-dragon-gris` | `d4871c1f9312be51d2f4ebc9472f3797030ea69d99033d66ba80dbb0f9e5e4ea` |
| H07 | `hoodie-reliquia` | `295f58ea83ed7db3f7942f56294b3f0fd76fc96e9d4eb33bb7864774c3e8effb` |

The existing five Dragon Wing photographs, USD 179 price and US3–US13 size selection are retained from #296. These additions are presented in `/newlanding`, with prices and enlargement links. They do not publish catalog records, enable checkout, assert stock or place supplier orders. The approved garment sizes were added later as documented below. Purchase activation remains tracked in #291/#292.

## Wings catalog cover approved December 2, 2026

Reny approved `Reny-Wings-catalogo-v1.png` in Slack thread `1796227481.104919` ("bomb súbelo"). This generated catalog mockup presents the pair on an ivory background to match the collection. Source SHA-256: `c8aa66a6b94581886b90a03c23ff50a51031b0d2e0b234a9ec8d3a3f88e670c0`.

The Dragon Wing grid card and its no-JavaScript image link use `dragon-wing/catalog-768.webp` (768 × 512, 35,324 bytes) and `dragon-wing/catalog-1536.webp` (1536 × 1024, 121,434 bytes). Exported with cwebp quality 90, method 6, preserving the full approved composition. The five supplied product photos remain in the details gallery, alongside the USD 179 price and existing size controls.

## Yoycol bases and sizes approved December 4, 2026

Reny replied “Yes” to the proposed bases in Slack thread `1796227481.104919`, after the orange lining of the Ceniza base was explicitly disclosed. These are approved blank products for the seven designs, not an identification inferred from the mockups. Public product pages were rechecked on December 4.

| Designs | Approved base | Published sizes |
| --- | --- | --- |
| V3-T07, V3-T02, T02 | [Oversize crewneck T-shirt, 230 gsm cotton](https://www.yoycol.com/product_detail/3MTXZB23) | S, M, L, XL, 2XL, 3XL, 4XL, 5XL |
| V3-H07, H07 | [Pullover hoodie, 310 gsm cotton](https://www.yoycol.com/product_detail/3MHZDM16) | XS, S, M, L, XL, 2XL, 3XL, 4XL, 5XL, 6XL |
| V3-J09 | [Bomber jacket without sleeve pocket](https://www.yoycol.com/product_detail/3MJKJM03) | XS, S, M, L, XL, 2XL, 3XL, 4XL, 5XL |
| GORRA-DRAGON-GRIS | [Baseball cap](https://www.yoycol.com/product_detail/3AMSYS15) | M |

`config/official_merch.php` maps each active design to its approved `yoycol_base_code` and shares the base's exact size list across `/store`, `/merch` and `/newlanding`. The cap is labeled M, without claiming a universal fit or unverified measurements. Sizes are informational while purchasing is unavailable. Dragon Wing's existing images, price and size controls remain unchanged.

Base codes identify blank products. They must not be used as `template_id`, `designCode`, `variantId` or `skuCode` for checkout or fulfillment. The approved artwork still needs to be applied to custom Yoycol templates and their real variant IDs imported through `YoycolCatalog`. Do not infer printable areas or change the approved artwork to match a blank. Shipping destinations/rates and PayPal payment verification remain outstanding in #291/#292.

## Dragón sombra hoodie added December 23, 2026

The black pullover uses the final front and back mockup with graphite scales down both sleeves from thread `1797880039.908109`. Source file `99c37d9b_Reny-Dragon-Sombra-hoodie-negro-mangas-con-escamas.png` has SHA-256 `166c2356860d7fe2efa79115ac71868b1d7e63f342fe85acc65afb03502346b3`. Both `hoodie-dragon-sombra` WebP exports preserve the full composition at 768 × 512 and 1536 × 1024 (cwebp quality 90, method 6).

The catalog uses `HOODIE-DRAGON-SOMBRA` for this design and keeps `V3-T02` for the T-shirt. The hoodie follows the collection's USD 70 price and uses the same `3MHZDM16` blank, XS through 6XL measurements and standard shipping as the other hoodies. [Manual checkout](manual-merch-paypal.md) handles payment. Fulfillment remains manual.

## Ceniza jacket retired December 27, 2026

Reny removed `V3-J09` from the official collection. The store now offers three T-shirts, three hoodies, the cap and Dragon Wing. The original jacket artwork remains available for existing order records. The old checkout link and shipping quote endpoint return HTTP 404 for this design.
