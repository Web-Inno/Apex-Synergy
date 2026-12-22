# Apex Synergy (HuHu Food Delivery) — Complete QA Workflow & Step-by-Step Testing Guide

This document is the complete **functional, workflow, and UI testing guide** for QA testers covering all **3 primary user roles**:

1. **Customer** (`/dashboard`, `/customer/*`)
2. **Restaurant Partner** (`/restaurant/dashboard`, `/partner/*`)
3. **Delivery Partner (Rider)** (`/delivery/*`, `/rider/*`)

Plus **Public Website**, **Authentication / OTP**, **Cross-Role End-to-End Order Lifecycle**, and **Security / RBAC** checks.

---

## 1. Local Environment Setup

Run these commands from the project root (`Apex-Synergy`):

```powershell
# 1. Install PHP & Node dependencies (first time or after pulling main)
composer install
npm ci

# 2. Seed local demo accounts, restaurants, menus, orders, and rider data
php artisan migrate
php artisan db:seed

# 3. Clear caches if needed
php artisan optimize:clear
```

Start the servers in **two PowerShell terminals**:

```powershell
# Terminal 1 — Laravel backend
php artisan serve

# Terminal 2 — Vite frontend assets (Tailwind, Alpine, Leaflet maps)
npm run dev
```

Application Base URL: **`http://localhost:8000`**

---

## 2. Verified Seeded Test Accounts

All seeded accounts below are created by `DatabaseSeeder` (`local` / `testing` environment):

| Role | Email | Password | Landing URL After Login | Notes / Seeded Data |
|---|---|---|---|---|
| **Customer** | `test@example.com` | `password` | `/dashboard` | Verified customer; saved Yangon address (`Home`), seeded order `ORD-DEMO-000001` |
| **Restaurant Partner** | `golden-bowl@example.test` | `Str0ng!Pass1` | `/restaurant/dashboard` | Approved **Golden Bowl Noodle House**; online branch **Golden Bowl Kamayut**, active Growth subscription, approved menu items (`Shan Noodles`, `Mohinga`, `Iced Milk Tea`) |
| **Restaurant Partner #2** | `river-breeze@example.test` | `Str0ng!Pass1` | `/restaurant/dashboard` | Approved **River Breeze Tea Room**; online branch **River Breeze Sanchaung** |
| **Restaurant Partner #3** | `saffron-corner@example.test` | `Str0ng!Pass1` | `/restaurant/dashboard` | Approved **Saffron Corner Kitchen**; online branch **Saffron Corner Bahan** |
| **Delivery Partner (Rider)** | `biker@apexsynergy.test` | `password` | `/delivery/dashboard` | Approved KYC (`motorcycle`, `YGN-DEMO-01`), `available`, seeded Yangon GPS & Delivery `#1` |
| **Admin** *(for dispatch/approvals)* | `admin@apexsynergy.test` | `password` | `/admin/dashboard` | Full platform admin permissions (used in End-to-End dispatch tests) |

### Important: How Email OTP Login Works Locally

All role logins use **2-step Email OTP verification** after entering email & password. When `.env` has `MAIL_MAILER=log`, the 6-digit code is written to `storage/logs/laravel.log`.

Run this command in PowerShell right after submitting the login form to get the latest 6-digit OTP:

```powershell
Get-Content storage\logs\laravel.log -Tail 60 | Select-String -Pattern '\b\d{6}\b'
```

### Important: SMS OTP Requirement Notice

Actions that send an **SMS OTP** (Customer checkout phone verification, Account phone verification, or registering a brand-new Delivery Partner) require an SMS provider configured in `.env` (`SMS_DRIVER=textbee` with `TEXTBEE_API_KEY`/`TEXTBEE_DEVICE_ID`, or `SMS_DRIVER=webhook` with `SMS_WEBHOOK_URL`).
If `SMS_DRIVER` is unset or `unavailable`, those actions intentionally return:
> `SMS delivery provider is not configured.`

*(Email OTP login does **not** require SMS and works out of the box with `MAIL_MAILER=log`.)*

---

## 3. Master Platform Workflow (All 3 Roles Connected)

