@props(['src' => null, 'name' => '', 'size' => 'size-14'])
@php($palette = ['bg-brand-100 text-brand-800', 'bg-amber-100 text-amber-800', 'bg-lime-100 text-lime-800', 'bg-orange-100 text-orange-800', 'bg-emerald-100 text-emerald-800', 'bg-sky-100 text-sky-800'])
@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" loading="lazy" {{ $attributes->merge(['class' => $size.' shrink-0 rounded-2xl object-cover']) }}>
@else
    <div {{ $attributes->merge(['class' => $size.' shrink-0 grid place-items-center rounded-2xl font-bold '.$palette[crc32($name) % count($palette)]]) }} aria-hidden="true">
        {{ collect(explode(' ', $name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') }}
    </div>
@endif
