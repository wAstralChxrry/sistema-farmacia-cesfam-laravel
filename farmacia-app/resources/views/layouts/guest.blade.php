<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <title>Iniciar sesión | {{ config('app.name', 'Farmacia CESFAM') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#F8FAFC] font-sans text-[#0F172A] antialiased">
        <main class="grid min-h-screen place-items-center px-4 py-10">
            <div class="w-full max-w-[440px] rounded-2xl border border-[#CBD5E1] bg-white p-6 shadow-sm sm:p-9">
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
