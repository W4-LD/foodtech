{{-- $items: notifications collection --}}
<ul class="divide-y divide-stone-100">
    @forelse ($items as $n)
        @php($p = \App\Notifications\SystemNotification::present($n))
        <li class="flex gap-3 py-3">
            <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-stone-200' => $n->read_at, 'bg-rose-500' => ! $n->read_at && $p['level'] === 'danger', 'bg-amber-500' => ! $n->read_at && $p['level'] === 'warning', 'bg-brand-600' => ! $n->read_at && in_array($p['level'], ['info', 'success'])])></span>
            <div class="min-w-0 text-sm">
                @if ($p['url'])<a href="{{ $p['url'] }}" class="font-semibold hover:text-brand-700">{{ $p['title'] }}</a>@else<p class="font-semibold">{{ $p['title'] }}</p>@endif
                <p class="text-stone-600">{{ $p['body'] }}</p>
                <p class="text-xs text-stone-400">{{ $n->created_at->diffForHumans() }}</p>
            </div>
        </li>
    @empty
        <li class="py-6 text-center text-sm text-stone-500">{{ __('No notifications yet.') }}</li>
    @endforelse
</ul>
