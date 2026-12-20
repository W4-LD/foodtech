<div wire:poll.30s class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Orders today" :value="$ordersToday" />
        <x-stat label="Revenue today" :value="money($revenueToday)" :hint="__('Excluding cancelled orders')" />
        <x-stat label="Active subscriptions" :value="$activeSubs" :hint="__(':amount sold this month', ['amount' => money($subRevenueMonth)])" />
        <x-stat label="Avg. order → delivery" :value="$avgDelivery !== null ? __(':n min', ['n' => $avgDelivery]) : '—'" :hint="__('Orders delivered today')" />
    </div>

    @if ($readyUnassigned)
        <a href="{{ route('admin.orders', ['status' => 'ready']) }}" class="flex items-center justify-between rounded-2xl bg-amber-50 p-4 text-sm font-semibold text-amber-900 ring-1 ring-amber-200">
            <span>{{ trans_choice(':n order ready and waiting for a driver|:n orders ready and waiting for a driver', $readyUnassigned, ['n' => $readyUnassigned]) }}</span><span>{{ __('Assign now →') }}</span>
        </a>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="card p-5 xl:col-span-2">
            <h2 class="font-semibold">{{ __('Live pipeline') }}</h2>
            @php($max = max(1, $byStatus->max() ?? 1))
            <div class="mt-4 space-y-2.5">
                @foreach (array_filter(\App\Enums\OrderStatus::cases(), fn ($s) => $s->isActive()) as $s)
                    @php($n = $byStatus[$s->value] ?? 0)
                    <a href="{{ route('admin.orders', ['status' => $s->value]) }}" class="flex items-center gap-3 text-sm">
                        <span class="w-36 shrink-0 text-stone-600">{{ $s->label() }}</span>
                        <span class="h-6 flex-1 overflow-hidden rounded-md bg-stone-100"><span class="block h-full rounded-md bg-brand-600" style="width: {{ $n / $max * 100 }}%"></span></span>
                        <span class="w-8 text-end font-semibold">{{ $n }}</span>
                    </a>
                @endforeach
            </div>
            <div class="mt-5 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-2xl bg-stone-50 p-3"><p class="text-stone-500">{{ __('Drivers on duty') }}</p><p class="text-xl font-bold">{{ $driversOnline }}</p></div>
                <div class="rounded-2xl bg-stone-50 p-3"><p class="text-stone-500">{{ __('Sharing GPS now') }}</p><p class="text-xl font-bold">{{ $driversSharing }}</p></div>
            </div>
        </section>
        <section class="card p-5">
            <div class="flex items-center justify-between"><h2 class="font-semibold">{{ __('Low stock') }}</h2><a href="{{ route('admin.ingredients') }}" class="text-sm font-semibold text-brand-700">{{ __('Manage') }}</a></div>
            <ul class="mt-3 divide-y divide-stone-100 text-sm">
                @forelse ($lowStock as $s)
                    <li class="flex justify-between py-2"><span>{{ $s->ingredient->name }}</span><span class="font-semibold text-rose-600">{{ grams(round($s->quantity), $s->ingredient->unit) }}</span></li>
                @empty
                    <li class="py-4 text-stone-500">{{ __('All ingredients are above their alert level.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="card overflow-x-auto xl:col-span-2">
            <div class="flex items-center justify-between p-5 pb-2"><h2 class="font-semibold">{{ __('Latest orders') }}</h2><a href="{{ route('admin.orders') }}" class="text-sm font-semibold text-brand-700">{{ __('All orders') }}</a></div>
            <table class="table-base"><tbody>
                @foreach ($recent as $o)
                    <tr><td class="font-semibold"><a href="{{ route('admin.orders.show', $o) }}" class="hover:text-brand-700">{{ $o->code }}</a></td><td>{{ $o->customer_name }}</td><td class="text-stone-500">{{ $o->created_at->translatedFormat('H:i') }}</td><td><x-status-badge :status="$o->status" /></td><td class="text-end font-semibold">{{ money($o->total_cents) }}</td></tr>
                @endforeach
            </tbody></table>
        </section>
        <section class="card p-5"><h2 class="font-semibold">{{ __('Alerts') }}</h2>@include('partials.notifications', ['items' => $notifications])</section>
    </div>
</div>
