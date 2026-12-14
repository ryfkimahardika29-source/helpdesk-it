@use('App\Enums\TicketPriority')
@use('App\Enums\TicketStatus')
@php
    $user = auth()->user();
    $title = match (true) {
        $user->isAdmin() => 'Semua Tiket',
        $user->isTechnician() => 'Tiket yang Saya Tangani',
        default => 'Tiket Saya',
    };
    $hasFilter = request()->hasAny(['q', 'status', 'priority', 'category', 'assignee', 'overdue']);
@endphp
<x-layouts.app :title="$title">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $title }}</h1>
            <p class="text-sm text-slate-500">{{ $tickets->total() }} tiket{{ $hasFilter ? ' sesuai filter' : '' }}</p>
        </div>
    </div>

    <form method="GET" class="card mt-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6">
        <div class="sm:col-span-2">
            <label for="q" class="sr-only">Cari</label>
            <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Cari kode atau judul…" class="input">
        </div>
        <select name="status" class="input" aria-label="Status">
            <option value="">Semua status</option>
            <option value="open" @selected(request('status') === 'open')>Semua yang terbuka</option>
            @foreach (TicketStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <select name="priority" class="input" aria-label="Prioritas">
            <option value="">Semua prioritas</option>
            @foreach (TicketPriority::cases() as $priority)
                <option value="{{ $priority->value }}" @selected(request('priority') === $priority->value)>{{ $priority->label() }}</option>
            @endforeach
        </select>
        <select name="category" class="input" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @if ($user->isAdmin())
            <select name="assignee" class="input" aria-label="Teknisi">
                <option value="">Semua teknisi</option>
                <option value="none" @selected(request('assignee') === 'none')>Belum ditugaskan</option>
                @foreach ($technicians as $technician)
                    <option value="{{ $technician->id }}" @selected((string) request('assignee') === (string) $technician->id)>{{ $technician->name }}</option>
                @endforeach
            </select>
        @endif
        <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-6">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue')) class="size-4 rounded border-slate-300 text-indigo-600">
                Hanya yang melewati SLA
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                Urutkan
                <select name="sort" class="input w-auto py-1.5">
                    <option value="newest" @selected(request('sort', 'newest') === 'newest')>Terbaru</option>
                    <option value="due" @selected(request('sort') === 'due')>Batas waktu terdekat</option>
                </select>
            </label>
            <div class="ml-auto flex gap-2">
                @if ($hasFilter)
                    <a href="{{ route('tickets.index') }}" class="btn btn-secondary">Reset</a>
                @endif
                <button type="submit" class="btn btn-primary">Terapkan</button>
            </div>
        </div>
    </form>

    <section class="card mt-4">
        @include('tickets.partials.table', [
            'tickets' => $tickets,
            'showRequester' => $user->isStaff(),
            'showAssignee' => ! $user->isTechnician(),
            'empty' => $hasFilter ? 'Tidak ada tiket yang cocok dengan filter.' : 'Belum ada tiket.',
        ])
        @if ($tickets->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">{{ $tickets->links() }}</div>
        @endif
    </section>
</x-layouts.app>
