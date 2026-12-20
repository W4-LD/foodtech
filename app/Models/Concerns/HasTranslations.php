<?php

namespace App\Models\Concerns;

/**
 * Customer-facing text in several languages. The base columns hold English;
 * `translations` holds {"fr": {"name": "…"}, "ar": {"name": "…"}}.
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(['translations' => 'array']);
    }

    /** The field in the current (or given) language, falling back to English. */
    public function localized(string $field, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();
        $value = $this->translations[$locale][$field] ?? null;

        return ($value === null || $value === '' || $value === []) ? $this->getAttribute($field) : $value;
    }

    public function setTranslation(string $locale, string $field, mixed $value): static
    {
        $all = $this->translations ?? [];
        if ($value === null || $value === '' || $value === []) {
            unset($all[$locale][$field]);
        } else {
            $all[$locale][$field] = $value;
        }
        $this->translations = array_filter($all);

        return $this;
    }
}
