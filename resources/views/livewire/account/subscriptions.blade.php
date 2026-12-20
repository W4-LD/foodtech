<div>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="eyebrow">{{ __('Account') }}</p><h1 class="mt-1 text-3xl font-bold">{{ __('My subscriptions') }}</h1></div>
        <a href="{{ route('plans') }}" class="btn-primary">{{ __('New plan') }}</a>
    </div>
    <div class="mt-6 grid gap-4 md:grid-cols-2">
        @forelse ($subs as $s)
            <a href="{{ route('account.subscriptions.show', $s) }}" class="card p-6 transition hover:shadow-lg">
                <div class="flex items-center justify-between"><p class="font-semibold">{{ $s->package->name }}</p><span class="badge {{ $s->status === 'active' ? 'bg-brand-100 text-brand-800' : 'bg-stone-100 text-stone-600' }}">{{ ucfirst($s->status) }}</span></div>
                <p class="mt-1 text-sm text-stone-500">{{ $s->starts_on->translatedFormat('j M') }} – {{ $s->ends_on->translatedFormat('j M Y') }} · {{ money($s->price_cents) }}</p>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-stone-100"><div class="h-full bg-brand-600" style="width: {{ round($s->delivered_count / max(1, $s->meals_total) * 100) }}%"></div></div>
                <p class="mt-2 text-xs text-stone-500">{{ __(':done of :total meals delivered', ['done' => $s->delivered_count, 'total' => $s->meals_total]) }}</p>
            </a>
        @empty
            <div class="card p-10 text-center md:col-span-2"><p class="font-semibold">{{ __('No subscription yet') }}</p><p class="mt-1 text-sm text-stone-500">{{ __('Get 30 healthy meals planned your way.') }}</p><a href="{{ route('plans') }}" class="btn-primary mt-4">{{ __('Compare plans') }}</a></div>
        @endforelse
    </div>
</div>
