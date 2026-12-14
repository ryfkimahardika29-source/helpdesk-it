@props(['label', 'value', 'hint' => null, 'tone' => 'slate', 'href' => null])
@php
    $tones = [
        'slate' => 'text-slate-900',
        'indigo' => 'text-indigo-700',
        'red' => 'text-red-700',
        'amber' => 'text-amber-700',
        'emerald' => 'text-emerald-700',
    ];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['card block p-5', 'transition hover:border-indigo-300 hover:shadow-sm' => $href]) }}>
    <div class="text-sm font-medium text-slate-500">{{ $label }}</div>
    <div class="mt-2 {{ mb_strlen((string) $value) > 8 ? 'text-2xl' : 'text-3xl' }} font-bold tracking-tight {{ $tones[$tone] ?? $tones['slate'] }}">{{ $value }}</div>
    @if ($hint)
        <div class="mt-1 text-xs text-slate-500">{{ $hint }}</div>
    @endif
</{{ $tag }}>