```mermaid
flowchart LR
    PUB["Public Website<br/>Browse Restaurants"] --> CUST_REG["Customer Login / Register"]
    CUST_REG --> CUST_BROWSE["Customer Browses Restaurant & Branch Menu"]
    CUST_BROWSE --> CART["Customer Adds Items to Single-Branch Cart"]
    CART --> CHECKOUT["Customer Checkout & Place Order<br/>(Address + Payment + Phone OTP)"]
    CHECKOUT --> REST_ORD["Restaurant Partner Sees Incoming Order<br/>(pending)"]
    REST_ORD --> REST_FLOW["Restaurant Accepts -> Preparing -> Ready for Pickup"]
    REST_FLOW --> DISPATCH["Admin Dispatches / Offers Order to Nearby Riders"]
    DISPATCH --> RIDER_OFFER["Delivery Partner Receives Dispatch Offer"]
    RIDER_OFFER --> RIDER_TRIP["Rider Accepts -> Picked Up -> On The Way -> Delivered<br/>(Live GPS Tracking Active)"]
    RIDER_TRIP --> CUST_TRACK["Customer Tracks Live Map & Order Timeline"]
    RIDER_TRIP --> DONE["Order Completed"]
    DONE --> REVIEW["Customer Submits Restaurant Review"]
    DONE --> EARN["Restaurant & Rider Earnings Updated"]
```

---

## 4. Public Website & Error Pages Testing (Guest / No Login)

Test while **logged out** (Incognito window recommended):

| Step | URL | What to Test & Expected Result |
|---|---|---|
| 4.1 | `http://localhost:8000/` | Landing page loads with navbar, hero, sections, and no console errors. |
| 4.2 | `http://localhost:8000/restaurants` | Public restaurant directory displays approved restaurants; cuisine filters & search work. |
| 4.3 | `http://localhost:8000/restaurants/golden-bowl-noodle-house` | Restaurant detail shows approved online branch (`Golden Bowl Kamayut`) and menu items (`Shan Noodles`, `Mohinga`, `Iced Milk Tea`). |
| 4.4 | `http://localhost:8000/about-us` | About Us page renders CMS/public content properly. |
| 4.5 | `http://localhost:8000/contact-us#contact` | Contact Us page scrolls cleanly to `#contact` section. |
| 4.6 | **Navbar Regression Test** | Open `/contact-us#contact` → click **Restaurants** (`/restaurants`) → click **Contact Us** → verify URL goes to `/contact-us#contact` (NOT `/restaurants#contact`). Repeat on mobile menu. |
| 4.7 | `http://localhost:8000/privacy-policy` & `/terms-and-conditions` | Policy pages render cleanly. |
| 4.8 | `http://localhost:8000/this-page-does-not-exist` | Branded **404 Page Not Found** renders with HTTP `404`, Back to Home, Browse Restaurants, and Go Back buttons. |

---

## 5. Role 1: Customer — Workflow & Step-by-Step Testing

**Login as:** `test@example.com` / `password` → enter Email OTP from `laravel.log` → redirects to `/dashboard`.

### Customer Workflow
`Login → Dashboard → Browse Restaurants → Restaurant Menu → Add to Cart → Manage Cart → Saved Addresses → Checkout & Place Order → Track Order / Cancel Order → Order History → Submit Review → Favourites → Profile & Security`

### Customer URL Reference (16 Pages + Dashboard)

| Page | URL | Route Name |
|---|---|---|
| Dashboard | `/dashboard` (`/customer/dashboard` redirects here) | `dashboard` / `customer.dashboard` |
| Browse Restaurants | `/customer/restaurants` | `customer.restaurants.index` |
| Restaurant & Menu | `/customer/restaurants/{slug}` | `customer.restaurants.show` |
| Shopping Cart | `/customer/cart` | `customer.cart.index` |
| Orders List | `/customer/orders` | `customer.orders.index` |
| Checkout (Create Order) | `/customer/orders/create` | `customer.orders.create` |
| Order Detail & Live Tracking | `/customer/orders/{order}` | `customer.orders.show` |
| Saved Addresses | `/customer/addresses` | `customer.addresses.index` |
| Add Address | `/customer/addresses/create` | `customer.addresses.create` |
| Address Detail | `/customer/addresses/{address}` | `customer.addresses.show` |
| Edit Address | `/customer/addresses/{address}/edit` | `customer.addresses.edit` |
| Favourite Restaurants | `/customer/favourites` | `customer.favourites.index` |
| Profile Overview | `/customer/profile` | `customer.profile.show` |
| Edit Profile | `/customer/profile/edit` | `customer.profile.edit` |
| My Reviews | `/customer/reviews` | `customer.reviews.index` |
| Write Review | `/customer/reviews/create` | `customer.reviews.create` |

