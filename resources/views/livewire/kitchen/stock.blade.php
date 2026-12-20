<div>
    <div class="flex flex-wrap items-center gap-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search ingredient…') }}" class="input w-64">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="lowOnly" class="accent-brand-700"> {{ __('Low stock only') }}</label>
    </div>
    <div class="mt-4 grid gap-6 xl:grid-cols-[1fr_360px]">
        <div class="card overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>{{ __('Ingredient') }}</th><th>{{ __('Category') }}</th><th class="text-end">{{ __('In stock') }}</th><th class="text-end">{{ __('Alert below') }}</th><th></th></tr></thead>
                <tbody>
                    @foreach ($ingredients as $i)
                        @php($low = $i->stock?->isLow())
                        <tr wire:key="st{{ $i->id }}" @class(['bg-rose-50/60' => $low])>
                            <td class="font-medium">{{ $i->localized('name') }} @unless ($i->is_active)<span class="badge bg-stone-100 text-stone-500">{{ __('inactive') }}</span>@endunless</td>
                            <td class="text-stone-500">{{ $i->category?->name }}</td>
                            <td @class(['text-end font-semibold', 'text-rose-600' => $low])>{{ grams(round($i->stock?->quantity ?? 0, 1), $i->unit) }}</td>
                            <td class="text-end"><input type="number" min="0" value="{{ (float) ($i->stock?->low_stock_threshold ?? 0) }}" wire:change="setThreshold({{ $i->id }}, $event.target.value)" class="input ms-auto w-24 py-1 text-end"></td>
                            <td class="whitespace-nowrap text-end">
                                <button wire:click="open({{ $i->id }}, 'received')" class="btn-ghost btn-sm">{{ __('+ Receive') }}</button>
                                <button wire:click="open({{ $i->id }}, 'waste')" class="btn-ghost btn-sm">{{ __('Waste') }}</button>
                                <button wire:click="open({{ $i->id }}, 'count')" class="btn-ghost btn-sm">{{ __('Count') }}</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <aside class="card self-start p-5">
            <h2 class="font-semibold">{{ __('Latest movements') }}</h2>
            <ul class="mt-3 divide-y divide-stone-100 text-sm">
                @foreach ($movements as $m)
                    <li class="flex justify-between gap-2 py-2">
                        <div><p class="font-medium">{{ $m->ingredient?->name }}</p><p class="text-xs text-stone-500">{{ str_replace('_', ' ', $m->reason) }}{{ $m->order_id ? ' · order #'.$m->order_id : '' }}{{ $m->user ? ' · '.$m->user->name : '' }} · {{ $m->created_at->diffForHumans(short: true) }}</p></div>
                        <span @class(['font-semibold', 'text-emerald-700' => $m->change > 0, 'text-rose-600' => $m->change < 0])>{{ $m->change > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($m->change, 2, '.', ''), '0'), '.') }}</span>
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>

    <x-modal show="showAdjust" :title="$current ? $current->localized('name') : ''" width="max-w-md">
        @if ($current)
            <form wire:submit="apply" class="space-y-4">
                <p class="text-sm text-stone-600">{{ __('Currently :qty in stock.', ['qty' => grams(round($current->stock?->quantity ?? 0, 1), $current->unit)]) }}</p>
                <div class="flex gap-2">
                    @foreach (['received' => 'Delivery received', 'waste' => 'Waste / loss', 'count' => 'Set exact count'] as $k => $l)
                        <label @class(['chip', 'chip-on' => $mode === $k])><input type="radio" wire:model.live="mode" value="{{ $k }}" class="sr-only">{{ __($l) }}</label>
                    @endforeach
                </div>
                <div><label class="label">{{ $mode === 'count' ? __('Counted quantity') : __('Quantity') }} ({{ $current->unitLabel() }})</label><input type="number" step="0.01" wire:model="quantity" class="input">@error('quantity')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">{{ __('Note') }}</label><input wire:model="note" class="input" placeholder="{{ __('Supplier, batch…') }}"></div>
                <div class="flex justify-end gap-2"><button type="button" @click="open = false" class="btn-ghost">{{ __('Cancel') }}</button><button class="btn-primary">{{ __('Save') }}</button></div>
            </form>
        @endif
    </x-modal>
</div>
