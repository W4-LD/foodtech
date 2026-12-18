<x-layouts.app title="Order placed">
    <div class="mx-auto max-w-xl text-center">
        <div class="mx-auto grid size-16 place-items-center rounded-full bg-citrus text-3xl">✓</div>
        <h1 class="mt-6 text-3xl font-bold">Order {{ $order->code }} received</h1>
        <p class="mt-2 text-stone-600">The kitchen will confirm it shortly. {{ $order->plateCount() }} plate(s) · {{ money($order->total_cents) }} to pay in cash on delivery.</p>

        @if ($token)
            @php($link = route('track.show', $token))
            <div class="card mt-8 p-6 text-left" x-data="{ copied: false }">
                <p class="font-semibold">Your private tracking link</p>
                <p class="mt-1 text-sm text-stone-500">Anyone with this link can see the order status and driver location, so keep it to yourself. You can also track with your order code <strong>{{ $order->code }}</strong> and phone number.</p>
                <div class="mt-4 flex gap-2">
                    <input readonly value="{{ $link }}" class="input font-mono text-xs" onclick="this.select()">
                    <button type="button" class="btn-ghost shrink-0" @click="navigator.clipboard.writeText(@js($link)); copied = true; setTimeout(() => copied = false, 2000)" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
                </div>
                <a href="{{ $link }}" class="btn-primary mt-4 w-full">Track my order</a>
            </div>
        @else
            <a href="{{ route('account.orders.show', $order) }}" class="btn-primary mt-8">Track my order</a>
        @endif
        @guest
            <p class="mt-6 text-sm text-stone-500">Want order history and meal plans? <a href="{{ route('register') }}" class="font-semibold text-brand-700">Create an account</a>.</p>
        @endguest
    </div>
</x-layouts.app>
