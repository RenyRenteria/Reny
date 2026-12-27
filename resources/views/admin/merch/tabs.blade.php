@include('admin.merch.icons')
<nav class="mm-tabs" aria-label="Merch">
    <a href="{{ route('admin.merch.index') }}" @if ($tab === 'catalog') aria-current="page" @endif>
        <svg aria-hidden="true"><use href="#merch-layout-grid"/></svg> Catálogo
        @isset($pieces)<span class="mm-count">{{ $pieces->count() }}</span>@endisset
    </a>
    <a href="{{ route('admin.merch.index', ['tab' => 'cover']) }}" @if ($tab === 'cover') aria-current="page" @endif>
        <svg aria-hidden="true"><use href="#merch-image"/></svg> Portada
    </a>
    <a href="{{ route('admin.manual-merch.orders') }}" @if ($tab === 'orders') aria-current="page" @endif>
        <svg aria-hidden="true"><use href="#merch-shopping-bag"/></svg> Pedidos
        @if ($pendingCount ?? 0)<span class="mm-count">{{ $pendingCount }}</span>@endif
    </a>
</nav>
