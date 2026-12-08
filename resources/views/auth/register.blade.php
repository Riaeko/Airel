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
    <title>{{ __('Create account') }} | Airel</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FBFBFA] text-[#111111] antialiased">
    <main class="flex min-h-screen items-center justify-center px-4 py-12">
        <div class="w-full max-w-[380px] rounded-xl border border-[#EBEBEA] bg-[#FFFFFF] p-8">
            <header class="mb-7">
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
                <h1 class="text-xl font-semibold tracking-tight text-[#111111]">{{ __('Create your workspace') }}</h1>
                <p class="mt-1.5 text-sm text-[#71717A]">{{ __('Start organizing notes with bidirectional wiki-links.') }}</p>
            </header>

            <form method="POST" action="{{ route('register.store') }}" class="space-y-4" novalidate>
                @csrf

                <div>
                    <label for="name" class="mb-1.5 block text-xs font-medium text-[#111111]">{{ __('Full name') }}</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="Alex Rivera"
                        class="min-h-[44px] w-full rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111]"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs font-medium text-[#B91C1C]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-medium text-[#111111]">{{ __('Email address') }}</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        placeholder="you@domain.com"
                        class="min-h-[44px] w-full rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111]"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs font-medium text-[#B91C1C]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-xs font-medium text-[#111111]">{{ __('Password') }}</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="new-password"
                        placeholder="{{ __('At least 8 characters') }}"
                        class="min-h-[44px] w-full rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111]"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-[#B91C1C]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-[#111111]">{{ __('Confirm password') }}</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        placeholder="{{ __('Repeat password') }}"
                        class="min-h-[44px] w-full rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-2 text-sm text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111]"
                    >
                </div>

                <button
                    type="submit"
                    class="flex min-h-[44px] w-full items-center justify-center rounded-lg bg-[#111111] px-4 py-2.5 text-sm font-medium text-[#FFFFFF] transition hover:bg-[#27272A] active:bg-[#09090B]"
                >
                    {{ __('Create account') }}
                </button>
            </form>

            <footer class="mt-6 border-t border-[#EBEBEA] pt-5 text-center text-xs text-[#71717A]">
                {{ __('Already have an account?') }}
                <a href="{{ route('login') }}" class="font-medium text-[#111111] underline underline-offset-4 hover:text-[#52525B]">{{ __('Sign in') }}</a>
            </footer>
        </div>
    </main>
</body>
</html>
