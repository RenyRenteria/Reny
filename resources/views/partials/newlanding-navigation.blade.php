@php
  $navigation = [
    ['label' => 'Tienda', 'url' => '#coleccion'],
    ['label' => 'Entradas', 'url' => route('shows')],
    ['label' => 'Música', 'url' => route('music')],
    ['label' => 'Royal Pass', 'url' => route('royals')],
    ['label' => 'Mi cuenta', 'url' => route('account.show')],
  ];
@endphp
<header class="masthead" role="banner">
  <a class="signature" href="#top" aria-label="Reny Renteria, inicio">
    <img src="/newlanding-assets/assets/signature-black.png" alt="Reny Renteria" width="170" height="64">
  </a>
  <nav class="desktop-nav" aria-label="Navegación principal">
    @foreach ($navigation as $item)
      <a href="{{ $item['url'] }}">
        @if ($loop->first)
          <svg aria-hidden="true" width="17" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 7h16l1 15H3L4 7ZM8 10V6a4 4 0 0 1 8 0v4"/>
          </svg>
        @endif
        {{ $item['label'] }}
      </a>
    @endforeach
  </nav>
  <details class="mobile-nav" name="site-disclosure" data-disclosure>
    <summary id="mobile-menu-label"><span>Menú</span><span class="menu-icon" aria-hidden="true"></span></summary>
    <nav aria-label="Navegación principal móvil">
      @foreach ($navigation as $item)
        <a href="{{ $item['url'] }}">{{ $item['label'] }}<span aria-hidden="true">{{ $loop->first ? '↓' : '↗' }}</span></a>
      @endforeach
    </nav>
  </details>
</header>
