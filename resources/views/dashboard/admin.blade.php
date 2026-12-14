@use('App\Enums\TicketStatus')
@use('App\Support\Duration')
@php
    $statusTotal = max(1, $statusCounts->sum());
    $statusBarColors = [
        'baru' => 'bg-blue-500', 'ditugaskan' => 'bg-indigo-500', 'diproses' => 'bg-amber-500',
        'menunggu_pengguna' => 'bg-purple-500', 'selesai' => 'bg-emerald-500', 'ditutup' => 'bg-slate-400',
    ];
    $maxCategory = max(1, $categories->max('recent_count'));
    $maxLoad = max(1, $technicians->max('open_tickets_count'));
@endphp
<x-layouts.app title="Dashboard">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
            <p class="text-sm text-slate-500">Kondisi layanan IT hari ini, {{ now()->translatedFormat('l, d F Y') }}</p>
        </div>
        <a href="{{ route('tickets.index', ['status' => 'open', 'sort' => 'due']) }}" class="btn btn-secondary">Lihat antrean tiket</a>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
        <x-stat label="Tiket terbuka" :value="$openCount" tone="indigo" :href="route('tickets.index', ['status' => 'open'])" />
        <x-stat label="Belum ditugaskan" :value="$unassignedCount" :tone="$unassignedCount ? 'amber' : 'slate'" :href="route('tickets.index', ['status' => 'baru'])" hint="Perlu dibagi ke teknisi" />
        <x-stat label="Melewati SLA" :value="$overdueCount" :tone="$overdueCount ? 'red' : 'emerald'" :href="route('tickets.index', ['overdue' => 1])" hint="Masih terbuka" />
        <x-stat label="Kepatuhan SLA" :value="$slaCompliance === null ? '–' : $slaCompliance.'%'" :tone="$slaCompliance === null ? 'slate' : ($slaCompliance >= 90 ? 'emerald' : ($slaCompliance >= 75 ? 'amber' : 'red'))" :hint="$resolvedCount.' tiket selesai, 30 hari'" />
        <x-stat label="Rata-rata penyelesaian" :value="Duration::human($avgResolutionMinutes)" hint="Dari dibuat sampai selesai" class="col-span-2 lg:col-span-1" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Menunggu penugasan</h2>
                <a href="{{ route('tickets.index', ['status' => 'baru']) }}" class="text-sm font-medium text-indigo-600 hover:underline">Semua</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($unassignedTickets as $ticket)
                    <li>
                        <a href="{{ route('tickets.show', $ticket) }}" class="flex items-start gap-3 px-5 py-3 hover:bg-slate-50">
                            <div class="min-w-0 flex-1">
                                <div class="text-xs text-slate-500">{{ $ticket->code }} · {{ $ticket->category->name }} · {{ $ticket->requester->name }}</div>
                                <div class="truncate font-medium text-slate-900">{{ $ticket->title }}</div>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1 text-xs">
                                <x-priority-badge :priority="$ticket->priority" />
                                <x-due :ticket="$ticket" compact />
                            </div>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-slate-500">Semua tiket sudah punya teknisi.</li>
                @endforelse
            </ul>
        </section>

        <section class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Melewati batas waktu</h2>
                <a href="{{ route('tickets.index', ['overdue' => 1]) }}" class="text-sm font-medium text-indigo-600 hover:underline">Semua</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($overdueTickets as $ticket)
                    <li>
                        <a href="{{ route('tickets.show', $ticket) }}" class="flex items-start gap-3 px-5 py-3 hover:bg-slate-50">
                            <div class="min-w-0 flex-1">
                                <div class="text-xs text-slate-500">{{ $ticket->code }} · {{ $ticket->assignee?->name ?? 'Belum ditugaskan' }}</div>
                                <div class="truncate font-medium text-slate-900">{{ $ticket->title }}</div>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1 text-xs">
                                <x-priority-badge :priority="$ticket->priority" />
                                <x-due :ticket="$ticket" compact />
                            </div>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-emerald-700">Tidak ada tiket yang terlambat. Mantap!</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card p-5">
            <h2 class="font-semibold text-slate-900">Tiket per status</h2>
            <p class="text-xs text-slate-500">Semua tiket ({{ $statusCounts->sum() }})</p>
            <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="Komposisi tiket per status">
                @foreach (TicketStatus::cases() as $status)
                    @if ($statusCounts->get($status->value, 0) > 0)
                        <div class="{{ $statusBarColors[$status->value] }}" style="width: {{ $statusCounts->get($status->value) / $statusTotal * 100 }}%"></div>
                    @endif
                @endforeach
            </div>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach (TicketStatus::cases() as $status)
                    <li class="flex items-center justify-between">
                        <a href="{{ route('tickets.index', ['status' => $status->value]) }}" class="flex items-center gap-2 text-slate-600 hover:text-slate-900">
                            <span class="size-2.5 rounded-full {{ $statusBarColors[$status->value] }}"></span>{{ $status->label() }}
                        </a>
                        <span class="font-semibold tabular-nums text-slate-900">{{ $statusCounts->get($status->value, 0) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="card p-5">
            <h2 class="font-semibold text-slate-900">Kategori terbanyak</h2>
            <p class="text-xs text-slate-500">Tiket masuk 30 hari terakhir</p>
            <ul class="mt-4 space-y-3 text-sm">
                @foreach ($categories as $category)
                    <li>
                        <div class="flex justify-between">
                            <span class="text-slate-700">{{ $category->name }}</span>
                            <span class="tabular-nums text-slate-500"><span class="font-semibold text-slate-900">{{ $category->recent_count }}</span> · {{ $category->open_count }} terbuka</span>
                        </div>
                        <div class="mt-1 h-2 rounded-full bg-slate-100">
                            <div class="h-2 rounded-full bg-indigo-500" style="width: {{ $category->recent_count / $maxCategory * 100 }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="card p-5">
            <h2 class="font-semibold text-slate-900">Beban kerja teknisi</h2>
            <p class="text-xs text-slate-500">Tiket terbuka yang sedang dipegang</p>
            <ul class="mt-4 space-y-3 text-sm">
                @forelse ($technicians as $technician)
                    <li>
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('tickets.index', ['assignee' => $technician->id, 'status' => 'open']) }}" class="flex items-center gap-2 text-slate-700 hover:text-slate-900">
                                <x-avatar :user="$technician" size="size-6 text-[10px]" />{{ $technician->name }}
                            </a>
                            <span class="tabular-nums text-slate-500">
                                <span class="font-semibold text-slate-900">{{ $technician->open_tickets_count }}</span>
                                @if ($technician->overdue_count)
                                    · <span class="text-red-600">{{ $technician->overdue_count }} terlambat</span>
                                @endif
                            </span>
                        </div>
                        <div class="mt-1 h-2 rounded-full bg-slate-100">
                            <div class="h-2 rounded-full {{ $technician->overdue_count ? 'bg-red-400' : 'bg-emerald-500' }}" style="width: {{ $technician->open_tickets_count / $maxLoad * 100 }}%"></div>
                        </div>
                    </li>
                @empty
                    <li class="text-slate-500">Belum ada teknisi aktif.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.app>
