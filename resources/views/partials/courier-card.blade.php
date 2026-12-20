{{-- Courier contact card. $courier: ['name', 'phone', 'vehicle', 'plate', 'status'] ; $orderCode --}}
@php($msg = __('Hello :name, I am following my FoodTech order :code.', ['name' => $courier['first_name'], 'code' => $orderCode]))
<section {{ $attributes ?? '' }} class="card p-5">
    <div class="flex items-center gap-4">
        <span class="grid size-12 shrink-0 place-items-center rounded-full bg-brand-100 text-lg font-bold text-brand-800" aria-hidden="true">{{ mb_strtoupper(mb_substr($courier['name'], 0, 1)) }}</span>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">{{ __('Your courier') }}</p>
            <p class="truncate text-lg font-bold">{{ $courier['name'] }}</p>
            <p class="text-sm text-stone-500">{{ __(ucfirst($courier['vehicle'] ?: 'scooter')) }}@if ($courier['plate']) · <span dir="ltr">{{ $courier['plate'] }}</span>@endif · {{ $courier['status'] }}</p>
        </div>
    </div>
    @if ($courier['phone'])
        <div class="mt-4 grid grid-cols-2 gap-2">
            <a href="{{ tel_link($courier['phone']) }}" class="btn-primary" aria-label="{{ __('Call :name', ['name' => $courier['first_name']]) }}">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 0 1 2-2h2.3a1 1 0 0 1 1 .7l1.1 3.4a1 1 0 0 1-.3 1L7.6 9.6a14 14 0 0 0 6.8 6.8l1.5-1.5a1 1 0 0 1 1-.3l3.4 1.1a1 1 0 0 1 .7 1V19a2 2 0 0 1-2 2h-1C9.7 21 3 14.3 3 6V5Z"/></svg>
                {{ __('Call') }}
            </a>
            <a href="{{ wa_link($courier['phone'], $msg) }}" target="_blank" rel="noopener" class="btn bg-[#25D366] text-white hover:brightness-95" aria-label="{{ __('Message :name on WhatsApp', ['name' => $courier['first_name']]) }}">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.4-1.5-.9-.8-1.5-1.8-1.6-2.1-.2-.3 0-.5.1-.6l.4-.5.3-.5c.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5 1.9.8 2.6.9 3.6.7.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.3-.6-.4ZM12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2c-1.5 0-3-.4-4.3-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Z"/></svg>
                {{ __('WhatsApp') }}
            </a>
        </div>
    @endif
</section>
