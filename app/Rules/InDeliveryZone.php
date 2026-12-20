<?php

namespace App\Rules;

use App\Support\DeliveryZone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Validates a latitude together with its longitude: the point must be inside Tangier. */
class InDeliveryZone implements ValidationRule
{
    public function __construct(private mixed $lng) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! DeliveryZone::contains($value, $this->lng)) {
            $fail(DeliveryZone::errorMessage());
        }
    }
}
