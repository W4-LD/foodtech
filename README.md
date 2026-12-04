# FoodTech Platform

A customizable food ordering platform with three roles: **Customer**, **Chef / Kitchen** and **Admin**.
The centerpiece is the **Custom Meal Builder**: customers build a meal ingredient by ingredient and watch
the price, calories, protein, carbs and fat update in real time. Orders go straight to a live kitchen board.

**One project, one codebase, one database. Phases 1–11 are implemented.**

| Phase | Scope | Where |
| --- | --- | --- |
| 1 | Auth (sessions, Argon2id), roles, RBAC, dashboards | `/login`, `/register`, `/dashboard`, `/kitchen`, `/admin` |
| 2 | Ingredients & categories with price + nutrition; admin management | `/admin/ingredients` |
| 3 | Predefined meals built from ingredients; admin management | `/menu`, `/admin/meals` |
| 4 | Custom Meal Builder: live price, calories, macros; category rules | `/builder` |
| 5 | Cart, customized meals, tax, checkout, order snapshot | `/cart` |
| 6 | Kitchen board: Accept / Reject → Preparing → Ready → Picked up | `/kitchen` |
| 7 | Socket.IO: live orders, live status, notifications | header bell, all live pages |
| 8 | Order history, saved meals, reorder | `/orders`, `/saved-meals` |
| 9 | Inventory: stock in portions, low-stock alerts, availability | `/kitchen/inventory` |
| 10 | Kitchen camera: expiring per-customer tokens, mock live stream | `/kitchen/camera`, order page → `/camera` |
| 11 | Analytics (revenue, orders, popular meals/ingredients) & audit logs | `/admin`, `/admin/audit` |

---

## Technology stack

| Layer | Choice |
| --- | --- |
| Frontend | React 19, TypeScript, Vite 7, Tailwind CSS 4, React Router 7, socket.io-client |
| Backend | Node.js, Express 5, TypeScript, Socket.IO 4 (same port as the API) |
| Database | PostgreSQL + Prisma ORM 7 (`pg` driver adapter, no native query engine) |
| Auth | Server-side sessions in PostgreSQL, opaque token in a signed HTTP-only cookie; sockets use the same cookie |
| Passwords | Argon2id |
| Validation | Zod 4. Schemas **and** price/macro/rule logic live in `shared/` and are used by client and server. |
| Security | Helmet (CSP), CORS allow-list, rate limits, parameterized queries, audit log |

---

## Project structure

```
.
├── client/src/
│   ├── components/   Header, NotificationBell, Modal, FormControls (Select/TextArea/Toggle/Stepper),
│   │                 Nutrition (macro bars), OrderStatus, Charts, MockStream, route guards, …
│   ├── context/      AuthContext, RealtimeContext (Socket.IO), ShopContext (cart, notifications, settings), Toasts
│   ├── hooks/        useAuth, useApiQuery, useCatalog, useRealtime/useSocketEvent, useShop/useMoney, useToast
│   ├── layouts/      AppLayout, AuthLayout, Kitchen/Admin section layouts
│   ├── pages/        Home, Login, Register, Profile, Menu, Builder, Cart, Orders, OrderDetail,
│   │                 SavedMeals, CameraView, Kitchen{Dashboard,Inventory,Camera}, Admin{Dashboard,
│   │                 Ingredients,Meals,OpsPages(orders/users/audit/settings)}
│   ├── services/     apiClient, authService, dashboardService, shopService, staffService
│   └── utils/        access rules, formatting, Zod error helpers
├── server/src/
│   ├── config/       validated env
│   ├── controllers/  auth, catalog, adminCatalog, cart, order, kitchen, account, admin, dashboard
│   ├── middleware/   requireAuth / requireRole, validation, rate limits, error handler
│   ├── realtime/     Socket.IO server (cookie auth, rooms) + typed emit helpers
│   ├── routes/       one router per area (see API below)
│   ├── services/     catalog, meal, cart, order, inventory, notification, savedMeal, camera,
│   │                 analytics, audit, settings, session, auth, user
│   ├── utils/        Prisma client, serializers (DTOs), cookies, tokens, params, AppError
│   └── generated/    Prisma Client (git-ignored; `npm run db:generate`)
├── shared/
│   ├── types/        roles, auth, catalog, orders, features (notifications, inventory, camera,
│   │                 analytics, settings, socket events), API envelopes
│   └── utils/mealMath.ts   computeMealTotals, tax, validateMealSelection (builder rules)
├── prisma/
│   ├── schema.prisma
│   ├── migrations/   one migration per phase
│   └── seed.ts       dev accounts + starter catalog
├── scripts/          smoke-test.mjs (Phase 1) + smoke-phases.mjs (Phases 2–11)
└── prisma.config.ts
```

