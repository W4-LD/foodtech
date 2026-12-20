<div wire:poll.15s>
    <div class="grid gap-4 xl:grid-cols-4 md:grid-cols-2">
        @foreach ($columns as $col)
            @php($list = $orders[$col->value] ?? collect())
            <section class="flex min-h-[60vh] flex-col rounded-3xl bg-stone-200/50 p-3">
                <header class="flex items-center justify-between px-2 pb-3 pt-1">
                    <h2 class="font-semibold">{{ ['pending' => 'New', 'confirmed' => 'Confirmed', 'preparing' => 'Preparing', 'ready' => 'Ready'][$col->value] }}</h2>
                    <span class="badge bg-white text-stone-700">{{ $list->count() }}</span>
                </header>
                <div class="space-y-3">
                    @forelse ($list as $o)
                        <article wire:key="k{{ $o->id }}" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-bold">{{ $o->code }}</p>
                                    <p class="text-xs text-stone-500">{{ $o->created_at->translatedFormat('H:i') }} · {{ $o->created_at->diffForHumans(short: true) }}</p>
                                </div>
                                <div class="text-end text-xs">
                                    @if ($o->type === 'subscription')<span class="badge bg-violet-100 text-violet-800">{{ __('Plan') }} · {{ __(ucfirst((string) $o->time_slot)) }}</span>@endif
                                    @if ($o->preferred_delivery_at)<p class="mt-1 font-semibold text-amber-700">{{ __('For :when', ['when' => $o->preferred_delivery_at->translatedFormat('D H:i')]) }}</p>@endif
                                </div>
                            </div>
                            <ul class="mt-3 space-y-2">
                                @foreach ($o->items as $item)
                                    <li class="rounded-xl bg-stone-50 p-2.5">
                                        <p class="text-sm font-semibold">{{ $item->quantity }} × {{ $item->displayName() }}</p>
                                        <ul class="mt-1 space-y-0.5 text-xs text-stone-600">
                                            @foreach ($item->ingredients as $ing)<li class="flex justify-between gap-2"><span>{{ $ing->displayName() }}</span><span class="whitespace-nowrap font-semibold text-ink">{{ grams($ing->amount, $ing->unit) }}</span></li>@endforeach
                                        </ul>
                                        @if ($item->notes)<p class="mt-1 text-xs font-medium text-amber-700">{{ __('Note:') }} {{ $item->notes }}</p>@endif
                                    </li>
                                @endforeach
                            </ul>
                            @if ($o->notes)<p class="mt-2 text-xs text-stone-600">{{ __('Order note:') }} {{ $o->notes }}</p>@endif
                            <div class="mt-3 flex gap-2">
                                @switch($o->status)
                                    @case(\App\Enums\OrderStatus::Pending)
                                        <button wire:click="move({{ $o->id }}, 'confirmed')" class="btn-primary btn-sm flex-1">{{ __('Accept') }}</button>
                                        <button wire:click="askReject({{ $o->id }})" class="btn-ghost btn-sm flex-1 text-rose-600">{{ __('Reject') }}</button>
                                        @break
                                    @case(\App\Enums\OrderStatus::Confirmed)
                                        <button wire:click="move({{ $o->id }}, 'preparing')" class="btn-primary btn-sm flex-1">{{ __('Start preparing') }}</button>
                                        @break
                                    @case(\App\Enums\OrderStatus::Preparing)
                                        <button wire:click="move({{ $o->id }}, 'ready')" class="btn-citrus btn-sm flex-1">{{ __('Mark ready') }}</button>
                                        @break
                                    @default
                                        <p class="w-full rounded-xl bg-amber-50 px-3 py-1.5 text-center text-xs font-semibold text-amber-800">{{ __('Waiting for a driver') }}</p>
                                        @if (auth()->user()->isAdmin())<a href="{{ route('admin.orders.show', $o) }}" class="btn-ghost btn-sm">{{ __('Assign') }}</a>@endif
                                @endswitch
                            </div>
                        </article>
                    @empty
                        <p class="px-2 py-8 text-center text-sm text-stone-500">{{ __('Nothing here.') }}</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    <x-modal show="showReject" title="{{ __('Reject order') }}" width="max-w-md">
        <form wire:submit="reject" class="space-y-4">
            <p class="text-sm text-stone-600">{{ __('The customer, the admin and the delivery team are notified. Reserved stock is released.') }}</p>
            <div><label class="label">{{ __('Reason') }}</label><input wire:model="rejectReason" class="input" placeholder="{{ __('e.g. Salmon out of stock') }}">@error('rejectReason')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="flex justify-end gap-2"><button type="button" @click="open = false" class="btn-ghost">{{ __('Back') }}</button><button class="btn-danger">{{ __('Reject order') }}</button></div>
        </form>
    </x-modal>
</div>
