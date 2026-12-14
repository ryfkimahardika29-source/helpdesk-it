@props(['user', 'size' => 'size-8 text-xs'])
@php
    $initials = collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $palette = ['bg-indigo-100 text-indigo-700', 'bg-emerald-100 text-emerald-700', 'bg-amber-100 text-amber-800', 'bg-sky-100 text-sky-700', 'bg-rose-100 text-rose-700', 'bg-violet-100 text-violet-700'];
    $color = $palette[$user->id % count($palette)];
@endphp
<span {{ $attributes->class(["grid shrink-0 place-items-center rounded-full font-semibold {$size} {$color}"]) }} aria-hidden="true">{{ $initials }}</span>
