@use('App\Enums\Role')
@php
    $editing = $user->exists;
    $isSelf = $editing && $user->is(auth()->user());
@endphp
<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="name" class="label">Nama lengkap</label>
        <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100" class="input">
        <x-field-error name="name" />
    </div>
    <div>
        <label for="email" class="label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="150" class="input">
        <x-field-error name="email" />
    </div>
    <div>
        <label for="department" class="label">Divisi</label>
        <input id="department" name="department" value="{{ old('department', $user->department) }}" maxlength="100" class="input" placeholder="Contoh: Keuangan">
        <x-field-error name="department" />
    </div>
    <div>
        <label for="role" class="label">Peran</label>
        <select id="role" name="role" class="input" @disabled($isSelf)>
            @foreach (Role::cases() as $role)
                <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        @if ($isSelf)
            <input type="hidden" name="role" value="{{ $user->role->value }}">
            <p class="mt-1 text-xs text-slate-500">Anda tidak bisa mengubah peran akun sendiri.</p>
        @endif
        <x-field-error name="role" />
    </div>
    <div>
        <label for="password" class="label">Kata sandi{{ $editing ? ' baru' : '' }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" class="input" @required(! $editing)>
        <p class="mt-1 text-xs text-slate-500">{{ $editing ? 'Kosongkan jika tidak diubah. ' : '' }}Minimal 8 karakter, huruf dan angka.</p>
        <x-field-error name="password" />
    </div>
    <div>
        <label for="password_confirmation" class="label">Ulangi kata sandi</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="input" @required(! $editing)>
    </div>
    <div class="sm:col-span-2">
        <input type="hidden" name="is_active" value="{{ $isSelf ? 1 : 0 }}">
        <label class="flex items-start gap-3 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true)) @disabled($isSelf) class="mt-0.5 size-4 rounded border-slate-300 text-indigo-600">
            <span>
                <span class="font-medium text-slate-900">Akun aktif</span>
                <span class="block text-slate-500">Akun nonaktif tidak bisa masuk dan langsung keluar dari sesi yang sedang berjalan. Riwayat tiketnya tetap tersimpan.</span>
            </span>
        </label>
    </div>
</div>
