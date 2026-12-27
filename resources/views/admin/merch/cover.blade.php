<form method="post" action="{{ route('admin.merch.cover') }}" enctype="multipart/form-data" class="mm-cover" data-save>
    @csrf
    <input type="hidden" name="version" value="{{ $version }}">
    <div class="mm-panel">
        <h2>Portada de inicio</h2>
        @include('admin.merch.hero')
        <b data-line>{{ $cover['line'] }}</b>
        <label>Cambiar foto<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        <small>JPG, PNG o WebP de hasta 5 MB. Usa una foto horizontal 3:2 y revisa la posición de los dos puntos en la vista previa.</small>
    </div>
    <div class="mm-panel">
        <h2>Editar portada</h2>
        <label>Colección<input required maxlength="36" name="title" value="{{ $cover['title'] }}"></label>
        <label>Frase<input required maxlength="80" name="line" value="{{ $cover['line'] }}"></label>
        <label>Texto alternativo<textarea required maxlength="220" name="alt">{{ $cover['alt'] }}</textarea></label>
        @foreach (['left' => '1 · Izquierda', 'right' => '2 · Derecha'] as $key => $label)
            <label>{{ $label }}
                <select name="{{ $key }}">
                    <option value="">Sin marcador</option>
                    @foreach ($pieces->where('state', '!=', 'hidden') as $piece)
                        <option value="{{ $piece['code'] }}" @selected($cover[$key] === $piece['code'])>{{ $piece['display_name'] }} · US${{ $piece['price'] }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        <p role="alert" hidden></p>
        <button class="mm-btn primary">Guardar borrador</button>
    </div>
</form>
