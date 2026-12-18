<div wire:poll.30s>
    <p class="eyebrow">My dashboard</p>
    <h1 class="mt-1 text-3xl font-bold">Hello, {{ \Illuminate\Support\Str::before($user->name, ' ') }}</h1>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Active orders" :value="$active->count()" />
        <x-stat label="Delivered this week" :value="$week['orders']" :hint="number_format($week['kcal']).' kcal · '.round($week['protein']).' g protein'" />
        <x-stat label="Daily goal" :value="$customer?->calorie_goal ? number_format($customer->calorie_goal).' kcal' : '—'" :hint="$customer?->protein_goal ? 'Protein '.$customer->protein_goal.' g' : 'Set goals in your profile'" />
        <x-stat label="Plan meals left" :value="$sub ? $sub->remainingMeals() : '—'" :hint="$sub?->package->name" />
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <section class="card p-6">
                <div class="flex items-center justify-between"><h2 class="font-semibold">Orders in progress</h2><a href="{{ route('order.build') }}" class="btn-primary btn-sm">New order</a></div>
                <ul class="mt-4 space-y-3">
                    @forelse ($active as $o)
                        <li><a href="{{ route('account.orders.show', $o) }}" class="flex items-center justify-between gap-3 rounded-2xl bg-stone-50 p-4 hover:bg-stone-100">
                            <div><p class="font-semibold">{{ $o->code }}</p><p class="text-sm text-stone-500">{{ $o->status->customerMessage() }}</p></div>
                            <x-status-badge :status="$o->status" />
                        </a></li>
                    @empty
                        <li class="text-sm text-stone-500">Nothing on the way right now.</li>
                    @endforelse
                </ul>
            </section>
            @if ($sub)
                <section class="card p-6">
                    <div class="flex items-center justify-between"><h2 class="font-semibold">Next plan meals</h2><a href="{{ route('account.subscriptions.show', $sub) }}" class="text-sm font-semibold text-brand-700">Plan my meals →</a></div>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($next as $m)
                            <li class="rounded-2xl bg-stone-50 p-4 text-sm"><p class="text-xs font-semibold text-stone-500">{{ $m->delivery_date->isoFormat('ddd D MMM') }} · {{ ucfirst($m->time_slot) }}</p><p class="mt-1 font-semibold">{{ $m->name ?? 'Not chosen yet' }}</p></li>
                        @endforeach
                    </ul>
                </section>
            @else
                <section class="card flex flex-wrap items-center justify-between gap-4 p-6">
                    <div><h2 class="font-semibold">Eat well all month</h2><p class="text-sm text-stone-500">30-meal plans from {{ money(\App\Models\MealPackage::query()->where('is_active', true)->min('price_cents')) }}.</p></div>
                    <a href="{{ route('plans') }}" class="btn-citrus">See meal plans</a>
                </section>
            @endif
            <section class="card p-6">
                <div class="flex items-center justify-between"><h2 class="font-semibold">Recent orders</h2><a href="{{ route('account.orders') }}" class="text-sm font-semibold text-brand-700">History →</a></div>
                <table class="table-base mt-3"><tbody>
                    @forelse ($recent as $o)
                        <tr><td class="font-medium"><a href="{{ route('account.orders.show', $o) }}">{{ $o->code }}</a></td><td class="text-stone-500">{{ $o->created_at->format('j M, H:i') }}</td><td><x-status-badge :status="$o->status" /></td><td class="text-right font-semibold">{{ money($o->total_cents) }}</td></tr>
                    @empty
                        <tr><td class="text-stone-500">No orders yet.</td></tr>
                    @endforelse
                </tbody></table>
            </section>
        </div>
        <aside class="card self-start p-6">
            <div class="flex items-center justify-between"><h2 class="font-semibold">Notifications</h2><a href="{{ route('account.notifications') }}" class="text-sm font-semibold text-brand-700">All</a></div>
            @include('partials.notifications', ['items' => $notifications])
        </aside>
    </div>
</div>
