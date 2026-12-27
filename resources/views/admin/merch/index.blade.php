@extends('admin.layout')
@section('title', 'Gestor de merch')
@section('admin_section', 'store')
@section('head')
    @vite(['resources/css/cms-manager.css', 'resources/js/merch-manager.js'])
@endsection
@section('content')
@php
    $tab = request('tab') === 'cover' ? 'cover' : 'catalog';
    $dirty = $cover !== $liveCover || $pieces->all() !== $published->all();
@endphp
<section class="cms-manager merch-manager">
    <div class="mm-between mm-heading">
        <h1>Gestor de merch</h1>
        <div class="mm-actions">
            <button class="mm-btn" data-open="review"><svg aria-hidden="true"><use href="#merch-eye"/></svg> Vista previa</button>
            <button class="mm-btn primary" data-new><svg aria-hidden="true"><use href="#merch-plus"/></svg> Nuevo producto</button>
        </div>
    </div>
    @include('admin.merch.tabs')
    @if ($dirty)
        <div class="mm-between mm-notice">
            <b>Hay cambios sin publicar</b>
            <button class="mm-link" data-open="review">Revisar cambios →</button>
        </div>
    @endif
    @if ($tab === 'cover')
        @include('admin.merch.cover')
    @else
        <div class="mm-layout">
            <div>
                <div class="mm-tools">
                    <label class="mm-search"><svg aria-hidden="true"><use href="#merch-search"/></svg>
                        <input type="search" placeholder="Buscar producto o código" aria-label="Buscar producto o código" data-search>
                    </label>
                    <select aria-label="Categoría" data-type>
                        <option value="">Categoría</option>
                        @foreach ($types as $base => $type)<option value="{{ $base }}">{{ $type }}</option>@endforeach
                    </select>
                    <select aria-label="Estado" data-state>
                        <option value="">Estado</option>
                        @foreach ($states as $id => $state)<option value="{{ $id }}">{{ $state }}</option>@endforeach
                        <option value="changed">Con cambios</option>
                    </select>
                    <button class="mm-btn" data-sort><svg aria-hidden="true"><use href="#merch-arrow-up-down"/></svg> Ordenar</button>
                </div>
                <form method="post" action="{{ route('admin.merch.reorder') }}" data-reorder data-save>
                    @csrf
                    <input type="hidden" name="version" value="{{ $version }}">
                    <div class="mm-actions" hidden data-sort-actions>
                        <button class="mm-btn primary">Guardar orden</button>
                        <a class="mm-link" href="{{ route('admin.merch.index') }}">Cancelar</a>
                    </div>
                    <p role="alert" hidden></p>
                    <div class="mm-grid">
                        @foreach ($pieces as $code => $piece)
                            @php
                                $changed = $piece !== $published->get($code) || $published->keys()->get($loop->index) !== $code;
                                $sizesLabel = count($piece['sizes']) === 1 ? 'Talla '.$piece['sizes'][0] : count($piece['sizes']).' tallas';
                            @endphp
                            <div data-card="{{ $code }}" data-base="{{ $piece['base'] }}" data-visibility="{{ $piece['state'] }}" data-changed="{{ (int) $changed }}">
                                <input type="hidden" name="codes[]" value="{{ $code }}">
                                <button type="button" class="mm-tile" data-edit="{{ $code }}" aria-label="Editar {{ $piece['display_name'] }}">
                                    <img src="{{ $piece['photo'] }}" alt="{{ $piece['alt'] }}">
                                    <span class="mm-pen"><svg aria-hidden="true"><use href="#merch-pencil"/></svg></span>
                                    @if ($changed || $piece['state'] !== 'sale')
                                        <span class="mm-tag">{{ $changed ? 'Borrador · ' : '' }}{{ $states[$piece['state']] }}</span>
                                    @endif
                                    <span class="mm-info">
                                        <span class="mm-between"><strong>{{ $piece['design'] }}</strong><b>US${{ $piece['price'] }}</b></span>
                                        <small>{{ $piece['type'] }} · {{ $sizesLabel }}</small>
                                    </span>
                                </button>
                                <div class="mm-move" hidden>
                                    <button type="button" class="mm-btn" data-move="-1" aria-label="Adelantar {{ $piece['display_name'] }}">↑</button>
                                    <button type="button" class="mm-btn" data-move="1" aria-label="Atrasar {{ $piece['display_name'] }}">↓</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mm-panel" hidden data-empty>Sin coincidencias. <button type="button" class="mm-link" data-reset>Limpiar filtros</button></div>
                </form>
            </div>
            <aside class="mm-stack">
                <section class="mm-panel">
                    <div class="mm-between">
                        <h2>Portada de inicio</h2>
                        <a class="mm-link" href="{{ route('admin.merch.index', ['tab' => 'cover']) }}"><svg aria-hidden="true"><use href="#merch-pencil"/></svg> Editar</a>
                    </div>
                    @include('admin.merch.hero')
                    @foreach ([$cover['left'], $cover['right']] as $code)
                        @if ($featured = $pieces->get($code))
                            <button class="mm-mini" data-edit="{{ $code }}">
                                <img src="{{ $featured['photo'] }}" alt="">
                                <span><b>{{ $featured['design'] }}</b><small>{{ $featured['type'] }} · US${{ $featured['price'] }}</small></span>
                                <svg aria-hidden="true"><use href="#merch-chevron-right"/></svg>
                            </button>
                        @endif
                    @endforeach
                </section>
                <section class="mm-panel">
                    <div class="mm-between"><h2>Por atender</h2><span class="mm-count">{{ $pendingCount }}</span></div>
                    @forelse ($pending as $order)
                        <a class="mm-mini" href="{{ route('admin.manual-merch.orders', ['q' => $order->provider_order_id]) }}">
                            <span><b>{{ \App\Services\Commerce\MerchDispatch::STAGES[$order->stage] }}</b>
                            <small>#{{ $order->id }} · {{ data_get($order->metadata, 'product.title') }}</small></span>
                            <svg aria-hidden="true"><use href="#merch-chevron-right"/></svg>
                        </a>
                    @empty
                        <p>Estás al día.</p>
                    @endforelse
                    <a class="mm-link" href="{{ route('admin.manual-merch.orders') }}">Ver todos los pedidos →</a>
                </section>
                @if (! $checkout->available())
                    <p class="mm-notice">{{ ! config('manual_merch.enabled') ? 'La compra manual está desactivada.' : 'Compra manual no disponible. Revisa PayPal y el modo de envío.' }}</p>
                @endif
            </aside>
        </div>
    @endif
    @include('admin.merch.editor')
    @include('admin.merch.review')
</section>
@endsection
