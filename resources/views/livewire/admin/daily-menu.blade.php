<div>
    <div class="flex flex-wrap items-center gap-3">
        <label class="text-sm font-medium">{{ __('From') }}</label><input type="date" wire:model.live="from" class="input w-44">
        <p class="text-sm text-stone-500">{{ __('Empty cells are filled automatically by rotating meals marked “Eligible for Chef\'s Daily Choice”.') }}</p>
        <button wire:click="save" class="btn-primary ms-auto">{{ __('Save menu') }}</button>
    </div>
    <div class="card mt-4 overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Option 1') }}</th><th>{{ __('Option 2') }}</th><th>{{ __('Option 3') }}</th><th>{{ __('Customers will see') }}</th></tr></thead>
            <tbody>
                @foreach ($grid as $date => $positions)
                    <tr wire:key="d{{ $date }}">
                        <td class="whitespace-nowrap font-medium">{{ \Carbon\Carbon::parse($date)->isoFormat('ddd D MMM') }}@error("grid.$date")<p class="error">{{ $message }}</p>@enderror</td>
                        @foreach ([1, 2, 3] as $pos)
                            <td><select wire:model="grid.{{ $date }}.{{ $pos }}" class="input min-w-44 py-1.5"><option value="">{{ __('Automatic') }}</option>@foreach ($meals as $m)<option value="{{ $m->id }}">{{ $m->localized('name') }}{{ $m->in_standard_plan ? '' : ' ('.__('not in plan pool').')' }}</option>@endforeach</select></td>
                        @endforeach
                        <td class="text-xs text-stone-500">{{ $auto[$date] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
