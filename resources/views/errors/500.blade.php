<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terjadi kesalahan · {{ config('app.name') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f8fafc; color: #1e293b; font-family: ui-sans-serif, system-ui, sans-serif; }
        main { max-width: 28rem; padding: 2rem; text-align: center; }
        .code { font-size: 3rem; font-weight: 700; color: #4f46e5; }
        h1 { margin: .5rem 0; font-size: 1.25rem; }
        p { color: #64748b; line-height: 1.5; }
        a { display: inline-block; margin-top: 1rem; padding: .5rem 1rem; border-radius: .5rem; background: #4f46e5; color: #fff; text-decoration: none; font-weight: 600; font-size: .875rem; }
    </style>
</head>
<body>
    <main>
        <div class="code">500</div>
        <h1>Terjadi kesalahan</h1>
        <p>Ada masalah di server. Tim IT sudah bisa melihatnya di log. Coba lagi beberapa saat lagi.</p>
        <a href="{{ url('/') }}">Kembali ke beranda</a>
    </main>
</body>
</html>
