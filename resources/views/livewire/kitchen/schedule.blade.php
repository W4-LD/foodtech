<div>
    <div class="flex flex-wrap items-center gap-3">
        <button wire:click="shift(-1)" class="btn-ghost btn-sm">←</button>
        <input type="date" wire:model.live="date" class="input w-44">
        <button wire:click="shift(1)" class="btn-ghost btn-sm">→</button>
        <p class="font-semibold">{{ \Carbon\Carbon::parse($date)->isoFormat('dddd D MMMM') }}</p>
        @if ($pending)
            <button wire:click="generate" wire:confirm="{{ __('Send :n scheduled meal(s) to the kitchen board now?', ['n' => $pending]) }}" class="btn-primary btn-sm ms-auto">{{ __('Send to kitchen board (:n)', ['n' => $pending]) }}</button>
        @endif
    </div>
    <p class="mt-2 text-sm text-stone-500">{{ __('Scheduled plan meals are sent to the board automatically every morning at 05:00. Empty slots receive the day\'s first chef option.') }}</p>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_380px]">
        <div class="space-y-6">
            @forelse ($slots as $slot => $list)
                <section class="card overflow-hidden">
                    <header class="flex items-center justify-between bg-stone-50 px-5 py-3"><h2 class="font-semibold">{{ __(config("foodtech.time_slots.$slot.label", ucfirst($slot))) }} · {{ config("foodtech.time_slots.$slot.window") }}</h2><span class="badge bg-white">{{ __(':n meals', ['n' => $list->count()]) }}</span></header>
                    <table class="table-base">
                        <thead><tr><th>{{ __('Customer') }}</th><th>{{ __('Meal') }}</th><th>{{ __('Ingredients') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                            @foreach ($list as $m)
                                <tr wire:key="sm{{ $m->id }}">
                                    <td><p class="font-medium">{{ $m->subscription->user->name }}</p><p class="text-xs text-stone-500">{{ $m->subscription->package->name }}</p></td>
                                    <td class="font-medium">{{ $m->displayName() ?? '— '.__('chef\'s choice').' —' }}@if ($m->isChosen())<p class="text-xs font-normal text-stone-500">{{ round($m->calories) }} kcal</p>@endif</td>
                                    <td class="text-xs text-stone-600">{{ $m->ingredientLines->map(fn ($l) => $l->ingredient?->name.' '.grams($l->amount, $l->ingredient?->unit ?? 'g'))->join(' · ') }}</td>
                                    <td><span class="badge {{ $m->status === 'scheduled' ? 'bg-stone-100 text-stone-700' : ($m->status === 'delivered' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800') }}">{{ ucfirst($m->status) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @empty
                <div class="card p-10 text-center text-stone-500">{{ __('No plan meals scheduled for this day.') }}</div>
            @endforelse
        </div>
        <aside class="card self-start p-5">
            <h2 class="font-semibold">{{ __('Prep list') }}</h2>
            <p class="text-xs text-stone-500">{{ __('Total for chosen meals') }}{{ $unchosen ? ' · '.__(':n not chosen yet', ['n' => $unchosen]) : '' }}</p>
            <table class="table-base mt-3">
                <thead><tr><th>{{ __('Ingredient') }}</th><th class="text-end">{{ __('Needed') }}</th><th class="text-end">{{ __('In stock') }}</th></tr></thead>
                <tbody>
                    @forelse ($prepList as $r)
                        <tr @class(['bg-rose-50' => $r['qty'] > $r['stock']])>
                            <td>{{ $r['ingredient']->name }}</td>
                            <td class="text-end font-semibold">{{ grams(round($r['qty'], 1), $r['ingredient']->unit) }}</td>
                            <td @class(['text-end', 'font-semibold text-rose-600' => $r['qty'] > $r['stock']])>{{ grams(round($r['stock']), $r['ingredient']->unit) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-stone-500">{{ __('Nothing to prepare.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </aside>
    </div>
</div>
