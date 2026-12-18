<div class="mx-auto max-w-3xl">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="eyebrow">Nutrition assistant</p>
            <h1 class="mt-1 text-3xl font-bold">Find your meal</h1>
            <p class="mt-1 text-sm text-stone-500">Suggestions come only from our real menu and ingredient data. Nothing is ordered without your confirmation.</p>
        </div>
        <button wire:click="restart" wire:confirm="Start a new conversation?" class="btn-ghost btn-sm">Start over</button>
    </div>

    <div class="card mt-6 flex h-[70vh] min-h-[480px] flex-col overflow-hidden">
        <div x-data x-init="$el.scrollTop = $el.scrollHeight" @chat-scrolled.window="$nextTick(() => $el.scrollTop = $el.scrollHeight)" class="flex-1 space-y-4 overflow-y-auto p-4 sm:p-6">
            @foreach ($messages as $msg)
                @if ($msg->role === 'user')
                    <div wire:key="m{{ $msg->id }}" class="flex justify-end"><p class="max-w-[85%] rounded-3xl rounded-br-md bg-brand-700 px-4 py-2.5 text-sm text-white">{{ $msg->content }}</p></div>
                @else
                    <div wire:key="m{{ $msg->id }}" class="space-y-3">
                        <div class="flex gap-2">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-citrus text-xs font-bold">AI</span>
                            <p class="max-w-[85%] rounded-3xl rounded-tl-md bg-stone-100 px-4 py-2.5 text-sm">{{ $msg->content }}</p>
                        </div>
                        @foreach ($msg->payload['recommendations'] ?? [] as $i => $rec)
                            <div wire:key="r{{ $msg->id }}-{{ $i }}" class="ml-10 rounded-3xl bg-white p-4 ring-1 ring-stone-200">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="font-semibold">{{ $rec['name'] }}</p>
                                        @if ($rec['tuned'])<span class="badge mt-1 bg-amber-100 text-amber-800">Portions adjusted for you</span>@endif
                                    </div>
                                    <p class="text-lg font-bold">{{ money($rec['totals']['price_cents']) }}</p>
                                </div>
                                <x-macros :t="$rec['totals']" size="sm" class="mt-2" />
                                <ul class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                                    @foreach ($rec['ingredients'] as $l)
                                        <li class="flex justify-between border-b border-dashed border-stone-200 py-0.5"><span class="text-stone-600">{{ $l['name'] }}</span><span class="font-semibold">{{ grams($l['amount'], $l['unit']) }}</span></li>
                                    @endforeach
                                </ul>
                                @if (! empty($rec['checks']))
                                    <ul class="mt-3 flex flex-wrap gap-1.5 text-xs">
                                        @foreach ($rec['checks'] as $c)
                                            <li @class(['badge', 'bg-brand-50 text-brand-800' => $c['ok'], 'bg-rose-50 text-rose-700' => ! $c['ok']])>{{ $c['ok'] ? '✓' : '✕' }} {{ $c['text'] }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <button wire:click="addToOrder({{ $msg->id }}, {{ $i }})" class="btn-primary btn-sm">Add to My Order</button>
                                    <button wire:click="edit({{ $msg->id }}, {{ $i }})" class="btn-ghost btn-sm">Edit grams</button>
                                    @if (auth()->user()?->hasRole('customer'))<button wire:click="save({{ $msg->id }}, {{ $i }})" class="btn-ghost btn-sm">♡ Save</button>@endif
                                </div>
                            </div>
                        @endforeach
                        @if ($loop->last && ! empty($msg->payload['quick_replies']))
                            <div class="ml-10 flex flex-wrap gap-1.5">
                                @foreach ($msg->payload['quick_replies'] as $q)
                                    <button wire:click="send(@js($q))" class="chip">{{ $q }}</button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            @endforeach
            <div wire:loading wire:target="send" class="flex gap-2"><span class="grid size-8 place-items-center rounded-full bg-citrus text-xs font-bold">AI</span><p class="rounded-3xl bg-stone-100 px-4 py-2.5 text-sm text-stone-500">Looking through the menu…</p></div>
        </div>
        <form wire:submit="send" class="flex gap-2 border-t border-stone-100 p-3">
            <input wire:model="message" maxlength="1000" autocomplete="off" placeholder="e.g. 600 kcal, high protein, no onion" class="input rounded-full" aria-label="Message">
            <button class="btn-primary shrink-0" wire:loading.attr="disabled">Send</button>
        </form>
    </div>
    <p class="mt-3 text-center text-xs text-stone-400">{{ $aiEnabled ? 'Requests are understood by an AI model; meals, grams, prices and nutrition always come from our database.' : 'Running in rule-based mode: meals, grams, prices and nutrition come from our database.' }}</p>
    @if (app(\App\Services\Ordering\Cart::class)->count())
        <div class="mt-4 text-center"><a href="{{ route('cart') }}" class="btn-citrus">Review my order ({{ app(\App\Services\Ordering\Cart::class)->count() }})</a></div>
    @endif
</div>
