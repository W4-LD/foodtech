{{-- $items: notifications collection --}}
<ul class="divide-y divide-stone-100">
    @forelse ($items as $n)
        <li class="flex gap-3 py-3">
            <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-stone-200' : 'bg-rose-500' }}"></span>
            <div class="min-w-0 text-sm">
                <p class="font-semibold">{{ $n->data['title'] ?? 'Update' }}</p>
                <p class="text-stone-600">{{ $n->data['body'] ?? '' }}</p>
                <p class="text-xs text-stone-400">{{ $n->created_at->diffForHumans() }}</p>
            </div>
        </li>
    @empty
        <li class="py-6 text-center text-sm text-stone-500">No notifications yet.</li>
    @endforelse
</ul>
