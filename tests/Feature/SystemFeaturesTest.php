<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Checkout;
use App\Livewire\NotificationBell;
use App\Livewire\TrackOrder;
use App\Models\Driver;
use App\Models\Meal;
use App\Notifications\SystemNotification;
use App\Rules\InDeliveryZone;
use App\Services\Delivery\DeliveryService;
use App\Services\Ordering\Cart;
use App\Services\Ordering\OrderService;
use App\Services\Ordering\OrderStatusService;
use App\Support\DeliveryZone;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\TestCase;

/** Notifications, the Tangier zone, the courier card and the three languages. */
class SystemFeaturesTest extends TestCase
{
    // ---------------------------------------------------------------- Tangier geofence

    public function test_only_addresses_inside_tangier_are_accepted(): void
    {
        $inside = ['Medina' => [35.7860, -5.8130], 'Malabata' => [35.7795, -5.7710], 'Boulevard Mohammed V' => [35.7712, -5.8060], 'Airport' => [35.7270, -5.9170]];
        $outside = ['Casablanca' => [33.5731, -7.5898], 'Tetouan' => [35.5785, -5.3684], 'Ksar Sghir' => [35.8430, -5.5570], 'Asilah' => [35.4650, -6.0350]];
        foreach ($inside as $name => [$lat, $lng]) {
            $this->assertTrue(DeliveryZone::contains($lat, $lng), "$name should be inside");
        }
        foreach ($outside as $name => [$lat, $lng]) {
            $this->assertFalse(DeliveryZone::contains($lat, $lng), "$name should be outside");
            $v = Validator::make(['lat' => $lat], ['lat' => [new InDeliveryZone($lng)]]);
            $this->assertTrue($v->fails());
            $this->assertStringContainsString('Tangier', $v->errors()->first('lat'));
        }
        $this->assertFalse(DeliveryZone::contains(null, null));
    }

    public function test_checkout_and_order_service_refuse_points_outside_tangier(): void
    {
        app(Cart::class)->add(Meal::query()->firstOrFail()->recipe(), 1, Meal::query()->first()->id, 'Bowl');
        Livewire::test(Checkout::class)->set('name', 'Guest')->set('phone', '0612345678')->set('address', 'Casablanca')
            ->set('lat', 33.5731)->set('lng', -7.5898)->call('placeOrder')->assertHasErrors(['lat']);

        $this->expectException(\App\Exceptions\BusinessRuleException::class);
        app(OrderService::class)->place([$this->plate()], $this->customerData(['delivery_lat' => 35.5785, 'delivery_lng' => -5.3684]));
    }

    // ---------------------------------------------------------------- notifications

    public function test_every_status_change_creates_saved_notifications_for_the_right_roles(): void
    {
        $customer = $this->user('customer');
        [$order] = app(OrderService::class)->place([$this->plate()], $this->customerData(), $customer);
        $this->assertSame(1, $customer->notifications()->where('data->key', 'order_placed')->count());
        $this->assertSame(1, $this->user('admin')->notifications()->where('data->key', 'order_new')->count());
        $this->assertSame(1, $this->user('chef')->notifications()->where('data->key', 'order_new')->count());

        $flow = app(OrderStatusService::class);
        $flow->transition($order, OrderStatus::Confirmed, $this->user('chef'));
        $this->assertSame(1, $customer->notifications()->where('data->key', 'order_status')->where('data->params->status', 'confirmed')->count());
        $this->assertSame(1, $this->user('admin')->notifications()->where('data->key', 'order_status_staff')->count());
        $flow->transition($order->fresh(), OrderStatus::Preparing, $this->user('chef'));
        $flow->transition($order->fresh(), OrderStatus::Ready, $this->user('chef'));
        $this->assertGreaterThan(0, $this->user('driver')->notifications()->where('data->key', 'order_ready_drivers')->count());

        // Notifications are stored language-neutral and rendered in each reader's language.
        $n = $customer->notifications()->where('data->key', 'order_status')->latest()->first();
        $fr = SystemNotification::render($n->data['key'], $n->data['params'], 'fr');
        $ar = SystemNotification::render($n->data['key'], $n->data['params'], 'ar');
        [$frTitle, $frBody] = $fr;
        [$arTitle, $arBody] = $ar;
        $this->assertStringContainsString('Confirmée', $frTitle.$frBody);
        $this->assertStringContainsString('مؤكدة', $arTitle.$arBody);
    }

    public function test_broadcast_payload_uses_the_users_language_and_bell_lists_unread(): void
    {
        $customer = $this->user('customer');
        $customer->forceFill(['locale' => 'ar'])->save();
        $payload = (new SystemNotification('welcome', ['name' => 'Salma']))->toBroadcast($customer)->data;
        $this->assertMatchesRegularExpression('/\p{Arabic}/u', $payload['title']);
        $this->assertSame('system.notification', (new SystemNotification('welcome'))->broadcastType());

        $customer->notify(new SystemNotification('welcome', ['name' => 'Salma']));
        $bell = Livewire::actingAs($customer)->test(NotificationBell::class);
        $this->assertSame(1, $customer->unreadNotifications()->count());
        $bell->call('markAllRead');
        $this->assertSame(0, $customer->fresh()->unreadNotifications()->count());
    }

