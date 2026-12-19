@props(['eyebrow' => null, 'title', 'description' => null])

<header {{ $attributes->merge(['class' => 'flex flex-col justify-between gap-4 md:flex-row md:items-end']) }}>
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal-700">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-2 text-[28px] font-semibold leading-tight tracking-tight text-slate-950 sm:text-[32px]">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">{{ $description }}</p>
        @endif
    </div>

    @if (! $slot->isEmpty())
        <div class="flex flex-wrap items-center gap-2">
            {{ $slot }}
        </div>
    @endif
</header>
