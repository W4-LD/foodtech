# FoodTech — Healthy Meal Ordering & Subscriptions (Laravel)

Order healthy meals weighed to the gram, subscribe to 30‑meal plans, and follow the driver live on a map.

**Stack:** Laravel 12 · PHP 8.2+ · MySQL 8 · Blade + Livewire 3 (Alpine) · Tailwind CSS 4 · Laravel Reverb · Leaflet / OpenStreetMap · optional AI API (Anthropic or OpenAI) with a rule-based fallback.

---

## What's inside

| Role | What they can do |
|---|---|
| **Guest** (no account) | Browse the menu, build plates gram by gram (identical plates ×N or each plate different), live price + kcal/protein/carbs/fat, checkout with map pin, delivery instructions and preferred time, pay cash on delivery, track with a private link or order code + phone, cancel while pending. |
| **Customer** | Everything above + dashboard, order history and "order again", live tracking, saved meals, nutrition goals, preferred proteins, excluded ingredients (allergies), default address, notifications, **subscriptions** (account required). |
| **Chef** | Kitchen board (New → Confirmed → Preparing → Ready), accept / reject with reason (admins and the delivery team are notified), subscription prep schedule per date with an ingredient prep list vs. stock, stock workflow (receive, waste, count). |
| **Driver** (mobile-first) | Own deliveries only, on/off duty, acknowledge, open Google Maps / Waze, start delivery (starts sharing the phone's **real GPS**), mark delivered (sharing stops), report a problem, call the customer. |
| **Admin** | KPIs, live order pipeline, orders (status changes, assign/reassign drivers, payments), meals (recipe editor in grams, photo), ingredients & stock, the 3 packages, daily menu for the Standard plan, subscriptions, customers, drivers & staff with a live fleet map, reports + CSV export, settings (open/closed, fees, currency). |

### Meal plans (30 meals each, managed in Admin → Packages)
- **Chef's Daily Choice (Standard)** — pick one of 3 daily options (pre-selected if you don't choose).
- **Customize Plan** — choose days and lunch/dinner, any menu meal per slot, adjust ingredients and grams.
- **Athlete Performance** — build every plate from any ingredients with live nutrition vs. goals.

Each package shows meal count, price, price per meal, features, customization rules, validity and delivery conditions. Meals can be changed until midnight before their delivery day. Every morning at 05:00 the day's plan meals become kitchen orders (prepaid, price 0); empty slots get the day's first chef option.

### Nutrition & ordering assistant (AI with database tools)
- Speaks **Arabic, Moroccan Darija (Arabic or Latin letters), French and English** and answers in the customer's language.
- **Never invents items or prices.** With an AI key, the model can only answer through backend tools (function calling) that read the real database:
  `search_menu`, `get_meal_details`, `list_ingredients`, `calculate_plate`, `fit_meals_to_targets`, `calculate_nutrition_needs`, `list_packages`, `build_meal_plan`, `propose_order`, `get_my_orders`, `get_my_profile` (`app/Services/Chatbot/ChatTools.php`).
- **Needs from stats:** *"100 kg, 182 cm, trains 4×/week"* → BMR (Mifflin‑St Jeor) × activity, daily and per‑meal calories, protein, carbs and fat.
- **Weekly or monthly plans** built from the real FoodTech packs (Standard / Customize / Athlete), with exact grams and macros for every meal, tuned within each ingredient's allowed range.
- **Orders:** the assistant prepares an order proposal with exact totals; it is placed only when the customer presses **Confirm & place order** (cash on delivery, Tangier address). Guests go to checkout. Customers can also fill their Customize/Athlete plan meals from a plan or save the needs as daily goals.
- Works without an AI key (rule-based engine with the same database tools) and falls back automatically if the provider fails.

### Notifications (real time)
Every change — new orders, every status change, courier assignment and acknowledgement, delivery problems, menu/ingredient/package/settings changes, stock adjustments, profile and account changes, subscriptions — creates a **database notification** for the relevant roles (customer, chef, driver, admin) and is pushed live (bell + toast) on the private channel `App.Models.User.{id}`. Notifications are stored language‑neutral and shown in each reader's language. Without Reverb the bell polls every `FOODTECH_NOTIFICATION_POLL` seconds (default 15), so it also works on shared hosting.

