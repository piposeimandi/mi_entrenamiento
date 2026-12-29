<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#17231d">
    <link rel="manifest" href="/manifest.json">
    <title>{{ config('app.name', 'Mi entrenamiento') }}</title>
    <style>
        :root{--bg:#f4f6f2;--card:#fff;--ink:#17231d;--muted:#68756d;--accent:#24764b;--line:#e1e8e1;--soft:#eaf3ec}
        *{box-sizing:border-box}
        body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.45 system-ui,-apple-system,Segoe UI,sans-serif}
        header{background:#17231d;color:#fff;padding:22px 18px 18px}
        header .sub{color:#c5d2c8;font-size:13px}
        header .topbar{display:flex;justify-content:space-between;align-items:center;gap:12px;max-width:760px;margin:0 auto}
        h1{font-size:25px;margin:4px 0}
        main{max-width:760px;margin:auto;padding:16px 14px 90px}
        nav{display:flex;gap:8px;margin:14px 0;position:sticky;top:0;background:var(--bg);padding:8px 0;z-index:2;flex-wrap:wrap}
        button,.tab{border:0;border-radius:12px;padding:11px 14px;font:inherit;font-weight:650;cursor:pointer}
        .tab{background:#e6ece6;color:var(--ink);flex:1;min-width:72px;font-size:14px}
        .tab.active{background:var(--accent);color:white}
        .card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:16px;margin:12px 0;box-shadow:0 2px 10px #10201008}
        .row{display:flex;align-items:center;justify-content:space-between;gap:12px}
        .muted{color:var(--muted);font-size:13px}
        .pill{display:inline-block;background:var(--soft);color:#24633e;padding:4px 9px;border-radius:20px;font-size:12px;font-weight:700}
        h2{font-size:20px;margin:5px 0 10px}
        h3{font-size:17px;margin:0 0 6px}
        .exercise{display:grid;grid-template-columns:84px 1fr;gap:12px;align-items:center}
        .art{background:#eef3ee;border-radius:14px;display:grid;place-items:center;height:84px}
        .art svg{width:76px;height:76px}
        .btn{display:inline-block;text-align:center;text-decoration:none;background:var(--accent);color:white;width:100%;margin-top:10px}
        .btn.secondary{background:#e8eee8;color:var(--ink)}
        .btn.small{width:auto;padding:8px 12px;margin:0;font-size:14px}
        .btn.danger{background:#b42318;color:#fff}
        input,select,textarea{font:inherit;border:1px solid var(--line);border-radius:10px;padding:10px;width:100%;background:white;color:var(--ink)}
        label{font-size:13px;color:var(--muted);display:block;margin:8px 0 4px}
        .grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
        .stat{background:#f1f5f1;border-radius:12px;padding:12px}
        .stat strong{font-size:22px;display:block}
        .hidden{display:none!important}
        .steps{padding-left:20px}
        .steps li{margin:7px 0}
        .flash{background:#e5f4ea;border:1px solid #b7dfc4;color:#1d5c37;padding:12px 14px;border-radius:12px;margin:10px 0;font-weight:600}
        .flash.error{background:#fdecea;border-color:#f5c2c0;color:#9b1c1c}
        .history-item{padding:10px 0;border-bottom:1px solid var(--line)}
        .history-item:last-child{border-bottom:0}
        .check-row{display:flex;align-items:center;gap:10px;padding:10px 0}
        .check-row input{width:20px;height:20px;margin:0}
        .check-row label{margin:0;font-size:15px;color:var(--ink);font-weight:600}
        .link-btn{background:none;border:0;color:#24764b;text-decoration:underline;cursor:pointer;padding:0;font-size:13px;font-weight:600}
        footer{position:fixed;bottom:0;left:0;right:0;background:#fff;border-top:1px solid var(--line);padding:9px 14px;text-align:center;color:var(--muted);font-size:12px;z-index:3}
        @media(min-width:600px){.cards{display:grid;grid-template-columns:1fr 1fr;gap:10px}.cards .card{margin:0 0 12px}}
    </style>
</head>
<body>
    <header>
        <div class="topbar">
            <div>
                <div class="sub">PLAN PERSONAL · CASA · MANCUERNAS REGULABLES</div>
                <h1>Mi entrenamiento</h1>
                <div class="sub">Rutinas simples, técnica y progreso.</div>
            </div>
            <div style="font-size:13px;color:#c5d2c8;text-align:right">
                Hola, {{ explode(' ', auth()->user()->name)[0] }}
            </div>
        </div>
    </header>

    <main>
        @if (session('success'))
            <div class="flash">{{ session('success') }}</div>
        @endif
        @if (session('status') === 'password-updated')
            <div class="flash">Contraseña actualizada correctamente.</div>
        @endif
        @if (session('status') === 'verification-link-sent')
            <div class="flash">Te enviamos un nuevo enlace de verificación por correo.</div>
        @endif
        @if (session('error'))
            <div class="flash error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="flash error">
                <strong>Revisá los datos ingresados:</strong>
                <ul style="margin:6px 0 0;padding-left:20px">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer>Los datos se guardan en tu cuenta y se consultan desde cualquier dispositivo.</footer>

    @yield('scripts')
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
</body>
</html>
