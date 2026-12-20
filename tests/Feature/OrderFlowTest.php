<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Events\DriverLocationUpdated;
use App\Events\OrderPlaced;
use App\Events\OrderStatusUpdated;
use App\Livewire\Admin\OrderShow;
use App\Livewire\CartPage;
use App\Livewire\Checkout;
use App\Livewire\Driver\Delivery;
use App\Livewire\Kitchen\Board;
use App\Livewire\OrderBuilder;
use App\Livewire\TrackLookup;
use App\Livewire\TrackOrder;
use App\Models\DeliveryAssignment;
use App\Models\Driver;
use App\Models\Ingredient;
use App\Models\Meal;
use App\Models\Order;
use App\Services\Ordering\Cart;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    public function test_guest_orders_identical_plates_with_custom_grams_and_follows_it_to_delivery(): void
    {
        Event::fake([OrderPlaced::class, OrderStatusUpdated::class, DriverLocationUpdated::class]);
        $meal = Meal::query()->where('slug', 'classic-chicken-rice-bowl')->with('ingredients')->first();
        $chicken = Ingredient::query()->where('slug', 'grilled-chicken-breast')->first();
        $stockBefore = $chicken->stock->quantity;

        // 1–3. Three identical plates, chicken raised to 250 g.
        $builder = Livewire::test(OrderBuilder::class)
            ->set('count', 3)->set('mode', 'same')->call('startBuilding')->assertSet('step', 'pick')
            ->call('chooseMeal', $meal->id)->assertSet('step', 'edit');
        $idx = collect($builder->get('lines'))->search(fn ($l) => $l['ingredient_id'] === $chicken->id);
        $builder->set("lines.$idx.amount", 250)->call('savePlate')->assertRedirect(route('cart'));

        $cart = app(Cart::class);
        $this->assertCount(1, $cart->items());
        $this->assertSame(3, $cart->items()[0]['quantity']);
        $summary = $cart->summary();
        $unit = $summary['items'][0]['unit'];
        // 250 g chicken @ 14 MAD/100 g + 150 g rice @3 + 100 g broccoli @5 + 5 g oil @10 + 15 MAD prep
        $this->assertSame(3500 + 450 + 500 + 50 + 1500, $unit->priceCents);
        Livewire::test(CartPage::class)->assertSee('250 g')->assertSee(money($unit->priceCents * 3 + 1500));

        // 4. Checkout requires the map pin.
        Livewire::test(Checkout::class)->set('name', 'Guest Tester')->set('phone', '0612345678')->set('address', '10 Rue Test')
            ->call('placeOrder')->assertHasErrors(['lat']);
        $checkout = Livewire::test(Checkout::class)->set('name', 'Guest Tester')->set('phone', '0612345678')->set('address', '10 Rue Test')
            ->set('lat', 35.7700)->set('lng', -5.8050)->set('instructions', '3rd floor')->call('placeOrder');

        $order = Order::query()->latest('id')->first();
        $checkout->assertRedirect(route('order.placed', $order->code));
        $this->assertNull($order->user_id);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame($unit->priceCents * 3 + 1500, $order->total_cents);
        $this->assertTrue($cart->isEmpty());
        Event::assertDispatched(OrderPlaced::class);

        // Snapshot: grams and price frozen on the order.
        $line = $order->items[0]->ingredients->firstWhere('ingredient_id', $chicken->id);
        $this->assertEquals(250, $line->amount);
        $this->assertSame(3500, $line->price_cents);
        // Stock reserved at placement (3 × 250 g).
        $this->assertEqualsWithDelta($stockBefore - 750, $chicken->fresh()->stock->quantity, 0.01);

        // Secret tracking link works; a wrong token does not.
        $token = session('tracking_tokens.'.$order->code);
        $this->assertSame(40, strlen($token));
        $this->withSession(['tracking_tokens' => [$order->code => $token]])->get(route('order.placed', $order->code))->assertOk()->assertSee(route('track.show', $token));
        $this->get(route('track.show', $token))->assertOk()->assertSee($order->code);
        $this->get('/track/'.str_repeat('a', 40))->assertNotFound();
        $this->assertNotSame($token, $order->tracking_token_hash);   // only the hash is stored

        // 5. Kitchen accepts → prepares → ready.
        $this->actingAs($this->user('chef'));
        Livewire::test(Board::class)->assertSee($order->code)
            ->call('move', $order->id, 'confirmed')->call('move', $order->id, 'preparing')->call('move', $order->id, 'ready');
        $this->assertSame(OrderStatus::Ready, $order->fresh()->status);
        $this->assertGreaterThan(0, $this->user('admin')->notifications()->count());   // accepted + ready alerts

        // 6. Admin assigns a driver.
        $driver = $this->user('driver')->driver;
        $this->actingAs($this->user('admin'));
        Livewire::test(OrderShow::class, ['order' => $order])->set('driverId', $driver->id)->call('assign');
        $this->assertSame(OrderStatus::AssignedToDriver, $order->fresh()->status);
        $a = DeliveryAssignment::query()->where('order_id', $order->id)->first();
        $this->assertSame($driver->id, $a->driver_id);

        // 7. Driver: location is refused before the delivery starts.
        $this->actingAs($this->user('driver'));
        $this->postJson(route('driver.location', $a), ['lat' => 35.7750, 'lng' => -5.8100])->assertStatus(409);
        Livewire::test(Delivery::class, ['assignment' => $a])->call('acknowledge')->call('start')->assertDispatched('gps-start');
        $this->assertSame(OrderStatus::OutForDelivery, $order->fresh()->status);

        // Real GPS fix → stored, broadcast, visible to the customer with an ETA.
        $this->postJson(route('driver.location', $a), ['lat' => 35.7750, 'lng' => -5.8100, 'accuracy' => 8, 'heading' => 180, 'speed' => 7])
            ->assertOk()->assertJson(['sharing' => true]);
        Event::assertDispatched(DriverLocationUpdated::class);
        $this->assertEquals(35.775, (float) $driver->fresh()->last_lat);
        $live = $this->getJson(route('track.live', $token))->assertOk()->json();
        $this->assertSame('out_for_delivery', $live['status']);
        $this->assertEqualsWithDelta(35.775, $live['driver']['lat'], 0.0001);
        $this->assertIsInt($live['driver']['eta_minutes']);

        // 8. Delivered: sharing stops, cash payment recorded, no more location accepted.
        Livewire::test(Delivery::class, ['assignment' => $a])->call('delivered')->assertDispatched('gps-stop');
        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame('paid', $order->payments()->first()->status);
        $this->postJson(route('driver.location', $a), ['lat' => 35.776, 'lng' => -5.81])->assertStatus(409);
        $this->assertNull($this->getJson(route('track.live', $token))->json('driver'));

        // Full history of the 7 steps.
        $this->assertSame(['pending', 'confirmed', 'preparing', 'ready', 'assigned_to_driver', 'out_for_delivery', 'delivered'],
            $order->history()->orderBy('id')->get()->filter(fn ($h) => $h->from_status !== $h->to_status)->pluck('to_status')->map->value->values()->all());
    }

    public function test_guest_customizes_each_plate_separately(): void
    {
        $salmon = Meal::query()->where('slug', 'salmon-quinoa-power-bowl')->first();
        $rice = Ingredient::query()->where('slug', 'basmati-rice')->first();
        $chicken = Ingredient::query()->where('slug', 'grilled-chicken-breast')->first();

        Livewire::test(OrderBuilder::class)
            ->set('count', 2)->set('mode', 'different')->call('startBuilding')
            ->call('chooseMeal', $salmon->id)->call('savePlate')->assertSet('current', 2)->assertSet('step', 'pick')
            ->call('startFromScratch')->call('addIngredient', $chicken->id)->call('addIngredient', $rice->id)
            ->set('name', 'My build')->call('savePlate')->assertRedirect(route('cart'));

        $items = app(Cart::class)->items();
        $this->assertCount(2, $items);
        $this->assertSame(['Salmon Quinoa Power Bowl', 'My build'], array_column($items, 'name'));
        $this->assertNull($items[1]['meal_id']);
        // Custom plate pays the custom plate fee.
        $this->assertSame(2100 + 450 + 1000, app(Cart::class)->summary()['items'][1]['unit']->priceCents);
    }

    public function test_grams_outside_the_allowed_range_are_refused(): void
    {
        $chicken = Ingredient::query()->where('slug', 'grilled-chicken-breast')->first();
        $b = Livewire::test(OrderBuilder::class)->call('startFromScratch')->call('addIngredient', $chicken->id)->set('lines.0.amount', 5000);
        $this->assertNotNull($b->get('lines')[0]);
        $b->call('savePlate');
        $this->assertTrue(app(Cart::class)->isEmpty());
    }

    public function test_out_of_stock_ingredient_blocks_the_order_and_cancel_releases_stock(): void
    {
        $chicken = Ingredient::query()->where('slug', 'grilled-chicken-breast')->first();
        $chicken->stock->update(['quantity' => 100]);
        $this->expectException(\App\Exceptions\BusinessRuleException::class);
        app(\App\Services\Ordering\OrderService::class)->place([$this->plate()], $this->customerData());
    }

    public function test_cancelling_releases_reserved_stock_once(): void
    {
        $chicken = Ingredient::query()->where('slug', 'grilled-chicken-breast')->first();
        $before = $chicken->stock->quantity;
        [$order, $token] = app(\App\Services\Ordering\OrderService::class)->place([$this->plate(qty: 2)], $this->customerData());
        $this->assertEqualsWithDelta($before - 360, $chicken->fresh()->stock->quantity, 0.01);

        // Guest cancels from the tracking page while pending.
        Livewire::test(TrackOrder::class, ['token' => $token])->call('cancel');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertEqualsWithDelta($before, $chicken->fresh()->stock->quantity, 0.01);
        app(\App\Services\Ordering\StockService::class)->release($order->id);   // idempotent
        $this->assertEqualsWithDelta($before, $chicken->fresh()->stock->quantity, 0.01);
    }

    public function test_tracking_by_code_requires_matching_phone(): void
    {
        [$order] = app(\App\Services\Ordering\OrderService::class)->place([$this->plate()], $this->customerData(['customer_phone' => '0612345678']));
        $this->get(route('track.code', $order->code))->assertForbidden();
        Livewire::test(TrackLookup::class)->set('code', $order->code)->set('phone', '0699999999')->call('find')->assertHasErrors('code');
        Livewire::test(TrackLookup::class)->set('code', strtolower($order->code))->set('phone', '+212 612345678')->call('find')
            ->assertRedirect(route('track.code', $order->code));
        $this->assertContains($order->id, session('tracking.allowed'));
        $this->withSession(['tracking.allowed' => [$order->id]])->get(route('track.code', $order->code))->assertOk();
        $this->getJson(route('track.code.live', $order->code))->assertOk()->assertJson(['status' => 'pending']);
    }

    public function test_closed_kitchen_refuses_new_orders(): void
    {
        \App\Models\Setting::put('accepting_orders', false);
        $this->expectException(\App\Exceptions\BusinessRuleException::class);
        app(\App\Services\Ordering\OrderService::class)->place([$this->plate()], $this->customerData());
    }

    public function test_kitchen_rejection_needs_a_reason_and_notifies_the_team(): void
    {
        [$order] = app(\App\Services\Ordering\OrderService::class)->place([$this->plate()], $this->customerData());
        $this->actingAs($this->user('chef'));
        Livewire::test(Board::class)->call('askReject', $order->id)->call('reject')->assertHasErrors('rejectReason')
            ->set('rejectReason', 'Out of salmon')->call('reject');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame('Out of salmon', $order->fresh()->cancel_reason);
        $adminNote = $this->user('admin')->notifications()->where('data->key', 'order_status_staff')->get()->first(fn ($n) => str_contains($n->data['params']['note'] ?? '', 'Out of salmon'));
        $this->assertNotNull($adminNote);
        $this->assertSame('cancelled', $adminNote->data['params']['status']);
        $this->assertTrue($this->user('driver')->notifications()->where('data->key', 'kitchen_rejected')->exists());
        $this->assertTrue($this->user('driver')->notifications()->exists());
    }
}