### Tangier only
Delivery is limited to **Tangier, Morocco** (`config/foodtech.php` → `delivery.zone`, a polygon). The map is restricted to Tangier and the zone is drawn on it; pins outside are refused in the browser, and checkout, subscriptions, the profile address and the order service all validate the point on the server with a clear message.

### Live courier card
For active orders the customer sees the courier's live position on a map plus a card with their name, vehicle and **Call (`tel:`) / WhatsApp** buttons (also on the tracking page, the customer dashboard and the admin order page). Drivers get the same buttons for the customer.

### Languages
Full **Arabic (right‑to‑left), French and English** interface: pages, errors, validation messages, notifications, emails and catalogue content (meal, ingredient, category and package texts have FR/AR fields in the admin). The language switcher saves the choice in the session and on the user's account; otherwise the browser language is used.

---

## Setup (Windows PowerShell, macOS or Linux)

Requirements: PHP 8.2+ with `pdo_mysql`, `mbstring`, `intl`, `fileinfo`; Composer 2; Node 20+; MySQL 8.

```powershell
git clone -b laravel https://github.com/W4-LD/foodtech.git foodtech-laravel
cd foodtech-laravel

composer install
npm install

copy .env.example .env          # macOS/Linux: cp .env.example .env
php artisan key:generate
```

Create the database (`CREATE DATABASE foodtech CHARACTER SET utf8mb4;`), set `DB_*` in `.env`, then:

```powershell
php artisan migrate --seed
php artisan storage:link
npm run build
```

### Run it

One command starts everything (server, Reverb, scheduler, Vite): `composer run dev`. Or in 4 terminals:

```powershell
php artisan serve            # http://localhost:8000
php artisan reverb:start     # real-time WebSockets on :8080
php artisan schedule:work    # daily subscription orders at 05:00
npm run dev                  # optional: hot reload while editing views
```

No Reverb? Set `BROADCAST_CONNECTION=log` — every live page falls back to polling (kitchen 15 s, tracking 8 s, admin 30 s). A Reverb outage never blocks an order: broadcasting failures are logged and skipped.

### Demo accounts (password: `password`)

| Role | Email |
|---|---|
| Admin | admin@foodtech.test |
| Chef | chef@foodtech.test |
| Driver | driver@foodtech.test, driver2@foodtech.test |
| Customer | customer@foodtech.test |

Change or disable these before going live (Admin → Drivers & staff / Customers).

---

## External services and credentials

