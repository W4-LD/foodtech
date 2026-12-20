<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;

/** French / Arabic versions of catalogue texts in admin forms. */
trait EditsTranslations
{
    /** ['fr' => ['name' => '…'], 'ar' => [...]] for the given fields (empty when the model is new). */
    protected function translationsOf(?Model $model, array $fields): array
    {
        $out = [];
        foreach (array_keys(config('foodtech.locales')) as $locale) {
            if ($locale === 'en') {
                continue;
            }
            foreach ($fields as $f) {
                $v = $model?->translations[$locale][$f] ?? '';
                $out[$locale][$f] = is_array($v) ? implode("\n", $v) : (string) $v;
            }
        }

        return $out;
    }

    protected function translationRules(string $prefix, array $fields): array
    {
        $rules = [];
        foreach ($fields as $f) {
            $rules["$prefix.*.$f"] = 'nullable|string|max:'.($f === 'name' ? 100 : 2000);
        }

        return $rules;
    }

    /** Writes the texts onto the model (not saved). Fields listed in $lists are stored one item per line. */
    protected function applyTranslations(Model $model, array $tr, array $lists = []): void
    {
        foreach ($tr as $locale => $fields) {
            foreach ($fields as $f => $v) {
                $v = trim((string) $v);
                $model->setTranslation($locale, $f, in_array($f, $lists, true) ? array_values(array_filter(array_map('trim', explode("\n", $v)))) : $v);
            }
        }
    }
}
