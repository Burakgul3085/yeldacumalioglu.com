{{-- Veritabanına ve düzene bağımlı değildir: asıl hata bunlardan biri olabilir. --}}
@php($en = request()->segment(1) === 'en')
<!doctype html>
<html lang="{{ $en ? 'en' : 'tr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $en ? 'A page has slipped from the press' : 'Bir sayfa baskıdan kaydı' }} — Yelda Cumalıoğlu</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        :root { --paper: #F3EEE4; --ink: #17130F; --accent: #6E1A1F; --gold: #A8864A; }
        @media (prefers-color-scheme: dark) { :root { --paper: #0E1016; --ink: #EDE6D8; --accent: #D9B77A; --gold: #D9B77A; } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 32px 20px; background: var(--paper); color: var(--ink);
            font-family: "Cormorant Garamond", Georgia, "Times New Roman", serif; text-align: center; }
        .mark { width: 64px; height: 64px; border: 1px solid var(--accent); border-radius: 50%; display: grid; place-items: center;
            margin: 0 auto 36px; color: var(--accent); font-style: italic; font-size: 26px; }
        .label { font: 600 11px/1 system-ui, sans-serif; letter-spacing: .28em; text-transform: uppercase; color: var(--gold); }
        h1 { font-weight: 400; font-size: clamp(36px, 6vw, 64px); line-height: 1.05; margin: 22px 0 18px; }
        h1 em { color: var(--accent); }
        p { font-size: 21px; max-width: 34ch; margin: 0 auto 36px; opacity: .8; }
        a { color: var(--ink); font: 600 12px/1 system-ui, sans-serif; letter-spacing: .22em; text-transform: uppercase;
            text-decoration: none; border-bottom: 1px solid var(--accent); padding-bottom: 6px; }
    </style>
</head>
<body>
<main>
    <div class="mark">yc</div>
    <span class="label">{{ $code ?? 500 }} · Errata</span>
    @if (($code ?? 500) === 503)
        @if ($en)
            <h1>The press is <em>being reset</em>.</h1>
            <p>The site is undergoing brief maintenance. Please come back in a few minutes.</p>
        @else
            <h1>Matbaa <em>yeniden diziliyor</em>.</h1>
            <p>Sitede kısa bir bakım çalışması var. Lütfen birkaç dakika sonra tekrar uğrayın.</p>
        @endif
    @elseif ($en)
        <h1>A page has <em>slipped</em> from the press.</h1>
        <p>Something went wrong on our side. We are resetting the type; please try again shortly.</p>
        <a href="/en">Back to the home page</a>
    @else
        <h1>Bir sayfa <em>baskıdan</em> kaydı.</h1>
        <p>Bizim tarafımızda bir aksilik oldu. Harfleri yeniden diziyoruz; lütfen birazdan tekrar deneyin.</p>
        <a href="/">Ana sayfaya dön</a>
    @endif
</main>
</body>
</html>
