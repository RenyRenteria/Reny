<dialog id="royal-preview" aria-labelledby="royal-preview-title">
    <div class="mm-bar mm-between">
        <h2 id="royal-preview-title">Vista previa de Royal</h2>
        <div class="mm-actions">
            <button type="button" class="mm-link" data-community-preview-refresh>Actualizar</button>
            <button type="button" class="mm-btn" aria-label="Cerrar" data-community-close>×</button>
        </div>
    </div>
    <iframe title="Página pública de Royal" data-src="{{ $publicUrl }}" data-community-live-preview></iframe>
</dialog>

@if ($comments->isNotEmpty())
    <dialog id="post-comments" aria-labelledby="post-comments-title">
        <div class="mm-bar mm-between">
            <h2 id="post-comments-title">Moderar comentarios</h2>
            <button type="button" class="mm-btn" aria-label="Cerrar" data-community-close>×</button>
        </div>
        <div class="community-comment-admin-list post-fields">
            @foreach ($comments as $comment)
                <article @class(['is-removed' => $comment->status !== 'visible'])>
                    <div>
                        <strong>{{ $comment->user?->name ?? $comment->user?->username ?? 'Usuario' }}</strong>
                        <span>{{ $comment->user?->email }} · {{ $comment->created_at?->timezone($timezone)->format('d/m/Y H:i') }}</span>
                        <p>{{ $comment->body }}</p>
                        <small>{{ $comment->post_key }} · {{ $comment->status === 'visible' ? 'Visible' : 'Oculto' }}</small>
                    </div>
                    <div class="mm-actions">
                        @if ($comment->status === 'visible')
                            <form method="POST" action="{{ route('admin.site-editor.community-comments.moderate', $comment) }}">
                                @csrf
                                @method('PATCH')
                                <button class="mm-btn" name="action" value="hide">Ocultar</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.site-editor.community-comments.moderate', $comment) }}"
                            onsubmit="return confirm('Eliminar este comentario permanentemente?')">
                            @csrf
                            @method('PATCH')
                            <button class="mm-link post-delete" name="action" value="delete">Eliminar</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </dialog>
@endif

@if ($pageSettings && $pageSettingsForm)
    <dialog id="royal-settings" aria-labelledby="royal-settings-title" data-open-on-load="{{ $errors->any() && !old('post_form') ? 'true' : 'false' }}">
        <div class="mm-bar mm-between">
            <h2 id="royal-settings-title">Ajustes de Royal</h2>
            <button type="button" class="mm-btn" aria-label="Cerrar" data-community-close>×</button>
        </div>
        @if ($errors->any() && !old('post_form'))
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        @include('admin.site-editor.page-settings')
    </dialog>
@endif
