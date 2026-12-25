<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Mis entradas | Reny Renteria</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="reny-site golden-stage-page account-page">
        <div class="store-shell home-shell golden-stage-shell account-shell account-stage-shell">
            <x-public-navigation />
            <main class="main-content store-content account-content golden-stage-main" id="site-content">
                <div class="account-stack">
                    <a href="{{ route('account.show') }}" class="account-ghost-button">← Mi cuenta</a>
                    <section class="account-section" aria-labelledby="tickets-heading">
                        <div class="account-section-head"><h1 id="tickets-heading">Mis entradas</h1></div>
                        <h2>{{ $event->title }}</h2>
                        <p>{{ $event->starts_at->timezone($event->timezone ?: 'America/Panama')->format('d/m/Y · g:i A') }} · {{ $event->venue }}</p>
                        <ol class="account-ticket-list">
                            @foreach ($tickets as $ticket)
                                <li>
                                    <span class="account-event-badge">Entrada {{ $loop->iteration }} de {{ $loop->count }}</span>
                                    @if ($ticket->status === 'checked_in')
                                        <strong>Usada</strong>
                                    @else
                                        <code>{{ $codes->displayCode($ticket) }}</code>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                        <p>Presenta un código por persona al ingresar. Cada código es de un solo uso.</p>
                    </section>
                </div>
            </main>
        </div>
    </body>
</html>
