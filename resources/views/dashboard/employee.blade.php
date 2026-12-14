<x-layouts.app title="Dashboard">
    <div class="card flex flex-col gap-4 bg-gradient-to-br from-indigo-600 to-indigo-500 p-6 text-white sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Halo, {{ auth()->user()->name }}</h1>
            <p class="mt-1 text-indigo-100">Ada kendala komputer, printer, jaringan, atau akun? Laporkan di sini dan pantau prosesnya.</p>
        </div>
        <a href="{{ route('tickets.create') }}" class="btn shrink-0 bg-white text-indigo-700 hover:bg-indigo-50">Laporkan kendala</a>
    </div>

    @if ($toConfirm->isNotEmpty())
        <section class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 p-5">
            <h2 class="font-semibold text-emerald-900">Perlu konfirmasi Anda</h2>
            <p class="text-sm text-emerald-800">Teknisi menandai tiket ini selesai. Cek apakah masalahnya sudah beres.</p>
            <ul class="mt-3 space-y-2">
                @foreach ($toConfirm as $ticket)
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-white px-4 py-3">
                        <div class="min-w-0">
                            <div class="text-xs text-slate-500">{{ $ticket->code }} · ditangani {{ $ticket->assignee?->name ?? 'tim IT' }}</div>
                            <div class="font-medium text-slate-900">{{ $ticket->title }}</div>
                        </div>
                        <a href="{{ route('tickets.show', $ticket) }}" class="btn btn-success py-1.5">Konfirmasi</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card mt-6">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Tiket terbaru Anda</h2>
            <span class="text-sm text-slate-500">{{ $openCount }} masih diproses</span>
        </div>
        @include('tickets.partials.table', ['tickets' => $recent, 'showRequester' => false, 'empty' => 'Anda belum pernah membuat tiket.'])
        @if ($recent->isNotEmpty())
            <div class="border-t border-slate-100 px-5 py-3 text-right">
                <a href="{{ route('tickets.index') }}" class="text-sm font-medium text-indigo-600 hover:underline">Lihat semua tiket</a>
            </div>
        @endif
    </section>
</x-layouts.app>
