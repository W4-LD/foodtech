<div>
    <div class="flex flex-wrap items-center gap-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Name, email or phone" class="input w-64">
        <p class="ml-auto text-sm text-stone-500">{{ $guestOrders }} orders placed by guests (no account)</p>
    </div>
    <div class="card mt-4 overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Customer</th><th>Contact</th><th>Goals</th><th class="text-right">Orders</th><th class="text-right">Spent</th><th>Plan</th><th>Joined</th><th class="text-center">Active</th></tr></thead>
            <tbody>
                @forelse ($customers as $u)
                    <tr wire:key="c{{ $u->id }}" @class(['opacity-50' => ! $u->is_active])>
                        <td class="font-medium">{{ $u->name }}</td>
                        <td><p>{{ $u->email }}</p><p class="text-xs text-stone-500">{{ $u->phone }}</p></td>
                        <td class="text-xs text-stone-600">{{ $u->customer?->calorie_goal ? number_format($u->customer->calorie_goal).' kcal · P'.$u->customer->protein_goal : '—' }}</td>
                        <td class="text-right"><a href="{{ route('admin.orders', ['q' => $u->phone]) }}" class="font-semibold text-brand-700">{{ $u->orders_count }}</a></td>
                        <td class="text-right">{{ money((int) $u->spent) }}</td>
                        <td>{{ $u->active_subs ? 'Active' : '—' }}</td>
                        <td class="text-stone-500">{{ $u->created_at->format('j M Y') }}</td>
                        <td class="text-center"><button wire:click="toggle({{ $u->id }})" wire:confirm="{{ $u->is_active ? 'Disable this account?' : 'Enable this account?' }}" @class(['size-6 rounded-full text-xs font-bold', 'bg-brand-600 text-white' => $u->is_active, 'bg-stone-200 text-stone-400' => ! $u->is_active])>{{ $u->is_active ? '✓' : '–' }}</button></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-10 text-center text-stone-500">No customers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
</div>
