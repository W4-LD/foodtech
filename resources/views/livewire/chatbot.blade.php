<div class="mx-auto max-w-3xl">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="eyebrow">{{ __('Nutrition assistant') }}</p>
            <h1 class="mt-1 text-3xl font-bold">{{ __('Find your meal') }}</h1>
            <p class="mt-1 text-sm text-stone-500">{{ __('Ask in Arabic, Darija, French or English. Meals, grams, prices and macros come only from our real menu. Nothing is ordered without your confirmation.') }}</p>
        </div>
        <button wire:click="restart" wire:confirm="{{ __('Start a new conversation?') }}" class="btn-ghost btn-sm">{{ __('Start over') }}</button>
    </div>

    <div class="card mt-6 flex h-[72vh] min-h-[500px] flex-col overflow-hidden">
        <div x-data x-init="$el.scrollTop = $el.scrollHeight" @chat-scrolled.window="$nextTick(() => $el.scrollTop = $el.scrollHeight)" class="flex-1 space-y-4 overflow-y-auto p-4 sm:p-6">
            @foreach ($messages as $msg)
                @if ($msg->role === 'user')
                    <div wire:key="m{{ $msg->id }}" class="flex justify-end"><p dir="auto" class="max-w-[85%] whitespace-pre-line rounded-3xl rounded-ee-md bg-brand-700 px-4 py-2.5 text-sm text-white">{{ $msg->content }}</p></div>
                @else
                    @php($cards = \App\Livewire\Chatbot::cardsOf($msg->payload ?? []))
                    <div wire:key="m{{ $msg->id }}" class="space-y-3">
                        <div class="flex gap-2">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-citrus text-xs font-bold" aria-hidden="true">{{ __('AI') }}</span>
                            <p dir="auto" class="max-w-[85%] whitespace-pre-line rounded-3xl rounded-ss-md bg-stone-100 px-4 py-2.5 text-sm">{{ $msg->content }}</p>
                        </div>

                        @foreach ($cards as $ci => $card)
                            <div wire:key="c{{ $msg->id }}-{{ $ci }}" class="ms-10 space-y-3">
                                @switch($card['type'])
                                    @case('meals')
                                        @foreach ($card['items'] as $i => $rec)
                                            @include('partials.chat-meal', ['rec' => $rec, 'msgId' => $msg->id, 'ci' => $ci, 'i' => $i])
                                        @endforeach
                                        @break

                                    @case('needs')
                                        @php($n = $card['data'])
                                        <div class="rounded-3xl bg-white p-4 ring-1 ring-stone-200">
                                            <p class="font-semibold">{{ __('Your daily needs') }}</p>
                                            <p class="text-xs text-stone-500">{{ __(':w kg · :h cm · :t trainings/week · goal: :g', ['w' => $n['inputs']['weight_kg'], 'h' => $n['inputs']['height_cm'], 't' => $n['inputs']['trainings_per_week'], 'g' => __('goal_'.$n['inputs']['goal'])]) }} · {{ __('BMI') }} {{ $n['bmi'] }}</p>
                                            <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                                @foreach (['calories' => 'kcal', 'protein' => 'Protein', 'carbs' => 'Carbs', 'fat' => 'Fat'] as $k => $l)
                                                    <div class="rounded-2xl bg-stone-50 p-3 text-center">
                                                        <p class="text-xs text-stone-500">{{ __($l) }}</p>
                                                        <p class="text-lg font-bold">{{ $n['daily'][$k] }}<span class="text-xs font-medium text-stone-400">{{ $k === 'calories' ? '' : ' '.__('g') }}</span></p>
                                                        <p class="text-[11px] text-stone-500">{{ __(':v per meal', ['v' => $n['per_meal'][$k]]) }}</p>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <p class="mt-2 text-[11px] text-stone-400">{{ __('BMR :bmr kcal × activity :f = :tdee kcal (Mifflin-St Jeor). General guidance, not medical advice.', ['bmr' => $n['bmr'], 'f' => $n['activity_factor'], 'tdee' => $n['tdee']]) }}</p>
                                            @if ($isCustomer)<button wire:click="saveGoals({{ $msg->id }}, {{ $ci }})" class="btn-ghost btn-sm mt-3">{{ __('Save as my daily goals') }}</button>@endif
                                        </div>
                                        @break

                                    @case('plan')
                                        @php($p = $card['data'])
                                        @php($flat = 0)
                                        <div class="rounded-3xl bg-white p-4 ring-1 ring-stone-200" x-data="{ all: false }">
                                            <div class="flex flex-wrap items-start justify-between gap-2">
                                                <div>
                                                    <p class="font-semibold">{{ $p['period'] === 'month' ? __('Monthly plan') : __('Weekly plan') }} · <bdi>{{ $p['package']['name'] }}</bdi></p>
                                                    <p class="text-xs text-stone-500">{{ __(':n meals · :d different meals · :per per day', ['n' => $p['meals'], 'd' => $p['distinct_meals'], 'per' => $p['meals_per_day']]) }}</p>
                                                </div>
                                                <div class="text-end">
                                                    <p class="text-lg font-bold">{{ money($p['package']['price_cents']) }}</p>
                                                    <p class="text-xs text-stone-500">{{ __(':n meals', ['n' => $p['package']['meals_count']]) }} · {{ money($p['package']['price_per_meal_cents']) }} / {{ __('meal') }}</p>
                                                </div>
                                            </div>
                                            <x-macros :t="$p['average_per_meal']" size="sm" class="mt-2" />
                                            <p class="mt-1 text-[11px] text-stone-500">{{ __('Average per meal') }}@if (! empty($p['targets_per_meal'])) · {{ __('targets') }}: {{ collect($p['targets_per_meal'])->map(fn ($v, $k) => ($k === 'calories' ? $v.' kcal' : __(ucfirst($k)).' '.$v.' '.__('g')))->join(', ') }}@endif</p>
                                            <ol class="mt-3 space-y-2 text-sm">
                                                @foreach ($p['days'] as $di => $day)
                                                    <li @if ($di >= 3) x-show="all" x-cloak @endif class="rounded-2xl bg-stone-50 p-3">
                                                        <div class="flex items-center justify-between text-xs font-semibold text-stone-600">
                                                            <span>{{ __('Day :n', ['n' => $day['day']]) }} · {{ \Carbon\Carbon::parse($day['date'])->translatedFormat('D j M') }}</span>
                                                            <span>{{ round($day['totals']['calories']) }} kcal · P{{ round($day['totals']['protein']) }}</span>
                                                        </div>
                                                        @foreach ($day['meals'] as $m)
                                                            <details class="mt-1.5">
                                                                <summary class="flex cursor-pointer items-center justify-between gap-2">
                                                                    <span><span class="text-stone-500">{{ __($m['slot'] === 'lunch' ? __('Lunch') : __('Dinner')) }}:</span> <bdi class="font-medium">{{ $m['name'] }}</bdi>@if ($m['tuned'])<span class="ms-1 text-[10px] font-semibold text-amber-700">{{ __('adjusted') }}</span>@endif</span>
                                                                    <span class="whitespace-nowrap text-xs text-stone-500">{{ round($m['totals']['calories']) }} kcal · P{{ round($m['totals']['protein']) }} C{{ round($m['totals']['carbs']) }} F{{ round($m['totals']['fat']) }}</span>
                                                                </summary>
                                                                <p class="mt-1 text-xs text-stone-600" dir="auto">{{ collect($m['ingredients'])->map(fn ($l) => $l['name'].' '.grams($l['amount'], $l['unit']))->join(' · ') }}</p>
                                                                <div class="mt-1.5 flex gap-2">
                                                                    <button wire:click="addToOrder({{ $msg->id }}, {{ $ci }}, {{ $flat }})" class="text-xs font-semibold text-brand-700">{{ __('Add to My Order') }}</button>
                                                                    <button wire:click="edit({{ $msg->id }}, {{ $ci }}, {{ $flat }})" class="text-xs font-semibold text-stone-500">{{ __('Edit grams') }}</button>
                                                                </div>
                                                            </details>
                                                            @php($flat++)
                                                        @endforeach
                                                    </li>
                                                @endforeach
                                            </ol>
                                            @if (count($p['days']) > 3)<button type="button" @click="all = !all" class="mt-2 text-xs font-semibold text-brand-700" x-text="all ? @js(__('Show less')) : @js(__('Show all :n days', ['n' => count($p['days'])]))"></button>@endif
                                            <div class="mt-4 flex flex-wrap gap-2">
                                                <a href="{{ route('plans.subscribe', $p['package']['type']) }}" class="btn-primary btn-sm">{{ __('Subscribe to :pack', ['pack' => $p['package']['name']]) }}</a>
                                                @if ($isCustomer && $activeSub && $activeSub->package->type->value !== 'standard')
                                                    <button wire:click="fillPlan({{ $msg->id }}, {{ $ci }})" wire:confirm="{{ __('Fill your empty upcoming plan meals with these meals?') }}" class="btn-ghost btn-sm">{{ __('Fill my plan meals') }}</button>
                                                @endif
                                            </div>
                                        </div>
                                        @break

                                    @case('proposal')
                                        @php($o = $card['data'])
                                        <div class="rounded-3xl bg-white p-4 ring-2 ring-brand-600">
                                            <p class="font-semibold">{{ __('Order proposal') }}</p>
                                            <ul class="mt-2 divide-y divide-stone-100 text-sm">
                                                @foreach ($o['items'] as $it)
                                                    <li class="py-2">
                                                        <div class="flex justify-between gap-3"><span class="font-medium">{{ $it['quantity'] }} × <bdi>{{ $it['name'] }}</bdi></span><span class="font-semibold">{{ money($it['line_cents']) }}</span></div>
                                                        <p class="text-xs text-stone-500" dir="auto">{{ collect($it['ingredients'])->map(fn ($l) => $l['name'].' '.grams($l['amount'], $l['unit']))->join(' · ') }}</p>
                                                        <p class="text-xs text-stone-500">{{ $it['unit']['calories'] }} kcal · P{{ round($it['unit']['protein_g']) }} C{{ round($it['unit']['carbs_g']) }} F{{ round($it['unit']['fat_g']) }} {{ __('per plate') }}</p>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            <dl class="mt-2 space-y-1 border-t border-stone-100 pt-2 text-sm">
                                                <div class="flex justify-between text-stone-600"><dt>{{ __('Delivery') }}</dt><dd>{{ money($o['delivery_fee_cents']) }}</dd></div>
                                                <div class="flex justify-between font-bold"><dt>{{ __('Total') }}</dt><dd>{{ money($o['total_cents']) }}</dd></div>
                                            </dl>
                                            @if (! empty($card['placed_order']))
                                                <a href="{{ route('account.orders.show', $card['placed_order']) }}" class="btn-ghost btn-sm mt-3">✓ {{ __('Order placed — track it') }}</a>
                                            @else
                                                <div class="mt-3 flex flex-wrap gap-2">
                                                    <button wire:click="placeProposal({{ $msg->id }}, {{ $ci }})" wire:confirm="{{ __('Place this order for :total, paid in cash on delivery in Tangier?', ['total' => money($o['total_cents'])]) }}" class="btn-primary btn-sm">{{ $isCustomer ? __('Confirm & place order') : __('Continue to checkout') }}</button>
                                                    <button wire:click="addProposal({{ $msg->id }}, {{ $ci }})" class="btn-ghost btn-sm">{{ __('Add to cart') }}</button>
                                                </div>
                                                <p class="mt-2 text-[11px] text-stone-500">{{ __('Cash on delivery · Tangier only · nothing is sent until you confirm.') }}</p>
                                            @endif
                                        </div>
                                        @break

                                    @case('order_placed')
                                        <a href="{{ route('account.orders.show', $card['data']['order_id']) }}" class="btn-citrus btn-sm">{{ __('Track order :code', ['code' => $card['data']['code']]) }} →</a>
                                        @break
                                @endswitch
                            </div>
                        @endforeach

                        @if ($loop->last && ! empty($msg->payload['quick_replies']))
                            <div class="ms-10 flex flex-wrap gap-1.5">
                                @foreach ($msg->payload['quick_replies'] as $q)
                                    <button wire:click="send(@js($q))" dir="auto" class="chip">{{ $q }}</button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            @endforeach
            <div wire:loading wire:target="send" class="flex gap-2"><span class="grid size-8 place-items-center rounded-full bg-citrus text-xs font-bold">{{ __('AI') }}</span><p class="rounded-3xl bg-stone-100 px-4 py-2.5 text-sm text-stone-500">{{ __('Looking through the menu…') }}</p></div>
        </div>
        <form wire:submit="send" class="flex gap-2 border-t border-stone-100 p-3">
            <input wire:model="message" maxlength="1000" autocomplete="off" dir="auto" placeholder="{{ __('e.g. 100 kg, 182 cm, I train 4x/week — weekly plan') }}" class="input rounded-full" aria-label="{{ __('Message') }}">
            <button class="btn-primary shrink-0" wire:loading.attr="disabled">{{ __('Send') }}</button>
        </form>
    </div>
    <p class="mt-3 text-center text-xs text-stone-400">{{ $aiEnabled ? __('AI mode: the assistant converses and uses our database tools for every meal, gram, price and macro.') : __('Rule-based mode (no AI key): meals, grams, prices and macros come from our database.') }}</p>
    @if (app(\App\Services\Ordering\Cart::class)->count())
        <div class="mt-4 text-center"><a href="{{ route('cart') }}" class="btn-citrus">{{ __('Review my order (:n)', ['n' => app(\App\Services\Ordering\Cart::class)->count()]) }}</a></div>
    @endif
</div>
