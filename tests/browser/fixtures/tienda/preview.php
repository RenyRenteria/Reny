<?php

// CLI-only, standalone QA fixture. Never load the application environment or any payment credentials.
// php tests/browser/fixtures/tienda/preview.php > storage/app/tienda.html
if (PHP_SAPI !== 'cli') {
    exit;
}

$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';

$assets = $root.'/public/newlanding-assets/';
$embed = static fn (string $file, string $type = 'image/webp'): string => 'data:'.$type.';base64,'.base64_encode(file_get_contents($assets.$file));
$merch = require $root.'/config/official_merch.php';
$countries = array_map(static fn (array $country) => $country['region'], (require $root.'/config/yoycol.php')['countries']);
$rates = require $root.'/config/yoycol_standard.php';
$pieces = [...$merch['products'], $merch['dragon_wing']];
$photos = ['pair-front' => 'Frente', 'pair-back' => 'Parte trasera', 'left-side' => 'Lado izquierdo', 'right-side' => 'Lado derecho', 'pair-alternate' => 'Vista en ángulo'];
$catalog = [];
foreach ($pieces as $piece) {
    $base = $piece['yoycol_base_code'] ?? '';
    $catalog[$piece['code']] = [
        'base' => $base,
        'name' => str_replace('Hoodie ', 'Sudadera ', $piece['name']),
        'cents' => $piece['price'] * 100,
        'sizes' => $merch['yoycol_bases'][$base]['sizes'] ?? [],
        'note' => $merch['yoycol_bases'][$base]['note'] ?? '',
    ];
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; img-src data:; font-src data:; style-src 'unsafe-inline'; script-src 'unsafe-inline'; form-action 'none'; base-uri 'none'">
<title>Reny Rentería · Vista de prueba</title>
<style>
/* <?= file_get_contents($assets.'DM-Sans-LICENSE.txt') ?> */
<?php foreach ([400, 500, 600] as $weight) { ?>
@font-face { font-family: "DM Sans"; font-weight: <?= $weight ?>; src: url("<?= $embed("assets/dm-sans-$weight.ttf", 'font/ttf') ?>"); }
<?php } ?>
<?php readfile(__DIR__.'/preview.css'); ?>
</style>
</head>
<body>
<svg style="display:none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="arrow" viewBox="0 0 24 24"><path d="M3 12h18m-7-7 7 7-7 7"/></symbol>
    <symbol id="crown" viewBox="0 0 24 24"><path d="m2 5 5 5 5-7 5 7 5-5-2 11H4ZM5 20h14"/></symbol>
</svg>
<a href="#contenido" class="skip">Saltar al contenido</a>
<header>
    <a href="#inicio" aria-label="Reny Rentería, inicio"><img width="120" class="signature" src="<?= $embed('assets/signature-black.png', 'image/png') ?>" alt="Reny Rentería"></a>
    <button id="menu" aria-expanded="false" aria-controls="links">Menú <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M1 8h22M1 16h22"/></svg></button>
    <nav id="links" aria-label="Principal">
        <a href="#tienda">Tienda</a>
        <a href="https://renyrenteria.com/shows" target="_blank" rel="noopener">Entradas</a>
        <a href="https://renyrenteria.com/music" target="_blank" rel="noopener">Música</a>
        <a href="https://renyrenteria.com/royals" target="_blank" rel="noopener">Royal Pass</a>
        <a href="https://renyrenteria.com/account" target="_blank" rel="noopener">Ya soy Royal</a>
    </nav>
</header>
<main id="contenido" tabindex="-1">
    <section id="inicio">
        <div class="hero">
            <img src="<?= $embed('royal/reny-royal-editorial.webp') ?>" alt="Reny sonríe con el micrófono en la mano bajo la luz rubí del escenario.">
            <div class="copy">
                <h1>Más cerca. <em>Más Reny.</em></h1>
                <p>Descubre mi colección o únete a los Royals para ver contenido exclusivo.</p>
                <div class="actions">
                    <a href="#tienda" class="button">Ver tienda <svg aria-hidden="true"><use href="#arrow"/></svg></a>
                    <a href="https://renyrenteria.com/royals" target="_blank" rel="noopener" class="button"><svg aria-hidden="true"><use href="#crown"/></svg> Royal Pass</a>
                </div>
            </div>
        </div>
        <a class="campaign wrap" href="#tienda">
            <div><small>Colección oficial</small>
            <h2>Son of the Dragon <svg aria-hidden="true"><use href="#arrow"/></svg></h2></div>
            <img src="<?= $embed('merch/collection-duo.webp') ?>" alt="Dos modelos con camisetas Marfil vivo y Dragón sombra">
        </a>
    </section>
    <section id="tienda" class="wrap" hidden>
        <h1>Tienda oficial</h1>
        <nav class="categories" aria-label="Categorías">
            <a href="#tienda" aria-current="page">Colección</a>
            <a href="https://renyrenteria.com/shows" target="_blank" rel="noopener">Entradas</a>
            <a href="https://renyrenteria.com/music" target="_blank" rel="noopener">Música</a>
        </nav>
        <div class="line"><h2 lang="en">Son of the Dragon</h2><span><?= count($pieces) ?> piezas</span></div>
        <div class="grid">
        <?php foreach ($pieces as $piece) {
            $id = $piece['code'];
            $shoe = $id === 'DRAGON-WING';
            [$type, $name] = $shoe ? ['Zapatillas', 'Dragon Wing'] : explode(' ', $catalog[$id]['name'], 2);
            $path = 'merch/'.($shoe ? '' : 'official/').$piece['image'].'-1536.webp';
            $action = $shoe ? 'Consultar' : 'Comprar';
            ?>
            <a class="card" href="#pieza-<?= e($id) ?>">
                <img id="foto-<?= e($id) ?>" width="1536" height="1024" src="<?= $embed($path) ?>" alt="">
                <span><?= e($type) ?></span>
                <h3><?= e($name) ?></h3>
                <strong>US$<?= $piece['price'] ?></strong>
                <span class="button"><?= $action ?> <svg aria-hidden="true"><use href="#arrow"/></svg></span>
            </a>
        <?php } ?>
        </div>
    </section>
    <section id="detail" class="wrap" hidden>
        <a href="#tienda" class="back"><svg aria-hidden="true"><use href="#arrow"/></svg> Volver a la tienda</a>
        <div class="product">
            <div>
                <button class="image" aria-label="Ampliar foto"><img id="photo" alt=""></button>
                <div id="gallery" hidden>
                    <?php foreach ($photos as $file => $label) { ?>
                        <button aria-label="<?= $label ?>"><img src="<?= $embed("merch/dragon-wing/$file-600.webp") ?>" alt="<?= $label ?>"></button>
                    <?php } ?>
                </div>
                <div class="line"><h1 id="name"></h1><strong id="price"></strong></div>
                <p id="benefit"><svg aria-hidden="true"><use href="#crown"/></svg> Incluye un mes de Royal Pass</p>
                <p id="note"></p>
            </div>
            <div id="inquiry" hidden>
                <h2>Consulta tu talla</h2>
                <p>De US 3 a US 13. Indícanos tu talla y destino para confirmar el envío antes de comprar.</p>
                <a class="button" target="_blank" rel="noopener" href="https://renyrenteria.com/contacto">Consultar envío <svg aria-hidden="true"><use href="#arrow"/></svg></a>
            </div>
            <div id="checkout">
                <div class="line"><h2 id="sizeTitle">Elige tu talla</h2><button class="text" id="guide">Guía de tallas</button></div>
                <div id="sizes" role="radiogroup" aria-labelledby="sizeTitle" aria-describedby="warning"></div>
                <p id="warning" role="alert"></p>
                <div class="fields">
                    <div><span id="units">Cantidad</span>
                        <div class="stepper" role="group" aria-labelledby="units">
                            <button aria-label="Quitar una unidad" id="minus">−</button>
                            <output id="count">1</output>
                            <button aria-label="Añadir una unidad" id="plus">+</button>
                        </div>
                    </div>
                    <label>Enviar a<select id="country"></select></label>
                </div>
                <div class="bill" aria-live="polite" aria-atomic="true">
                    <div class="line"><span id="items"></span><strong id="subtotal"></strong></div>
                    <div class="line"><span>Envío estándar</span><strong id="shipping"></strong></div>
                    <div class="line total"><span>Total estimado</span><strong id="total"></strong></div>
                </div>
                <p>No incluye posibles impuestos de importación.</p>
                <button class="button primary" id="next">Ingresar mi dirección <svg aria-hidden="true"><use href="#arrow"/></svg></button>
                <p class="center">Pagarás con PayPal en el último paso.</p>
            </div>
        </div>
    </section>
</main>
<footer>Vista de prueba · Sin pedidos ni cobros</footer>
<dialog id="modal" aria-labelledby="title">
    <button class="close" aria-label="Cerrar" autofocus>×</button>
    <h2 id="title"></h2>
    <div id="panel"></div>
</dialog>
<noscript>Activa JavaScript para probar el recorrido de compra.</noscript>
<script type="application/json" id="data"><?= json_encode(compact('catalog', 'countries', 'rates'), JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script>
<script>
<?php readfile(__DIR__.'/preview.js'); ?>
</script>
</body>
</html>
