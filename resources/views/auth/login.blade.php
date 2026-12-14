<x-layouts.guest title="Masuk">
    <div class="card w-full max-w-md p-6 sm:p-8">
        <h1 class="text-xl font-bold text-slate-900">Masuk ke Helpdesk IT</h1>
        <p class="mt-1 text-sm text-slate-500">Laporkan kendala komputer, jaringan, atau akun, lalu pantau penanganannya di sini.</p>

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" id="login-form">
            @csrf
            <div>
                <label for="email" class="label">Email kantor</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input" placeholder="nama@perusahaan.co.id">
                <x-field-error name="email" />
            </div>
            <div>
                <label for="password" class="label">Kata sandi</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
                <x-field-error name="password" />
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-indigo-600">
                Ingat saya di perangkat ini
            </label>
            <button type="submit" class="btn btn-primary w-full py-2.5">Masuk</button>
        </form>

        <p class="mt-6 text-center text-xs text-slate-500">Belum punya akun? Akun dibuat oleh admin IT. Hubungi tim IT kantor Anda.</p>
    </div>

    @if (config('app.demo'))
        <div class="mt-6 w-full max-w-md rounded-xl border border-dashed border-indigo-300 bg-indigo-50/60 p-5 text-sm">
            <div class="font-semibold text-indigo-900">Mode demo</div>
            <p class="mt-1 text-indigo-800/80">Pilih akun untuk mencoba tiap peran. Semua kata sandi: <code class="rounded bg-white px-1.5 py-0.5 font-mono text-xs">password</code>. Data dikembalikan otomatis setiap 2 jam.</p>
            <div class="mt-3 grid gap-2 sm:grid-cols-3">
                @foreach ([['Admin', 'admin@helpdesk.test'], ['Teknisi', 'budi@helpdesk.test'], ['Karyawan', 'siti@helpdesk.test']] as [$role, $email])
                    <button type="button" data-demo-email="{{ $email }}" class="rounded-lg border border-indigo-200 bg-white px-3 py-2 text-left hover:border-indigo-400">
                        <span class="block font-semibold text-slate-900">{{ $role }}</span>
                        <span class="block truncate text-xs text-slate-500">{{ $email }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</x-layouts.guest>