---

## Environment variables

Copy `.env.example` to `.env` in the project root.

| Variable | Required | Description |
| --- | --- | --- |
| `DATABASE_URL` | yes | `postgresql://USER:PASSWORD@HOST:5432/DB?schema=public` |
| `SESSION_SECRET` | yes | ≥ 32 random characters; signs the session cookie |
| `NODE_ENV` | no | `development` (default), `production`, `test` |
| `PORT` | no | API + Socket.IO port, default `4000` |
| `CLIENT_ORIGIN` | no | Origins allowed by CORS (comma-separated), default `http://localhost:5173` |
| `SESSION_TTL_HOURS` | no | Session lifetime, default `168` (7 days) |
| `TRUST_PROXY` | no | `1` behind a reverse proxy (Replit, Render, Nginx) |
| `AUTH_RATE_LIMIT_MAX` | no | Failed logins / registrations per IP per 15 min, default `20` |
| `API_RATE_LIMIT_MAX` | no | API requests per 15 min per session (per IP when signed out), default `1000` |
| `CAMERA_TOKEN_TTL_MINUTES` | no | Lifetime of a customer's camera link, default `10` |
| `SEED_DEV_PASSWORD` | no | Password for the seeded dev accounts |

Generate a secret: `node -e "console.log(require('crypto').randomBytes(48).toString('hex'))"`

---

## Getting started

**Requirements:** Node.js 20.19+ (or 22.12+), npm 10+, PostgreSQL 14+.

```bash
npm install
cp .env.example .env          # set DATABASE_URL and SESSION_SECRET
npm run db:generate           # Prisma Client → server/src/generated/prisma
npm run db:migrate            # applies prisma/migrations (all phases)
npm run db:seed               # dev accounts + starter menu, stock and settings
npm run dev                   # web http://localhost:5173 · API + sockets http://localhost:4000
```

Create the database first if needed:

```sql
CREATE USER foodtech WITH PASSWORD 'choose-a-password' CREATEDB;
CREATE DATABASE foodtech OWNER foodtech;
```

> **Replit:** add PostgreSQL from the Tools panel (`DATABASE_URL` arrives as a Secret). Add `SESSION_SECRET` as a Secret too, and set `TRUST_PROXY=1`.

### The seed

`npm run db:seed` is safe to rerun.

- The dev accounts are upserted and their passwords reset.
- The **catalog is create-only**: 5 categories, 26 ingredients with per-portion nutrition, 6 menu meals, stock levels and restaurant settings (MAD, 10% tax). Rerunning it never overwrites your edits.
- Nutrition values are typical published figures and are approximate. Review them before production.

### Production

```bash
npm run build
npm run start:prod      # = db:deploy (migrations) → db:bootstrap → start
```

`db:bootstrap` (`prisma/bootstrap.ts`) is production-safe and runs on every start:
- It loads the starter catalog if it's missing. It is create-only, so it never overwrites admin edits.
- It creates the **first admin** from `ADMIN_EMAIL` / `ADMIN_PASSWORD`, but only while the database has no admin. It never resets a password.
- It creates no example accounts. Once the admin exists, you can delete the two variables.

### Deploying to Render (from GitHub)

