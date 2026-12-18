@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#173f30">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name', 'FoodTech') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body {{ $attributes->merge(['class' => 'min-h-full']) }}>
    {{ $slot }}

    {{-- Toasts: session flashes + Livewire "toast" events --}}
    <div x-data="{ toasts: [], push(t) { const id = Date.now() + Math.random(); this.toasts.push({ id, ...t }); setTimeout(() => this.toasts = this.toasts.filter(x => x.id !== id), 4500) } }"
         x-init="@if (session('success')) push({ type: 'success', message: @js(session('success')) }); @endif @if (session('error')) push({ type: 'error', message: @js(session('error')) }); @endif"
         @toast.window="push($event.detail)"
         class="pointer-events-none fixed inset-x-0 bottom-4 z-[2000] flex flex-col items-center gap-2 px-4" aria-live="polite">
        <template x-for="t in toasts" :key="t.id">
            <div x-transition class="pointer-events-auto flex max-w-md items-center gap-3 rounded-2xl px-4 py-3 text-sm font-medium shadow-lg"
                 :class="t.type === 'error' ? 'bg-rose-600 text-white' : 'bg-ink text-white'">
                <span x-text="t.type === 'error' ? '!' : '✓'" class="grid size-5 place-items-center rounded-full bg-white/20 text-xs"></span>
                <span x-text="t.message"></span>
            </div>
        </template>
    </div>
    @livewireScripts
</body>
</html>
