<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <title>{{ isset($title) ? $title.' | ' : '' }}{{ config('app.name', 'Farmacia CESFAM') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#F8FAFC] font-sans text-[#0F172A] antialiased">
        <a href="#contenido-principal" class="sr-only z-50 rounded-lg bg-white px-4 py-3 font-semibold text-[#0F6CBD] shadow-lg focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:outline-2 focus:outline-offset-2 focus:outline-[#0F6CBD]">Saltar al contenido principal</a>
        <div x-data="{ mobileNavOpen: false, logoutOpen: false }" class="min-h-screen">
            @include('layouts.navigation')

            <div class="min-h-screen sm:pl-16 min-[75rem]:pl-64">
                <header class="sticky top-0 z-20 flex h-[72px] items-center justify-between border-b border-[#CBD5E1] bg-white px-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <button type="button" class="inline-flex size-11 items-center justify-center rounded-lg border border-[#CBD5E1] text-[#334155] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0F6CBD] sm:hidden" @click="mobileNavOpen = !mobileNavOpen" aria-expanded="false" :aria-expanded="mobileNavOpen.toString()" aria-label="Abrir menú" :aria-label="mobileNavOpen ? 'Cerrar menú' : 'Abrir menú'" aria-controls="navegacion-movil">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
                        </button>
                        <span class="hidden text-sm text-[#475569] sm:inline">CESFAM Las Araucarias · Farmacia</span>
                        <span class="text-sm font-semibold text-[#0F172A] sm:hidden">Farmacia CESFAM</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="hidden text-right sm:block">
                            <div class="text-sm font-semibold">{{ $currentUserName }}</div>
                            <div class="text-xs text-[#64748B]">{{ $currentRoleLabel }}</div>
                        </div>
                        <span class="flex size-10 items-center justify-center rounded-full bg-[#E6F1FB] text-sm font-semibold text-[#0F6CBD]" aria-hidden="true">{{ mb_substr($currentUserName, 0, 1) }}</span>
                        <button type="button" class="hidden rounded-lg border border-[#0F6CBD] px-3 py-2 text-sm font-medium text-[#0F6CBD] hover:bg-[#EFF6FC] sm:inline-flex" @click="logoutOpen = true">Cerrar sesión</button>
                    </div>
                </header>

                <main id="contenido-principal" tabindex="-1" class="mx-auto w-full max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    <div data-session-warning data-keep-alive-url="{{ route('session.keep-alive') }}" data-login-url="{{ route('login') }}" data-lifetime="{{ config('session.lifetime') }}" hidden class="mb-6 rounded-xl border border-[#B45309] bg-[#FFFBEB] p-4 text-[#78350F]" role="alert">
                        <p class="font-semibold">Tu sesión está por vencer</p>
                        <p class="mt-1 text-sm">Por seguridad, la sesión se cerrará tras 15 minutos de inactividad. Guarda tu trabajo y continúa si sigues aquí.</p>
                        <button type="button" data-session-continue class="mt-3 min-h-11 rounded-lg bg-[#0F6CBD] px-4 text-sm font-semibold text-white hover:bg-[#0B5595] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0F6CBD]">Continuar sesión</button>
                        <p data-session-error class="mt-2 text-sm" hidden>No se pudo renovar la sesión. Comprueba tu conexión e inténtalo de nuevo.</p>
                    </div>
                    @isset($header)
                        <div class="mb-6">{{ $header }}</div>
                    @endisset

                    @if (session('status'))
                        <div role="status" class="mb-5 rounded-lg border border-[#86EFAC] bg-[#F0FDF4] px-4 py-3 text-sm text-[#166534]">{{ session('status') }}</div>
                    @endif

                    @if ($errors->has('status'))
                        <div role="alert" class="mb-5 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]">{{ $errors->first('status') }}</div>
                    @endif

                    {{ $slot }}
                </main>
            </div>

            <div x-show="logoutOpen" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-slate-950/40 p-4" @keydown.escape.window="logoutOpen = false">
                <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl" @click.outside="logoutOpen = false" role="dialog" aria-modal="true" aria-labelledby="logout-title">
                    <h2 id="logout-title" class="text-lg font-semibold">¿Cerrar sesión?</h2>
                    <p class="mt-2 text-sm text-[#475569]">Tu sesión se cerrará en este dispositivo.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" class="rounded-lg border border-[#CBD5E1] px-4 py-2 text-sm font-medium" @click="logoutOpen = false">Cancelar</button>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="rounded-lg bg-[#0F6CBD] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0B5595]">Cerrar sesión</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
