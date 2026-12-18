@props(['status'])
@php($s = $status instanceof \App\Enums\OrderStatus ? $status : \App\Enums\OrderStatus::from($status))
<span {{ $attributes->merge(['class' => 'badge '.$s->badge()]) }}>{{ $s->label() }}</span>