### Step-by-Step Customer Test Cases

- [ ] **C1 — Dashboard (`/dashboard`)**
  - Verify greeting, active order summary, quick links to Restaurants, Cart, Orders, Addresses, Favourites, and Profile.
  - Verify `/customer/dashboard` redirects cleanly to `/dashboard`.
- [ ] **C2 — Restaurant Discovery (`/customer/restaurants`)**
  - Search by restaurant name (e.g., `Golden Bowl`) and filter by cuisine (`Myanmar`, `Thai`, etc.).
  - Toggle the **Favourite** heart button on a restaurant; verify state updates immediately.
- [ ] **C3 — Restaurant Detail & Menu (`/customer/restaurants/golden-bowl-noodle-house`)**
  - Confirm **Golden Bowl Kamayut** branch is selected and menu categories (`Noodles`, `Drinks`) load.
  - Open **Shan Noodles**, choose a variant (`Regular` 4,500 MMK or `Large` 6,000 MMK), set quantity, and click **Add to Cart**.
  - Test single-branch cart rule: navigate to `/customer/restaurants/river-breeze-tea-room` and try adding an item while Golden Bowl items are in the cart — confirm the app enforces single-branch cart behavior cleanly (prompts/errors rather than silently mixing branches).
- [ ] **C4 — Shopping Cart (`/customer/cart`)**
  - Increase and decrease item quantity; verify subtotal updates from backend response.
  - Remove one item; verify cart refreshes.
  - Test **Clear Cart** (then re-add items before Checkout test).
- [ ] **C5 — Saved Addresses CRUD (`/customer/addresses`)**
  - Confirm seeded `Home` address (`Kamayut, Yangon`) appears with `Default` badge.
  - Click **Add Address** (`/customer/addresses/create`), create a new address with Yangon coordinates (`16.8120`, `96.1480`), and save.
  - Open **View** (`/customer/addresses/{id}`) and **Edit** (`/customer/addresses/{id}/edit`), update delivery instructions, and save.
  - Test **Set as Default** and **Delete** on the test address.
- [ ] **C6 — Checkout & Place Order (`/customer/orders/create`)**
  - Select a saved address OR fill manual recipient name, phone, address, and GPS coordinates.
  - Select a payment method (`Cash on Delivery`, `KBZPay`, `WavePay`, `AYA Pay`, or `Bank Transfer`).
  - **Phone OTP Verification Check:** If your delivery contact phone is not yet SMS-verified, the checkout requires verifying it via SMS OTP (`POST /orders/phone-otp` & `/orders/phone-otp/verify`). *(Requires configured `SMS_DRIVER` in `.env`.)*
  - Submit **Place Order** and confirm redirect/link to the newly created order detail page and that the cart is emptied.
- [ ] **C7 — Orders List, Order Detail & Live Tracking (`/customer/orders` & `/customer/orders/{order}`)**
  - Open `/customer/orders` and verify seeded order `ORD-DEMO-000001` (and any newly placed orders) appear with status badges and totals.
  - Open `/customer/orders/{id}` for `ORD-DEMO-000001`:
    - Verify items list, subtotal, delivery fee, payment method, and status timeline.
    - Verify the **Live Tracking Map** (Leaflet) displays Pickup Branch pin, Customer Dropoff pin, and Rider live pin/route breadcrumbs.
  - On a newly placed `pending` order, test **Cancel Order** (`POST /orders/{order}/cancel`) and confirm status transitions to `cancelled`.
- [ ] **C8 — Favourites (`/customer/favourites`)**
  - Confirm restaurants favourited in **C2** appear here.
  - Remove a restaurant from favourites and verify the list updates (and empty state renders when none remain).
