@php
    $dialogId = 'royal-video-'.$post['key'].'-'.$videoIndex;
    $seconds = $media['preview_seconds'] ?? null;
    $playable = $seconds || $canUsePostActions;
    $duration = $seconds === 1 ? '1 segundo' : "$seconds segundos";
    $poster = $media['poster_url'] ?? $post['image_url'] ?? null;
@endphp
<div class="royal-video-card">
    <button class="royal-video-thumbnail" type="button" data-royal-video-open="{{ $dialogId }}" aria-label="Ver {{ $post['title'] }}{{ ! $canUsePostActions && $playable ? ", adelanto de $duration" : '' }}" aria-haspopup="dialog">
        @if ($poster)<img src="{{ $poster }}" alt="" loading="lazy">@endif
        <span class="royal-video-play" aria-hidden="true">▶</span>
        <span class="royal-video-badge">{{ $canUsePostActions ? 'Video completo' : ($playable ? sprintf('Adelanto · 0:%02d', $seconds) : 'Royal Pass') }}</span>
    </button>
    <dialog id="{{ $dialogId }}" class="royal-watch-dialog" aria-labelledby="{{ $dialogId }}-title" data-royal-video-dialog>
        <div class="royal-watch-heading"><h2 id="{{ $dialogId }}-title">{{ $post['title'] }}</h2><button type="button" data-royal-video-close aria-label="Cerrar video">✕</button></div>
        @if ($playable && $media['type'] === 'video')
            <video controls playsinline preload="none" data-royal-video data-preview="{{ $canUsePostActions ? 'false' : 'true' }}"
                data-src="{{ $media['url'] }}" @if ($poster) poster="{{ $poster }}" @endif
                data-community-video-view data-view-endpoint="{{ $media['view_endpoint'] }}"
                data-analytics-id="{{ $media['view_key'] }}" data-analytics-type="community_video"
            ></video>
            <p class="royal-video-error" role="status" data-royal-video-error hidden>{{ $canUsePostActions ? 'No pudimos cargar el video. Cierra y vuelve a intentarlo.' : 'No pudimos cargar el adelanto. Inténtalo más tarde.' }}</p>
        @elseif ($playable && $media['type'] === 'embed')
            <iframe data-src="{{ $media['embed_url'] }}" title="{{ $post['title'] }}" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
        @endif
        @if (! $canUsePostActions)
            <div class="royal-video-upsell" data-royal-video-upsell>
                <p role="status" data-royal-video-message>{{ $playable ? "Estás viendo un adelanto de $duration." : 'Este video externo está disponible con Royal Pass.' }}</p>
                <a class="royal-unlock-link" href="{{ route('store.checkout', ['product' => 'royal']) }}">Ver completo con Royal Pass ↗</a>
                @guest<a href="{{ route('login') }}">Ya tengo pase · Iniciar sesión</a>@endguest
            </div>
        @endif
    </dialog>
</div>
