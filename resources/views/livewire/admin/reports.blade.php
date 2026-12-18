<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-3">
        <input type="date" wire:model.live="from" class="input w-44"><span class="text-stone-400">→</span><input type="date" wire:model.live="to" class="input w-44">
        <button wire:click="preset(7)" class="chip">7 days</button><button wire:click="preset(30)" class="chip">30 days</button><button wire:click="preset(90)" class="chip">90 days</button>
        <a href="{{ route('admin.reports.export', ['from' => $from, 'to' => $to]) }}" class="btn-ghost ml-auto">Export orders (CSV)</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Order revenue" :value="money($r['revenue'])" :hint="'Avg. order '.money($r['avg_order'])" />
        <x-stat label="Subscription sales" :value="money($r['subscription_sales'])" :hint="$r['subscriptions_sold']->map(fn ($n, $k) => $n.' '.$k)->join(' · ') ?: 'None in this period'" />
        <x-stat label="Orders" :value="$r['orders']" :hint="$r['guest_share'].'% from guests'" />
        <x-stat label="Cancelled" :value="$r['cancelled']" :hint="$r['cancel_rate'].'% of orders'" />
    </div>

    <section class="card p-5">
        <h2 class="font-semibold">Revenue per day</h2>
        <p class="text-xs text-stone-500">Orders and subscription meals, excluding cancelled (MAD)</p>
        @php($max = max(1, $r['days']->max('revenue')))
        <div class="mt-5 flex h-48 items-end gap-0.5" role="img" aria-label="Revenue per day">
            @foreach ($r['days'] as $d)
                <div class="group relative flex h-full flex-1 items-end">
                    <div class="w-full rounded-t bg-brand-600 transition group-hover:bg-brand-800" style="height: {{ max($d['revenue'] > 0 ? 2 : 0, $d['revenue'] / $max * 100) }}%"></div>
                    <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded-lg bg-ink px-2 py-1 text-xs text-white group-hover:block">{{ \Carbon\Carbon::parse($d['date'])->format('D j M') }} · {{ money($d['revenue']) }} · {{ $d['orders'] }} orders</div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex justify-between text-xs text-stone-500"><span>{{ \Carbon\Carbon::parse($r['days']->first()['date'])->format('j M') }}</span><span>{{ \Carbon\Carbon::parse($r['days']->last()['date'])->format('j M') }}</span></div>
        <details class="mt-3 text-sm"><summary class="cursor-pointer font-medium text-brand-700">Show as table</summary>
            <table class="table-base mt-2"><thead><tr><th>Date</th><th class="text-right">Orders</th><th class="text-right">Revenue</th></tr></thead><tbody>@foreach ($r['days'] as $d)<tr><td>{{ $d['date'] }}</td><td class="text-right">{{ $d['orders'] }}</td><td class="text-right">{{ money($d['revenue']) }}</td></tr>@endforeach</tbody></table>
        </details>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="card p-5">
            <h2 class="font-semibold">Top plates</h2>
            @php($topMax = max(1, $r['top_meals']->max('qty')))
            <ul class="mt-4 space-y-2.5 text-sm">
                @forelse ($r['top_meals'] as $m)
                    <li class="flex items-center gap-3"><span class="w-48 shrink-0 truncate">{{ $m->name }}</span><span class="h-5 flex-1 rounded bg-stone-100"><span class="block h-full rounded bg-brand-600" style="width: {{ $m->qty / $topMax * 100 }}%"></span></span><span class="w-10 text-right font-semibold">{{ $m->qty }}</span></li>
                @empty
                    <li class="text-stone-500">No orders in this period.</li>
                @endforelse
            </ul>
        </section>
        <section class="card p-5">
            <h2 class="font-semibold">Ingredients used</h2>
            <table class="table-base mt-2"><tbody>
                @forelse ($r['ingredients'] as $i)
                    <tr><td>{{ $i->name }}</td><td class="text-right font-semibold">{{ $i->unit === 'piece' ? (int) $i->used.' pcs' : number_format($i->used / 1000, 2).' kg' }}</td></tr>
                @empty
                    <tr><td class="text-stone-500">No data.</td></tr>
                @endforelse
            </tbody></table>
            @if ($r['waste']->isNotEmpty())
                <h3 class="mt-4 text-sm font-semibold">Recorded waste</h3>
                <ul class="mt-1 text-sm text-stone-600">@foreach ($r['waste'] as $w)<li>{{ $w->ingredient?->name }}: {{ grams(round($w->qty), $w->ingredient?->unit ?? 'g') }}</li>@endforeach</ul>
            @endif
        </section>
    </div>
</div>
