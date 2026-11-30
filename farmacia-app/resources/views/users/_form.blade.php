<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="rut" class="mb-1.5 block text-sm font-medium text-[#334155]">RUT</label>
        <input id="rut" name="rut" value="{{ old('rut', $user?->rut) }}" data-rut-input maxlength="12" required placeholder="12.345.678-9" @error('rut') aria-invalid="true" aria-describedby="rut-error" @enderror class="min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
        @error('rut')<p id="rut-error" class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="name" class="mb-1.5 block text-sm font-medium text-[#334155]">Nombre completo</label>
        <input id="name" name="name" value="{{ old('name', $user?->name) }}" required maxlength="150" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror class="min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
        @error('name')<p id="name-error" class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="phone" class="mb-1.5 block text-sm font-medium text-[#334155]">Teléfono</label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone', $user?->phone) }}" data-phone-input required maxlength="11" placeholder="9 1234 5678" autocomplete="tel" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror class="min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
        @error('phone')<p id="phone-error" class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="role" class="mb-1.5 block text-sm font-medium text-[#334155]">Rol del sistema</label>
        <select id="role" name="role" required @error('role') aria-invalid="true" aria-describedby="role-error" @enderror class="min-h-11 w-full rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
            <option value="">Selecciona un rol</option>
            @foreach ($roles as $role)
                <option value="{{ $role->value }}" @selected(old('role', $user?->role?->value) === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        @error('role')<p id="role-error" class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password" class="mb-1.5 block text-sm font-medium text-[#334155]">{{ $user ? 'Nueva contraseña (opcional)' : 'Contraseña temporal' }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" aria-describedby="password-help @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror @required(! $user) class="min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
        <p id="password-help" class="mt-1.5 text-xs text-[#64748B]">Mínimo 12 caracteres.</p>
        @if ($user)<p class="mt-1.5 text-xs text-[#64748B]">Déjala vacía para conservar la contraseña actual.</p>@endif
        @error('password')<p id="password-error" class="mt-1.5 text-sm text-[#B91C1C]">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-[#334155]">Confirmar contraseña</label>
        <input id="password_confirmation" name="password_confirmation" type="password" data-password-confirmation autocomplete="new-password" @required(! $user) class="min-h-11 w-full rounded-lg border border-[#CBD5E1] px-3.5 text-sm focus:border-[#0F6CBD] focus:outline-none focus:ring-2 focus:ring-[#0F6CBD]/20">
    </div>
</div>
