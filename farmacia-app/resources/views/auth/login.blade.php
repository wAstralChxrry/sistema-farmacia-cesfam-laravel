<x-guest-layout>
    <div class="mb-8 text-center">
        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-[#0F6CBD] text-white shadow-sm" aria-hidden="true">
            <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 3h8v18H8zM4 8h4m8 0h4M4 16h4m8 0h4M11 8h2m-2 4h2m-2 4h2" /></svg>
        </span>
        <p class="mt-4 text-xs font-semibold uppercase tracking-[.16em] text-[#0F766E]">Sistema asistencial</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-[#0F172A]">Farmacia CESFAM</h1>
        <p class="mt-2 text-sm text-[#64748B]">Ingresa con tu RUT y contraseña institucional.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#991B1B]">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <div>
            <label for="rut" class="mb-1.5 block text-sm font-medium text-[#334155]">RUT</label>
            <input id="rut" name="rut" type="text" value="{{ old('rut') }}" data-rut-input maxlength="12" required autofocus autocomplete="username" placeholder="12.345.678-9" @error('rut') aria-invalid="true" aria-describedby="rut-error" @enderror class="block min-h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-[#0F172A] shadow-sm outline-none placeholder:text-[#64748B] focus:border-[#0F6CBD] focus:ring-2 focus:ring-[#0F6CBD]/25">
            @error('rut')<p id="rut-error" class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-[#334155]">Contraseña</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror class="block min-h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-[#0F172A] shadow-sm outline-none focus:border-[#0F6CBD] focus:ring-2 focus:ring-[#0F6CBD]/25">
            @error('password')<p id="password-error" class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="flex min-h-11 w-full items-center justify-center rounded-lg bg-[#0F6CBD] px-4 text-sm font-semibold text-white transition hover:bg-[#0B5595] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD] focus:ring-offset-2">Iniciar sesión</button>
    </form>

    <p class="mt-6 text-center text-xs leading-5 text-[#64748B]">El acceso es administrado por el equipo del establecimiento.</p>
</x-guest-layout>
