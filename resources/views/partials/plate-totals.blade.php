{{-- $t: PlateTotals, $error: ?string, $goals: ?Customer, $qty: int --}}
@php($qty = $qty ?? 1)
@php($split = $t->macroSplit())
<div class="card p-5">
    <div class="flex items-baseline justify-between">
        <p class="text-sm font-medium text-stone-500">{{ __('Per plate') }}</p>
        <p class="text-sm text-stone-500">{{ grams(round($t->weightG)) }}</p>
    </div>
    <p class="mt-1 text-4xl font-bold tracking-tight">{{ number_format($t->calories) }} <span class="text-lg font-semibold text-stone-400">{{ __('kcal') }}</span></p>
    <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-stone-100" role="img" aria-label="{{ __('Macro split') }}">
        <div class="bg-brand-500" style="width: {{ $split['protein'] }}%"></div>
        <div class="mx-0.5 bg-amber-400" style="width: {{ $split['carbs'] }}%"></div>
        <div class="bg-sky-400" style="width: {{ $split['fat'] }}%"></div>
    </div>
    <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
        @foreach ([['Protein', $t->protein, 'bg-brand-500', 'protein_goal'], ['Carbs', $t->carbs, 'bg-amber-400', 'carbs_goal'], ['Fat', $t->fat, 'bg-sky-400', 'fat_goal']] as [$l, $v, $c, $g])
            <div class="rounded-2xl bg-stone-50 p-3">
                <dt class="flex items-center justify-center gap-1.5 text-xs text-stone-500"><span class="size-2 rounded-full {{ $c }}"></span>{{ __($l) }}</dt>
                <dd class="mt-1 text-lg font-bold">{{ round($v, 1) }}<span class="text-xs font-medium text-stone-400">g</span></dd>
                @if (! empty($goals?->{$g}))<dd class="text-[11px] text-stone-400">{{ __(':n% of a meal target', ['n' => round($v / max(1, $goals->{$g} / 3) * 100)]) }}</dd>@endif
            </div>
        @endforeach
    </dl>
    @unless ($hidePrice ?? false)
    <div class="mt-5 space-y-1.5 border-t border-stone-100 pt-4 text-sm">
        <div class="flex justify-between text-stone-500"><span>{{ __('Ingredients') }}</span><span>{{ money($t->priceCents - ($adjustment ?? 0)) }}</span></div>
        @if (($adjustment ?? 0) > 0)<div class="flex justify-between text-stone-500"><span>{{ __('Preparation') }}</span><span>{{ money($adjustment) }}</span></div>@endif
        <div class="flex justify-between font-semibold"><span>{{ __('Plate price') }}</span><span>{{ money($t->priceCents) }}</span></div>
        @if ($qty > 1)<div class="flex justify-between text-base font-bold"><span>× {{ trans_choice(':n plate|:n plates', $qty, ['n' => $qty]) }}</span><span>{{ money($t->priceCents * $qty) }}</span></div>@endif
    </div>
    @endunless
    @if (! empty($error))<p class="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700">{{ $error }}</p>@endif
</div>
