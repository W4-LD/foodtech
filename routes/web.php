<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DriverLocationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\TrackingController;
use App\Livewire;
use Illuminate\Support\Facades\Route;

// ---- Public / guest ordering
Route::get('/', HomeController::class)->name('home');
Route::get('/menu', Livewire\Menu::class)->name('menu');
Route::get('/order', Livewire\OrderBuilder::class)->name('order.build');
Route::get('/cart', Livewire\CartPage::class)->name('cart');
Route::get('/checkout', Livewire\Checkout::class)->name('checkout');
Route::get('/order/placed/{code}', [TrackingController::class, 'placed'])->name('order.placed');
Route::get('/assistant', Livewire\Chatbot::class)->name('assistant');
Route::get('/plans', Livewire\Plans::class)->name('plans');

// ---- Tracking (secret link, or order code + phone)
Route::get('/track', Livewire\TrackLookup::class)->name('track.lookup');
Route::get('/track/order/{code}', Livewire\TrackOrder::class)->name('track.code');
Route::get('/track/order/{code}/live', [TrackingController::class, 'byCode'])->name('track.code.live');
Route::get('/track/{token}', Livewire\TrackOrder::class)->where('token', '[A-Za-z0-9]{40}')->name('track.show');
Route::get('/track/{token}/live', [TrackingController::class, 'byToken'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1')->name('track.live');

// ---- Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});
Route::post('/locale/{locale}', LocaleController::class)->middleware('throttle:30,1')->name('locale');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---- Registered customers
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/plans/{package}/subscribe', Livewire\Subscribe::class)->name('plans.subscribe');
    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/', Livewire\Account\Dashboard::class)->name('dashboard');
        Route::get('/orders', Livewire\Account\Orders::class)->name('orders');
        Route::get('/orders/{order}', Livewire\TrackOrder::class)->name('orders.show');
        Route::get('/orders/{order}/live', [TrackingController::class, 'byOrder'])->name('orders.live');
        Route::get('/subscriptions', Livewire\Account\Subscriptions::class)->name('subscriptions');
        Route::get('/subscriptions/{subscription}', Livewire\SubscriptionPlanner::class)->name('subscriptions.show');
        Route::get('/saved-meals', Livewire\Account\SavedMeals::class)->name('saved');
        Route::get('/notifications', Livewire\Account\Notifications::class)->name('notifications');
        Route::get('/profile', Livewire\Account\Profile::class)->name('profile');
    });
});

// ---- Kitchen (chefs + admins)
Route::middleware(['auth', 'role:chef,admin'])->prefix('kitchen')->name('kitchen.')->group(function () {
    Route::get('/', Livewire\Kitchen\Board::class)->name('board');
    Route::get('/schedule', Livewire\Kitchen\Schedule::class)->name('schedule');
    Route::get('/stock', Livewire\Kitchen\Stock::class)->name('stock');
});

// ---- Drivers
Route::middleware(['auth', 'role:driver'])->prefix('driver')->name('driver.')->group(function () {
    Route::get('/', Livewire\Driver\Home::class)->name('home');
    Route::get('/deliveries/{assignment}', Livewire\Driver\Delivery::class)->name('delivery');
    Route::post('/deliveries/{assignment}/location', DriverLocationController::class)->middleware('throttle:120,1')->name('location');
});

// ---- Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Livewire\Admin\Dashboard::class)->name('dashboard');
    Route::get('/orders', Livewire\Admin\Orders::class)->name('orders');
    Route::get('/orders/{order}', Livewire\Admin\OrderShow::class)->name('orders.show');
    Route::get('/orders/{order}/live', [TrackingController::class, 'byOrder'])->name('orders.live');
    Route::get('/meals', Livewire\Admin\Meals::class)->name('meals');
    Route::get('/meals/create', Livewire\Admin\MealEditor::class)->name('meals.create');
    Route::get('/meals/{meal}/edit', Livewire\Admin\MealEditor::class)->name('meals.edit');
    Route::get('/ingredients', Livewire\Admin\Ingredients::class)->name('ingredients');
    Route::get('/packages', Livewire\Admin\Packages::class)->name('packages');
    Route::get('/daily-menu', Livewire\Admin\DailyMenu::class)->name('daily-menu');
    Route::get('/subscriptions', Livewire\Admin\Subscriptions::class)->name('subscriptions');
    Route::get('/subscriptions/{subscription}', Livewire\SubscriptionPlanner::class)->name('subscriptions.show');
    Route::get('/customers', Livewire\Admin\Customers::class)->name('customers');
    Route::get('/drivers', Livewire\Admin\Drivers::class)->name('drivers');
    Route::get('/drivers/locations', [TrackingController::class, 'fleet'])->name('drivers.locations');
    Route::get('/reports', Livewire\Admin\Reports::class)->name('reports');
    Route::get('/reports/export', ReportExportController::class)->name('reports.export');
    Route::get('/settings', Livewire\Admin\Settings::class)->name('settings');
});
