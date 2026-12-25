@php
    $community = $community ?? [];
    $communityPosts = $community['posts'] ?? [];
    $communityPoll = $community['poll'] ?? null;
    $canVoteOnPoll = (bool) ($communityPoll['can_vote'] ?? false);
    $pageSettings = $publicCms['page'] ?? [];
    $canUseCommunityActions = (bool) ($community['can_use_actions'] ?? false);
    $canUsePostActions = (bool) ($community['can_use_post_actions'] ?? false);
    $communityGateHref = auth()->check() ? route('store') : route('login');
    $communityGateCta = auth()->check() ? 'Get your Royal Pass' : 'Sign in';
    $communityGateTitle = auth()->check() ? 'Royal Pass requerido' : 'Inicia sesión para escribir';
    $reactionGateLabel = auth()->check() ? 'Obtén Royal Pass para reaccionar' : 'Inicia sesión para reaccionar';
    $commentGateLabel = auth()->check() ? 'Obtén Royal Pass para comentar' : 'Inicia sesión para comentar';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        @include('partials.google-analytics')
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @include('partials.public-seo', ['seo' => $pageSettings, 'fallbackTitle' => 'Royals | Reny Renteria'])

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="reny-site" data-analytics-screen="community">
        <div class="community-shell home-shell royals-shell" data-public-page-root>

            @include('partials.cms-preview-banner')
            <x-public-navigation />

            <main class="main-content community-content" id="royals">
                <span id="site-content" class="sr-only" tabindex="-1"></span>

                <x-royal-pass-banner :show-images="false" />

                <header class="royal-library-heading">
                    <div><p>ROYAL PASS</p><h1>Más cerca de Reny</h1></div>
                    <p>{{ $canUsePostActions ? 'Tu pase está activo. Disfruta los videos completos.' : 'Mira adelantos de hasta 15 segundos. Vive la historia completa con Royal Pass.' }}</p>
                </header>
                <div class="community-experience royal-library">
                    <section class="community-feed-panel" aria-label="Videos y publicaciones de Reny">
                        @if ($communityPoll)
                            <section
                                class="poll-card"
                                data-community-poll="{{ $communityPoll['key'] }}"
                                data-vote-endpoint="{{ $communityPoll['vote_endpoint'] }}"
                                data-voted="{{ empty($communityPoll['user_vote']) ? 'false' : 'true' }}"
                                aria-labelledby="community-poll-question"
                            >
                                <div class="poll-card-head">
                                    <h3 id="community-poll-question">{{ $communityPoll['question'] }}</h3>
                                    <span data-poll-total>{{ $communityPoll['total_votes_label'] }}</span>
                                </div>
                                <div class="poll-options">
                                    @foreach ($communityPoll['options'] as $option)
                                        @if ($canVoteOnPoll && empty($communityPoll['user_vote']))
                                            <button
                                                class="poll-option"
                                                type="button"
                                                data-percent="{{ $option['percent'] }}"
                                                data-option-key="{{ $option['key'] }}"
                                                data-option-label="{{ $option['label'] }}"
                                            >
                                                <span class="poll-option-top"><span>{{ $option['label'] }}</span><strong>{{ $option['percent'] }}%</strong></span>
                                                <span class="poll-meter"><span style="width: {{ $option['percent'] }}%"></span></span>
                                            </button>
                                        @else
                                            <a class="poll-option @if (($communityPoll['user_vote'] ?? null) === $option['key']) is-voted @endif" href="{{ $canVoteOnPoll ? '#' : $communityGateHref }}" data-percent="{{ $option['percent'] }}" @if ($canVoteOnPoll) aria-disabled="true" @endif>
                                                <span class="poll-option-top"><span>{{ $option['label'] }}</span><strong>{{ $option['percent'] }}%</strong></span>
                                                <span class="poll-meter"><span style="width: {{ $option['percent'] }}%"></span></span>
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                                @if (! $canVoteOnPoll)<small>{{ $communityGateCta }} to vote</small>@endif
                            </section>
                        @endif

                        <div class="community-feed-heading"><h2>Videos y novedades</h2><span>Reny Rentería · Cuenta oficial</span></div>
                        <div class="royal-video-grid">
                        @forelse ($communityPosts as $post)
                            <article class="community-post-card" id="{{ $post['key'] }}" data-title="{{ $post['title'] }}">
                                @php
                                    $videos = collect($post['media_items'] ?? [])->whereIn('type', ['video', 'embed'])->values();
                                @endphp
                                @foreach ($videos as $media)
                                    @include('partials.royal-video-card', ['videoIndex' => $loop->index])
                                @endforeach
                                @if ($videos->isEmpty() && ! empty($post['image_url']))
                                    <img class="royal-post-cover" src="{{ $post['image_url'] }}" alt="{{ $post['image_alt'] }}" loading="lazy">
                                @endif
                                @if (! empty($post['previews_pending']))
                                    <p class="royal-preview-pending" role="status">En preparación</p>
                                @endif
                                <header class="community-post-head">
                                    <div class="community-reny-avatar" aria-hidden="true"><span>R</span>@if ($post['avatar_url'] ?? null)<img src="{{ $post['avatar_url'] }}" alt="" data-community-post-avatar>@endif</div>
                                    <div><strong>Reny <span aria-label="Cuenta verificada">✓</span></strong><small>{{ $post['time'] }}</small></div>
                                </header>
                                <h3>{{ $post['title'] }}</h3>
                                <details class="royal-post-details"><summary>Descripción y comentarios</summary>
                                <div class="community-post-copy">{!! $post['body_html'] !!}</div>
                                @foreach ($post['media_items'] ?? [] as $media)
                                    @if ($media['type'] === 'image')
                                        <img class="royal-post-cover" src="{{ $media['url'] }}" alt="Contenido visual de {{ $post['title'] }}" loading="lazy">
                                    @elseif ($media['type'] === 'audio')
                                        <audio controls preload="none" src="{{ $media['url'] }}"></audio>
                                    @elseif ($media['type'] === 'link')
                                        <a href="{{ $media['url'] }}" target="_blank" rel="noopener noreferrer nofollow">{{ $media['label'] }}</a>
                                    @endif
                                @endforeach
                                <div class="community-post-actions">
                                    <div>
                                        @if ($canUsePostActions)
                                            <button
                                                class="community-post-action reaction-button @if ($post['liked']) is-reacted @endif"
                                                type="button"
                                                data-community-like
                                                data-endpoint="{{ $post['like_endpoint'] }}"
                                                data-count="{{ $post['like_count'] }}"
                                                data-analytics-id="{{ $post['key'] }}"
                                                data-analytics-type="reaction"
                                            >
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"></path></svg>
                                                <span class="reaction-count">{{ $post['like_count'] }}</span>
                                            </button>
                                        @else
                                            <a class="community-post-action community-action-gate" href="{{ $communityGateHref }}" aria-label="{{ $reactionGateLabel }}">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"></path></svg>
                                                {{ $post['like_count'] }}
                                            </a>
                                        @endif

                                        <span class="community-post-action" data-reply-count="{{ $post['key'] }}">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4Z"></path></svg>
                                            <span>{{ $post['reply_count'] }} respuestas</span>
                                        </span>
                                    </div>
                                    <button
                                        class="community-post-action share"
                                        type="button"
                                        data-share-url="{{ $post['share_url'] }}"
                                        data-share-title="{{ $post['title'] }}"
                                        data-analytics-id="{{ $post['key'] }}"
                                        data-analytics-type="post"
                                        aria-label="Compartir {{ $post['title'] }}"
                                    >
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><path d="m8.6 13.5 6.8 4"></path><path d="m15.4 6.5-6.8 4"></path></svg>
                                        Compartir
                                    </button>
                                </div>

                                @if ($post['comments_enabled'])
                                    @if (! empty($post['replies']))
                                        <section class="community-post-comments" aria-label="Comentarios de {{ $post['title'] }}">
                                            @foreach ($post['replies'] as $reply)
                                                <article>
                                                    <header><strong>{{ $reply['author'] }}</strong><time>{{ $reply['time'] }}</time></header>
                                                    <p>{{ $reply['body'] }}</p>
                                                    </details>
                            </article>
                                            @endforeach
                                        </section>
                                    @endif

                                    @if ($canUsePostActions)
                                        <form
                                            class="community-inline-reply community-reply-form"
                                            data-community-reply-form
                                            data-endpoint="{{ $post['reply_endpoint'] }}"
                                            data-post-key="{{ $post['key'] }}"
                                        >
                                            <label class="sr-only" for="reply-{{ $post['key'] }}">Responder a {{ $post['title'] }}</label>
                                            <input id="reply-{{ $post['key'] }}" name="body" type="text" maxlength="500" placeholder="Escribe un comentario...">
                                            <button type="submit">Comentar</button>
                                            <p class="community-form-status" data-form-status></p>
                                        </form>
                                    @else
                                        <a class="community-inline-gate" href="{{ $communityGateHref }}">{{ $commentGateLabel }}</a>
                                    @endif
                                @else
                                    <p class="community-comments-disabled">Los comentarios están desactivados para este post.</p>
                                @endif
                                </details>
                            </article>
                        @empty
                            <div class="community-empty-state">
                                <strong>Próximamente</strong>
                                <p>Los nuevos posts oficiales de Reny aparecerán aquí.</p>
                            </div>
                        @endforelse
                        </div>
                    </section>

                </div>
            </main>
            <x-public-footer />
        </div>

        <div class="community-toast" id="communityToast" role="status" aria-live="polite"></div>
        @include('partials.music-player-modal')
    </body>
</html>
