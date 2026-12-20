{{-- French and Arabic versions of a text: $path (Livewire property path), $fields (field => [label, 'input'|'textarea']) --}}
<details class="rounded-2xl bg-stone-50 p-4 ring-1 ring-stone-200 {{ $class ?? '' }}">
    <summary class="cursor-pointer text-sm font-semibold">{{ __('Translations (French / Arabic)') }} <span class="font-normal text-stone-500">— {{ __('empty fields show the English text') }}</span></summary>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        @foreach (['fr' => 'Français', 'ar' => 'العربية'] as $loc => $lname)
            <div class="space-y-3" lang="{{ $loc }}" dir="{{ $loc === 'ar' ? 'rtl' : 'ltr' }}">
                <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">{{ $lname }}</p>
                @foreach ($fields as $f => [$label, $type])
                    <div>
                        <label class="label">{{ __($label) }}</label>
                        @if ($type === 'textarea')
                            <textarea wire:model="{{ $path }}.{{ $loc }}.{{ $f }}" rows="3" class="input"></textarea>
                        @else
                            <input wire:model="{{ $path }}.{{ $loc }}.{{ $f }}" class="input">
                        @endif
                        @error($path.'.'.$loc.'.'.$f)<p class="error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</details>
