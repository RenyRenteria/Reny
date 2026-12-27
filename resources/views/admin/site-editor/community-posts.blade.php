@php
    $showPosts = $communitySection === 'post' && $communityPostForm;
    $sections = ['post' => 'Posts', 'members' => 'Members', 'rsvp' => 'RSVP List'];
    if ($showPosts) {
        $posts = $communityPostForm['posts'];
        $comments = $communityPostForm['comments'];
        $timezone = $communityPostForm['timezone'];
        $zoneLabel = $timezone === 'America/Panama' ? 'hora de Panamá' : $timezone;
        $states = ['published' => 'Publicado', 'scheduled' => 'Programado', 'draft' => 'Borrador', 'archived' => 'Archivado'];
        $counts = $posts->countBy('status.value');
        $scheduled = $posts->where('status', \App\Enums\EditorialStatus::Scheduled)->sortBy('scheduled_at');
    }
@endphp

<div data-community-cms>
    <div class="cms-manager community-manager">
        @include('admin.merch.icons')
        @if ($showPosts)
            <div class="mm-between mm-heading">
                <h1>Royal Posts</h1>
                <div class="mm-actions">
                    <button class="mm-btn" type="button" aria-haspopup="dialog" aria-controls="royal-preview">
                        <svg aria-hidden="true"><use href="#merch-eye"/></svg> Vista previa
                    </button>
                    <button class="mm-btn primary" type="button" aria-haspopup="dialog" aria-controls="post-new" data-community-post-modal-open>
                        <svg aria-hidden="true"><use href="#merch-plus"/></svg> Nuevo post
                    </button>
                </div>
            </div>
        @endif

        <nav class="mm-tabs" aria-label="Community">
            @foreach ($sections as $section => $label)
                <a href="{{ route('admin.site-editor.show', ['page' => 'community', 'community_section' => $section]) }}"
                    @if ($communitySection === $section) aria-current="page" @endif>
                    @if ($section === 'post')
                        <svg aria-hidden="true"><use href="#merch-layout-grid"/></svg>
                    @elseif ($section === 'members')
                        <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2M16 3a4 4 0 0 1 0 8m2 3a5 5 0 0 1 4 5v2"/></svg>
                    @else
                        <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/></svg>
                    @endif
                    <span>{{ $label }}</span>
                    @if ($showPosts && $section === 'post')<span class="mm-count">{{ $posts->count() }}</span>@endif
                </a>
            @endforeach
        </nav>

        @if ($showPosts)
            <div class="mm-layout" data-community-panel="post">
                <section id="community-manage-posts" aria-label="Publicaciones">
                    @if ($posts->isNotEmpty())
                        <div class="mm-tools">
                            <label class="mm-search">
                                <svg aria-hidden="true"><use href="#merch-search"/></svg>
                                <input type="search" aria-label="Buscar por título" placeholder="Buscar por título" data-post-search>
                            </label>
                            <select aria-label="Estado del post" data-post-state>
                                <option value="">Todos los estados</option>
                                @foreach ($states as $key => $state)
                                    @if ($counts->has($key))
                                        <option value="{{ $key }}">{{ $state }} ({{ $counts[$key] }})</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="mm-grid">
                            @foreach ($posts as $post)
                                @php
                                    $coverId = (int) data_get($post->metadata, 'image_asset_id');
                                    $cover = $post->mediaAssets->firstWhere('id', $coverId)
                                        ?? $post->mediaAssets->firstWhere('pivot.role', 'cover');
                                    $attachments = $post->mediaAssets->where('pivot.role', 'attachment');
                                    $legacyImage = data_get($post->metadata, 'image_url');
                                    $image = $cover?->publicUrl()
                                        ?? $attachments->firstWhere('type', \App\Enums\MediaAssetType::Image)?->publicUrl()
                                        ?? $post->mediaAssets->firstWhere('pivot.role', 'video_thumbnail')?->publicUrl()
                                        ?? (is_string($legacyImage) && \Illuminate\Support\Str::isUrl($legacyImage, ['http', 'https']) ? $legacyImage : null);
                                    $publishedOn = data_get($post->metadata, 'published_on')
                                        ?: ($post->published_at ?? $post->scheduled_at ?? $post->created_at)?->timezone($timezone)->toDateString();
                                    $status = $post->status->value;
                                    $views = $communityPostForm['video_views'][$post->id] ?? [];
                                    $viewCount = array_sum(array_column($views, 'count'));
                                @endphp
                                <button class="mm-tile" type="button" aria-haspopup="dialog" aria-controls="post-{{ $post->id }}"
                                    data-post-status="{{ $status }}">
                                    <span class="post-art">
                                        @if ($image)
                                            <img src="{{ $image }}" alt="" loading="lazy" referrerpolicy="no-referrer">
                                        @else
                                            <span class="post-excerpt">{{ \Illuminate\Support\Str::limit(html_entity_decode(strip_tags((string) $post->body)), 130) }}</span>
                                        @endif
                                    </span>
                                    <span class="mm-tag">{{ $states[$status] }}</span>
                                    <span class="mm-pen"><svg aria-hidden="true"><use href="#merch-pencil"/></svg></span>
                                    <span class="mm-info">
                                        <strong data-post-title>{{ $post->title }}</strong>
                                        <small>
                                            @if ($status === 'scheduled' && $post->scheduled_at)
                                                {{ $post->scheduled_at->timezone($timezone)->locale('es')->translatedFormat('j M Y · H:i') }}
                                            @else
                                                {{ \Illuminate\Support\Carbon::parse($publishedOn)->locale('es')->translatedFormat('j M Y') }}
                                            @endif
                                            @if ($views)
                                                · {{ number_format($viewCount) }} {{ $viewCount === 1 ? 'vista' : 'vistas' }}
                                            @endif
                                        </small>
                                    </span>
                                </button>
                                @include('admin.site-editor.partials.community-post-editor', ['entry' => $post])
                            @endforeach
                        </div>
                        <div class="mm-panel" data-post-empty role="status" hidden>
                            No hay posts que coincidan.
                            <button class="mm-link" type="button" data-post-reset>Limpiar filtros</button>
                        </div>
                    @else
                        <div class="mm-panel">
                            <h2>Aún no hay posts</h2>
                            <button class="mm-link" type="button" aria-haspopup="dialog" aria-controls="post-new">Crear el primer post →</button>
                        </div>
                    @endif
                </section>

                <aside class="mm-stack">
                    <section class="mm-panel">
                        <div class="mm-between"><h2>Programados</h2><span class="mm-count">{{ $scheduled->count() }}</span></div>
                        @forelse ($scheduled->take(3) as $upcoming)
                            @php($date = $upcoming->scheduled_at?->timezone($timezone)->locale('es'))
                            <button type="button" class="mm-mini" aria-haspopup="dialog" aria-controls="post-{{ $upcoming->id }}">
                                <span class="post-calendar">{{ $date?->translatedFormat('M') }}<b>{{ $date?->day }}</b></span>
                                <span><b>{{ $upcoming->title }}</b><small>{{ $date?->format('H:i') }} · {{ $zoneLabel }}</small></span>
                                <svg aria-hidden="true"><use href="#merch-chevron-right"/></svg>
                            </button>
                        @empty
                            <p>Sin publicaciones programadas.</p>
                        @endforelse
                        @if ($scheduled->count() > 3)
                            <button type="button" class="mm-link" data-post-scheduled>Ver todos los programados →</button>
                        @endif
                    </section>
                    <section class="mm-panel">
                        <div class="mm-between"><h2>Comentarios</h2><span class="mm-count">{{ $comments->count() }}</span></div>
                        @forelse ($comments->where('status', 'visible')->take(2) as $comment)
                            <div class="post-comment">
                                <b>{{ $comment->user?->name ?? $comment->user?->username ?? 'Usuario' }}</b>
                                <p>{{ \Illuminate\Support\Str::limit($comment->body, 90) }}</p>
                            </div>
                        @empty
                            <p>Sin comentarios visibles.</p>
                        @endforelse
                        @if ($comments->isNotEmpty())
                            <button type="button" class="mm-link" aria-haspopup="dialog" aria-controls="post-comments">Moderar comentarios →</button>
                        @endif
                    </section>
                    <section class="mm-panel">
                        <div class="mm-between">
                            <h2>Royal Pass</h2>
                            <a class="mm-link" href="{{ $publicUrl }}" target="_blank" rel="noreferrer">Abrir Royal ↗</a>
                        </div>
                        @if ($pageSettings && $pageSettingsForm)
                            <button class="mm-mini" type="button" aria-haspopup="dialog" aria-controls="royal-settings">
                                <svg aria-hidden="true"><use href="#merch-pencil"/></svg>
                                <span>Ajustes de la página y SEO</span>
                                <svg aria-hidden="true"><use href="#merch-chevron-right"/></svg>
                            </button>
                        @endif
                    </section>
                </aside>
            </div>

            @include('admin.site-editor.partials.community-post-editor', ['entry' => null])
            @include('admin.site-editor.partials.community-post-tools')
        @endif
    </div>

    @if ($communitySection === 'members' && $communityMembers)
        <section class="community-cms-section" data-community-panel="members">
            @include('admin.site-editor.partials.community-members', ['communityMembers' => $communityMembers])
        </section>
    @elseif ($communitySection === 'rsvp' && $communityRsvps)
        <section class="community-cms-section" data-community-panel="rsvp">
            @include('admin.site-editor.partials.community-rsvps', ['communityRsvps' => $communityRsvps])
        </section>
    @endif
</div>
