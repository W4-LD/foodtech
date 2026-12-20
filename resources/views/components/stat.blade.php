@props(['label', 'value', 'hint' => null])
<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">{{ __($label) }}</p>
    <p class="mt-2 text-3xl font-bold tracking-tight">{{ $value }}</p>
    @if ($hint)<p class="mt-1 text-xs text-stone-500">{{ $hint }}</p>@endif
</div>
