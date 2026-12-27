<div class="mm-hero">
    <img src="{{ $cover['large'] }}" alt="{{ $cover['alt'] }}">
    @foreach (['left', 'right'] as $side)
        <span data-pin="{{ $side }}" @if ($cover[$side] === null) hidden @endif>{{ $tab === 'cover' ? $loop->iteration : '' }}</span>
    @endforeach
    <strong>{{ $cover['title'] }}</strong>
</div>
