<x-layouts.app title="Kategori">
    <div class="mx-auto max-w-4xl">
        <h1 class="text-2xl font-bold text-slate-900">Kategori tiket</h1>
        <p class="text-sm text-slate-500">Kategori nonaktif tidak muncul saat membuat tiket, tapi tiket lamanya tetap ada.</p>

        <form method="POST" action="{{ route('admin.categories.store') }}" class="card mt-6 grid gap-3 p-4 sm:grid-cols-[1fr_2fr_auto]">
            @csrf
            <div>
                <input name="name" value="{{ old('name') }}" required maxlength="100" placeholder="Nama kategori baru" class="input" aria-label="Nama kategori">
                <x-field-error name="name" />
            </div>
            <input name="description" value="{{ old('description') }}" maxlength="255" placeholder="Keterangan singkat (opsional)" class="input" aria-label="Keterangan">
            <button type="submit" class="btn btn-primary">Tambah</button>
        </form>

        <ul class="mt-4 space-y-3">
            @foreach ($categories as $category)
                <li class="card p-4">
                    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="grid items-center gap-3 sm:grid-cols-[1fr_2fr_auto_auto]">
                        @csrf
                        @method('PATCH')
                        <input name="name" value="{{ $category->name }}" required maxlength="100" class="input font-medium" aria-label="Nama kategori">
                        <input name="description" value="{{ $category->description }}" maxlength="255" class="input" aria-label="Keterangan">
                        <label class="flex items-center gap-2 text-sm whitespace-nowrap text-slate-700">
                            <input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="size-4 rounded border-slate-300 text-indigo-600">
                            Aktif · {{ $category->tickets_count }} tiket
                        </label>
                        <button type="submit" class="btn btn-secondary">Simpan</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </div>
</x-layouts.app>