- [ ] **C9 — Reviews (`/customer/reviews` & `/customer/reviews/create`)**
  - View existing reviews on `/customer/reviews`.
  - On `/customer/reviews/create`, select a **delivered** order, pick star rating (1–5) + comment, and submit (`POST /orders/{order}/review`).
  - Confirm duplicate review on the same order or reviewing a non-delivered order is rejected gracefully by backend validation.
- [ ] **C10 — Customer Profile (`/customer/profile` & `/customer/profile/edit`)**
  - Verify name, email, phone, and verification badges.
  - Update display name (`PATCH /profile`), verify feedback, and test password validation (`PUT /password`).

---

## 6. Role 2: Restaurant Partner — Workflow & Step-by-Step Testing

**Login as:** `golden-bowl@example.test` / `Str0ng!Pass1` → enter Email OTP from `laravel.log` → redirects to `/restaurant/dashboard`.

### Restaurant Partner Workflow
`Login → Restaurant Dashboard → Accept Content Policy (if pending) → Manage Branches (Status, Hours, Menu Overrides) → Manage Menu (Categories, Items, Add-on Groups, Resubmission) → Process Incoming Orders → Manage Subscriptions → View Earnings, Reviews & Profile`

### Restaurant Partner URL Reference (17 Pages)

| Page | URL | Route Name |
|---|---|---|
| Dashboard | `/restaurant/dashboard` (or `/partner/dashboard`) | `restaurant.dashboard` / `restaurant.pages.dashboard` |
| Incoming Orders | `/partner/orders` | `restaurant.pages.orders.index` |
| Order Detail | `/partner/orders/{order}` | `restaurant.pages.orders.show` |
| Menu Management | `/partner/menu` | `restaurant.pages.menu.index` |
| Create Menu Item | `/partner/menu/create` | `restaurant.pages.menu.create` |
| Menu Item Detail | `/partner/menu/{menuItem}` | `restaurant.pages.menu.show` |
| Edit Menu Item | `/partner/menu/{menuItem}/edit` | `restaurant.pages.menu.edit` |
| Branches List | `/partner/branches` | `restaurant.pages.branches.index` |
| Create Branch | `/partner/branches/create` | `restaurant.pages.branches.create` |
| Branch Detail & Menu Overrides | `/partner/branches/{branch}` | `restaurant.pages.branches.show` |
| Edit Branch | `/partner/branches/{branch}/edit` | `restaurant.pages.branches.edit` |
| Subscriptions | `/partner/subscriptions` | `restaurant.pages.subscriptions.index` |
| Subscription Detail | `/partner/subscriptions/{subscription}` | `restaurant.pages.subscriptions.show` |
| Earnings | `/partner/earnings` | `restaurant.pages.earnings.index` |
| Reviews | `/partner/reviews` | `restaurant.pages.reviews.index` |
| Restaurant Profile | `/partner/profile` | `restaurant.pages.profile.show` |
| Edit Account Settings | `/partner/profile/edit` | `restaurant.pages.profile.edit` |

### Step-by-Step Restaurant Partner Test Cases

- [ ] **R1 — Restaurant Dashboard (`/restaurant/dashboard`)**
  - Verify approval badge (`Approved`), active subscription badge (`Growth`), KPI summary cards (incoming orders, active menu items, online branches, earnings), and sidebar navigation.
  - Check **Merchant Content Policy** status/acceptance modal if unaccepted.
- [ ] **R2 — Menu Categories & Add-on Groups (`/partner/menu`)**
  - Click **New Category** modal → create a category (e.g., `Sides`) → verify it appears in the category list.
  - Edit the category name/sort order via modal; delete a test empty category via confirmation modal.
  - Create an **Add-on Group** (e.g., `Extra Toppings` with options like `Fried Egg +500 MMK`) and attach it to a menu item.
- [ ] **R3 — Menu Items CRUD & Moderation (`/partner/menu/create`, `show`, `edit`)**
  - Open `/partner/menu/create`, create a new item (name, category, base price, prep time, optional variants & image).
  - Verify the new item appears with `pending` moderation status (awaiting Admin moderation).
  - Open `/partner/menu/{id}` (detail) and `/partner/menu/{id}/edit`, update price/description/availability, and save.
  - If an Admin rejects an item in moderation, verify the **Resubmit for Review** action (`POST /restaurant/menu-items/{id}/resubmit`) works cleanly.
  - Test deleting a test menu item via confirmation modal.
