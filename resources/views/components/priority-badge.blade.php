@props(['priority'])
<span {{ $attributes->class(['badge gap-1', $priority->badgeClasses()]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>{{ $priority->label() }}
</span>
