{{-- One meal suggestion card in the chat: $rec, $msgId, $ci, $i --}}
<div class="rounded-3xl bg-white p-4 ring-1 ring-stone-200">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <p class="font-semibold" dir="auto">{{ $rec['name'] }}</p>
            @if ($rec['tuned'])<span class="badge mt-1 bg-amber-100 text-amber-800">{{ __('Portions adjusted for you') }}</span>@endif
        </div>
        <p class="text-lg font-bold">{{ money($rec['totals']['price_cents']) }}</p>
    </div>
    <x-macros :t="$rec['totals']" size="sm" class="mt-2" />
    <ul class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
        @foreach ($rec['ingredients'] as $l)
            <li class="flex justify-between border-b border-dashed border-stone-200 py-0.5"><span class="text-stone-600" dir="auto">{{ $l['name'] }}</span><span class="font-semibold">{{ grams($l['amount'], $l['unit']) }}</span></li>
        @endforeach
    </ul>
    @if (! empty($rec['checks']))
        <ul class="mt-3 flex flex-wrap gap-1.5 text-xs">
            @foreach ($rec['checks'] as $c)
                <li @class(['badge', 'bg-brand-50 text-brand-800' => $c['ok'], 'bg-rose-50 text-rose-700' => ! $c['ok']])>{{ $c['ok'] ? '✓' : '✕' }} <bdi>{{ $c['text'] }}</bdi></li>
            @endforeach
        </ul>
    @endif
    <div class="mt-4 flex flex-wrap gap-2">
        <button wire:click="addToOrder({{ $msgId }}, {{ $ci }}, {{ $i }})" class="btn-primary btn-sm">{{ __('Add to My Order') }}</button>
        <button wire:click="edit({{ $msgId }}, {{ $ci }}, {{ $i }})" class="btn-ghost btn-sm">{{ __('Edit grams') }}</button>
        @auth @if (auth()->user()->hasRole('customer'))<button wire:click="save({{ $msgId }}, {{ $ci }}, {{ $i }})" class="btn-ghost btn-sm">♡ {{ __('Save') }}</button>@endif @endauth
    </div>
</div>
