<?php

namespace Tests\Feature;

use App\Models\MealPackage;
use App\Models\Order;
use App\Models\Subscription;
use App\Services\Ordering\OrderService;
use App\Services\Subscriptions\SubscriptionService;
use Tests\TestCase;

/** Every screen renders for the right role and refuses the wrong ones. */
class PagesTest extends TestCase
{
    public function test_public_pages_render_for_guests(): void
    {
        foreach (['/', '/menu', '/order', '/order?meal=1', '/cart', '/assistant', '/plans', '/track', '/login', '/register'] as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }
        $this->get('/checkout')->assertRedirect('/cart');   // empty cart
    }

    public function test_customer_pages(): void
    {
        $c = $this->user('customer');
        [$order] = app(OrderService::class)->place([$this->plate()], $this->customerData(), $c);
        $sub = app(SubscriptionService::class)->purchase($c, MealPackage::query()->where('type', 'athlete')->first(), [
            'start_date' => today()->addDays(2)->toDateString(), 'weekdays' => [1, 2, 3, 4, 5, 6, 7], 'time_slots' => ['lunch', 'dinner'],
            'delivery_address' => 'Boulevard Mohammed V, Tanger', 'delivery_lat' => 35.7712, 'delivery_lng' => -5.8060, 'phone' => '0600000005', 'payment_method' => 'cash_on_delivery',
        ]);

        $this->actingAs($c);
        foreach (['/account', '/account/orders', "/account/orders/{$order->id}", '/account/subscriptions', "/account/subscriptions/{$sub->id}",
            '/account/saved-meals', '/account/notifications', '/account/profile', '/plans/customize/subscribe'] as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }
        foreach (['/admin', '/kitchen', '/driver'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_staff_pages(): void
    {
        [$order] = app(OrderService::class)->place([$this->plate()], $this->customerData());
        $sub = app(SubscriptionService::class)->purchase($this->user('customer'), MealPackage::query()->where('type', 'standard')->first(), [
            'start_date' => today()->addDay()->toDateString(), 'weekdays' => [1, 2, 3, 4, 5, 6, 7], 'time_slots' => ['lunch'],
            'delivery_address' => 'Boulevard Mohammed V, Tanger', 'delivery_lat' => 35.7712, 'delivery_lng' => -5.8060, 'phone' => '0600000005', 'payment_method' => 'cash_on_delivery',
        ]);

        $this->actingAs($this->user('admin'));
        foreach (['/admin', '/admin/orders', "/admin/orders/{$order->id}", '/admin/meals', '/admin/meals/create', '/admin/meals/1/edit',
            '/admin/ingredients', '/admin/packages', '/admin/daily-menu', '/admin/subscriptions', "/admin/subscriptions/{$sub->id}",
            '/admin/customers', '/admin/drivers', '/admin/drivers/locations', '/admin/reports', '/admin/settings',
            '/kitchen', '/kitchen/schedule', '/kitchen/stock'] as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }
        $this->get('/admin/reports/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($this->user('chef'));
        $this->get('/kitchen')->assertOk();
        $this->get('/kitchen/schedule?date='.today()->addDay()->toDateString())->assertOk()->assertSee($sub->user->name);
        $this->get('/admin')->assertForbidden();
        $this->get('/driver')->assertForbidden();

        $this->actingAs($this->user('driver'));
        $this->get('/driver')->assertOk();
        $this->get('/kitchen')->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/account', '/admin', '/kitchen', '/driver', '/plans/standard/subscribe'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_login_redirects_each_role_home_and_blocks_disabled_accounts(): void
    {
        foreach (['admin' => '/admin', 'chef' => '/kitchen', 'driver' => '/driver', 'customer' => '/account'] as $role => $home) {
            $this->post('/login', ['email' => "$role@foodtech.test", 'password' => 'password'])->assertRedirect($home);
            $this->post('/logout');
        }
        $this->user('customer')->update(['is_active' => false]);
        $this->post('/login', ['email' => 'customer@foodtech.test', 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_registration_creates_a_customer(): void
    {
        $this->post('/register', ['name' => 'New Person', 'email' => 'new@example.com', 'phone' => '0611223344', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertRedirect('/account');
        $u = \App\Models\User::query()->where('email', 'new@example.com')->first();
        $this->assertTrue($u->hasRole('customer'));
        $this->assertNotNull($u->customer);
    }
}
