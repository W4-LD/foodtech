<div>
    <p class="eyebrow">{{ __('Account') }}</p>
    <h1 class="mt-1 text-3xl font-bold">{{ __('Order history') }}</h1>
    <div class="card mt-6 overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Status') }}</th><th>{{ __('Nutrition') }}</th><th class="text-end">{{ __('Total') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($orders as $o)
                    <tr wire:key="o{{ $o->id }}">
                        <td class="font-semibold"><a href="{{ route('account.orders.show', $o) }}" class="hover:text-brand-700">{{ $o->code }}</a></td>
                        <td class="text-stone-500">{{ $o->created_at->translatedFormat('j M Y, H:i') }}</td>
                        <td>{{ $o->type === 'subscription' ? __('Plan meal') : __('Order') }}</td>
                        <td><x-status-badge :status="$o->status" /></td>
                        <td class="text-xs text-stone-500">{{ number_format($o->total_calories) }} kcal · P{{ round($o->total_protein) }}</td>
                        <td class="text-end font-semibold">{{ money($o->total_cents) }}</td>
                        <td class="text-end"><a href="{{ route('account.orders.show', $o) }}" class="btn-ghost btn-sm">{{ __('View') }}</a> @if ($o->type !== 'subscription')<button wire:click="reorder({{ $o->id }})" class="btn-ghost btn-sm">{{ __('Order again') }}</button>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-stone-500">{{ __('No orders yet.') }} <a href="{{ route('menu') }}" class="font-semibold text-brand-700">{{ __('Browse the menu') }}</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</div>
