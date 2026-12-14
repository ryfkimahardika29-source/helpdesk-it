@use('App\Enums\Role')
<x-layouts.app title="Pengguna">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pengguna</h1>
            <p class="text-sm text-slate-500">Akun karyawan, teknisi, dan admin. Tidak ada pendaftaran mandiri.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary">Tambah pengguna</a>
    </div>

    <form method="GET" class="mt-6 flex flex-wrap gap-3">
        <input name="q" type="search" value="{{ request('q') }}" placeholder="Cari nama, email, atau divisi…" class="input max-w-xs">
        <select name="role" class="input w-auto" aria-label="Peran">
            <option value="">Semua peran</option>
            @foreach (Role::cases() as $role)
                <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">Cari</button>
    </form>

    <section class="card mt-4 overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
                    <th class="px-5 py-3">Nama</th>
                    <th class="px-3 py-3">Divisi</th>
                    <th class="px-3 py-3">Peran</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3 text-right">Tiket dibuat</th>
                    <th class="px-3 py-3 text-right">Ditangani</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $listedUser)
                    <tr @class(['opacity-60' => ! $listedUser->is_active])>
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <x-avatar :user="$listedUser" />
                                <div>
                                    <div class="font-medium text-slate-900">{{ $listedUser->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $listedUser->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-slate-700">{{ $listedUser->department ?? '–' }}</td>
                        <td class="px-3 py-3"><span class="badge {{ $listedUser->role->badgeClasses() }}">{{ $listedUser->role->label() }}</span></td>
                        <td class="px-3 py-3">
                            @if ($listedUser->is_active)
                                <span class="badge bg-emerald-100 text-emerald-800">Aktif</span>
                            @else
                                <span class="badge bg-slate-200 text-slate-600">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ $listedUser->requested_tickets_count }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ $listedUser->isTechnician() ? $listedUser->assigned_tickets_count : '–' }}</td>
                        <td class="px-5 py-3 text-right"><a href="{{ route('admin.users.edit', $listedUser) }}" class="font-medium text-indigo-600 hover:underline">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    @if ($users->hasPages())
        <div class="mt-4">{{ $users->links() }}</div>
    @endif
</x-layouts.app>
