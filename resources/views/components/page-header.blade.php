@props(['eyebrow' => null, 'title', 'subtitle' => null, 'size' => 'md'])
@php
    $pad = ['sm' => 'pb-12', 'md' => 'pb-16', 'lg' => 'pb-20'][$size] ?? 'pb-16';
    $h   = ['sm' => 'h-12',  'md' => 'h-16',  'lg' => 'h-20'][$size]  ?? 'h-16';
@endphp

<div {{ $attributes->class(['relative mb-2', $pad]) }}>
    <div class="relative z-10 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            @if ($eyebrow)
                <p class="text-xs font-bold uppercase tracking-widest text-blue-700">{{ $eyebrow }}</p>
            @endif
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
            @endif
            @if (! $slot->isEmpty())
                <div class="mt-2 flex flex-wrap gap-2 text-xs font-semibold">{{ $slot }}</div>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>
    <div class="rw-ridge absolute inset-x-0 bottom-0 {{ $h }}" aria-hidden="true"></div>
</div>