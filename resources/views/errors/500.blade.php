<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFFFF">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <script>try{var t=localStorage.getItem('airel.theme');if(t)document.documentElement.dataset.theme=t;}catch(e){}</script>
    <title>500 | Airel</title>
    <style>
        :root { --bg: #FBFBFA; --card: #FFFFFF; --border: #E5E7EB; --ink: #111827; --muted: #52525B; --btn: #111827; --btn-fg: #FFFFFF; }
        html[data-theme='dark'] { --bg: #0E0E11; --card: #151519; --border: #26262D; --ink: #F4F4F5; --muted: #A1A1AA; --btn: #F4F4F5; --btn-fg: #0E0E11; }
        html[data-theme='sepia'] { --bg: #F2ECE0; --card: #FAF6EE; --border: #DFD5C3; --ink: #1C1917; --muted: #57534E; --btn: #1C1917; --btn-fg: #FAF6EE; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100dvh; display: flex; align-items: center; justify-content: center; padding: 24px 16px; background: var(--bg); color: var(--ink); font-family: Inter, ui-sans-serif, system-ui, -apple-system, sans-serif; }
        .card { width: 100%; max-width: 400px; border-radius: 12px; border: 1px solid var(--border); background: var(--card); padding: 32px; text-align: center; }
        .mark { margin: 0 auto 20px; width: 40px; height: 40px; border-radius: 8px; background: var(--btn); color: var(--btn-fg); display: flex; align-items: center; justify-content: center; font: 600 14px/1 ui-monospace, monospace; }
        .code { margin: 0; font: 500 12px/1 ui-monospace, monospace; color: var(--muted); }
        h1 { margin: 8px 0 0; font-size: 18px; font-weight: 600; letter-spacing: -0.02em; }
        p.desc { margin: 8px 0 0; font-size: 14px; line-height: 1.55; color: var(--muted); }
        .actions { margin-top: 24px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: 0 16px; border-radius: 8px; font-size: 12px; font-weight: 500; text-decoration: none; cursor: pointer; border: 1px solid transparent; }
        .btn-primary { background: var(--btn); color: var(--btn-fg); }
        .btn-secondary { background: transparent; color: var(--ink); border-color: var(--border); }
    </style>
</head>
<body>
    <main class="card">
        <div class="mark" aria-hidden="true">A</div>
        <p class="code">500</p>
        <h1>{{ __('Something went wrong') }}</h1>
        <p class="desc">{{ __('An unexpected server error occurred. Please try again in a moment.') }}</p>
        <div class="actions">
            <button type="button" class="btn btn-primary" onclick="window.location.reload()">{{ __('Retry') }}</button>
            <a href="{{ url('/') }}" class="btn btn-secondary">{{ __('Back to Airel') }}</a>
        </div>
    </main>
</body>
</html>