| Service | Needed for | Variables |
|---|---|---|
| MySQL | Everything | `DB_*` |
| Laravel Reverb (self-hosted, free) | Instant updates (optional, polling otherwise) | `REVERB_*`, `VITE_REVERB_*` — rebuild assets (`npm run build`) after changing them |
| OpenStreetMap tiles | Maps | none (respect the [tile usage policy](https://operations.osmfoundation.org/policies/tiles/); use a tile provider for heavy traffic) |
| AI API (optional) | Conversational assistant with database tools | `AI_PROVIDER` (`anthropic` or `openai`), `AI_API_KEY`, `AI_MODEL`, `AI_BASE_URL`, `AI_MAX_TOOL_ROUNDS`, `AI_TIMEOUT` |
| SMTP (optional) | Email notifications | `FOODTECH_MAIL_NOTIFICATIONS=true` + `MAIL_*` |

**Driver GPS needs HTTPS.** Browsers only share location on `https://` or `localhost`. To test on a real phone, expose the app over HTTPS (e.g. a tunnel such as ngrok or Cloudflare Tunnel) or deploy it with a certificate.

**Payments:** cash on delivery (orders) and cash/bank transfer (subscriptions) are implemented, with a `payments` table (method, status, reference, paid_at). An online gateway (CMI, Stripe) can be added by creating `online` payments and confirming them from the gateway's webhook.

---

## How it works

### Prices and nutrition
Every ingredient stores price, kcal, protein, carbs and fat **per 100 g** (or **per piece**, with grams per piece for weight). For any amount: `value × amount ÷ base_amount`. A plate = sum of its lines + the meal's preparation fee (or the custom-plate fee). Allowed amounts are limited by each ingredient's min / max / step. When an order is placed, every plate's grams, prices and nutrition are **snapshotted** in `order_items` / `order_item_ingredients`, so later menu changes never alter past orders.

### Order statuses
`Pending → Confirmed → Preparing → Ready → Assigned to driver → Out for delivery → Delivered`, or `Cancelled`. Allowed moves depend on the role (`App\Enums\OrderStatus::transitions()`); updates use optimistic locking so two people can't move the same order at once. Every change is written to `order_status_histories`, broadcast, and notified.

### Stock
Ingredients are reserved when an order is placed (`FOODTECH_STOCK_DEDUCT_ON=placed`, or `confirmed` to deduct when the kitchen accepts) with a conditional decrement that cannot go below zero. Cancelling releases the stock exactly once. Every change is logged in `stock_movements` (order, cancellation, received, waste, count). Low-stock alerts go to admins and chefs.

### Live tracking security
Guests get a 40‑character random token; only its SHA‑256 hash is stored. The public broadcast channel is named after that hash, so knowing the channel requires the link. Lookup by order code also requires the phone number (rate-limited). The driver's position is revealed only while the order is *Out for delivery*, and the server accepts GPS points only from the assigned driver during an active delivery. Kitchen, admin and driver channels are private and role-checked (`routes/channels.php`).

### Code map
```
app/Enums/                 OrderStatus (transitions), RoleName, PackageType
app/Services/Nutrition/    NutritionCalculator, PlateTotals
app/Services/Ordering/     PlateResolver, Cart, OrderService, OrderStatusService, StockService
app/Services/Delivery/     DeliveryService (assign, start, GPS, ETA), Geo
app/Services/Subscriptions SubscriptionService, DailyMenuService
app/Services/Chatbot/      ChatbotService, AiAgent, ChatTools, PlanBuilder, LanguageDetector, RuleBasedParser, MealRecommender
app/Services/Nutrition/    NeedsCalculator (stats → daily and per-meal needs)
app/Notifications/         SystemNotification (database + broadcast, rendered per language)
app/Observers/             AuditObserver (menu, settings, profile and account changes)
app/Support/DeliveryZone   Tangier polygon (server-side geofence)
lang/                      fr.json, ar.json, notifications and validation in en/fr/ar
app/Livewire/              All screens (public, Account, Kitchen, Driver, Admin)
app/Policies/              Order, Subscription, DeliveryAssignment
resources/js/app.js        Echo/Reverb, Leaflet maps, driver GPS sharing
```

---

## Tests

```powershell
php artisan test
```

55 tests / 2,000+ assertions on an in-memory SQLite database. They cover the nutrition math; the full guest flow (builder → cart → checkout → kitchen → admin assignment → driver GPS → live tracking → delivered); identical vs. separately customized plates; gram limits; stock reservation and release; tracking security; role permissions and broadcast channels; the three package rules, the edit cutoff, daily order generation and cancellation; the assistant (Arabic/Darija/French/English, needs from stats, weekly plans, AI tool calls against the database, confirm-only ordering, privacy and fallback); notifications per role and language; the Tangier geofence; the courier card; language switching and RTL; a check that every interface string has French and Arabic text; and resilience when Reverb is down.

## Production checklist
- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, real `REVERB_*` secrets.
- Cron: `* * * * * php /path/artisan schedule:run`.
- Keep `php artisan reverb:start` running (Supervisor/systemd).
- `php artisan config:cache route:cache view:cache` after deploys.
- Replace the demo accounts.
- **Shared hosting (e.g. Hostinger without VPS):** set `BROADCAST_CONNECTION=log` — the bell and tracking fall back to polling; run the scheduler with a cron job; build assets locally (`npm run build`) and upload `public/build`.
