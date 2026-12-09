<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFFFF">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <script>try{var t=localStorage.getItem('airel.theme');if(t)document.documentElement.dataset.theme=t;}catch(e){}</script>
    <title>404 | Airel</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-[100dvh] items-center justify-center bg-[#FBFBFA] px-4 py-12 text-[#111111] antialiased">
    <main class="w-full max-w-[400px] rounded-xl border border-[#EBEBEA] bg-[#FFFFFF] p-8 text-center">
        <div class="mx-auto mb-5 flex h-10 w-10 items-center justify-center rounded-lg bg-[#111111] font-mono text-sm font-semibold text-[#FFFFFF]" aria-hidden="true">A</div>
        <p class="font-mono text-xs font-medium text-[#71717A]">404</p>
        <h1 class="mt-2 text-lg font-semibold tracking-tight text-[#111111]">{{ __('Page not found') }}</h1>
        <p class="mt-2 text-sm leading-relaxed text-[#52525B]">
            {{ __('The page or shared link you opened does not exist or is no longer shared.') }}
        </p>

        <div class="mt-6 flex flex-col gap-2.5 sm:flex-row sm:justify-center">
            <a
                href="{{ url('/') }}"
                class="inline-flex min-h-[42px] items-center justify-center rounded-lg bg-[#111111] px-4 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
            >
                {{ __('Back to Airel') }}
            </a>
            <button
                type="button"
                onclick="window.history.back()"
                class="inline-flex min-h-[42px] items-center justify-center rounded-lg border border-[#D4D4D8] bg-[#FFFFFF] px-4 text-xs font-medium text-[#111111] transition hover:border-[#111111] hover:bg-[#F4F4F5]"
            >
                {{ __('Go back') }}
            </button>
        </div>
    </main>
</body>
</html>
