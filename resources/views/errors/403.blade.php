<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Akses Ditolak | Sistem Ujian Online</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0f172a;
            font-family: system-ui, -apple-system, sans-serif;
            color: #e2e8f0;
        }
        .card {
            text-align: center;
            padding: 3rem 2.5rem;
            max-width: 420px;
        }
        .code {
            font-size: 6rem;
            font-weight: 900;
            background: linear-gradient(135deg, #f43f5e, #fb923c);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1;
            margin-bottom: 1rem;
        }
        h1 { font-size: 1.5rem; font-weight: 700; margin-bottom: 0.75rem; }
        p { color: #94a3b8; line-height: 1.6; margin-bottom: 2rem; }
        a {
            display: inline-block;
            padding: 0.75rem 2rem;
            background: #6366f1;
            color: #fff;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.875rem;
            transition: background 0.2s;
        }
        a:hover { background: #818cf8; }
    </style>
</head>
<body>
    <div class="card">
        <div class="code">403</div>
        <h1>Akses Ditolak</h1>
        <p>{{ $message ?? 'Anda tidak memiliki izin untuk mengakses halaman ini.' }}</p>
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : '/' }}">← Kembali</a>
    </div>
</body>
</html>
