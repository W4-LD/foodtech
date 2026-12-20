<?php

namespace App\Services\Delivery;

use App\Enums\OrderStatus;
use App\Events\DriverLocationUpdated;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryAssignment;
use App\Models\Driver;
use App\Models\DriverLocation;
use App\Models\Order;
use App\Models\User;
use App\Services\Notify;
use App\Services\Ordering\OrderStatusService;
use Illuminate\Support\Facades\DB;

/**
 * Dispatch and the driver workflow. Location points come only from the
 * driver's phone (browser geolocation) while the delivery is started;
 * nothing is simulated.
 */
class DeliveryService
{
    public function __construct(private readonly OrderStatusService $status) {}

    public function assign(Order $order, Driver $driver, User $admin): DeliveryAssignment
    {
        if (! in_array($order->status, [OrderStatus::Ready, OrderStatus::AssignedToDriver], true)) {
            throw new BusinessRuleException(__('Only orders that are ready can be assigned to a driver.'));
        }
        if (! $driver->user?->is_active) {
            throw new BusinessRuleException(__('This driver account is disabled.'));
        }

        $previous = $order->assignment?->driver;

        $assignment = DB::transaction(function () use ($order, $driver, $admin) {
            $assignment = DeliveryAssignment::query()->updateOrCreate(
                ['order_id' => $order->id],
                ['driver_id' => $driver->id, 'assigned_by' => $admin->id, 'status' => 'assigned',
                    'accepted_at' => null, 'started_at' => null, 'problem_report' => null, 'problem_reported_at' => null],
            );
            if ($order->status === OrderStatus::Ready) {
                $this->status->transition($order, OrderStatus::AssignedToDriver, $admin, "Assigned to {$driver->user->name}", 'admin');
            }

            return $assignment->fresh(['order', 'driver.user']);
        });

        $p = ['code' => $order->code, 'driver' => $driver->user->name, 'address' => $order->delivery_address];
        Notify::user($driver->user, 'delivery_assigned', $p, route('driver.delivery', $assignment), 'warning');
        Notify::user($order->user, 'courier_assigned', $p, route('account.orders.show', $order));
        if ($previous && $previous->id !== $driver->id) {
            Notify::user($previous->user, 'delivery_unassigned', $p, route('driver.home'));
        }

        return $assignment;
    }

    public function accept(DeliveryAssignment $a, User $driverUser): DeliveryAssignment
    {
        $this->ensureOwner($a, $driverUser);
        if ($a->status !== 'assigned') {
            throw new BusinessRuleException(__('This delivery was already acknowledged.'));
        }
        $a->update(['status' => 'accepted', 'accepted_at' => now()]);
        $p = ['code' => $a->order->code, 'driver' => $driverUser->name];
        Notify::admins('delivery_acknowledged', $p, route('admin.orders.show', $a->order));
        Notify::user($a->order->user, 'courier_acknowledged', $p, route('account.orders.show', $a->order));

        return $a;
    }

    /** Pick-up done: the order is out for delivery and GPS sharing begins. */
    public function start(DeliveryAssignment $a, User $driverUser): DeliveryAssignment
    {
        $this->ensureOwner($a, $driverUser);
        if (! in_array($a->status, ['assigned', 'accepted'], true)) {
            throw new BusinessRuleException(__('This delivery has already started or ended.'));
        }
        $this->status->transition($a->order, OrderStatus::OutForDelivery, $driverUser, null, 'driver');
        $a->update(['status' => 'started', 'started_at' => now(), 'accepted_at' => $a->accepted_at ?? now()]);

        return $a;
    }

    public function complete(DeliveryAssignment $a, User $driverUser): DeliveryAssignment
    {
        $this->ensureOwner($a, $driverUser);
        if ($a->status !== 'started') {
            throw new BusinessRuleException(__('Start the delivery before marking it delivered.'));
        }
        $this->status->transition($a->order, OrderStatus::Delivered, $driverUser, null, 'driver');

        return $a->fresh();
    }

    public function reportProblem(DeliveryAssignment $a, User $driverUser, string $problem): DeliveryAssignment
    {
        $this->ensureOwner($a, $driverUser);
        $a->update(['problem_report' => mb_substr($problem, 0, 1000), 'problem_reported_at' => now()]);
        $a->order->history()->create(['to_status' => $a->order->status, 'from_status' => $a->order->status, 'user_id' => $driverUser->id, 'note' => 'Driver reported: '.mb_substr($problem, 0, 250)]);
        Notify::admins('delivery_problem', ['code' => $a->order->code, 'driver' => $driverUser->name, 'problem' => mb_substr($problem, 0, 250)],
            route('admin.orders.show', $a->order), 'danger');

        return $a;
    }

    /**
     * Store one GPS fix from the driver's phone. Rejected unless the
     * delivery belongs to this driver and is in progress.
     *
     * @return int|null estimated minutes to arrival
     */
    public function recordLocation(DeliveryAssignment $a, User $driverUser, float $lat, float $lng, ?float $accuracy = null, ?float $heading = null, ?float $speed = null): ?int
    {
        $this->ensureOwner($a, $driverUser);
        if (! $a->isSharingLocation() || $a->order->status !== OrderStatus::OutForDelivery) {
            throw new BusinessRuleException(__('Location sharing is only active during a started delivery.'));
        }
        if (! Geo::validCoordinates($lat, $lng)) {
            throw new BusinessRuleException(__('Invalid coordinates.'));
        }

        $loc = DriverLocation::create([
            'driver_id' => $a->driver_id, 'delivery_assignment_id' => $a->id, 'lat' => $lat, 'lng' => $lng,
            'accuracy' => $accuracy, 'heading' => $heading, 'speed' => $speed, 'recorded_at' => now(),
        ]);
        $a->driver->update(['last_lat' => $lat, 'last_lng' => $lng, 'last_seen_at' => now()]);
        $eta = $this->eta($a->order, $loc);
        broadcast_safely(new DriverLocationUpdated($a->order, $loc, $eta));

        return $eta;
    }

    /** Straight-line distance ÷ speed (current GPS speed if moving, else the configured average). */
    public function eta(Order $order, ?DriverLocation $loc): ?int
    {
        if (! $loc || $order->delivery_lat === null || $order->delivery_lng === null) {
            return null;
        }
        $meters = Geo::distanceMeters($loc->lat, $loc->lng, $order->delivery_lat, $order->delivery_lng) * 1.3; // road factor
        $speed = ($loc->speed !== null && $loc->speed > 2) ? $loc->speed : config('foodtech.delivery.average_speed_kmh', 25) / 3.6;

        return max(1, (int) ceil($meters / $speed / 60));
    }

    private function ensureOwner(DeliveryAssignment $a, User $driverUser): void
    {
        if (! $driverUser->driver || $a->driver_id !== $driverUser->driver->id) {
            throw new BusinessRuleException(__('This delivery is not assigned to you.'));
        }
    }
}
