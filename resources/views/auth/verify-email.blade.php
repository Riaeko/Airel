<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <script>try{var t=localStorage.getItem('airel.theme');if(t)document.documentElement.dataset.theme=t;var a=localStorage.getItem('airel.accent');if(a)document.documentElement.dataset.accent=a;}catch(e){}</script>
    <title>{{ __('Verify your email') }} | Airel</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FBFBFA] text-[#111111] antialiased">
    <main class="flex min-h-screen items-center justify-center px-4 py-12">
        <div class="w-full max-w-[400px] rounded-xl border border-[#EBEBEA] bg-[#FFFFFF] p-8">
            <header class="mb-6">
                <div class="mb-5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-md bg-[#111111] font-mono text-sm font-semibold text-[#FFFFFF]" aria-hidden="true">A</span>
                        <span class="text-base font-semibold tracking-tight text-[#111111]">Airel</span>
                    </div>

                    <div class="flex items-center rounded-md border border-[#EBEBEA] bg-[#FBFBFA] p-0.5 font-mono text-[10px]">
                        @foreach (['en' => 'EN', 'id' => 'ID'] as $code => $label)
                            <form method="POST" action="{{ route('locale.switch') }}">
                                @csrf
                                <input type="hidden" name="locale" value="{{ $code }}">
                                <button
                                    type="submit"
                                    class="rounded px-2 py-0.5 font-medium transition {{ app()->getLocale() === $code ? 'bg-[#111111] text-[#FFFFFF]' : 'text-[#52525B] hover:text-[#111111]' }}"
                                >{{ $label }}</button>
                            </form>
                        @endforeach
                    </div>
                </div>
                <h1 class="text-xl font-semibold tracking-tight text-[#111111]">{{ __('Verify your email') }}</h1>
                <p class="mt-1.5 text-sm text-[#71717A]">
                    {{ __('We sent a verification link to :email. Click the link in your inbox to continue to your workspace.', ['email' => auth()->user()?->email]) }}
                </p>
            </header>

            @if (session('status'))
                <div class="mb-5 rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-2.5 text-xs font-medium text-[#166534]" role="status">
                    {{ session('status') }}
                </div>
            @endif

            <div class="space-y-3">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex min-h-[44px] w-full items-center justify-center rounded-lg bg-[#111111] px-4 py-2.5 text-sm font-medium text-[#FFFFFF] transition hover:bg-[#27272A] active:bg-[#09090B]"
                    >
                        {{ __('Resend verification email') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex min-h-[44px] w-full items-center justify-center rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-4 py-2.5 text-sm font-medium text-[#52525B] transition hover:border-[#111111] hover:text-[#111111]"
                    >
                        {{ __('Sign out') }}
                    </button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
