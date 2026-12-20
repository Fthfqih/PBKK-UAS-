@props(['items' => []])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm']) }}>
    <div class="grid gap-px bg-slate-100 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($items as $item)
            @php($hasLink = ! empty($item['href']))

            @if ($hasLink)
                <a href="{{ $item['href'] }}" class="group block bg-white px-5 py-5 transition hover:bg-slate-50">
            @else
                <div class="bg-white px-5 py-5">
            @endif
                <p class="flex items-center gap-2 text-xs font-medium text-slate-500">
                    <i data-lucide="{{ $item['icon'] ?? 'layout-dashboard' }}" class="size-4 shrink-0 text-teal-600"></i>
                    {{ $item['label'] }}
                </p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-950 tabular-nums">{{ $item['value'] }}</p>
                @if (! empty($item['hint']))
                    <p class="mt-1 text-xs leading-5 text-slate-500">{{ $item['hint'] }}</p>
                @endif
            @if ($hasLink)
                </a>
            @else
                </div>
            @endif
        @endforeach
    </div>
</section>