- [ ] **R4 — Branch Management (`/partner/branches`, `create`, `show`, `edit`)**
  - Verify seeded branch **Golden Bowl Kamayut** is listed as `approved` and `online`.
  - Click **Change Operating Status** modal → toggle between `online`, `busy`, and `offline` → verify badge updates and persists on reload (return to `online` when done).
  - Open **Edit Operating Hours** modal → modify opening/closing times for a weekday → save (`PUT /restaurant/branches/{id}/hours`).
  - Open `/partner/branches/{id}` → test **Branch Menu Override** (override availability or custom branch price for a menu item via `PUT /restaurant/branches/{branch}/menu-items/{menuItem}`).
  - Test creating a second branch at `/partner/branches/create` (verify plan branch-limit enforcement if exceeded).
- [ ] **R5 — Incoming Orders Lifecycle (`/partner/orders` & `/partner/orders/{order}`)**
  - Filter orders by status tabs (`Pending`, `Preparing`, `Ready`, `Completed`, `All`).
  - Open an order detail at `/partner/orders/{id}` and verify customer items, variants, notes, subtotal, and order timeline.
  - On a `pending` order, test **Accept Order** confirmation modal (`accepted`), then progress to **Preparing** (`preparing`), then **Ready for Pickup** (`ready_for_pickup`).
  - On another `pending` test order, test **Reject / Cancel Order** modal with required remarks.
- [ ] **R6 — Subscriptions (`/partner/subscriptions` & `/partner/subscriptions/{id}`)**
  - Confirm active `Growth` plan details (`max_branches`, `max_menu_items`, `starts_at`, `ends_at`) load correctly.
  - Compare available subscription plans and test submitting a new plan request via confirmation modal (new subscriptions start pending Admin activation).
- [ ] **R7 — Earnings, Reviews & Profile (`/partner/earnings`, `/partner/reviews`, `/partner/profile`, `/partner/profile/edit`)**
  - Verify `/partner/earnings` displays real order totals, commission amounts, and net restaurant earnings from `GET /restaurant/earnings`.
  - Verify `/partner/reviews` loads verified customer reviews for `golden-bowl-noodle-house`.
  - Verify `/partner/profile` displays restaurant profile & KYC status; test account name/email/password edits at `/partner/profile/edit`.

---

## 7. Role 3: Delivery Partner (Rider) — Workflow & Step-by-Step Testing

**Login as:** `biker@apexsynergy.test` / `password` → enter Email OTP from `laravel.log` → redirects to `/delivery/dashboard`.

### Delivery Partner Workflow
`Login → Rider Hub Dashboard → Set Availability (Available) → Start Live GPS Tracking → Receive Dispatch Offer → Accept Offer → Trip Milestones (Accepted → Picked Up → On The Way → Delivered / Failed) → View Earnings → Notifications, Profile & Support`

### Delivery Partner URL Reference (12 Pages)

| Page | URL | Route Name |
|---|---|---|
| Rider Hub (Dashboard) | `/delivery/dashboard` | `delivery.dashboard` |
| Location Tracking Cockpit | `/rider/tracking` | `rider.tracking` |
| Dispatch Requests (Offers) | `/delivery/requests` | `delivery.requests.index` |
| Offer Detail | `/rider/requests/{deliveryRequest}` | `rider.requests.show` |
| My Deliveries | `/delivery/deliveries` | `delivery.deliveries.index` |
| Delivery Trip Detail & Map | `/rider/deliveries/{delivery}` | `rider.deliveries.show` |
| Rider Earnings | `/delivery/earnings` | `delivery.earnings` |
| Rider Reviews | `/rider/reviews` | `rider.reviews.index` |
| Rider Profile | `/rider/profile` | `rider.profile.show` |
| Edit Account Settings | `/rider/profile/edit` | `rider.profile.edit` |
| Notifications | `/rider/notifications` | `rider.notifications.index` |
| Rider Support Tickets | `/rider/support` | `rider.support.index` |

