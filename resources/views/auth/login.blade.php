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
    <title>{{ __('Sign in') }} | Airel</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FBFBFA] text-[#111111] antialiased">
    <main class="flex min-h-screen items-center justify-center px-4 py-12">
        <div class="w-full max-w-[380px] rounded-xl border border-[#EBEBEA] bg-[#FFFFFF] p-8">
            <header class="mb-8">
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
                <h1 class="text-xl font-semibold tracking-tight text-[#111111]">{{ __('Sign in to your vault') }}</h1>
                <p class="mt-1.5 text-sm text-[#71717A]">{{ __('Structured documents, bidirectional links, and Groq vault analysis.') }}</p>
            </header>

            @if (session('status'))
                <div class="mb-5 rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-2.5 text-xs font-medium text-[#166534]" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if (config('app.demo_login_enabled'))
                <form method="POST" action="{{ route('login.demo') }}" class="mb-6">
                    @csrf
                    <button
                        type="submit"
                        class="flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-[#111111] px-4 py-2.5 text-sm font-medium text-[#FFFFFF] transition hover:bg-[#27272A] active:bg-[#09090B]"
                    >
                        <span>{{ __('Sign in as Demo User') }}</span>
                        <span class="rounded bg-[#27272A] px-1.5 py-0.5 font-mono text-[11px] text-[#E4E4E7]">demo@airel.test</span>
                    </button>
                </form>

                <div class="relative mb-6 flex items-center" role="separator">
                    <div class="flex-grow border-t border-[#EBEBEA]"></div>
                    <span class="mx-3 font-mono text-[11px] uppercase tracking-wider text-[#71717A]">{{ __('or with email') }}</span>
                    <div class="flex-grow border-t border-[#EBEBEA]"></div>
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-medium text-[#111111]">{{ __('Email address') }}</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="you@domain.com"
                        class="min-h-[44px] w-full rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111]"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs font-medium text-[#B91C1C]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="password" class="block text-xs font-medium text-[#111111]">{{ __('Password') }}</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-medium text-[#52525B] underline underline-offset-4 hover:text-[#111111]">{{ __('Forgot password?') }}</a>
                    </div>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="{{ __('Enter your password') }}"
                        class="min-h-[44px] w-full rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111]"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-[#B91C1C]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <label for="remember" class="inline-flex items-center gap-2 text-xs text-[#52525B]">
                    <input
                        id="remember"
                        name="remember"
                        type="checkbox"
                        class="h-4 w-4 rounded border-[#D4D4D8] text-[#111111]"
                    >
                    <span>{{ __('Keep me signed in') }}</span>
                </label>

                <button
                    type="submit"
                    class="flex min-h-[44px] w-full items-center justify-center rounded-lg px-4 py-2.5 text-sm font-medium transition {{ config('app.demo_login_enabled') ? 'border border-[#111111] bg-[#FFFFFF] text-[#111111] hover:bg-[#F4F4F5] active:bg-[#EBEBEA]' : 'bg-[#111111] text-[#FFFFFF] hover:bg-[#27272A] active:bg-[#09090B]' }}"
                >
                    {{ __('Sign in') }}
                </button>
            </form>

            <footer class="mt-6 border-t border-[#EBEBEA] pt-5 text-center text-xs text-[#71717A]">
                {{ __('New to Airel?') }}
                <a href="{{ route('register') }}" class="font-medium text-[#111111] underline underline-offset-4 hover:text-[#52525B]">{{ __('Create an account') }}</a>
            </footer>
        </div>
    </main>
</body>
</html>
