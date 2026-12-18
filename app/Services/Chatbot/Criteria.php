<?php

namespace App\Services\Chatbot;

/** What the customer asked for, in database terms. All fields optional. */
final class Criteria
{
    public function __construct(
        public ?int $targetCalories = null,
        public ?int $minProtein = null,
        public ?int $maxCarbs = null,
        public ?int $maxFat = null,
        public ?int $maxPriceCents = null,
        /** @var list<string> chicken|beef|fish|turkey|egg|tofu */
        public array $preferredProteins = [],
        /** @var list<int> ingredient ids to avoid */
        public array $excludedIngredientIds = [],
        public bool $vegetarian = false,
    ) {}

    public static function fromArray(?array $a): self
    {
        $a ??= [];

        return new self(
            isset($a['target_calories']) ? (int) $a['target_calories'] : null,
            isset($a['min_protein']) ? (int) $a['min_protein'] : null,
            isset($a['max_carbs']) ? (int) $a['max_carbs'] : null,
            isset($a['max_fat']) ? (int) $a['max_fat'] : null,
            isset($a['max_price_cents']) ? (int) $a['max_price_cents'] : null,
            array_values(array_unique($a['preferred_proteins'] ?? [])),
            array_values(array_unique(array_map('intval', $a['excluded_ingredient_ids'] ?? []))),
            (bool) ($a['vegetarian'] ?? false),
        );
    }

    public function toArray(): array
    {
        return [
            'target_calories' => $this->targetCalories,
            'min_protein' => $this->minProtein,
            'max_carbs' => $this->maxCarbs,
            'max_fat' => $this->maxFat,
            'max_price_cents' => $this->maxPriceCents,
            'preferred_proteins' => $this->preferredProteins,
            'excluded_ingredient_ids' => $this->excludedIngredientIds,
            'vegetarian' => $this->vegetarian,
        ];
    }

    /** Newer values win; lists are combined. */
    public function merge(self $newer): self
    {
        return new self(
            $newer->targetCalories ?? $this->targetCalories,
            $newer->minProtein ?? $this->minProtein,
            $newer->maxCarbs ?? $this->maxCarbs,
            $newer->maxFat ?? $this->maxFat,
            $newer->maxPriceCents ?? $this->maxPriceCents,
            $newer->preferredProteins ?: $this->preferredProteins,
            array_values(array_unique([...$this->excludedIngredientIds, ...$newer->excludedIngredientIds])),
            $newer->vegetarian || $this->vegetarian,
        );
    }

    public function isEmpty(): bool
    {
        return $this->targetCalories === null && $this->minProtein === null && $this->maxCarbs === null
            && $this->maxFat === null && $this->maxPriceCents === null && ! $this->preferredProteins
            && ! $this->excludedIngredientIds && ! $this->vegetarian;
    }

    public function hasNutritionTarget(): bool
    {
        return $this->targetCalories !== null || $this->minProtein !== null || $this->maxCarbs !== null || $this->maxFat !== null;
    }
}