### Step-by-Step Delivery Partner Test Cases

- [ ] **D1 — Rider Hub Dashboard (`/delivery/dashboard`)**
  - Verify exact heading **Rider Hub**, KYC badge (`Approved`), and availability pill.
  - Click **Available**, **Busy**, and **Offline** buttons → verify `PATCH /delivery/availability` returns `200` and state persists after refreshing (`F5`). Leave on **Available**.
  - Check KPI cards (`Pending Offers`, `Active Deliveries`, `Completed Trips`, `Total Earnings`), active trip card, and dispatch queue preview.
- [ ] **D2 — Live GPS Tracking Cockpit (`/rider/tracking`) — Priority Feature**
  - **No Auto-Start Check:** Confirm GPS tracking does **not** start automatically when the page loads.
  - **Simulate Accurate GPS on Windows PC:**
    1. Open DevTools (`F12`) → press `Ctrl+Shift+P` → type **`Show Sensors`**.
    2. Under **Location**, choose **Other** and enter Yangon coordinates (e.g., `16.8145`, `96.1445`, accuracy `<= 150`).
    3. Click **Start GPS Tracking** and grant browser location permission.
  - Verify `POST /delivery/location` fires **at most once every 5 seconds** (backend throttle `30/min`), returns `200`, updates latitude/longitude/accuracy readouts, and moves the **Leaflet map** rider pin.
  - Change DevTools Sensors coordinates by `> 30m` (e.g., `16.8152`, `96.1452`) and confirm a new breadcrumb is recorded (`breadcrumb_recorded: true`).
  - **Low-Accuracy Guard:** Set accuracy to `350` in Sensors → confirm UI rejects/skips sending (`> 200m` accuracy guard).
  - **Offline Auto-Stop Guard:** Switch availability to **Offline** (when no active delivery is running) → confirm GPS tracking stops automatically.
  - **Permission Denied Guard:** Block location permission in browser site settings → click **Start GPS Tracking** → confirm clean error banner appears without page crash.
- [ ] **D3 — Dispatch Requests (`/delivery/requests` & `/rider/requests/{id}`)**
  - Switch between **Pending Offers** and **Offer History** tabs.
  - Toggle **Auto-Poll: On (20s)** and test **Refresh Offers**.
  - Confirm **customer PII privacy**: pending offers show pickup branch + delivery fee only, never customer name/phone/address before acceptance.
  - With a live offer (see Cross-Role E2E below), verify live countdown timer, open **Offer Details** (`/rider/requests/{id}`), and test **Accept Offer** / **Decline** confirmation modals.
  - Open `/rider/requests/99999` → verify clean **"Dispatch offer not found"** empty state (no foreign data leaked).
- [ ] **D4 — My Deliveries & Trip Detail (`/delivery/deliveries` & `/rider/deliveries/1`)**
  - Test **Active / Delivered / Failed / All Trips** filter tabs and search input (order number, branch, address).
  - Open `/rider/deliveries/1` (seeded Delivery `#1`):
    - Verify 5-stage progress stepper (`Assigned → Accepted → Picked Up → On The Way → Delivered`).
    - Verify **Leaflet map** shows Pickup Branch pin, Customer Dropoff pin, Rider live pin, and breadcrumbs.
    - Verify **Navigate to Pickup** & **Navigate to Dropoff** Google Maps links open correctly, and customer phone `tel:` button works.
  - Test strictly valid lifecycle transitions on an active delivery:
    `assigned` → **Accept Assignment** → **Mark Picked Up** → **Start On The Way** → **Mark Delivered** (confirmation modal with optional remarks).
  - On another active test delivery, test **Mark Failed** confirmation modal with failure remarks and confirm status becomes `failed` (terminal).
  - Open `/rider/deliveries/99999` → verify clean **"Delivery trip not found"** state.
- [ ] **D5 — Rider Earnings (`/delivery/earnings`)**
  - Verify the 4 KPI cards (`Completed Trips`, `Total Earnings`, `Distance Covered`, `Cash Collected (COD)`) match `GET /delivery/earnings`.
  - Verify completed trips appear in the **Completed Trip Breakdown** table with per-trip earning, distance, distance source, and COD amount.
  - Confirm the honest notice explaining that settlement/withdrawal history is currently admin-managed.
