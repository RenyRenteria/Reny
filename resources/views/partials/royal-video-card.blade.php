@php
    $dialogId = 'royal-video-'.$post['key'].'-'.$videoIndex;
    $managedVideo = $media['type'] === 'video' && str_starts_with($media['url'], url('/royals/videos/'));
    $playable = $managedVideo || $canUsePostActions;
    $poster = $media['poster_url'] ?? $post['image_url'] ?? null;
@endphp
<div class="royal-video-card" data-community-video>
    <button class="royal-video-thumbnail" type="button" data-royal-video-open="{{ $dialogId }}" aria-label="Ver {{ $post['title'] }}{{ ! $canUsePostActions && $playable ? ', adelanto de 15 segundos' : '' }}" aria-haspopup="dialog">
        @if ($poster)<img src="{{ $poster }}" alt="" loading="lazy">@endif
        <span class="royal-video-play" aria-hidden="true">▶</span>
        <span class="royal-video-badge">{{ $canUsePostActions ? 'Video completo' : ($playable ? 'Adelanto · 0:15' : 'Royal Pass') }}</span>
    </button>
    @if ($media['type'] === 'video')
        <span class="community-video-view-count" data-video-view-count>
            <span data-video-view-count-value>{{ $media['view_count'] }}</span>
            <span data-video-view-count-label>{{ $media['view_count'] === 1 ? 'vista' : 'vistas' }}</span>
        </span>
    @endif
    <dialog id="{{ $dialogId }}" class="royal-watch-dialog" aria-labelledby="{{ $dialogId }}-title" data-royal-video-dialog>
        <div class="royal-watch-heading"><h2 id="{{ $dialogId }}-title">{{ $post['title'] }}</h2><button type="button" data-royal-video-close aria-label="Cerrar video">✕</button></div>
        @if ($playable && $media['type'] === 'video')
            <video controls playsinline preload="none" data-royal-video data-preview="{{ $canUsePostActions ? 'false' : 'true' }}"
                data-src="{{ $media['url'] }}" @if ($poster) poster="{{ $poster }}" @endif
                data-community-video-view data-view-endpoint="{{ $media['view_endpoint'] }}"
                data-analytics-id="{{ $media['view_key'] }}" data-analytics-type="community_video"
            ></video>
            <p class="royal-video-error" role="status" data-royal-video-error hidden>{{ $canUsePostActions ? 'No pudimos cargar el video. Cierra y vuelve a intentarlo.' : 'El adelanto todavía no está disponible. Cierra y vuelve a intentarlo en un momento.' }}</p>
        @elseif ($playable && $media['type'] === 'embed')
            <iframe data-src="{{ $media['embed_url'] }}" title="{{ $post['title'] }}" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
        @endif
        @if (! $canUsePostActions)
            <div class="royal-video-upsell" data-royal-video-upsell>
                <p data-royal-video-message>{{ $playable ? 'Estás viendo un adelanto de 15 segundos.' : 'Este video externo está disponible con Royal Pass.' }}</p>
                <a class="royal-unlock-link" href="{{ route('store.checkout', ['product' => 'royal']) }}">Ver completo con Royal Pass ↗</a>
                @guest<a href="{{ route('login') }}">Ya tengo pase · Iniciar sesión</a>@endguest
            </div>
        @endif
    </dialog>
</div>
