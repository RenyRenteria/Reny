@isset($piece['yoycol_base_code'])
    @php($base = config('official_merch.yoycol_bases.'.$piece['yoycol_base_code']))
    <span class="{{ $detailClass }}" data-merch-sizes>{{ count($base['sizes']) === 1 ? 'Talla' : 'Tallas' }}: {{ implode(' · ', $base['sizes']) }}</span>
    @isset($base['note'])
        <span class="{{ $detailClass }}" data-merch-product-note>{{ $base['note'] }}</span>
    @endisset
@endisset
