@php
    $user = auth()->user();
    $initialTheme = $user?->theme ?? 'light';
    $initialAccent = $user?->accent ?? 'mono';
    $initialFont = $user?->editor_font ?? 'sans';
    $initialWidth = $user?->page_width ?? 'standard';
    $idleTimeoutMinutes = (int) ($user?->idle_timeout_minutes ?? 0);
@endphp
<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    data-theme="{{ $initialTheme }}"
    data-accent="{{ $initialAccent }}"
    data-editor-font="{{ $initialFont }}"
    data-page-width="{{ $initialWidth }}"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $initialTheme === 'dark' ? '#0C0C0E' : ($initialTheme === 'sepia' ? '#FAF6EE' : '#FFFFFF') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Airel">
    <title>{{ $title ?? 'Airel Knowledge OS' }}</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">

    <script>
        (function () {
            var root = document.documentElement;
            @guest
            try {
                var savedTheme = localStorage.getItem('airel.theme');
                var savedAccent = localStorage.getItem('airel.accent');
                if (savedTheme) root.dataset.theme = savedTheme;
                if (savedAccent) root.dataset.accent = savedAccent;
            } catch (e) {}
            @endguest
        })();
    </script>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body
    class="bg-[#FFFFFF] text-[#111111] antialiased selection:bg-[#111111] selection:text-[#FFFFFF]"
    data-idle-timeout="{{ $idleTimeoutMinutes }}"
>
    {{ $slot }}

    @auth
        {{-- Optional Idle Auto-Logout Warning Banner --}}
        <div
            x-data="airelIdleGuard({{ $idleTimeoutMinutes }})"
            @idle-timeout-updated.window="updateTimeout($event.detail.minutes)"
            x-show="warningVisible"
            x-cloak
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="idle-warning-title"
            class="fixed inset-x-0 bottom-16 z-50 mx-auto max-w-md px-4 lg:bottom-5"
        >
            <div class="flex items-center justify-between gap-3 rounded-xl border border-[#EBEBEA] bg-[#FFFFFF] p-4 shadow-sm">
                <div class="min-w-0">
                    <p id="idle-warning-title" class="text-xs font-semibold text-[#111111]">{{ __('Session expiring soon') }}</p>
                    <p class="mt-0.5 text-[11px] text-[#52525B]">
                        {{ __('Signing out in') }} <span class="font-mono font-semibold text-[#111111]" x-text="countdown + 's'"></span>.
                    </p>
                </div>
                <button
                    type="button"
                    @click="staySignedIn()"
                    class="shrink-0 rounded-md bg-[#111111] px-3 py-1.5 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                >
                    {{ __('Stay signed in') }}
                </button>
            </div>
            <form x-ref="autoLogoutForm" method="POST" action="{{ route('logout') }}" class="hidden">
                @csrf
            </form>
        </div>
    @endauth

    @livewireScripts
</body>
</html>
