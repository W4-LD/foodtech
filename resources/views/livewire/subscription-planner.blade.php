<div>
    @php($done = $sub->deliveredMeals())
    @php($chosen = $sub->meals->filter->isChosen()->count())
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ $isAdmin ? route('admin.subscriptions') : route('account.subscriptions') }}" class="text-sm font-medium text-stone-500 hover:text-ink">{{ __('← Subscriptions') }}</a>
            <h1 class="mt-1 text-3xl font-bold">{{ $sub->package->name }}</h1>
            <p class="mt-1 text-stone-600">
                @if ($isAdmin){{ $sub->user->name }} · @endif
                {{ $sub->starts_on->translatedFormat('j M') }} – {{ $sub->ends_on->translatedFormat('j M Y') }} ·
                <span @class(['font-semibold', 'text-brand-700' => $sub->status === 'active', 'text-stone-500' => $sub->status !== 'active'])>{{ __(ucfirst($sub->status)) }}</span>
            </p>
        </div>
        @if ($sub->isActive())<button wire:click="$set('confirmCancel', true)" class="btn-ghost btn-sm text-rose-600">{{ __('Cancel plan') }}</button>@endif
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <x-stat label="Delivered" :value="$done.' / '.$sub->meals_total" />
        <x-stat label="Meals chosen" :value="$chosen.' / '.$sub->meals_total" :hint="$type === \App\Enums\PackageType::Standard ? __('We pre-select a daily option; change it any time before the day.') : __('Empty meals get the day\'s chef choice automatically.')" />
        <x-stat label="Remaining" :value="$sub->remainingMeals()" />
    </div>

    <p class="mt-6 rounded-2xl bg-white px-4 py-3 text-sm text-stone-600 ring-1 ring-stone-200"><span class="font-semibold text-ink">{{ __(':type rules:', ['type' => __($type->label())]) }}</span> {{ $sub->package->localized('customization') }} {{ __('Meals can be changed until midnight before their delivery day.') }}</p>

    <div class="mt-6 space-y-8">
        @foreach ($weeks as $week => $meals)
            <section>
                <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">{{ __('Week of :date', ['date' => \Carbon\Carbon::parse($week)->translatedFormat('j M')]) }}</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($meals as $m)
                        @php($editable = $m->isEditable() && $sub->isActive())
                        <button wire:key="slot-{{ $m->id }}" @if ($editable) wire:click="openSlot({{ $m->id }})" @endif @class(['card p-4 text-start transition', 'hover:shadow-lg hover:ring-brand-300' => $editable, 'cursor-default opacity-80' => ! $editable])>
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-semibold">{{ $m->delivery_date->locale(app()->getLocale())->isoFormat('ddd D MMM') }} · {{ ucfirst($m->time_slot) }}</span>
                                <span @class(['badge', 'bg-stone-100 text-stone-600' => $m->status === 'scheduled', 'bg-sky-100 text-sky-800' => $m->status === 'ordered', 'bg-emerald-100 text-emerald-800' => $m->status === 'delivered', 'bg-rose-50 text-rose-700' => $m->status === 'skipped'])>{{ ucfirst($m->status) }}</span>
                            </div>
                            @if ($m->isChosen())
                                <p class="mt-2 font-semibold leading-snug">{{ $m->displayName() }}</p>
                                <p class="mt-1 text-xs text-stone-500">{{ round($m->calories) }} kcal · P{{ round($m->protein) }} C{{ round($m->carbs) }} F{{ round($m->fat) }}</p>
                            @else
                                <p class="mt-2 font-semibold text-stone-400">{{ __('Not chosen yet') }}</p>
                                <p class="mt-1 text-xs text-stone-400">{{ $editable ? __('Tap to choose') : __('Chef\'s choice will be served') }}</p>
                            @endif
                            @if ($m->status === 'ordered' && $m->order_id && ! $isAdmin)<a href="{{ route('account.orders.show', $m->order_id) }}" class="mt-2 inline-block text-xs font-semibold text-brand-700" @click.stop>{{ __('Track delivery →') }}</a>@endif
                        </button>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    {{-- Slot editor --}}
    <x-modal show="showEditor" :title="$this->slot ? $this->slot->delivery_date->locale(app()->getLocale())->isoFormat('dddd D MMMM').' · '.__(ucfirst($this->slot->time_slot)) : ''" width="max-w-5xl">
        @if ($this->slot)
            @if ($type === \App\Enums\PackageType::Standard)
                <p class="text-sm text-stone-600">{{ __('Choose one of today\'s three chef options.') }}</p>
                <div class="mt-4 grid gap-4 md:grid-cols-3">
                    @foreach ($this->options as $opt)
                        @php($t = $opt->totals())
                        <button wire:key="opt-{{ $opt->id }}" wire:click="pickMeal({{ $opt->id }})" @class(['rounded-3xl p-5 text-start ring-2 transition hover:shadow-lg', 'ring-brand-600 bg-brand-50' => $this->slot->meal_id === $opt->id, 'ring-stone-200' => $this->slot->meal_id !== $opt->id])>
                            <x-food-thumb :src="$opt->imageUrl()" :name="$opt->localized('name')" size="h-28 w-full" />
                            <p class="mt-3 font-semibold">{{ $opt->localized('name') }}</p>
                            <p class="mt-1 line-clamp-2 text-xs text-stone-500">{{ $opt->localized('description') }}</p>
                            <x-macros :t="$t" size="sm" class="mt-2" />
                            <p class="mt-3 text-xs font-semibold text-brand-700">{{ $this->slot->meal_id === $opt->id ? __('✓ Selected') : __('Choose this meal') }}</p>
                        </button>
                    @endforeach
                </div>
            @else
                <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
                    <div class="max-h-[65vh] space-y-4 overflow-y-auto pe-1">
                        <div>
                            <p class="label">{{ $type === \App\Enums\PackageType::Customize ? __('Start from a menu meal') : __('Start from a meal (optional) or add ingredients below') }}</p>
                            <div class="flex gap-2 overflow-x-auto pb-2">
                                @foreach ($this->options as $opt)
                                    <button wire:key="base-{{ $opt->id }}" wire:click="pickMeal({{ $opt->id }})" @class(['chip shrink-0', 'chip-on' => $baseMealId === $opt->id])>{{ $opt->localized('name') }}</button>
                                @endforeach
                                @foreach ($saved as $s)
                                    <button wire:key="sv-{{ $s->id }}" wire:click="useSaved({{ $s->id }})" class="chip shrink-0">♡ {{ $s->name }}</button>
                                @endforeach
                            </div>
                        </div>
                        @if ($type === \App\Enums\PackageType::Athlete || $baseMealId)
                            <input wire:model.blur="mealName" placeholder="{{ __('Meal name') }}" class="input font-semibold">
                            @include('partials.plate-editor')
                        @else
                            <p class="rounded-2xl bg-stone-50 p-6 text-center text-sm text-stone-500">{{ __('Pick a meal above, then adjust its ingredients and grams.') }}</p>
                        @endif
                    </div>
                    <div class="space-y-3">
                        @include('partials.plate-totals', ['t' => $this->plate['totals'], 'error' => $this->plate['error'], 'hidePrice' => true])
                        <p class="px-1 text-xs text-stone-500">{{ __('Included in your plan — no extra charge.') }}</p>
                        <button wire:click="save" class="btn-primary w-full" @disabled($this->plate['error'])>{{ __('Save this meal') }}</button>
                        @if ($this->slot->isChosen())<button wire:click="copyToEmpty" class="btn-ghost w-full">{{ __('Copy to all empty meals') }}</button>@endif
                    </div>
                </div>
            @endif
        @endif
    </x-modal>

    <x-modal show="confirmCancel" title="{{ __('Cancel this plan?') }}" width="max-w-md">
        <p class="text-sm text-stone-600">{{ __('All upcoming meals that are not yet sent to the kitchen will be skipped. Refunds for unused meals are handled by our team.') }}</p>
        <div class="mt-6 flex justify-end gap-2"><button @click="open = false" class="btn-ghost">{{ __('Keep my plan') }}</button><button wire:click="cancelSubscription" class="btn-danger">{{ __('Cancel plan') }}</button></div>
    </x-modal>
</div>
