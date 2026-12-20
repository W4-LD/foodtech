<div>
    <div class="max-w-2xl">
        <p class="eyebrow">{{ __('Meal plans') }}</p>
        <h1 class="mt-1 text-3xl font-bold sm:text-4xl">{{ __('30 healthy meals, delivered on your schedule') }}</h1>
        <p class="mt-2 text-stone-600">{{ __('Choose how much control you want. Every plan includes free delivery and full nutrition for every meal. An account is required to subscribe.') }}</p>
    </div>
    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        @foreach ($packages as $p)
            @php($featured = $p->type->value === 'customize')
            <article id="{{ $p->type->value }}" @class(['card relative flex flex-col p-7', 'ring-2 ring-brand-600' => $featured])>
                @if ($featured)<span class="badge absolute -top-3 start-7 bg-brand-700 text-white">{{ __('Most flexible') }}</span>@endif
                <p class="text-sm font-semibold text-brand-700">{{ $p->type->label() }}</p>
                <h2 class="mt-1 text-2xl font-bold">{{ $p->localized('name') }}</h2>
                <p class="mt-1 text-sm text-stone-600">{{ $p->tagline }}</p>
                <div class="mt-5 flex items-baseline gap-2"><span class="text-4xl font-bold">{{ money($p->price_cents) }}</span></div>
                <dl class="mt-3 grid grid-cols-3 gap-2 text-center text-sm">
                    <div class="rounded-2xl bg-stone-50 p-2"><dt class="text-xs text-stone-500">{{ __('Meals') }}</dt><dd class="font-bold">{{ $p->meals_count }}</dd></div>
                    <div class="rounded-2xl bg-stone-50 p-2"><dt class="text-xs text-stone-500">{{ __('Per meal') }}</dt><dd class="font-bold">{{ money($p->pricePerMealCents()) }}</dd></div>
                    <div class="rounded-2xl bg-stone-50 p-2"><dt class="text-xs text-stone-500">{{ __('Valid') }}</dt><dd class="font-bold">{{ __(':n days', ['n' => $p->duration_days]) }}</dd></div>
                </dl>
                <p class="mt-5 text-sm text-stone-700">{{ $p->localized('description') }}</p>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ($p->localized('features') ?? [] as $f)<li class="flex gap-2"><span class="text-brand-600">✓</span>{{ $f }}</li>@endforeach
                </ul>
                <div class="mt-5 space-y-3 border-t border-stone-100 pt-4 text-sm">
                    <p><span class="font-semibold">{{ __('Customization:') }}</span> <span class="text-stone-600">{{ $p->localized('customization') }}</span></p>
                    <p><span class="font-semibold">{{ __('Delivery:') }}</span> <span class="text-stone-600">{{ $p->delivery_conditions }}</span></p>
                </div>
                <div class="mt-auto pt-6">
                    @if (auth()->user()?->hasRole('customer') || ! auth()->check())
                        <a href="{{ route('plans.subscribe', $p) }}" @class(['w-full', 'btn-primary' => $featured, 'btn-ghost' => ! $featured])>{{ auth()->check() ? __('Choose this plan') : __('Log in to subscribe') }}</a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</div>
