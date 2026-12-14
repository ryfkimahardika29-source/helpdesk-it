@php
    $showRequester ??= true;
    $showAssignee ??= true;
@endphp
<div class="overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
            <tr>
                <th class="px-5 py-3">Tiket</th>
                @if ($showRequester)<th class="px-3 py-3">Pelapor</th>@endif
                <th class="px-3 py-3">Prioritas</th>
                <th class="px-3 py-3">Status</th>
                @if ($showAssignee)<th class="px-3 py-3">Teknisi</th>@endif
                <th class="px-5 py-3">Batas waktu</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($tickets as $ticket)
                <tr class="hover:bg-slate-50">
                    <td class="max-w-md px-5 py-3">
                        <a href="{{ route('tickets.show', $ticket) }}" class="group block">
                            <span class="font-mono text-xs text-slate-500">{{ $ticket->code }}</span>
                            <span class="block truncate font-medium text-slate-900 group-hover:text-indigo-700">{{ $ticket->title }}</span>
                            <span class="text-xs text-slate-500">{{ $ticket->category->name }} · {{ $ticket->created_at->diffForHumans() }}</span>
                            {{-- Di layar kecil kolom lain tergeser ke kanan, jadi status tetap tampil di sini. --}}
                            <span class="mt-2 flex flex-wrap items-center gap-1.5 text-xs sm:hidden">
                                <x-status-badge :status="$ticket->status" />
                                <x-priority-badge :priority="$ticket->priority" />
                                <x-due :ticket="$ticket" compact />
                            </span>
                        </a>
                    </td>
                    @if ($showRequester)
                        <td class="px-3 py-3 whitespace-nowrap">
                            <div class="text-slate-800">{{ $ticket->requester->name }}</div>
                            <div class="text-xs text-slate-500">{{ $ticket->requester->department }}</div>
                        </td>
                    @endif
                    <td class="px-3 py-3"><x-priority-badge :priority="$ticket->priority" /></td>
                    <td class="px-3 py-3"><x-status-badge :status="$ticket->status" /></td>
                    @if ($showAssignee)
                        <td class="px-3 py-3 whitespace-nowrap {{ $ticket->assignee ? 'text-slate-800' : 'text-slate-400 italic' }}">{{ $ticket->assignee?->name ?? 'Belum ada' }}</td>
                    @endif
                    <td class="px-5 py-3 whitespace-nowrap"><x-due :ticket="$ticket" compact /></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-5 py-10 text-center text-slate-500">{{ $empty ?? 'Tidak ada tiket.' }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
