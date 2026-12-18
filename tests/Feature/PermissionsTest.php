<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Driver\Delivery;
use App\Livewire\TrackOrder;
use App\Models\DeliveryAssignment;
use App\Models\User;
use App\Services\Delivery\DeliveryService;
use App\Services\Ordering\OrderService;
use App\Services\Ordering\OrderStatusService;
use Livewire\Livewire;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    private function readyOrderAssignedTo(User $driverUser): DeliveryAssignment
    {
        [$order] = app(OrderService::class)->place([$this->plate()], $this->customerData());
        $s = app(OrderStatusService::class);
        foreach (['confirmed', 'preparing', 'ready'] as $to) {
            $s->transition($order->fresh(), OrderStatus::from($to), $this->user('chef'));
        }

        return app(DeliveryService::class)->assign($order->fresh(), $driverUser->driver, $this->user('admin'));
    }

    public function test_drivers_only_see_and_operate_their_own_deliveries(): void
    {
        $mine = $this->readyOrderAssignedTo($this->user('driver'));
        $other = User::query()->where('email', 'driver2@foodtech.test')->first();
        $theirs = $this->readyOrderAssignedTo($other);

        $this->actingAs($this->user('driver'));
        $this->get(route('driver.home'))->assertOk()->assertSee($mine->order->code)->assertDontSee($theirs->order->code);
        $this->get(route('driver.delivery', $theirs))->assertForbidden();
        $this->postJson(route('driver.location', $theirs), ['lat' => 33.5, 'lng' => -7.6])->assertForbidden();
        $this->expectException(\App\Exceptions\BusinessRuleException::class);
        app(DeliveryService::class)->start($theirs, $this->user('driver'));
    }

    public function test_location_payload_is_validated(): void
    {
        $a = $this->readyOrderAssignedTo($this->user('driver'));
        $this->actingAs($this->user('driver'));
        $this->postJson(route('driver.location', $a), ['lat' => 123, 'lng' => -7.6])->assertUnprocessable();
    }

    public function test_customers_cannot_open_other_customers_orders(): void
    {
        [$order] = app(OrderService::class)->place([$this->plate()], $this->customerData(), $this->user('customer'));
        $intruder = User::factory()->customer()->create();
        $this->actingAs($intruder)->get(route('account.orders.show', $order))->assertForbidden();
        $this->actingAs($intruder)->getJson(route('account.orders.live', $order))->assertForbidden();
        $this->actingAs($this->user('customer'))->get(route('account.orders.show', $order))->assertOk();
    }

    public function test_tracking_endpoints_reject_unknown_tokens_and_codes(): void
    {
        [$order] = app(OrderService::class)->place([$this->plate()], $this->customerData());
        $this->getJson('/track/'.str_repeat('Z', 40).'/live')->assertNotFound();
        $this->getJson(route('track.code.live', $order->code))->assertForbidden();
        // The stored hash itself is not a valid token.
        $this->get('/track/'.substr($order->tracking_token_hash, 0, 40))->assertNotFound();
    }

    public function test_customers_cannot_cancel_after_the_kitchen_accepts(): void
    {
        [$order, $token] = app(OrderService::class)->place([$this->plate()], $this->customerData());
        app(OrderStatusService::class)->transition($order, OrderStatus::Confirmed, $this->user('chef'));
        Livewire::test(TrackOrder::class, ['token' => $token])->call('cancel')->assertDispatched('toast');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_roles_cannot_make_transitions_outside_their_flow(): void
    {
        [$order] = app(OrderService::class)->place([$this->plate()], $this->customerData());
        $this->expectException(\App\Exceptions\BusinessRuleException::class);
        app(OrderStatusService::class)->transition($order, OrderStatus::Delivered, $this->user('driver'));
    }

    public function test_broadcast_channels_are_restricted(): void
    {
        $channels = app(\Illuminate\Broadcasting\BroadcastManager::class)->driver()->getChannels();
        $kitchen = $channels['kitchen'];
        $admin = $channels['admin'];
        $driver = $channels['driver.{driverId}'];
        $this->assertTrue($kitchen($this->user('chef')));
        $this->assertFalse($kitchen($this->user('customer')));
        $this->assertTrue($admin($this->user('admin')));
        $this->assertFalse($admin($this->user('chef')));
        $d = $this->user('driver');
        $this->assertTrue($driver($d, $d->driver->id));
        $this->assertFalse($driver($d, $d->driver->id + 1));
    }

    public function test_disabled_staff_are_logged_out(): void
    {
        $chef = $this->user('chef');
        $chef->update(['is_active' => false]);
        $this->actingAs($chef)->get(route('kitchen.board'))->assertRedirect(route('login'));
    }
}
