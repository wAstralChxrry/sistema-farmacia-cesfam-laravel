<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="rut" class="mb-1.5 block text-sm font-medium text-[#334155]">RUT</label>
        <input id="rut" name="rut" value="{{ old('rut', $user?->rut) }}" required placeholder="12.345.678-9" class="min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
        @error('rut')<p class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="name" class="mb-1.5 block text-sm font-medium text-[#334155]">Nombre completo</label>
        <input id="name" name="name" value="{{ old('name', $user?->name) }}" required maxlength="150" class="min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
        @error('name')<p class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="phone" class="mb-1.5 block text-sm font-medium text-[#334155]">Teléfono</label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone', $user?->phone) }}" required maxlength="30" class="min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
        @error('phone')<p class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="role" class="mb-1.5 block text-sm font-medium text-[#334155]">Rol del sistema</label>
        <select id="role" name="role" required class="min-h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
            <option value="">Selecciona un rol</option>
            @foreach ($roles as $role)
                <option value="{{ $role->value }}" @selected(old('role', $user?->role?->value) === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        @error('role')<p class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password" class="mb-1.5 block text-sm font-medium text-[#334155]">{{ $user ? 'Nueva contraseña (opcional)' : 'Contraseña temporal' }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" @required(! $user) class="min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
        @if ($user)<p class="mt-1.5 text-xs text-[#64748B]">Déjala vacía para conservar la contraseña actual.</p>@endif
        @error('password')<p class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-[#334155]">Confirmar contraseña</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required(! $user) class="min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
    </div>
</div>
