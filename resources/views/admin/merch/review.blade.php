<dialog id="review" aria-labelledby="review-title">
    <div class="mm-between mm-bar">
        <h2 id="review-title">Vista previa</h2>
        <button type="button" class="mm-btn" data-close aria-label="Cerrar" autofocus>×</button>
    </div>
    <div class="mm-review">
        <section>
            <div class="mm-actions">
                <button class="mm-btn" data-preview="{{ route('admin.merch.preview', ['live' => 1]) }}" aria-pressed="false">Publicada</button>
                <button class="mm-btn" data-preview="{{ route('admin.merch.preview') }}" aria-pressed="true">Borrador</button>
                <a class="mm-link" data-full href="{{ route('admin.merch.preview') }}" target="_blank" rel="noopener">Ampliar ↗</a>
            </div>
            <iframe title="Portada y catálogo sin compras" sandbox="allow-scripts allow-modals"></iframe>
        </section>
        <section class="mm-stack">
            <h3>Revisar cambios</h3>
            @if (! $dirty)<p>La tienda está al día.</p>@endif
            @foreach ($pieces as $code => $item)
                @php($old = $published->get($code))
                @if ($old !== $item)
                    <div>
                        <b>{{ $item['display_name'] }} · {{ $code }}</b>
                        @if (! $old)
                            <p>Nueva pieza · US${{ $item['price'] }} · {{ $states[$item['state']] }}</p>
                        @else
                            @if ($item['name'] !== $old['name'])<p>Antes se llamaba {{ $old['display_name'] }}</p>@endif
                            @if ($item['price_cents'] !== $old['price_cents'])<p>US${{ $old['price'] }} → US${{ $item['price'] }}</p>@endif
                            @if ($item['state'] !== $old['state'])<p>{{ $states[$old['state']] }} → {{ $states[$item['state']] }}</p>@endif
                            @if ($item['sizes'] !== $old['sizes'])<p>Tallas · {{ implode(', ', $item['sizes']) }}</p>@endif
                            @if ($item['photo'] !== $old['photo'] || $item['alt'] !== $old['alt'])<p>Foto o texto alternativo</p>@endif
                        @endif
                        @if ($item['state'] === 'sale' && config('manual_merch.enabled') && ! $checkout->available($item))
                            <p>Sin compra disponible. Revisa PayPal y las tarifas de envío.</p>
                        @endif
                    </div>
                @endif
            @endforeach
            @foreach ($published->diffKeys($pieces) as $removed)<p>Se retira {{ $removed['display_name'] }}</p>@endforeach
            @if ($pieces->keys()->all() !== $published->keys()->all())<p>Cambia el orden o la cantidad de piezas.</p>@endif
            @if ($cover !== $liveCover)
                <b>Portada actualizada</b>
                @foreach (['left' => 'izquierdo', 'right' => 'derecho'] as $side => $label)
                    @if ($cover[$side] !== $liveCover[$side])<p>Marcador {{ $label }} · {{ $cover[$side] ?? 'Se retira' }}</p>@endif
                @endforeach
            @endif
            @if ($dirty)
                <form method="post" action="{{ route('admin.merch.publish') }}" class="mm-stack" data-save>
                    @csrf
                    <input type="hidden" name="version" value="{{ $version }}">
                    <label class="mm-check"><input type="checkbox" name="confirm" value="1" required> Confirmo los cambios en inicio, tienda y compra</label>
                    <p role="alert" hidden></p>
                    <button class="mm-btn primary">Publicar colección</button>
                </form>
            @endif
            <details>
                <summary>Historial de publicaciones</summary>
                <form action="{{ route('admin.merch.restore') }}" method="post" data-save class="mm-stack">
                    @csrf
                    <input type="hidden" name="version" value="{{ $version }}">
                    <label>Versión<select name="revision">
                        @foreach ($history as $revision)
                            <option value="{{ $revision->id }}">#{{ $revision->id }} · {{ $revision->created_at }} · {{ $revision->name ?? 'Catálogo inicial' }}</option>
                        @endforeach
                    </select></label>
                    <small>Reemplaza el borrador. Para cambiar la tienda, publica después.</small>
                    <p role="alert" hidden></p>
                    <button class="mm-btn">Restaurar como borrador</button>
                </form>
            </details>
        </section>
    </div>
</dialog>
