<div wire:poll.30s>
    <p class="eyebrow">{{ __('My dashboard') }}</p>
    <h1 class="mt-1 text-3xl font-bold">{{ __('Hello, :name', ['name' => \Illuminate\Support\Str::before($user->name, ' ')]) }}</h1>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Active orders" :value="$active->count()" />
        <x-stat label="Delivered this week" :value="$week['orders']" :hint="__(':kcal kcal · :p g protein', ['kcal' => number_format($week['kcal']), 'p' => round($week['protein'])])" />
        <x-stat label="Daily goal" :value="$customer?->calorie_goal ? number_format($customer->calorie_goal).' kcal' : '—'" :hint="$customer?->protein_goal ? __('Protein :n g', ['n' => $customer->protein_goal]) : __('Set goals in your profile')" />
        <x-stat label="Plan meals left" :value="$sub ? $sub->remainingMeals() : '—'" :hint="$sub?->package->name" />
    </div>

    @if ($onTheWay)
        <section class="mt-8 grid gap-4 lg:grid-cols-[1fr_360px]">
            <div class="card overflow-hidden p-2">
                <div wire:ignore x-data="trackingMap({ dest: @js($onTheWay->delivery_lat ? ['lat' => (float) $onTheWay->delivery_lat, 'lng' => (float) $onTheWay->delivery_lng] : null), driver: @js($live['driver']), channel: @js($onTheWay->trackingChannel()), pollUrl: @js(route('account.orders.live', $onTheWay)), staleAfter: {{ config('foodtech.delivery.stale_after') }} })">
                    <div x-ref="map" class="h-64 w-full sm:h-72"></div>
                    <div class="flex flex-wrap items-center justify-between gap-2 p-3 text-sm">
                        <p><span class="font-semibold">{{ $onTheWay->code }}</span> · <x-status-badge :status="$onTheWay->status" /></p>
                        <p class="text-stone-600">{{ __('Arrives in') }} <strong x-text="info?.eta_minutes != null ? `~${info.eta_minutes} {{ __('min') }}` : '—'"></strong> · {{ __('Last update') }} <strong x-text="lastSeen"></strong></p>
                        <a href="{{ route('account.orders.show', $onTheWay) }}" class="text-sm font-semibold text-brand-700">{{ __('Full tracking') }} →</a>
                    </div>
                </div>
            </div>
            @if ($courier)
                @include('partials.courier-card', ['courier' => $courier, 'orderCode' => $onTheWay->code])
            @endif
        </section>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <section class="card p-6">
                <div class="flex items-center justify-between"><h2 class="font-semibold">{{ __('Orders in progress') }}</h2><a href="{{ route('order.build') }}" class="btn-primary btn-sm">{{ __('New order') }}</a></div>
                <ul class="mt-4 space-y-3">
                    @forelse ($active as $o)
                        <li><a href="{{ route('account.orders.show', $o) }}" class="flex items-center justify-between gap-3 rounded-2xl bg-stone-50 p-4 hover:bg-stone-100">
                            <div><p class="font-semibold">{{ $o->code }}</p><p class="text-sm text-stone-500">{{ $o->status->customerMessage() }}</p></div>
                            <x-status-badge :status="$o->status" />
                        </a></li>
                    @empty
                        <li class="text-sm text-stone-500">{{ __('Nothing on the way right now.') }}</li>
                    @endforelse
                </ul>
            </section>
            @if ($sub)
                <section class="card p-6">
                    <div class="flex items-center justify-between"><h2 class="font-semibold">{{ __('Next plan meals') }}</h2><a href="{{ route('account.subscriptions.show', $sub) }}" class="text-sm font-semibold text-brand-700">{{ __('Plan my meals →') }}</a></div>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($next as $m)
                            <li class="rounded-2xl bg-stone-50 p-4 text-sm"><p class="text-xs font-semibold text-stone-500">{{ $m->delivery_date->locale(app()->getLocale())->isoFormat('ddd D MMM') }} · {{ __(ucfirst($m->time_slot)) }}</p><p class="mt-1 font-semibold">{{ $m->displayName() ?? __('Not chosen yet') }}</p></li>
                        @endforeach
                    </ul>
                </section>
            @else
                <section class="card flex flex-wrap items-center justify-between gap-4 p-6">
                    <div><h2 class="font-semibold">{{ __('Eat well all month') }}</h2><p class="text-sm text-stone-500">{{ __('30-meal plans from :price.', ['price' => money(\App\Models\MealPackage::query()->where('is_active', true)->min('price_cents'))]) }}</p></div>
                    <a href="{{ route('plans') }}" class="btn-citrus">{{ __('See meal plans') }}</a>
                </section>
            @endif
            <section class="card p-6">
                <div class="flex items-center justify-between"><h2 class="font-semibold">{{ __('Recent orders') }}</h2><a href="{{ route('account.orders') }}" class="text-sm font-semibold text-brand-700">{{ __('History →') }}</a></div>
                <table class="table-base mt-3"><tbody>
                    @forelse ($recent as $o)
                        <tr><td class="font-medium"><a href="{{ route('account.orders.show', $o) }}">{{ $o->code }}</a></td><td class="text-stone-500">{{ $o->created_at->translatedFormat('j M, H:i') }}</td><td><x-status-badge :status="$o->status" /></td><td class="text-end font-semibold">{{ money($o->total_cents) }}</td></tr>
                    @empty
                        <tr><td class="text-stone-500">{{ __('No orders yet.') }}</td></tr>
                    @endforelse
                </tbody></table>
            </section>
        </div>
        <aside class="card self-start p-6">
            <div class="flex items-center justify-between"><h2 class="font-semibold">{{ __('Notifications') }}</h2><a href="{{ route('account.notifications') }}" class="text-sm font-semibold text-brand-700">{{ __('All') }}</a></div>
            @include('partials.notifications', ['items' => $notifications])
        </aside>
    </div>
</div>