- [ ] **D6 — Rider Reviews (`/rider/reviews`)**
  - Confirm clean **"Rider reviews are not yet available"** empty/unavailable state (zero fake stars, counts, or reviews).
- [ ] **D7 — Rider Profile & Edit Settings (`/rider/profile` & `/rider/profile/edit`)**
  - On `/rider/profile`: confirm account details, KYC status (`Approved`), vehicle type (`motorcycle`), plate (`YGN-DEMO-01`), document-on-file status pills, and read-only partner notice.
  - On `/rider/profile/edit`:
    - Update **Full Name** (`PATCH /profile`) and confirm success banner.
    - Test **Change Password** validation (`PUT /password`) with wrong current password → confirm inline error under Current Password.
    - Check **Phone Verification (SMS OTP)** form behavior *(requires configured `SMS_DRIVER` to deliver real SMS)*.
- [ ] **D8 — Notifications (`/rider/notifications`)**
  - Toggle **All Alerts / Unread Only**, test **Refresh**, **Mark Read**, and **Mark All Read**.
- [ ] **D9 — Support Tickets (`/rider/support`)**
  - Click **New Support Ticket** → enter Subject, Priority (`High`), optionally select a Related Order from dropdown, enter Description → submit (`POST /support-tickets`).
  - Confirm ticket appears immediately in the list with `open` status.
  - Send a follow-up message in the ticket's **Reply** box (`POST /support-tickets/{id}/reply`) and verify it appears in the conversation thread.

---

## 8. Cross-Role End-to-End Integration Test (Full Order Lifecycle)

Use **3 browser profiles** (or Normal + Incognito + Second Browser) simultaneously:

1. **Delivery Partner (`biker@apexsynergy.test`):**
   - Go to `/rider/tracking`, set status to **Available**, enable DevTools Sensors at `16.8180, 96.1380` (near Golden Bowl Kamayut), and click **Start GPS Tracking**.
2. **Customer (`test@example.com`):**
   - Go to `/customer/restaurants/golden-bowl-noodle-house` → add **Shan Noodles (Large)** to Cart → go to `/customer/orders/create` → select `Home` address + `Cash on Delivery` → place order *(note the Order Number & ID)*.
3. **Restaurant Partner (`golden-bowl@example.test`):**
   - Go to `/partner/orders` → open the new `pending` order → click **Accept Order** → update to **Preparing** → update to **Ready for Pickup**.
4. **Admin (`admin@apexsynergy.test`):**
   - Dispatch or offer the ready order to nearby riders (`POST /admin/orders/{order}/dispatch` or `offer-delivery` / `assign-delivery`).
5. **Delivery Partner (`biker@apexsynergy.test`):**
   - Go to `/delivery/requests` → verify the offer appears with pickup branch & fee (no customer PII) → click **Accept Offer**.
   - Go to `/delivery/deliveries` → open **Trip Details & Map** → progress `Accepted` → `Picked Up` → `On The Way`.
   - Move coordinates slightly in DevTools Sensors while tracking is active.
6. **Customer (`test@example.com`):**
   - Open `/customer/orders/{order}` → refresh/watch live map → confirm Rider marker moves along the route and status shows `On The Way`.
7. **Delivery Partner (`biker@apexsynergy.test`):**
   - Click **Mark Delivered** → enter optional completion note → confirm.
   - Open `/delivery/earnings` → verify **Completed Trips**, **Total Earnings**, **Distance Covered**, and **Cash Collected (COD)** incremented.
8. **Customer (`test@example.com`):**
   - Refresh `/customer/orders/{order}` → confirm status is `Delivered` (and COD payment marked paid).
   - Go to `/customer/reviews/create` → submit a 5-star review for the delivered order.
9. **Restaurant Partner (`golden-bowl@example.test`):**
   - Open `/partner/reviews` → confirm the new customer review appears.
   - Open `/partner/earnings` → confirm the completed order is reflected in earnings.

---

## 9. Security, RBAC & Responsive QA Checklist

