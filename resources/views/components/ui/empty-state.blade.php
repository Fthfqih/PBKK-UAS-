@props(['icon' => 'inbox', 'title', 'description' => null])

<div {{ $attributes->merge(['class' => 'px-5 py-12 text-center']) }}>
    <i data-lucide="{{ $icon }}" class="mx-auto size-8 text-slate-300"></i>
    <p class="mt-3 text-sm font-medium text-slate-700">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-5 flex justify-center">{{ $slot }}</div>
    @endif
</div>
