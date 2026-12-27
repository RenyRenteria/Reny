@php
    $key = (string) ($entry?->id ?? 'new');
    $retry = $errors->any() && old('post_form') === $key;
    $field = fn ($name, $default = '') => $retry ? old($name, $default) : $default;
    $body = \App\Support\CommunityPostContent::sanitize((string) $field('body', $entry?->body));
    $links = collect(data_get($entry?->metadata, 'media_items', []))->pluck('url')->filter()->implode("\n");
    $commentsEnabled = data_get($entry?->metadata, 'comments_enabled', true);
@endphp

<dialog id="post-{{ $key }}" aria-labelledby="post-title-{{ $key }}" data-community-post-modal
    data-open-on-load="{{ $retry || (! $errors->any() && $entry && request('edit') === $key) ? 'true' : 'false' }}">
    <div class="mm-between mm-bar">
        <h2 id="post-title-{{ $key }}">{{ $entry ? 'Editar post' : 'Nuevo post' }}</h2>
        <button type="button" class="mm-btn" aria-label="Cerrar" data-community-close>×</button>
    </div>
    <form class="community-post-form" method="POST" enctype="multipart/form-data" data-community-post-form
        action="{{ $entry ? route('admin.site-editor.community-posts.update', $entry) : route('admin.site-editor.community-posts.store') }}">
        @csrf
        @if ($entry)
            @method('PATCH')
        @endif
        <input name="post_form" type="hidden" value="{{ $key }}">

        <div class="mm-stack post-fields">
            @if ($retry)
                <p role="alert">{{ $errors->first() }}</p>
            @endif
            <label>Título
                <input name="title" type="text" maxlength="160" value="{{ $field('title', $entry?->title) }}" required autofocus>
            </label>
            @include('admin.site-editor.partials.community-rich-editor', ['bodyHtml' => $body, 'editorId' => 'community-body-'.$key])

            <div class="mm-pair">
                <label>{{ $entry && $cover ? 'Cambiar portada' : 'Portada' }}
                    <input name="cover_image" type="file" accept="image/avif,image/jpeg,image/png,image/webp">
                </label>
                <label>Fotos o videos
                    <input name="attachments[]" type="file" multiple data-community-attachments
                        accept="image/avif,image/gif,image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"
                        data-max-video-bytes="{{ config('media.types.'.\App\Enums\MediaAssetType::Video->value.'.max_bytes') }}">
                    <small>Hasta 12 archivos por post. Máximo 1 GB por video.</small>
                </label>
            </div>

            @if ($entry && $cover?->publicUrl())
                <div class="community-current-cover">
                    <img src="{{ $cover->publicUrl() }}" alt="Portada de {{ $entry->title }}" loading="lazy">
                    <label class="mm-check">
                        <input name="remove_cover" type="hidden" value="0">
                        <input name="remove_cover" type="checkbox" value="1" @checked($field('remove_cover'))>
                        Quitar portada
                    </label>
                </div>
            @endif

            @if ($entry && $attachments->isNotEmpty())
                <div class="community-current-attachments" aria-label="Adjuntos actuales">
                    @foreach ($attachments as $attachment)
                        @php($attachmentUrl = $attachment->publicUrl())
                        <div class="community-current-attachment">
                            @if ($attachmentUrl && $attachment->type === \App\Enums\MediaAssetType::Image)
                                <img src="{{ $attachmentUrl }}" alt="{{ $attachment->alt_text ?: $entry->title }}" loading="lazy">
                            @elseif ($attachmentUrl && $attachment->type === \App\Enums\MediaAssetType::Video)
                                <video controls preload="none" playsinline>
                                    <source src="{{ $attachmentUrl }}" type="{{ $attachment->mime_type }}">
                                </video>
                            @endif
                            <span title="{{ $attachment->original_filename }}">{{ $attachment->original_filename }}</span>
                            <label class="mm-check">
                                <input name="remove_attachment_ids[]" type="checkbox" value="{{ $attachment->id }}"
                                    @checked(in_array($attachment->id, (array) $field('remove_attachment_ids', [])))>
                                Quitar
                            </label>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($entry && $views)
                <div>
                    @foreach ($views as $video)
                        <small title="{{ $video['label'] }}">
                            @if ($loop->count > 1)Video {{ $loop->iteration }} · @endif
                            {{ number_format($video['count']) }} {{ $video['count'] === 1 ? 'vista' : 'vistas' }} · {{ $video['label'] }}
                        </small>
                    @endforeach
                </div>
            @endif
            <details @if ($field('media_urls', $links)) open @endif>
                <summary>Enlaces de imágenes, video, audio y otros sitios</summary>
                <label><textarea aria-label="Enlaces" name="media_urls" rows="3" placeholder="Un enlace por línea">{{ $field('media_urls', $links) }}</textarea></label>
            </details>
            <div class="mm-pair">
                <label>Fecha del post
                    <input name="published_on" type="date" value="{{ $field('published_on', $entry ? $publishedOn : now($timezone)->toDateString()) }}" required>
                </label>
                <label>Programar para ({{ $zoneLabel }})
                    <input name="scheduled_at" type="datetime-local" value="{{ $field('scheduled_at', $entry?->scheduled_at?->timezone($timezone)->format('Y-m-d\TH:i')) }}">
                </label>
            </div>
            <label class="mm-check">
                <input name="comments_enabled" type="hidden" value="0">
                <input name="comments_enabled" type="checkbox" value="1" @checked($field('comments_enabled', $commentsEnabled))>
                Permitir comentarios de usuarios registrados
            </label>
            @if ($entry)
                <button class="mm-link post-delete" type="submit" form="delete-post-{{ $key }}">Eliminar post</button>
            @endif
        </div>

        <div class="mm-actions mm-bar post-editor-actions">
            <button class="mm-btn" name="action" value="draft" type="submit">Guardar borrador</button>
            <button class="mm-btn" name="action" value="schedule" type="submit">Programar</button>
            <button class="mm-btn primary" name="action" value="publish" type="submit">Publicar ahora</button>
        </div>
    </form>
    @if ($entry)
        <form id="delete-post-{{ $key }}" method="POST" action="{{ route('admin.site-editor.community-posts.destroy', $entry) }}"
            onsubmit="return confirm('Eliminar este post y todas sus interacciones?')">
            @csrf
            @method('DELETE')
        </form>
    @endif
</dialog>
