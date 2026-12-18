<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Services\Ordering\OrderService;
use App\Services\Ordering\OrderStatusService;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Contracts\Broadcasting\Broadcaster;
use Tests\TestCase;

class ResilienceTest extends TestCase
{
    public function test_orders_still_work_when_the_websocket_server_is_down(): void
    {
        $broken = new class implements Broadcaster
        {
            public function auth($request) {}

            public function validAuthenticationResponse($request, $result) {}

            public function broadcast(array $channels, $event, array $payload = [])
            {
                throw new BroadcastException('Reverb unreachable');
            }
        };
        app(\Illuminate\Broadcasting\BroadcastManager::class)->extend('broken', fn () => $broken);
        config(['broadcasting.connections.broken' => ['driver' => 'broken'], 'broadcasting.default' => 'broken']);

        [$order] = app(OrderService::class)->place([$this->plate()], $this->customerData());
        app(OrderStatusService::class)->transition($order, OrderStatus::Confirmed, $this->user('chef'));
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }
}
