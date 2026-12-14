@props(['spanish' => false])
@php
    $isGuestPreview = (bool) request()->attributes->get('site_editor_guest_preview', false);
    $user = $isGuestPreview ? null : auth()->user();
    $state = \App\Support\AccountStateView::for($user);
@endphp

<div class="member-card" data-access-state="{{ $state['state'] }}">
    <div class="member-avatar" aria-hidden="true" data-profile-avatar-display>
        @if ($user?->avatar_path)
            <img src="{{ asset($user->avatar_path) }}" alt="">
        @endif
    </div>
    <div>
        <strong>{{ $user?->name ?? ($spanish ? 'Invitado' : 'Guest') }}</strong>
        <span id="tierLabel">{{ $spanish && ! $user ? 'VISITANTE' : $state['member_label'] }}</span>
        @if ($user === null)
            <a class="member-card-link" href="{{ route('login') }}">{{ $spanish ? 'Iniciar sesión' : 'Sign in' }}</a>
        @else
            <a class="member-card-link" href="{{ route('account.show') }}">{{ $spanish ? 'Mi cuenta' : 'Account' }}</a>
        @endif
    </div>
</div>