| Setting | Value |
| --- | --- |
| Runtime | Node |
| Build command | `npm install --include=dev && npm run build` |
| Start command | `npm run start:prod` |
| Env vars | `DATABASE_URL` (Render Postgres **internal** URL), `SESSION_SECRET`, `NODE_ENV=production`, `TRUST_PROXY=1`, `CLIENT_ORIGIN=https://<service>.onrender.com`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` |

- Migrations run at start, not during the build, because Render's build step can't reach the private database network.
- Every push to `main` redeploys automatically.

A single Node process serves the built React app, the REST API and Socket.IO on one port.
Cookies become `__Host-ft_session` + `Secure`, so HTTPS is required.

---

## Development accounts

| Role | Email | Password | Lands on |
| --- | --- | --- | --- |
| ADMIN | `admin@example.com` | `FoodTech#Dev2026` | `/admin` |
| CHEF | `chef@example.com` | `FoodTech#Dev2026` | `/kitchen` |
| CUSTOMER | `customer@example.com` | `FoodTech#Dev2026` | `/dashboard` |

Self-registered accounts are always CUSTOMER. An admin can promote a user to CHEF in **Admin → Users**.

---

## How the main flows work

**Builder → cart → order**
- The builder computes totals and checks category rules in the browser with `shared/utils/mealMath.ts`.
- The server runs the **same functions** again when an item is added to the cart and again at checkout, using live catalog prices and stock. The browser never sends prices.
- Checkout runs in one database transaction: it re-validates everything, reserves stock with conditional updates (two customers racing for the last portion: exactly one wins), snapshots names, prices and macros into the order, and empties the cart.
- Payment is **pay on pickup**. No payment provider is integrated.

**Kitchen workflow**
- Allowed transitions: `PENDING → ACCEPTED | REJECTED`, `ACCEPTED → PREPARING | CANCELLED`, `PREPARING → READY`, `READY → COMPLETED`. Customers can cancel only while an order is `PENDING`.
- Every change is recorded in `order_status_history` and uses an optimistic lock, so two chefs can't double-update an order.
- Rejected or cancelled orders put their stock back.

**Real-time (Socket.IO)**
- Sockets authenticate with the session cookie and join rooms: `user:<id>`, plus `kitchen` (chefs and admins) and `admin`.
- Events: `order:created`, `order:updated`, `notification:new`, `inventory:updated`, `camera:session`.
- Logging out disconnects that session's sockets. A role change forces the user's sockets to reconnect with the new role.

**Inventory**
- Stock is counted in portions per ingredient, with an optional low-stock threshold. Crossing the threshold notifies all chefs and admins.
- Chefs can also switch an ingredient off for the day. The builder and menu show "Sold out" live.

**Kitchen camera**
- A chef starts a LIVE session. A customer whose order is ACCEPTED or PREPARING can request a private token.
- Tokens are random, stored hashed, bound to that user, valid for 10 minutes by default, and capped at 3 active per user.
- The token travels in the URL **fragment** and then an `X-Camera-Token` header, so it never appears in server logs.
- Access ends when the token expires, the order moves on, or the session ends. The page re-checks every 15 s and reacts to socket events.
- The stream is a **clearly labelled simulation**. WebRTC can replace `MockStream` without changing this access model.

**Analytics & audit**
- Revenue counts orders that are not cancelled or rejected. The dashboard shows a per-day series (filled for empty days), orders by status, popular meals, popular ingredients (portions × quantity) and custom vs menu.
- The audit log records sign-ins (including failures), registration and logout, catalog and meal edits, order creation and status changes, inventory updates, role changes, settings changes, camera sessions and token issuance.

---

## API

Every response is `{ "success": true, "data": … }` or `{ "success": false, "message": "…", "errors"?: [{ field, message }] }`.
Malformed ids return 404, never 500. Stack traces are never returned.

