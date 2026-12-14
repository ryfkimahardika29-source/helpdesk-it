<x-layouts.app title="Tambah Pengguna">
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-500 hover:text-slate-800">&larr; Pengguna</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Tambah pengguna</h1>
        <form method="POST" action="{{ route('admin.users.store') }}" class="card mt-6 p-6">
            @csrf
            @include('admin.users.form')
            <div class="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</x-layouts.app>
