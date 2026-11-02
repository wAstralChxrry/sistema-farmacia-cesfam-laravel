<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Página no encontrada | Farmacia CESFAM</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #f8fafc; color: #0f172a; font-family: system-ui, sans-serif; }
        main { width: min(100%, 480px); padding: 36px; border: 1px solid #cbd5e1; border-radius: 16px; background: #fff; box-shadow: 0 1px 4px #0f172a12; }
        .brand { display: flex; align-items: center; gap: 12px; font-size: 14px; font-weight: 700; }
        .icon { display: grid; width: 42px; height: 42px; place-items: center; border-radius: 10px; background: #e5f1fb; color: #0f6cbd; }
        .code { margin: 40px 0 8px; color: #0f6cbd; font-weight: 700; font-size: 14px; }
        h1 { margin: 0; font-size: 26px; line-height: 1.25; }
        p { margin: 12px 0 24px; color: #475569; line-height: 1.6; }
        a { display: inline-block; padding: 12px 18px; border-radius: 8px; background: #0f6cbd; color: #fff; font-size: 14px; font-weight: 700; text-decoration: none; }
        a:hover { background: #0b579a; }
        a:focus-visible { outline: 3px solid #0f172a; outline-offset: 3px; }
        @media (max-width: 480px) { main { padding: 24px; } }
    </style>
</head>
<body>
    <main>
        <div class="brand">
            <span class="icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6z"/></svg></span>
            Farmacia CESFAM
        </div>
        <div class="code">ERROR 404</div>
        <h1>Página no encontrada</h1>
        <p>La dirección no existe o la página ya no está disponible. Revisa la dirección o vuelve al inicio.</p>
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Volver al inicio' : 'Ir a iniciar sesión' }}</a>
    </main>
</body>
</html>
