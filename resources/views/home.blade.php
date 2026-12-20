<x-layouts.app>
    <section class="grid items-center gap-10 lg:grid-cols-[1.1fr_1fr]">
        <div>
            <p class="eyebrow">{{ __('Healthy meals · weighed to the gram') }}</p>
            <h1 class="mt-3 text-4xl font-bold leading-[1.05] sm:text-6xl">{{ __('Eat exactly what') }}<br>{{ __('your body needs.') }}</h1>
            <p class="mt-5 max-w-xl text-lg text-stone-600">{{ __('Choose a chef\'s meal or build your own plate ingredient by ingredient. See the price, calories and macros change as you go — then follow your delivery live on the map.') }}</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('order.build') }}" class="btn-primary px-6 py-3 text-base">{{ __('Build my plate') }}</a>
                <a href="{{ route('menu') }}" class="btn-ghost px-6 py-3 text-base">{{ __('Browse the menu') }}</a>
            </div>
            <p class="mt-4 text-sm text-stone-500">{{ __('No account needed to order. Pay cash on delivery.') }}</p>
        </div>
        <div class="card relative overflow-hidden bg-brand-900 p-8 text-white ring-0">
            <div class="absolute -end-16 -top-16 size-64 rounded-full bg-citrus/20 blur-2xl"></div>
            <p class="text-sm font-medium text-brand-200">{{ __('Ask the nutrition assistant') }}</p>
            <p class="mt-3 text-2xl font-semibold leading-snug">{{ __('“I want 700 kcal with at least 50 g of protein, low carb.”') }}</p>
            <p class="mt-4 text-sm text-brand-100">{{ __('It answers with real meals from our menu — exact grams, macros and price — and you choose what goes in your order.') }}</p>
            <a href="{{ route('assistant') }}" class="btn-citrus mt-6">{{ __('Try the assistant →') }}</a>
        </div>
    </section>

    @if ($featured->isNotEmpty())
        <section class="mt-20">
            <div class="flex items-end justify-between gap-4">
                <div><p class="eyebrow">{{ __('Chef\'s favourites') }}</p><h2 class="mt-1 text-2xl font-bold sm:text-3xl">{{ __('Popular this week') }}</h2></div>
                <a href="{{ route('menu') }}" class="text-sm font-semibold text-brand-700">{{ __('Full menu →') }}</a>
            </div>
            <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($featured as $meal)
                    @php($t = $meal->totals())
                    <a href="{{ route('order.build', ['meal' => $meal->id]) }}" class="card group flex flex-col p-5 transition hover:-translate-y-0.5 hover:shadow-lg">
                        <x-food-thumb :src="$meal->imageUrl()" :name="$meal->localized('name')" size="h-36 w-full" />
                        <h3 class="mt-4 font-semibold leading-snug">{{ $meal->localized('name') }}</h3>
                        <p class="mt-1 line-clamp-2 text-sm text-stone-500">{{ $meal->localized('description') }}</p>
                        <x-macros :t="$t" size="sm" class="mt-3" />
                        <p class="mt-auto pt-4 text-lg font-bold">{{ money($t->priceCents) }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-20 grid gap-5 md:grid-cols-3">
        @foreach ([['1', 'Pick or build', 'Start from a menu meal or a blank plate. Adjust every ingredient in grams.'], ['2', 'See it live', 'Price, calories, protein, carbs and fat update instantly as you change portions.'], ['3', 'Track the driver', "The kitchen confirms your order and you follow your driver's real position on the map."]] as [$n, $h, $p])
            <div class="card p-6">
                <span class="grid size-9 place-items-center rounded-full bg-citrus font-bold">{{ $n }}</span>
                <h3 class="mt-4 text-lg font-semibold">{{ $h }}</h3>
                <p class="mt-1 text-sm text-stone-600">{{ $p }}</p>
            </div>
        @endforeach
    </section>

    @if ($packages->isNotEmpty())
        <section class="mt-20">
            <p class="eyebrow">{{ __('Monthly meal plans') }}</p>
            <h2 class="mt-1 text-2xl font-bold sm:text-3xl">{{ __('30 meals, planned your way') }}</h2>
            <div class="mt-6 grid gap-5 md:grid-cols-3">
                @foreach ($packages as $p)
                    <div @class(['card flex flex-col p-6', 'ring-2 ring-brand-600' => $p->type->value === 'customize'])>
                        <p class="text-sm font-semibold text-brand-700">{{ $p->localized('name') }}</p>
                        <p class="mt-2 text-3xl font-bold">{{ money($p->price_cents) }}</p>
                        <p class="text-sm text-stone-500">{{ __(':n meals', ['n' => $p->meals_count]) }} · {{ __(':price per meal', ['price' => money($p->pricePerMealCents())]) }}</p>
                        <p class="mt-3 text-sm text-stone-600">{{ $p->tagline }}</p>
                        <a href="{{ route('plans') }}#{{ $p->type->value }}" class="btn-ghost mt-auto pt-2.5">{{ __('See details') }}</a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