### Access Control & Data Isolation
- [ ] **Guest Redirects (`302`):** While logged out, visiting `/dashboard`, `/customer/orders`, `/restaurant/dashboard`, `/partner/menu`, `/delivery/dashboard`, or `/rider/tracking` redirects to `/login`.
- [ ] **Cross-Role Blocking (`403`):**
  - Customer visiting `/partner/orders` or `/rider/tracking` → **403 Forbidden**.
  - Restaurant Partner visiting `/customer/orders` or `/rider/tracking` → **403 Forbidden**.
  - Delivery Partner visiting `/customer/orders` or `/partner/menu` → **403 Forbidden**.
- [ ] **Cross-User Ownership Protection (`403` / Safe Empty State):**
  - Customer opening another customer's `/customer/orders/{other_id}` or `/customer/addresses/{other_id}` → **403 Forbidden**.
  - Restaurant Partner opening another restaurant's `/partner/orders/{other_id}`, `/partner/menu/{other_id}`, or `/partner/branches/{other_id}` → **403 / 404**.
  - Delivery Partner opening a non-owned `/rider/requests/{other_id}` or `/rider/deliveries/{other_id}` → safe "Not found" state (zero foreign data exposed).
- [ ] **Existing JSON API Compatibility:** Requests with header `Accept: application/json` to `/restaurants`, `/cart`, `/orders`, `/restaurant/orders`, `/delivery/requests`, `/delivery/deliveries`, and `/delivery/earnings` still return JSON (not HTML).

### UI, Mobile & Console Checks
- [ ] **Responsive Breakpoints:** Test at Desktop (`1440px`), Tablet (`768px`), and Mobile (`390px` — iPhone 14):
  - No horizontal page overflow.
  - Mobile sidebar drawer opens, locks body scroll, and closes via backdrop click, `Escape` key, or nav link click.
  - Delivery mobile bottom nav (`Hub`, `GPS`, `Offers`, `Trips`, `Pay`) stays reachable with one thumb.
- [ ] **Browser Console (`F12`):** Zero uncaught JavaScript errors or broken asset `404`s.
- [ ] **Visual Consistency:** No raw text emojis in Restaurant Partner or Delivery Partner interfaces (clean inline SVG icons throughout).

---

## 10. Known Local Environment Notes & Expected Limitations

| Area | Expected Behavior in Local Dev |
|---|---|
| **Desktop PC GPS Accuracy** | Windows PCs lack GPS chips; Wi-Fi/IP geolocation often has `> 200m` accuracy and is rejected by `LOCATION_MAX_ACCURACY_METERS=200`. Use Chrome/Edge DevTools **Sensors** or a smartphone over HTTPS to test exact GPS updates. |
| **WebSockets vs Polling** | When `.env` has `BROADCAST_CONNECTION=log` and no `VITE_REVERB_APP_KEY`, realtime badges honestly show **Manual / Polling Mode** instead of pretending WebSockets are connected. |
| **SMS OTP** | Delivery Partner self-registration and checkout/account phone OTP require `SMS_DRIVER=textbee` or `SMS_DRIVER=webhook` in `.env`. Without it, `SMS delivery provider is not configured.` is expected. |
| **Rider Reviews (`/rider/reviews`)** | Backend does not yet have a delivery-partner reviews API; page intentionally shows an honest unavailable state (no fake data). |
| **Rider Payout/Settlement History** | Settlements are currently admin-only; `/delivery/earnings` displays verified earnings totals + completed trips breakdown and a clear notice for settlements. |
| **Rider Vehicle / KYC Edits** | Vehicle details and KYC documents are admin-verified read-only records; riders use `/rider/support` to request updates. |

---

## 11. Bug Report Template (For QA Tester)

When reporting an issue, please include:

```markdown
**Role & Account:** (e.g., Delivery Partner — biker@apexsynergy.test)
**Page URL:** (e.g., http://localhost:8000/rider/tracking)
**Device / Viewport:** (e.g., Desktop Chrome 1440px / Mobile 390px)
**Steps to Reproduce:**
1. ...
2. ...
**Expected Result:** ...
**Actual Result:** ...
**Console / Network Error (HTTP Status & Response JSON):** ...
**Screenshot / Recording:** ...
```
