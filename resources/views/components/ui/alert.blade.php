@props(['type' => 'info', 'title' => null])

@php
    $variants = [
        'success' => ['wrapper' => 'border-teal-200 bg-teal-50 text-teal-800', 'icon' => 'circle-check', 'role' => 'status'],
        'error' => ['wrapper' => 'border-rose-200 bg-rose-50 text-rose-800', 'icon' => 'circle-alert', 'role' => 'alert'],
        'warning' => ['wrapper' => 'border-amber-200 bg-amber-50 text-amber-800', 'icon' => 'circle-alert', 'role' => 'status'],
        'info' => ['wrapper' => 'border-slate-200 bg-slate-50 text-slate-700', 'icon' => 'circle-alert', 'role' => 'status'],
    ];
    $variant = $variants[$type] ?? $variants['info'];
@endphp

<div
    role="{{ $variant['role'] }}"
    {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-xl border px-4 py-3 text-sm '.$variant['wrapper']]) }}
>
    <i data-lucide="{{ $variant['icon'] }}" class="mt-0.5 size-4 shrink-0"></i>
    <div class="min-w-0">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div @class(['mt-0.5' => $title])>{{ $slot }}</div>
    </div>
</div>
