<?php

namespace App\Support;

/**
 * The delivery area (Tangier, Morocco). Used by the server to validate every
 * address and by the map to stop pins outside the zone.
 */
class DeliveryZone
{
    /** @return list<array{0: float, 1: float}> [lat, lng] points */
    public static function polygon(): array
    {
        return config('foodtech.delivery.zone.polygon', []);
    }

    public static function name(): string
    {
        return __(config('foodtech.delivery.zone.name', 'Tangier'));
    }

    /** Ray-casting point-in-polygon test. */
    public static function contains(mixed $lat, mixed $lng): bool
    {
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return false;
        }
        $lat = (float) $lat;
        $lng = (float) $lng;
        $poly = self::polygon();
        $inside = false;
        for ($i = 0, $j = count($poly) - 1; $i < count($poly); $j = $i++) {
            [$yi, $xi] = $poly[$i];
            [$yj, $xj] = $poly[$j];
            if ((($yi > $lat) !== ($yj > $lat)) && ($lng < ($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /** @return array{0: array{0: float, 1: float}, 1: array{0: float, 1: float}} south-west and north-east corners */
    public static function bounds(): array
    {
        $lats = array_column(self::polygon(), 0);
        $lngs = array_column(self::polygon(), 1);

        return [[min($lats), min($lngs)], [max($lats), max($lngs)]];
    }

    public static function errorMessage(): string
    {
        return __('Sorry, we only deliver in :city, Morocco. Please choose an address inside :city.', ['city' => self::name()]);
    }

    /** Settings for the map picker (frontend). */
    public static function forMap(): array
    {
        return ['polygon' => self::polygon(), 'bounds' => self::bounds(), 'error' => self::errorMessage(), 'name' => self::name()];
    }
}