| Method & path | Access | Purpose |
| --- | --- | --- |
| `POST /api/auth/register` · `login` · `logout`, `GET /api/auth/me` | public / signed in | Phase 1 auth |
| `GET /api/catalog`, `GET /api/meals`, `GET /api/meals/:id`, `GET /api/settings` | public | Menu, ingredients, settings |
| `POST /api/builder/quote` | public | Server-side totals + rule problems for a selection |
| `GET·DELETE /api/cart`, `POST /api/cart/items`, `PATCH·DELETE /api/cart/items/:id` | CUSTOMER | Cart |
| `POST /api/orders` (checkout), `GET /api/orders`, `GET /api/orders/:id` | CUSTOMER | Orders (own only) |
| `POST /api/orders/:id/cancel`, `POST /api/orders/:id/reorder` | CUSTOMER | Cancel (pending) / reorder |
| `GET·POST /api/saved-meals`, `DELETE /api/saved-meals/:id`, `POST /api/saved-meals/:id/add-to-cart` | CUSTOMER | Saved meals |
| `GET /api/notifications`, `POST /api/notifications/:id/read`, `POST /api/notifications/read-all` | signed in | Notifications |
| `POST /api/camera/tokens`, `GET /api/camera/view` (header `X-Camera-Token`) | CUSTOMER | Camera access |
| `GET /api/kitchen/orders`, `GET /api/kitchen/orders/:id`, `PATCH /api/kitchen/orders/:id/status` | CHEF | Order board |
| `GET /api/kitchen/inventory`, `PATCH /api/kitchen/inventory/:ingredientId` | CHEF | Stock & availability |
| `GET /api/kitchen/camera/session`, `POST /api/kitchen/camera/sessions`, `POST …/sessions/:id/end` | CHEF | Camera sessions |
| `GET /api/admin/catalog`, `POST·PUT·DELETE /api/admin/categories[/:id]`, `…/ingredients[/:id]` | ADMIN | Phase 2 management |
| `GET·POST /api/admin/meals`, `PUT·DELETE /api/admin/meals/:id` | ADMIN | Phase 3 management |
| `GET /api/admin/users`, `PATCH /api/admin/users/:id/role` | ADMIN | Users & roles |
| `GET /api/admin/orders`, `GET /api/admin/analytics?days=7\|30\|90`, `GET /api/admin/audit-logs` | ADMIN | Phase 11 |
| `GET·PUT /api/admin/settings` | ADMIN | Restaurant name, currency, tax, accepting orders |
| `GET /api/customer/dashboard`, `/api/kitchen/dashboard`, `/api/admin/dashboard` | per role | Dashboards |

**ADMIN passes every role check.** The same rules guard the frontend routes (`client/src/App.tsx`, `utils/access.ts`); the API enforces them regardless.

---

## Database

21 tables, with one migration per phase in `prisma/migrations/`:

- **Phase 1:** `users`, `sessions`
- **Phase 2:** `ingredient_categories`, `ingredients`
- **Phase 3:** `meals`, `meal_ingredients`
- **Phase 5:** `cart`, `cart_items`, `cart_item_ingredients`, `orders`, `order_items`, `order_item_ingredients`, `order_status_history`, `restaurant_settings`
- **Phase 7:** `notifications`
- **Phase 8:** `saved_meals`, `saved_meal_ingredients`
- **Phase 9:** `inventory`
- **Phase 10:** `kitchen_sessions`, `camera_access_tokens`
- **Phase 11:** `audit_logs`

Conventions:
- UUID primary keys and snake_case columns.
- **Money as integer cents**; nutrition as double precision per portion.
- Orders keep a snapshot of every line, so catalog edits never change history. Deleting an ingredient sets `ingredient_id` to NULL on past order lines.

Schema change workflow: edit `prisma/schema.prisma` → `npm run db:migrate -- --name what_changed` → `npm run db:generate`.

---

## Testing

With the dev server running and the database seeded:

```bash
npm run test:smoke                   # 154 API checks across all 11 phases, incl. live sockets
npm run test:smoke -- --rate-limit   # also trips the login rate limit (locks your IP for 15 min)
```

- The smoke test creates throwaway users and orders, then restores the stock levels it changes.
- It registers several users per run. If you run it many times within 15 minutes, raise `AUTH_RATE_LIMIT_MAX` in your local `.env`.
