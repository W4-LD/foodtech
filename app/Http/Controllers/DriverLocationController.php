<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryAssignment;
use App\Services\Delivery\DeliveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Receives the driver's real GPS position (browser geolocation) during a delivery. */
class DriverLocationController extends Controller
{
    public function __invoke(Request $request, DeliveryAssignment $assignment, DeliveryService $delivery): JsonResponse
    {
        $this->authorize('operate', $assignment);
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'speed' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        try {
            $eta = $delivery->recordLocation($assignment, $request->user(), (float) $data['lat'], (float) $data['lng'],
                $data['accuracy'] ?? null, $data['heading'] ?? null, $data['speed'] ?? null);
        } catch (BusinessRuleException $e) {
            // Delivery not in progress (finished, cancelled…): the app stops sharing.
            return response()->json(['message' => $e->getMessage(), 'sharing' => false], 409);
        }

        return response()->json(['sharing' => true, 'eta_minutes' => $eta]);
    }
}
