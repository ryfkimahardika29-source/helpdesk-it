@props(['ticket', 'compact' => false])
@php
    $absolute = ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2, 'minimumUnit' => 'minute'];
@endphp
@if ($ticket->status->isOpen())
    @if ($ticket->isOverdue())
        <span {{ $attributes->class('inline-flex items-center gap-1 font-medium text-red-700') }} title="Batas waktu {{ $ticket->due_at->translatedFormat('d M Y, H:i') }}">
            <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>
            Terlambat {{ $ticket->due_at->diffForHumans($absolute) }}
        </span>
    @elseif ($ticket->due_at->lessThan(now()->addHours(2)))
        <span {{ $attributes->class('font-medium text-amber-700') }} title="Batas waktu {{ $ticket->due_at->translatedFormat('d M Y, H:i') }}">Sisa {{ $ticket->due_at->diffForHumans($absolute) }}</span>
    @else
        <span {{ $attributes->class('text-slate-600') }} title="Batas waktu {{ $ticket->due_at->translatedFormat('d M Y, H:i') }}">
            {{ $compact ? $ticket->due_at->translatedFormat('d M, H:i') : $ticket->due_at->translatedFormat('d M Y, H:i') }}
        </span>
    @endif
@elseif ($ticket->resolved_at)
    @if ($ticket->metSla())
        <span {{ $attributes->class('text-emerald-700') }}>Tepat waktu</span>
    @else
        <span {{ $attributes->class('text-red-700') }}>Lewat SLA</span>
    @endif
@else
    <span {{ $attributes->class('text-slate-400') }}>–</span>
@endif
