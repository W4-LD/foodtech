<div>
    <div class="flex flex-wrap items-center gap-3">
        <label class="text-sm font-medium">From</label><input type="date" wire:model.live="from" class="input w-44">
        <p class="text-sm text-stone-500">Empty cells are filled automatically by rotating meals marked “Eligible for Chef's Daily Choice”.</p>
        <button wire:click="save" class="btn-primary ml-auto">Save menu</button>
    </div>
    <div class="card mt-4 overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Date</th><th>Option 1</th><th>Option 2</th><th>Option 3</th><th>Customers will see</th></tr></thead>
            <tbody>
                @foreach ($grid as $date => $positions)
                    <tr wire:key="d{{ $date }}">
                        <td class="whitespace-nowrap font-medium">{{ \Carbon\Carbon::parse($date)->isoFormat('ddd D MMM') }}@error("grid.$date")<p class="error">{{ $message }}</p>@enderror</td>
                        @foreach ([1, 2, 3] as $pos)
                            <td><select wire:model="grid.{{ $date }}.{{ $pos }}" class="input min-w-44 py-1.5"><option value="">Automatic</option>@foreach ($meals as $m)<option value="{{ $m->id }}">{{ $m->name }}{{ $m->in_standard_plan ? '' : ' (not in plan pool)' }}</option>@endforeach</select></td>
                        @endforeach
                        <td class="text-xs text-stone-500">{{ $auto[$date] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
