<x-layouts.app title="Profil">
    <div class="mx-auto max-w-2xl space-y-6">
        <h1 class="text-2xl font-bold text-slate-900">Profil</h1>

        <section class="card p-6">
            <div class="flex items-center gap-4">
                <x-avatar :user="$user" size="size-14 text-lg" />
                <div>
                    <div class="text-lg font-semibold text-slate-900">{{ $user->name }}</div>
                    <div class="text-sm text-slate-500">{{ $user->email }}</div>
                    <div class="mt-1 flex items-center gap-2 text-sm">
                        <span class="badge {{ $user->role->badgeClasses() }}">{{ $user->role->label() }}</span>
                        <span class="text-slate-500">{{ $user->department ?? 'Tanpa divisi' }}</span>
                    </div>
                </div>
            </div>
            <p class="mt-4 text-xs text-slate-500">Nama, email, dan divisi diatur oleh admin IT.</p>
        </section>

        <section class="card p-6">
            <h2 class="font-semibold text-slate-900">Ganti kata sandi</h2>
            <p class="text-sm text-slate-500">Minimal 8 karakter, berisi huruf dan angka.</p>
            <form method="POST" action="{{ route('profile.password') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="current_password" class="label">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input">
                    <x-field-error name="current_password" bag="password" />
                </div>
                <div>
                    <label for="password" class="label">Kata sandi baru</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                    <x-field-error name="password" bag="password" />
                </div>
                <div>
                    <label for="password_confirmation" class="label">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary">Simpan kata sandi</button>
                </div>
            </form>
        </section>
    </div>
</x-layouts.app>
