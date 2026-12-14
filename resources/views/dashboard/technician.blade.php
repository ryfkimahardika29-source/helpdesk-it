<x-layouts.app title="Dashboard">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Halo, {{ auth()->user()->name }}</h1>
        <p class="text-sm text-slate-500">Antrean tiket Anda, diurutkan dari batas waktu terdekat.</p>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat label="Tiket aktif" :value="$openCount" tone="indigo" :href="route('tickets.index', ['status' => 'open', 'sort' => 'due'])" />
        <x-stat label="Melewati SLA" :value="$overdueCount" :tone="$overdueCount ? 'red' : 'emerald'" :href="route('tickets.index', ['overdue' => 1])" />
        <x-stat label="Menunggu pengguna" :value="$waitingCount" tone="amber" :href="route('tickets.index', ['status' => 'menunggu_pengguna'])" hint="Butuh jawaban pelapor" />
        <x-stat label="Selesai bulan ini" :value="$resolvedThisMonth" tone="emerald" />
    </div>

    <section class="card mt-6">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Kerjakan berikutnya</h2>
        </div>
        @include('tickets.partials.table', ['tickets' => $queue, 'showAssignee' => false, 'empty' => 'Tidak ada tiket aktif. Antrean Anda kosong.'])
    </section>
</x-layouts.app>
