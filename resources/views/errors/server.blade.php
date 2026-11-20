{{-- 500/503 page: self-contained (no database, no JavaScript, no external files),
     because the failure may be in any of them. Wording from lang/en_GB/site.php. --}}
@php
    $status = in_array($status ?? 500, [500, 503], true) ? $status : 500;
    $title = __("site.errors.{$status}.title");
@endphp
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }}</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; background: #f6f4ef; color: #1f2124;
               font: 1.0625rem/1.6 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        main { width: 100%; max-width: 40rem; margin: 0 auto; padding: 3rem 1rem; }
        .code { margin: 0 0 .75rem; font-size: .875rem; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; color: #7a5a07; }
        h1 { margin: 0 0 1rem; font-size: clamp(2rem, 6vw, 3rem); line-height: 1.1; color: #004a36; }
        p { margin: 0 0 1.5rem; color: #4a4e54; }
        a { display: inline-flex; align-items: center; min-height: 3rem; padding: 0 1.25rem; border-radius: 2px;
            background: #004a36; color: #fff; font-weight: 600; text-decoration: none; }
        a:hover { background: #003a2b; }
        a:focus-visible { outline: 3px solid #b7860b; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <p class="code">{{ __('site.errors.code', ['status' => $status]) }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ __("site.errors.{$status}.body") }}</p>
        <a href="/">{{ __('site.errors.home') }}</a>
    </main>
</body>
</html>
