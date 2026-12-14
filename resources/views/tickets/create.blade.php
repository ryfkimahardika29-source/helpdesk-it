@use('App\Enums\TicketPriority')
<x-layouts.app title="Buat Tiket">
    <div class="mx-auto max-w-3xl">
        <a href="{{ url()->previous() === url()->current() ? route('dashboard') : url()->previous() }}" class="text-sm text-slate-500 hover:text-slate-800">&larr; Kembali</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Laporkan kendala IT</h1>
        <p class="text-sm text-slate-500">Jelaskan masalahnya sejelas mungkin supaya teknisi bisa langsung menangani.</p>

        <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="card mt-6 space-y-6 p-6">
            @csrf

            <div>
                <label for="title" class="label">Judul singkat</label>
                <input id="title" name="title" value="{{ old('title') }}" required maxlength="150" class="input" placeholder="Contoh: Printer lantai 2 tidak bisa mencetak">
                <x-field-error name="title" />
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="category_id" class="label">Kategori</label>
                    <select id="category_id" name="category_id" required class="input">
                        <option value="">Pilih kategori…</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="category_id" />
                </div>
                <div>
                    <label for="location" class="label">Lokasi <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="location" name="location" value="{{ old('location') }}" maxlength="100" class="input" placeholder="Contoh: Lantai 2, Ruang Keuangan">
                    <x-field-error name="location" />
                </div>
            </div>

            <fieldset>
                <legend class="label">Seberapa mendesak?</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (TicketPriority::cases() as $priority)
                        <label class="flex cursor-pointer gap-3 rounded-lg border border-slate-200 p-3 hover:border-indigo-300 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50/60">
                            <input type="radio" name="priority" value="{{ $priority->value }}" @checked(old('priority', 'sedang') === $priority->value) class="mt-1 size-4 text-indigo-600" required>
                            <span>
                                <x-priority-badge :priority="$priority" />
                                <span class="mt-1 block text-xs text-slate-600">{{ $priority->description() }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-field-error name="priority" />
            </fieldset>

            <div>
                <label for="description" class="label">Deskripsi masalah</label>
                <textarea id="description" name="description" rows="6" required maxlength="5000" class="input" placeholder="Apa yang terjadi? Sejak kapan? Apa pesan error yang muncul? Apa yang sudah dicoba?">{{ old('description') }}</textarea>
                <x-field-error name="description" />
            </div>

            <div>
                <label for="attachments" class="label">Lampiran <span class="font-normal text-slate-400">(opsional)</span></label>
                <input id="attachments" name="attachments[]" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" data-file-list="attachment-names"
                    class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                <p class="mt-1 text-xs text-slate-500">Screenshot pesan error atau foto perangkat. Maks. 3 file, JPG/PNG/WEBP/PDF, 2 MB per file.</p>
                <p id="attachment-names" class="mt-1 text-xs text-slate-700"></p>
                <x-field-error name="attachments" />
                @foreach ($errors->get('attachments.*') as $messages)
                    <p class="mt-1 text-sm text-red-600">{{ $messages[0] }}</p>
                @endforeach
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Kirim tiket</button>
            </div>
        </form>
    </div>
</x-layouts.app>
