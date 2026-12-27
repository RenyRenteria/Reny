<dialog id="editor" aria-labelledby="edit-title">
    <form action="{{ route('admin.merch.product') }}" method="post" enctype="multipart/form-data" data-save
          data-products="{{ $pieces->toJson() }}" data-sizes="{{ json_encode($sizes) }}">
        @csrf
        <input type="hidden" name="version" value="{{ $version }}">
        <div class="mm-between mm-bar">
            <h2 id="edit-title">Editar producto</h2>
            <button type="button" class="mm-btn" data-close aria-label="Cerrar" autofocus>×</button>
        </div>
        <div class="mm-columns">
            <div class="mm-stack">
                <div class="mm-example">
                    <img alt="" hidden>
                    <div class="mm-between"><strong data-design></strong><b data-price></b></div>
                </div>
                <label>Foto del producto<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
                <small>JPG, PNG o WebP de hasta 5 MB. Mínimo 320 × 240 px.</small>
                <label>Texto alternativo<textarea name="alt" maxlength="220" required></textarea></label>
            </div>
            <div class="mm-stack">
                <label>Nombre del diseño<input name="design" required maxlength="48" placeholder="Ej. Marfil vivo"></label>
                <div class="mm-pair">
                    <label>Categoría<select name="base" required>
                        @foreach ($types as $base => $type)<option value="{{ $base }}">{{ $type }}</option>@endforeach
                    </select></label>
                    <label>Precio en USD<input name="price" type="number" step="0.01" min="0.01" max="10000" inputmode="decimal" required></label>
                </div>
                <label>Código único<input name="code" maxlength="40" required pattern="(?=.*[A-Z])[A-Z0-9][A-Z0-9_\-]{0,39}" placeholder="Ej. V3-T08"></label>
                <fieldset><legend>Tallas disponibles</legend><div data-options></div></fieldset>
                <label>Disponibilidad<select name="state">
                    @foreach ($states as $id => $state)<option value="{{ $id }}">{{ $state }}</option>@endforeach
                </select></label>
                <small data-hint></small>
            </div>
        </div>
        <div class="mm-bar">
            <p role="alert" hidden></p>
            <div class="mm-between">
                <small>Guardar no cambia la tienda pública.</small>
                <div class="mm-actions">
                    <button type="button" class="mm-btn" data-close>Cancelar</button>
                    <button class="mm-btn primary">Guardar borrador</button>
                </div>
            </div>
        </div>
    </form>
</dialog>
