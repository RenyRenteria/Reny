<dialog class="piece-dialog" id="size-guide" aria-labelledby="size-guide-title">
    <form method="dialog"><button aria-label="Cerrar guía" autofocus>×</button></form>
    <h2 id="size-guide-title">Guía de tallas</h2>
    <strong>{{ $name }}</strong>
    <p>Compara con una prenda extendida. Mide de axila a axila y multiplica por dos para obtener el contorno de pecho. Mide el largo desde el hombro hasta el borde inferior.</p>
    <table aria-label="Medidas de referencia en centímetros">
        <thead><tr><th scope="col">Talla</th><th scope="col">Pecho</th><th scope="col">Largo</th></tr></thead>
        <tbody>
            @foreach ($product['sizes'] as $size)
                <tr data-size="{{ $size }}">
                    <th scope="row">{{ $size }}</th>
                    @foreach ($base['measurements'][$size] as $value)
                        <td>{{ str_replace('.', ',', $value) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <p>Medidas orientativas en cm. Pueden variar hasta {{ $base['tolerance_cm'] }} cm.</p>
    <a href="https://www.yoycol.com/product_detail/{{ $product['yoycol_base_code'] }}" target="_blank" rel="noopener">Ver ficha de referencia en Yoycol</a>
</dialog>