    public function test_profile_and_menu_changes_notify_the_relevant_people_once(): void
    {
        $admin = $this->user('admin');
        $chef = $this->user('chef');
        $this->actingAs($chef);
        $meal = Meal::query()->first();
        $meal->update(['description' => 'New text']);
        $meal->update(['description' => 'Newer text']);   // same request: one notification
        $this->assertSame(1, $admin->notifications()->where('data->key', 'catalog_changed')->count());
        $this->assertSame(0, $chef->notifications()->where('data->key', 'catalog_changed')->count());   // not the person who did it
    }

    // ---------------------------------------------------------------- courier card

    public function test_courier_card_shows_name_and_contact_only_while_on_the_way(): void
    {
        $customer = $this->user('customer');
        [$order, $token] = app(OrderService::class)->place([$this->plate()], $this->customerData(), $customer);
        $flow = app(OrderStatusService::class);
        foreach ([OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::Ready] as $s) {
            $flow->transition($order->fresh(), $s, $this->user('chef'));
        }
        $driverUser = $this->user('driver');
        Livewire::test(TrackOrder::class, ['token' => $token])->assertDontSee('tel:');

        app(DeliveryService::class)->assign($order->fresh(), Driver::query()->where('user_id', $driverUser->id)->firstOrFail(), $this->user('admin'));
        $phone = phone_international($driverUser->phone);
        Livewire::test(TrackOrder::class, ['token' => $token])
            ->assertSee($driverUser->name)->assertSee('tel:+'.$phone, false)->assertSee('https://wa.me/'.$phone, false);
    }

    // ---------------------------------------------------------------- languages

    public function test_language_switch_is_saved_and_arabic_is_right_to_left(): void
    {
        $this->get(route('menu'))->assertOk()->assertSee('dir="ltr"', false);

        $this->from(route('menu'))->post(route('locale', 'ar'))->assertRedirect(route('menu'));
        $this->get(route('menu'))->assertSee('lang="ar" dir="rtl"', false)->assertSee('القائمة');

        $this->post(route('locale', 'fr'));
        $this->get(route('menu'))->assertSee('lang="fr" dir="ltr"', false)->assertSee('Composer une assiette');

        $this->post(route('locale', 'xx'))->assertNotFound();

        // Signed-in users keep their choice on the account.
        $customer = $this->user('customer');
        $this->actingAs($customer)->post(route('locale', 'ar'));
        $this->assertSame('ar', $customer->fresh()->locale);
        $this->flushSession();
        $this->actingAs($customer->fresh())->get(route('account.dashboard'))->assertSee('dir="rtl"', false);
    }

    public function test_menu_content_and_errors_are_translated(): void
    {
        $this->withSession(['locale' => 'fr'])->get(route('menu'))->assertSee('Bowl classique poulet &amp; riz', false);
        $this->withSession(['locale' => 'ar'])->get(route('menu'))->assertSee('بول الدجاج والأرز الكلاسيكي');

        app()->setLocale('fr');
        $this->assertStringContainsString('Tanger', DeliveryZone::errorMessage());
        app()->setLocale('ar');
        $this->assertStringContainsString('طنجة', DeliveryZone::errorMessage());
        $this->assertSame('قيد التحضير', OrderStatus::Preparing->label());
    }

    public function test_every_translation_key_exists_in_french_and_arabic(): void
    {
        $fr = json_decode(file_get_contents(lang_path('fr.json')), true);
        $ar = json_decode(file_get_contents(lang_path('ar.json')), true);
        $this->assertSame(array_keys($fr), array_keys($ar));
        foreach ($fr as $k => $v) {
            preg_match_all('/:[a-z_]+/', $k, $want);
            if (! str_contains($k, '|')) {
                preg_match_all('/:[a-z_]+/', $v, $gotFr);
                preg_match_all('/:[a-z_]+/', $ar[$k], $gotAr);
                $this->assertEqualsCanonicalizing(array_unique($want[0]), array_unique($gotFr[0]), "fr: $k");
                $this->assertEqualsCanonicalizing(array_unique($want[0]), array_unique($gotAr[0]), "ar: $k");
            }
        }
        // Every literal __('…') in the views and app code has a French and Arabic version.
        $files = array_merge(
            iterator_to_array(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS))),
            iterator_to_array(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path(), \FilesystemIterator::SKIP_DOTS))),
        );
        $missing = [];
        foreach ($files as $file) {
            if (! str_ends_with($file, '.php') || str_contains($file, 'Chatbot/ChatTools')) {
                continue;
            }
            $src = file_get_contents($file);
            preg_match_all("/(?:__|trans_choice)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", $src, $m);
            preg_match_all('/<x-stat label="([^"]+)"/', $src, $labels);
            preg_match_all("/#\\[Title\\('([^']+)'\\)\\]/", $src, $titles);
            foreach ([...$m[1], ...$labels[1], ...$titles[1]] as $key) {
                $key = str_replace(["\\'", '\\\\'], ["'", '\\'], $key);
                if ($key !== '' && ! str_starts_with($key, 'notifications.') && ! isset($fr[$key])) {
                    $missing[] = $key;
                }
            }
        }
        $this->assertSame([], array_values(array_unique($missing)), 'Strings without French/Arabic translation');
        foreach (['en', 'fr', 'ar'] as $l) {
            $this->assertSame(array_keys(require lang_path('en/notifications.php')), array_keys(require lang_path("$l/notifications.php")), "notifications.$l");
        }
    }
}
