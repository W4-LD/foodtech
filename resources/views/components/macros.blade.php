@props(['t', 'size' => 'md', 'price' => false])
@php($sm = $size === 'sm')
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-1.5']) }}>
    <span @class(['badge bg-ink text-white', 'text-[11px]' => $sm])>{{ number_format($t->calories ?? $t['calories'] ?? 0) }} kcal</span>
    <span @class(['badge bg-brand-100 text-brand-800', 'text-[11px]' => $sm])>P {{ round($t->protein ?? $t['protein'] ?? 0) }}g</span>
    <span @class(['badge bg-amber-100 text-amber-800', 'text-[11px]' => $sm])>C {{ round($t->carbs ?? $t['carbs'] ?? 0) }}g</span>
    <span @class(['badge bg-sky-100 text-sky-800', 'text-[11px]' => $sm])>F {{ round($t->fat ?? $t['fat'] ?? 0) }}g</span>
    @if ($price)<span @class(['badge bg-citrus text-ink', 'text-[11px]' => $sm])>{{ money($t->priceCents ?? $t['price_cents'] ?? 0) }}</span>@endif
</div>
