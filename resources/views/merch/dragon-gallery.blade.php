<div class="piece-gallery" role="group" aria-label="Vistas de {{ $galleryName }}">
    @foreach (config('official_merch.dragon_photos') as $file => $label)
        @php($path = asset('newlanding-assets/merch/dragon-wing/'.$file))
        <button type="button" aria-label="{{ $label }}" aria-pressed="false" data-piece-photo="{{ $path }}-1200.webp">
            <img src="{{ $path }}-160.webp" alt="" width="160" height="160">
        </button>
    @endforeach
</div>
