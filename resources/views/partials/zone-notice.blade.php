<p class="flex items-start gap-2 rounded-xl bg-brand-50 px-3 py-2 text-xs font-medium text-brand-900 ring-1 ring-brand-100">
    <span aria-hidden="true">📍</span>
    <span>{{ __('We deliver only inside :city, Morocco. Addresses and map pins outside the dashed area are refused.', ['city' => \App\Support\DeliveryZone::name()]) }}</span>
</p>
