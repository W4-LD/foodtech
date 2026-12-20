<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-3">
        <input type="date" wire:model.live="from" class="input w-44"><span class="text-stone-400">→</span><input type="date" wire:model.live="to" class="input w-44">
        <button wire:click="preset(7)" class="chip">{{ __('7 days') }}</button><button wire:click="preset(30)" class="chip">{{ __('30 days') }}</button><button wire:click="preset(90)" class="chip">{{ __('90 days') }}</button>
        <a href="{{ route('admin.reports.export', ['from' => $from, 'to' => $to]) }}" class="btn-ghost ms-auto">{{ __('Export orders (CSV)') }}</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Order revenue" :value="money($r['revenue'])" :hint="__('Avg. order :amount', ['amount' => money($r['avg_order'])])" />
        <x-stat label="Subscription sales" :value="money($r['subscription_sales'])" :hint="$r['subscriptions_sold']->map(fn ($n, $k) => $n.' '.__(ucfirst($k)))->join(' · ') ?: __('None in this period')" />
        <x-stat label="Orders" :value="$r['orders']" :hint="__(':n% from guests', ['n' => $r['guest_share']])" />
        <x-stat label="Cancelled" :value="$r['cancelled']" :hint="__(':n% of orders', ['n' => $r['cancel_rate']])" />
    </div>

    <section class="card p-5">
        <h2 class="font-semibold">{{ __('Revenue per day') }}</h2>
        <p class="text-xs text-stone-500">{{ __('Orders and subscription meals, excluding cancelled (MAD)') }}</p>
        @php($max = max(1, $r['days']->max('revenue')))
        <div class="mt-5 flex h-48 items-end gap-0.5" role="img" aria-label="{{ __('Revenue per day') }}">
            @foreach ($r['days'] as $d)
                <div class="group relative flex h-full flex-1 items-end">
                    <div class="w-full rounded-t bg-brand-600 transition group-hover:bg-brand-800" style="height: {{ max($d['revenue'] > 0 ? 2 : 0, $d['revenue'] / $max * 100) }}%"></div>
                    <div class="pointer-events-none absolute bottom-full start-1/2 z-10 mb-1 hidden -translate-x-1/2 rtl:translate-x-1/2 whitespace-nowrap rounded-lg bg-ink px-2 py-1 text-xs text-white group-hover:block">{{ \Carbon\Carbon::parse($d['date'])->translatedFormat('D j M') }} · {{ money($d['revenue']) }} · {{ trans_choice(':n order|:n orders', $d['orders'], ['n' => $d['orders']]) }}</div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex justify-between text-xs text-stone-500"><span>{{ \Carbon\Carbon::parse($r['days']->first()['date'])->translatedFormat('j M') }}</span><span>{{ \Carbon\Carbon::parse($r['days']->last()['date'])->translatedFormat('j M') }}</span></div>
        <details class="mt-3 text-sm"><summary class="cursor-pointer font-medium text-brand-700">{{ __('Show as table') }}</summary>
            <table class="table-base mt-2"><thead><tr><th>{{ __('Date') }}</th><th class="text-end">{{ __('Orders') }}</th><th class="text-end">{{ __('Revenue') }}</th></tr></thead><tbody>@foreach ($r['days'] as $d)<tr><td>{{ $d['date'] }}</td><td class="text-end">{{ $d['orders'] }}</td><td class="text-end">{{ money($d['revenue']) }}</td></tr>@endforeach</tbody></table>
        </details>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="card p-5">
            <h2 class="font-semibold">{{ __('Top plates') }}</h2>
            @php($topMax = max(1, $r['top_meals']->max('qty')))
            <ul class="mt-4 space-y-2.5 text-sm">
                @forelse ($r['top_meals'] as $m)
                    <li class="flex items-center gap-3"><span class="w-48 shrink-0 truncate">{{ __($m->name) }}</span><span class="h-5 flex-1 rounded bg-stone-100"><span class="block h-full rounded bg-brand-600" style="width: {{ $m->qty / $topMax * 100 }}%"></span></span><span class="w-10 text-end font-semibold">{{ $m->qty }}</span></li>
                @empty
                    <li class="text-stone-500">{{ __('No orders in this period.') }}</li>
                @endforelse
            </ul>
        </section>
        <section class="card p-5">
            <h2 class="font-semibold">{{ __('Ingredients used') }}</h2>
            <table class="table-base mt-2"><tbody>
                @forelse ($r['ingredients'] as $i)
                    <tr><td>{{ $i->name }}</td><td class="text-end font-semibold">{{ $i->unit === 'piece' ? (int) $i->used.' '.__('pcs') : number_format($i->used / 1000, 2).' '.__('kg') }}</td></tr>
                @empty
                    <tr><td class="text-stone-500">{{ __('No data.') }}</td></tr>
                @endforelse
            </tbody></table>
            @if ($r['waste']->isNotEmpty())
                <h3 class="mt-4 text-sm font-semibold">{{ __('Recorded waste') }}</h3>
                <ul class="mt-1 text-sm text-stone-600">@foreach ($r['waste'] as $w)<li>{{ $w->ingredient?->localized('name') }}: {{ grams(round($w->qty), $w->ingredient?->unit ?? 'g') }}</li>@endforeach</ul>
            @endif
        </section>
    </div>
</div>
