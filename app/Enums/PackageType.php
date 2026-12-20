<?php

namespace App\Enums;

enum PackageType: string
{
    case Customize = 'customize';   // Package 1: pick menu meals, customize each, choose days
    case Standard = 'standard';     // Package 2: choose 1 of 3 daily options
    case Athlete = 'athlete';       // Package 3: full ingredient-level freedom

    public function label(): string
    {
        return __(match ($this) {
            self::Customize => 'Customize Your Meals',
            self::Standard => 'Standard Meal Plan',
            self::Athlete => 'Athlete Meal Plan',
        });
    }
}
