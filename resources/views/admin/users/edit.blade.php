<x-layouts.app :title="'Ubah '.$user->name">
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-500 hover:text-slate-800">&larr; Pengguna</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Ubah {{ $user->name }}</h1>
        @if ($user->isLockedDemoAccount())
            <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Ini akun bawaan demo, jadi perubahannya tidak akan disimpan. Coba buat akun baru di halaman Pengguna.
            </p>
        @endif
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card mt-6 p-6">
            @csrf
            @method('PUT')
            @include('admin.users.form')
            <div class="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan perubahan</button>
            </div>
        </form>
    </div>
</x-layouts.app>
