# Jeff Brewery Industries — Website & Database Documentation

| | |
|---|---|
| **Project** | Jeff Brewery Industries – Caribbean Craft Brewery E-Commerce Platform |
| **Version** | 2.0 (Krewe Rewards & Loyalty release) |
| **Live URL** | https://jeff-brewery-ef6cplcc6q-uc.a.run.app |
| **Hosting** | Google Cloud Run (`us-central1`) |
| **Database** | Google Cloud SQL for PostgreSQL 18 (instance `jeff-brewery`) |
| **Document date** | December 2026 |

---

## Table of Contents

1. [Executive Summary](#1-executive-summary)
2. [Project Aims & Objectives](#2-project-aims--objectives)
3. [Technology Stack](#3-technology-stack)
4. [System Architecture](#4-system-architecture)
5. [Site Map & Page Directory](#5-site-map--page-directory)
6. [Functional Features](#6-functional-features)
7. [Product, Merchandise & Rewards Catalogue](#7-product-merchandise--rewards-catalogue)
8. [Database Documentation](#8-database-documentation)
9. [Routes & API Reference](#9-routes--api-reference)
10. [Business Rules](#10-business-rules)
11. [Security](#11-security)
12. [Deployment & Environment](#12-deployment--environment)
13. [Testing](#13-testing)
14. [Codebase Metrics](#14-codebase-metrics)
15. [Known Limitations & Future Work](#15-known-limitations--future-work)
16. [Glossary](#16-glossary)

---

## 1. Executive Summary

**Jeff Brewery Industries** is a full-stack e-commerce and community website for a Trinbagonian craft brewery based at Couva Industrial Estate, Trinidad & Tobago. Its slogan is *"Drink the Vision. Live the Culture."*

The platform lets customers:

- browse and buy craft beers, merchandise and digital gift vouchers
- design their own beer in the **Craft Your Own Lager** brew lab and follow its fermentation timeline
- join **The Krewe**, a loyalty programme where they earn points on every order and redeem them for rewards
- manage their account, saved addresses, saved cards, orders and reward history in **My Profile**
- chat with **TriniChat / Brewer Guide**, a rule-based beer assistant that gives recommendations

Administrators get an **Admin Operations Center** for orders, inventory, the rewards catalogue, reward fulfilment and customer points adjustments.

All persistent data (users, orders, points, redemptions, recipes, addresses, cards) is stored in a **PostgreSQL** database on Google Cloud SQL. The application is written in PHP using a custom MVC structure and runs in a Docker container on Google Cloud Run.

---

## 2. Project Aims & Objectives

| # | Objective | How it is met |
|---|---|---|
| 1 | Sell beer, merchandise and gift vouchers online | Shop, Merch and Gift Card pages, session cart, multi-step checkout writing to `orders` / `order_items` |
| 2 | Offer a personalised product | Craft Your Own Lager builder writing to `custom_recipes` and `recipe_timeline_stages` |
| 3 | Reward repeat customers | Krewe Rewards: automatic points on purchase, 16-item rewards catalogue, atomic redemptions |
| 4 | Give customers self-service | Profile with orders, invoices, address book, card vault, points history and redemption history |
| 5 | Give staff operational control | Admin dashboard with order status updates, inventory, rewards catalogue and redemption fulfilment |
| 6 | Keep data consistent and safe | PostgreSQL constraints, foreign keys, transactions, row-level locking, server-side price and points validation |
| 7 | Reflect Caribbean culture | Trini branding, local food pairings, Carnival-themed tiers (Road Crew → Inner Circle) |

---

## 3. Technology Stack

| Layer | Technology | Notes |
|---|---|---|
| Language / runtime | **PHP 8.2** (container), PHP 8.4 (local dev) | No framework; custom MVC |
| Web server | **Apache 2.4** with `mod_rewrite` | `router.php` used with PHP's built-in server locally |
| Database | **PostgreSQL 18** on Google Cloud SQL | Accessed through PDO (`pdo_pgsql`) with prepared statements |
| Front end | HTML5, vanilla JavaScript (ES6), AJAX (`fetch`) | `public/js/app.js` for cart drawer, modals and toasts |
| Styling | **Tailwind CSS** (CDN) + `public/css/style.css` | Brand colours: Jeff Teal `#00695C`, Jeff Orange `#FF6F00`, Jeff Gold `#FFD54F`, Dark Base `#0A0A0A` |
| Typography | Google Fonts: Bebas Neue (display), DM Sans / Open Sans (body) | |
| Icons | Lucide Icons | |
| Containerisation | Docker (`php:8.2-apache`) | Installs `pdo_pgsql`, enables `mod_rewrite`, listens on port 8080 |
| Hosting | **Google Cloud Run** (serverless, auto-scaling) | Region `us-central1` |
| DB connectivity (production) | Cloud SQL Unix socket `/cloudsql/<instance>` | Enabled with `--add-cloudsql-instances` |
| State | PHP sessions (`$_SESSION`) | Cart, logged-in user and UI state; permanent data lives in PostgreSQL |

---

## 4. System Architecture

### 4.1 High-level architecture

```mermaid
flowchart LR
    Browser["Customer / Admin Browser"] -->|HTTPS| CloudRun["Google Cloud Run: Apache + PHP 8.2 container"]
    CloudRun --> Router["index.php front controller"]
    Router --> Controllers["Controllers (app/controllers)"]
    Controllers --> Models["Models (app/models)"]
    Controllers --> Views["Views (app/views) + layouts/main.php"]
    Models -->|"PDO pgsql via /cloudsql socket"| CloudSQL[("Cloud SQL PostgreSQL 18")]
    Controllers --> Session[("PHP Session: cart, auth")]
    Views --> Browser
```

### 4.2 Request lifecycle

1. The browser requests a URL such as `/?route=krewe/redeem` (or the clean URL `/krewe/redeem`, which `.htaccess` / `router.php` rewrites to `index.php?route=krewe/redeem`).
2. `index.php` starts the session, registers the class autoloader and splits the route into a **controller** (`krewe` → `KreweController`) and an **action** (`redeem`). The action defaults to `index`.
3. The controller checks access where needed (`requireAuth()` or `requireAdmin()` from the base `Controller` class).
4. The controller calls models (`Database`, `AuthManager`, `KreweRewardsManager`, `ProfileVaultManager`), which run prepared SQL statements against PostgreSQL.
5. The controller either renders a view inside `layouts/main.php` (`$this->render()`) or returns JSON for AJAX calls (`$this->json()`).

### 4.3 Folder structure

```text
vacant-space/
├── index.php                  # Front controller, router and autoloader
├── router.php                 # Router for PHP built-in dev server
├── .htaccess                  # Apache rewrite rules + dotfile protection
├── Dockerfile                 # Cloud Run container definition
├── schema.sql                 # Full PostgreSQL DDL (24 tables + 1 view)
├── seed.sql                   # Seed/demo data
├── migrations/
│   └── 001_krewe_rewards_system.sql
├── app/
│   ├── controllers/           # 23 controllers (one per site section)
│   ├── models/
│   │   ├── Database.php            # PDO connection + product catalogue
│   │   ├── AuthManager.php         # Register / login / session binding
│   │   ├── KreweRewardsManager.php # Loyalty: points, redemptions, admin tools
│   │   └── ProfileVaultManager.php # Address book + card vault
│   └── views/                 # Page templates grouped by section
│       ├── layouts/main.php   # Shared header, nav, footer, cart drawer, TriniChat
│       └── components/product-card.php
├── public/
│   ├── css/style.css
│   ├── js/app.js
│   ├── images/                # Product, reward and gift card artwork
│   └── erd.html               # Interactive ERD diagram
└── docs/                      # Project documentation
```

### 4.4 MVC components

| Component | Responsibility |
|---|---|
| `Controller` (base) | `requireAuth()`, `requireAdmin()`, `render()`, `json()` |
| `Database` | Connects to PostgreSQL (env vars, `.env`, or the Cloud SQL socket), holds the static beer/merch catalogue and syncs live stock and price from the `beers` table |
| `AuthManager` | Registers users (bcrypt password hash, 100 welcome points, starter badge) and logs them in |
| `KreweRewardsManager` | Loyalty accounts, rewards catalogue, atomic redemption, refunds, order point reversal, admin adjustments |
| `ProfileVaultManager` | Saved delivery addresses and masked/tokenised payment cards |

---

## 5. Site Map & Page Directory

```mermaid
flowchart TD
    Home["Home"] --> Shop["Shop"]
    Home --> Merch["Merch"]
    Home --> Gift["Gift Cards"]
    Home --> Craft["Craft Your Own Lager"]
    Home --> Krewe["Krewe Rewards"]
    Home --> Guide["Brewer Guide / TriniChat"]
    Home --> Blog["Blog"]
    Home --> Info["About / Vision / Sustainability / Contact / Privacy / Terms"]
    Shop --> Detail["Product Detail"]
    Shop --> Cart["Cart Drawer"]
    Merch --> Cart
    Gift --> Cart
    Craft --> Cart
    Cart --> Checkout["Checkout"]
    Checkout --> Invoice["Order Confirmation / Invoice"]
    Craft --> Timeline["Fermentation Timeline"]
    Auth["Login / Register"] --> Profile["My Profile"]
    Profile --> Orders["Orders & Tracking"]
    Profile --> MyKrewe["My Krewe / My Rewards"]
    Profile --> Vault["Address Book & Card Vault"]
    Profile --> Recipes["Saved Recipes"]
    Auth --> Admin["Admin Operations Center"]
```

| Page | Route | Access | Purpose |
|---|---|---|---|
| Home | `?route=home` | Public | Hero banner, featured brews, Craft and Krewe teasers, latest blog posts |
| Shop | `?route=shop` | Public | Beer catalogue with style/availability filters and quick add-to-cart |
| Product detail | `?route=shop/detail&id={id}` | Public | Description, ABV/IBU, flavour profile, food pairings, reviews, stock |
| Merch | `?route=merch` | Public | Apparel, glassware and accessories |
| Gift cards | `?route=giftcards` | Public | Digital gift voucher configurator with live card preview |
| Craft Your Own | `?route=craft` | Public (saves to the logged-in user) | Custom lager builder |
| Fermentation timeline | `?route=craft/timeline&id={recipe}` | Public | 5-stage brewing progress tracker |
| Krewe Rewards | `?route=krewe` | Public catalogue; redeeming requires login | Tiers, points balance, rewards by category, redeem modal |
| Brewer Guide | `?route=brewerGuide` | Public | Brewing process guide + TriniChat assistant |
| Blog | `?route=blog`, `?route=blog/detail&id={id}` | Public | Articles on brewing history and food pairing |
| About / Vision / Sustainability | `?route=about`, `vision`, `sustainability` | Public | Brand story and roadmap |
| Contact | `?route=contact` | Public | Contact form and taproom details |
| Privacy / Terms | `?route=privacy`, `?route=terms` | Public | Legal pages |
| ERD | `?route=erd` | Public | Interactive database diagram |
| Login / Register | `?route=auth/login`, `?route=auth/register` | Public | Customer and admin authentication |
| Checkout | `?route=checkout` | **Logged in** | Contact, delivery, payment, order confirmation |
| Invoice | `?route=checkout/invoice&id={orderId}` | **Owner or admin** | Re-opens a past order invoice |
| My Profile | `?route=profile` | **Logged in** | Orders, My Krewe, rewards, points history, vault, recipes, settings |
| Admin | `?route=admin` | **Admin only** | Operations dashboard |

---

## 6. Functional Features

### 6.1 Authentication & accounts

- **Registration** (`AuthManager::register`): checks the email is not already used, hashes the password with **bcrypt** (`password_hash`), and creates in a single transaction:
  - a `users` row (ID format `usr_<24 hex chars>`)
  - a `krewe_profiles` row and a `user_points` row with **100 welcome points**
  - a `points_transactions` row (`bonus`, +100, "Welcome to The Krewe Registration Bonus")
  - the starter badge (`newbie` – *Freshman Liming*) in `user_badges`
- **Login** (`AuthManager::login`): case-insensitive email lookup, `password_verify`, then binds `user_id`, `user_name`, `user_role` and the points balance into the session.
- **Roles**: `customer`, `admin`, `brewer` (enforced by a CHECK constraint). Admins are redirected to the Admin dashboard after login.
- **Logout** clears the authentication keys from the session.

### 6.2 Shop, product detail & merchandise

- Beer catalogue of 11 core/seasonal/limited beers (see section 7.1). Prices, stock, ABV, IBU, style and availability are synced live from the `beers` table. Beers added by admins in the database are also shown.
- Product detail pages show flavour profile, Trinbagonian food pairings, reviews and live stock.
- The merchandise range has 20 items across Apparel, Glassware and Accessories.

### 6.3 Cart

- Session-based cart (`$_SESSION['cart']` = product ID → quantity) managed through AJAX endpoints (`cart/get`, `cart/add`, `cart/update`, `cart/remove`, `cart/clear`).
- A slide-over **cart drawer** updates the item count badge without reloading the page.
- Gift card personalisation (recipient, email, sender, message) is stored in `$_SESSION['cart_metadata']`.
- **Prices are never taken from the browser.** Every cart and checkout total is recalculated on the server from the catalogue.

### 6.4 Digital gift vouchers

- Amounts: **$25, $50, $100, $250, $500, $1,000 TTD**.
- Live preview card using the official Jeff Brewery gift card artwork (`/public/images/gift_card.jpg`).
- Fields: recipient name, recipient email, sender name and a personal message of up to 160 characters.
- Added to the cart with product ID `gift-card-{amount}-{timestamp}`. At checkout it is saved as an `order_items` row with `item_type = 'gift_card'`.

### 6.5 Craft Your Own Lager

- The customer chooses a malt, hops, flavour notes, target ABV, a beer name and an optional **5-gallon Pilot Batch**.
- Price: **$25.00** per batch, or **$175.00** with the Pilot Batch (+$150).
- `CraftController::addCustomToCart`:
  - creates a `custom_recipes` row (ID `custom_<timestamp>_<n>`, batch ID `BATCH-CRAFT-####`)
  - creates 5 `recipe_timeline_stages` rows
  - adds the recipe to the cart and opens the cart drawer
- **Fermentation timeline** (`craft/timeline`) has five stages: Mashing & Milling → Kettle Boil & Hop Infusion → Primary Fermentation → Cold Conditioning & Lagering → Carbonation & Nitro Canning. It also shows temperature, specific gravity, estimated completion and brewer notes.

### 6.6 Checkout

`CheckoutController::index` (login required):

1. Rebuilds the cart from server-side prices.
2. Delivery options: **TT-Post Express Delivery** ($15.00, 2–3 business days) or **Couva Taproom Pickup** (free).
3. Payment options: Card, WiPay Caribbean, Apple Pay, Google Pay and PayPal. Card numbers are **reduced to the last four digits immediately**, and the raw number and CVC are removed from memory (see section 15 for the simulated gateway).
4. Discounts are checked on the server:
   - promo codes `LIME10` (10% off), `KREWE5` ($5 off) and `CARIBBEAN` ($10 off)
   - **500 Krewe points can be redeemed for a $5 discount**, after checking the balance with a locked row
5. One PostgreSQL transaction then:
   - locks the customer's `user_points` and `krewe_profiles` rows (`SELECT … FOR UPDATE`)
   - inserts the `orders` row (ID `JB-#####`) and its `order_items`
   - decrements beer stock with `UPDATE … WHERE stock >= qty`; the whole order rolls back if stock is insufficient
   - awards points (**10 points per $1 of the final total, minimum 50**) and recalculates the Krewe tier
   - writes `points_transactions` rows (`checkout_redeem` and `purchase_earn`)
   - logs an `activity_events` row for the admin activity stream
6. After the commit, it optionally saves the delivery address and vaults the card, clears the cart and shows the confirmation/invoice page.

### 6.7 Krewe Rewards & loyalty programme

#### Tiers

The tier is calculated from the higher of the available balance and lifetime points earned.

| Tier | Points range | Icon |
|---|---|---|
| Road Crew | 0 – 999 | music |
| Mas Band | 1,000 – 2,999 | sparkles |
| Section Leader | 3,000 – 6,999 | zap |
| Inner Circle | 7,000+ | crown |

#### Earning points

| Source | Points | Recorded as |
|---|---|---|
| Registration | +100 | `bonus` |
| Completed checkout | 10 per $1 (min 50) | `purchase_earn` (one per order, enforced by a unique index) |
| Admin bonus / promotion / adjustment | Any amount | `bonus`, `promotional`, `admin_adjustment` |
| Refund of a cancelled redemption | Points spent | `refund` |

#### Redemption flow

```mermaid
sequenceDiagram
    autonumber
    actor C as Customer
    participant UI as Krewe Page (JS modal)
    participant K as KreweController::redeem
    participant M as KreweRewardsManager
    participant DB as PostgreSQL
    C->>UI: Click "Redeem"
    UI->>C: Confirmation modal (reward, cost, balance after)
    C->>UI: Confirm
    UI->>K: POST reward_id (JSON)
    K->>K: Check session login (401 if not)
    K->>M: redeemReward(userId, rewardId)
    M->>DB: BEGIN
    M->>DB: SELECT user_points ... FOR UPDATE
    M->>DB: SELECT rewards ... FOR UPDATE
    M->>M: Validate active, stock, per-user limit, balance
    M->>DB: UPDATE user_points / krewe_profiles (deduct)
    M->>DB: UPDATE rewards (stock - 1)
    M->>DB: INSERT reward_redemptions (reference + voucher code)
    M->>DB: INSERT points_transactions (reward_redeem, negative)
    M->>DB: INSERT activity_events
    M->>DB: COMMIT
    M-->>K: new balance, reference, voucher code
    K-->>UI: JSON success
    UI-->>C: Success notification + updated balance
```

- **Redemption reference**: `KRW-YYYYMMDD-XXXXXX` (unique).
- **Voucher code** prefix depends on the reward type: `JB-DSC-` (discount), `JB-VCH-` (voucher), `JB-EXP-` (experience), `JB-CLM-` (physical claim). Codes are unique.
- **Starting status**: discount and voucher rewards start as **Approved**; physical and experience rewards start as **Pending**.
- **Redemption statuses**: Pending → Approved → Ready for Collection → Fulfilled. A redemption can also be Cancelled or Refunded.
- **Cancel / refund**: the points are returned through a `refund` transaction and stock is restored. A cancelled or refunded redemption cannot be reactivated. Customers can cancel their own **Pending** redemptions.

### 6.8 My Profile

| Tab | Contents |
|---|---|
| Orders | Live orders from `orders` / `order_items`, delivery step tracker, carrier/tracking or pickup code, invoice link |
| My Krewe | Available points, lifetime earned, lifetime redeemed, rewards redeemed count, tier progress |
| My Rewards | Affordable and locked rewards, with how many more points each locked reward needs |
| Redemption History | Reference, voucher code, date, status badge and a Cancel option for pending items |
| Points History | Every `points_transactions` row. Positive amounts are shown as earned, negative as redeemed |
| Vault | Address book (`user_addresses`) and saved masked cards (`user_saved_cards`) |
| Recipes | Saved Craft Your Own recipes with a timeline link |
| Settings | Edit name, email, phone, location, favourite style and bio (`UPDATE users`) |

### 6.9 Admin Operations Center

Access is restricted by `requireAdmin()` on the dashboard and the reward-management actions.

| Area | Capabilities |
|---|---|
| Dashboard | KPI cards, sales analytics, product performance, AI recommendation funnel, live activity stream |
| Orders | Change order status. Cancelling an order automatically reverses its earned points (`order_reversal`) |
| Inventory | Add products, edit price/stock/ABV/IBU/style/availability, export inventory as CSV/JSON |
| Rewards catalogue | Create and edit rewards (name, description, category, type, points, image, stock, limit), activate or deactivate |
| Redemptions | Search by customer, reward, reference or voucher; filter by status; approve, mark Ready for Collection or Fulfilled, cancel or refund |
| Points | Adjust a customer's points (positive or negative) with a **mandatory reason**, saved as an audit transaction with `created_by` = admin ID. Balances can never go below 0 |
| Ledger | Live loyalty transaction history across all customers |

### 6.10 Brewer Guide & TriniChat

- An educational guide to the brewing process (hot side, cold side, yeast, packaging and quality control).
- **TriniChat** is a floating chat widget on every page plus a full-screen modal. `ChatbotController::ask` uses **rule-based intent matching** on keywords, with intents for beer comparison, commercial-beer matching (e.g. "I normally drink Carib"), flavour/mood matching, personalised recommendations, education (IBU, ABV, styles) and shop questions (price, stock, seasonal).
- It replies in a Trinbagonian persona and returns recommended beers plus suggested follow-up chips.
- `getRecommendations` scores beers for the current user, and `trackEvent` records recommendation interactions for analytics.

---

## 7. Product, Merchandise & Rewards Catalogue

### 7.1 Craft beers

| Beer | Style | ABV | Price (TTD) | Availability | Flavour profile | Food pairing |
|---|---|---:|---:|---|---|---|
| Brechin Castle | Historic Blonde Ale | 4.2% | $15 | Core | Biscuit, floral, crisp | Pholourie, fruit cake, ham |
| Island IPA | West Coast IPA | 6.5% | $18 | Core (best seller) | Passionfruit, citrus, pine | Curry, geera pork, wings |
| J'ouvert Lager | Caribbean Pilsner | 5.0% | $15 | Core | Light malt, crisp | Doubles, corn soup |
| Bitter Truth Stout | Export Stout | 7.0% | $20 | Core | Molasses, roast, cocoa | Chocolate cake, oxtail |
| OCD Saison | Belgian Saison | 6.8% | $24 | Limited | Farmhouse, spice, lemongrass | Seafood, goat cheese, Thai curry |
| Soca Sorrel Ale | Fruited Spiced Ale | 5.8% | $18 | Seasonal | Sorrel, ginger, clove | Pastelles, ham, black cake |
| Sugarcane Kölsch | Kölsch | 5.2% | $16 | Core | Clean malt, cane, lime | Grilled fish, ceviche |
| Tamarind Gose | Sour Gose | 4.5% | $19 | Limited | Tamarind, sea salt, coriander | Chow, bake & shark |
| Maracas Mist | Citrus Wheat | 5.0% | $16 | Core | Citrus zest, soft wheat | Bake & shark, shrimp |
| Soca Starter | Session IPA | 4.8% | $15 | Core | Tropical hops, low bitterness | BBQ chicken, pizza |
| Midnight Robber | Strong Stout / Black Ale | 8.0% | $25 | Limited | Dark roast, molasses spice | Steak, dark chocolate |

### 7.2 Merchandise

| Item | Category | Price (TTD) |
|---|---|---:|
| Logo Rope Hat – Assorted Colours | Apparel | $295 |
| Vintage Logo Trucker / Logo Trucker / Brewed for the Journey Trucker | Apparel | $275 each |
| Logo Hoodie – French Terry Pullover | Apparel | $395 |
| Logo Jersey Hoodie | Apparel | $325 |
| Limited Edition Christmas Sweater 2023 | Apparel | $350 |
| Unisex Logo T-Shirt | Apparel | $150 |
| Island Series Willi Becher Glass – 16oz | Glassware | $75 |
| Branded Teku Glass – 11.2oz | Glassware | $72 |
| Island Series Can Taster Glass – 5oz | Glassware | $55 |
| Branded Willi Becher Glass 2024 – 16oz / 13oz | Glassware | $50 / $45 |
| Branded Willi Becher Glass – 12oz | Glassware | $40 |
| Branded Can Taster Glass – 5oz | Glassware | $40 |
| Logo Beach Towel | Accessories | $450 |
| Tap Handle | Accessories | $395 |
| Tin Tacker Sign – Island Series | Accessories | $250 |
| Logo Tin Sign | Accessories | $199 |
| Key Ring – Antique Brass | Accessories | $40 |

### 7.3 Krewe rewards catalogue (16 rewards, stored in `rewards`)

| # | Reward | Category | Type | Points |
|---:|---|---|---|---:|
| 1 | Krewe Sticker Pack | Merchandise | physical | 250 |
| 2 | Limited Edition Island Teku Glass | Drinkware | physical | 350 |
| 3 | Free 6-Pack of J'ouvert Lager | Rewards | voucher | 400 |
| 4 | Custom Brew Lab 20% Batch Discount Voucher | Discount | discount | 500 |
| 5 | Jeff Brewery Can Glass | Drinkware | physical | 600 |
| 6 | 10% Off Next Order | Discount | discount | 750 |
| 7 | Couva Estate VIP Taproom Tasting Pass (2 Guests) | Experience | experience | 750 |
| 8 | Krewe Brewery Cap | Apparel | physical | 850 |
| 9 | Krewe T-Shirt (Limited) | Apparel | physical | 1,200 |
| 10 | Free Beer Voucher (330ml) | Rewards | voucher | 1,500 |
| 11 | Krewe Gift Box | Merchandise | physical | 1,800 |
| 12 | Limited Drop Early Access | Access | voucher | 2,000 |
| 13 | Free Tasting Flight | Experience | experience | 2,500 |
| 14 | Personalised Krewe Glass | Merchandise | physical | 3,000 |
| 15 | Krewe Members Night | Experience | experience | 3,500 |
| 16 | Brewday Experience | Prestige | experience | 5,000 |

Each reward also has a description, an image (`/public/images/…`), an availability status, an optional stock quantity, an optional per-customer redemption limit and an active/inactive flag.

---

## 8. Database Documentation

### 8.1 Overview

| Property | Value |
|---|---|
| DBMS | PostgreSQL 18 (schema written for PostgreSQL 14+) |
| Host | Google Cloud SQL instance `jeff-brewery` (`us-central1-c`), project `cts-college-mystudymate-ai` |
| Database name | `postgres` |
| Objects | **24 tables + 1 view** (`krewe_rewards`) |
| Schema file | `schema.sql` |
| Seed file | `seed.sql` (demo users, beers, merch, rewards, blog posts, orders, recipes, analytics) |
| Migrations | `migrations/001_krewe_rewards_system.sql` |
| Access layer | PHP PDO, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, real prepared statements (`EMULATE_PREPARES = false`) |

The schema is organised into six domains:

| Domain | Tables |
|---|---|
| 1. Identity & users | `users`, `krewe_profiles`, `badges`, `user_badges`, `user_addresses`, `user_saved_cards` |
| 2. Catalogue & inventory | `beers`, `beer_flavor_tags`, `beer_food_pairings`, `merch_items` |
| 3. Orders & commerce | `orders`, `order_items` |
| 4. Craft brew lab | `custom_recipes`, `recipe_timeline_stages` |
| 5. Reviews, engagement & Krewe rewards | `reviews`, `rewards` (+ view `krewe_rewards`), `user_points`, `reward_redemptions`, `points_transactions`, `wishlist_items`, `blog_posts` |
| 6. Audit, events & AI | `activity_events`, `ai_recommendations` |

### 8.2 Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o| KREWE_PROFILES : "has"
    USERS ||--o| USER_POINTS : "has"
    USERS ||--o{ USER_BADGES : "earns"
    BADGES ||--o{ USER_BADGES : "awarded as"
    USERS ||--o{ USER_ADDRESSES : "saves"
    USERS ||--o{ USER_SAVED_CARDS : "vaults"
    USERS |o--o{ ORDERS : "places"
    ORDERS ||--|{ ORDER_ITEMS : "contains"
    USERS ||--o{ CUSTOM_RECIPES : "designs"
    CUSTOM_RECIPES ||--o{ RECIPE_TIMELINE_STAGES : "progresses through"
    BEERS ||--o{ BEER_FLAVOR_TAGS : "tagged with"
    BEERS ||--o{ BEER_FOOD_PAIRINGS : "pairs with"
    BEERS ||--o{ REVIEWS : "receives"
    USERS |o--o{ REVIEWS : "writes"
    USERS ||--o{ REWARD_REDEMPTIONS : "redeems"
    REWARDS ||--o{ REWARD_REDEMPTIONS : "redeemed in"
    USERS ||--o{ POINTS_TRANSACTIONS : "ledger"
    ORDERS |o--o{ POINTS_TRANSACTIONS : "earns or reverses"
    REWARD_REDEMPTIONS |o--o{ POINTS_TRANSACTIONS : "spends or refunds"
    USERS ||--o{ WISHLIST_ITEMS : "wishes for"
    USERS |o--o{ ACTIVITY_EVENTS : "generates"
    BEERS ||--o{ AI_RECOMMENDATIONS : "source of"
    BEERS ||--o{ AI_RECOMMENDATIONS : "target of"

    USERS {
        varchar id PK
        varchar email UK
        varchar password_hash
        varchar role
    }
    KREWE_PROFILES {
        varchar user_id PK,FK
        int points
        varchar tier
    }
    USER_POINTS {
        bigint id PK
        varchar user_id FK,UK
        int available_points
        int lifetime_points_earned
        int lifetime_points_redeemed
    }
    BADGES {
        varchar id PK
        varchar name
    }
    USER_BADGES {
        bigint id PK
        varchar user_id FK
        varchar badge_id FK
    }
    USER_ADDRESSES {
        bigint id PK
        varchar user_id FK
        boolean is_default
    }
    USER_SAVED_CARDS {
        bigint id PK
        varchar user_id FK
        varchar last4
        varchar gateway_token UK
    }
    BEERS {
        varchar id PK
        decimal price
        int stock
    }
    BEER_FLAVOR_TAGS {
        bigint id PK
        varchar beer_id FK
    }
    BEER_FOOD_PAIRINGS {
        bigint id PK
        varchar beer_id FK
    }
    MERCH_ITEMS {
        varchar id PK
        decimal price
        varchar category
    }
    ORDERS {
        varchar id PK
        varchar user_id FK
        varchar status
        decimal final_total
    }
    ORDER_ITEMS {
        bigint id PK
        varchar order_id FK
        varchar item_type
        varchar product_id
    }
    CUSTOM_RECIPES {
        varchar id PK
        varchar batch_id UK
        varchar user_id FK
    }
    RECIPE_TIMELINE_STAGES {
        bigint id PK
        varchar recipe_id FK
        int step_order
    }
    REVIEWS {
        bigint id PK
        varchar beer_id FK
        varchar user_id FK
        int rating
    }
    REWARDS {
        int id PK
        varchar name UK
        int points_required
        int stock_quantity
    }
    REWARD_REDEMPTIONS {
        bigint id PK
        varchar user_id FK
        int reward_id FK
        varchar redemption_reference UK
        varchar voucher_code UK
        varchar status
    }
    POINTS_TRANSACTIONS {
        bigint id PK
        varchar user_id FK
        varchar transaction_type
        int points_amount
        varchar order_id FK
        bigint redemption_id FK
    }
    WISHLIST_ITEMS {
        bigint id PK
        varchar user_id FK
        varchar product_id
    }
    BLOG_POSTS {
        int id PK
        varchar slug UK
    }
    ACTIVITY_EVENTS {
        varchar id PK
        varchar user_id FK
        varchar event_type
    }
    AI_RECOMMENDATIONS {
        bigint id PK
        varchar source_beer_id FK
        varchar target_beer_id FK
    }
```

> **Note:** `order_items.product_id` and `wishlist_items.product_id` are deliberately **not** foreign keys. One column can refer to a beer, a merch item, a custom recipe or a gift card, and `item_type` / `product_type` says which. This keeps a permanent record of what was bought even if a product is later removed from the catalogue (the product name and unit price are copied into the order line).

### 8.3 Data dictionary

Abbreviations: **PK** primary key, **FK** foreign key, **UQ** unique, **NN** not null, **DF** default.

#### 8.3.1 `users` – customer, admin and brewer accounts

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | VARCHAR(36) | PK | User ID, e.g. `usr_3f9a…` |
| name | VARCHAR(100) | NN | Full name |
| email | VARCHAR(150) | NN, UQ | Login email (looked up case-insensitively) |
| password_hash | VARCHAR(255) | NN | bcrypt hash |
| role | VARCHAR(20) | NN, DF `customer`, CHECK in (`customer`,`admin`,`brewer`) | Authorisation role |
| phone | VARCHAR(30) | | Contact number |
| location | VARCHAR(150) | DF `Port of Spain, Trinidad & Tobago` | Home location |
| favorite_style | VARCHAR(100) | | Preferred beer style |
| bio | TEXT | | Profile bio |
| avatar_url | VARCHAR(255) | | Profile image |
| member_since | VARCHAR(50) | DF `March 2024` | Display join month |
| created_at / updated_at | TIMESTAMPTZ | NN, DF now | Audit timestamps |

Indexes: `idx_users_email`, `idx_users_role`.

#### 8.3.2 `krewe_profiles` – rank/tier summary (1:1 with users)

| Column | Type | Constraints | Description |
|---|---|---|---|
| user_id | VARCHAR(36) | PK, FK → users (CASCADE) | Owner |
| points | INT | NN, DF 100 | Current balance (kept in sync with `user_points`) |
| current_rank / next_rank | VARCHAR(50) | NN | Rank names for display |
| next_rank_points | INT | NN, DF 500 | Points needed for the next rank |
| lifetime_points | INT | NN, DF 100 | Lifetime earned |
| tier | VARCHAR(30) | NN, CHECK in (`Road Crew`,`Mas Band`,`Section Leader`,`Inner Circle`) | Krewe tier |
| updated_at | TIMESTAMPTZ | NN | Last change |

#### 8.3.3 `badges` and `user_badges` – achievements

| Table.Column | Type | Constraints | Description |
|---|---|---|---|
| badges.id | VARCHAR(50) | PK | e.g. `newbie`, `taster`, `collector`, `vip` |
| badges.name / description / icon | VARCHAR | NN | Display data |
| badges.required_points | INT | NN, DF 0 | Unlock threshold |
| badges.category | VARCHAR(50) | DF `Milestone` | Grouping |
| user_badges.id | BIGSERIAL | PK | |
| user_badges.user_id | VARCHAR(36) | NN, FK → users (CASCADE) | |
| user_badges.badge_id | VARCHAR(50) | NN, FK → badges (CASCADE) | |
| user_badges.unlocked_at | TIMESTAMPTZ | NN | When earned |

Constraint: `uq_user_badge UNIQUE (user_id, badge_id)`, so a user can earn each badge only once.

#### 8.3.4 `user_addresses` – address book

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGSERIAL | PK | |
| user_id | VARCHAR(36) | NN, FK → users (CASCADE) | Owner |
| label | VARCHAR(50) | NN, DF `Home` | e.g. Home, Work |
| recipient_name | VARCHAR(100) | NN | |
| street_address | VARCHAR(255) | NN | |
| apartment | VARCHAR(80) | | Apt / delivery notes |
| city | VARCHAR(100) | NN, DF `Port of Spain` | |
| postal_code | VARCHAR(20) | | |
| phone | VARCHAR(30) | NN | |
| is_default | BOOLEAN | NN, DF false | Only one default per user (handled in code) |
| created_at | TIMESTAMPTZ | NN | |

#### 8.3.5 `user_saved_cards` – tokenised card vault

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGSERIAL | PK | |
| user_id | VARCHAR(36) | NN, FK → users (CASCADE) | Owner |
| cardholder_name | VARCHAR(100) | NN | |
| brand | VARCHAR(30) | NN, DF `Visa` | Detected from the first digit |
| masked_number | VARCHAR(30) | NN | `•••• •••• •••• 4242` |
| last4 | VARCHAR(4) | NN | Last four digits only |
| expiry | VARCHAR(7) | NN | MM/YY |
| gateway_token | VARCHAR(100) | NN, UQ | `tok_jb_vault_<hex>` |
| is_default | BOOLEAN | NN, DF false | |
| created_at | TIMESTAMPTZ | NN | |

> The full card number and CVC are **never stored**.

#### 8.3.6 `beers` – beer catalogue & stock

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | VARCHAR(64) | PK | Slug, e.g. `island-ipa` |
| name | VARCHAR(150) | NN | |
| tagline | VARCHAR(255) | | |
| style | VARCHAR(80) | NN | IPA, STOUT, LAGER… |
| abv | DECIMAL(4,2) | NN | Alcohol % |
| ibu | INT | NN, DF 20 | Bitterness |
| price | DECIMAL(8,2) | NN | TTD |
| description | TEXT | NN | |
| vibe | VARCHAR(100) | | Brand concept |
| availability | VARCHAR(20) | NN, CHECK in (`CORE`,`LIMITED`,`SEASONAL`,`CUSTOM`) | |
| stock / max_stock | INT | NN, DF 142 / 200 | Inventory levels |
| image_url | VARCHAR(255) | NN | |
| is_new / is_bestseller | BOOLEAN | NN, DF false | Badges |
| created_at | TIMESTAMPTZ | NN | |

Indexes: `idx_beers_style`, `idx_beers_availability`.

#### 8.3.7 `beer_flavor_tags` and `beer_food_pairings`

| Table.Column | Type | Constraints | Description |
|---|---|---|---|
| beer_flavor_tags.id | BIGSERIAL | PK | |
| beer_flavor_tags.beer_id | VARCHAR(64) | NN, FK → beers (CASCADE) | |
| beer_flavor_tags.tag | VARCHAR(60) | NN, indexed | e.g. "Passionfruit" |
| beer_food_pairings.id | BIGSERIAL | PK | |
| beer_food_pairings.beer_id | VARCHAR(64) | NN, FK → beers (CASCADE) | |
| beer_food_pairings.dish | VARCHAR(120) | NN | e.g. "Geera Pork" |

These are normalised one-to-many tables for a beer's multi-valued attributes (first normal form).

#### 8.3.8 `merch_items`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | VARCHAR(32) | PK | |
| name | VARCHAR(150) | NN | |
| price | DECIMAL(8,2) | NN | |
| original_price | DECIMAL(8,2) | | Pre-sale price |
| category | VARCHAR(30) | NN, CHECK in (`Apparel`,`Glassware`,`Accessories`) | |
| sold_out | BOOLEAN | NN, DF false | |
| image_url | VARCHAR(255) | NN | |
| created_at | TIMESTAMPTZ | NN | |

#### 8.3.9 `orders`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | VARCHAR(32) | PK | `JB-#####` |
| user_id | VARCHAR(36) | FK → users (SET NULL) | Buyer; the order is kept if the account is deleted |
| status | VARCHAR(40) | NN, CHECK in (`Order Placed`,`Brewing & Bottling`,`Out for Delivery`,`Ready for Brewery Collection`,`Delivered`,`Cancelled`) | Fulfilment status |
| delivery_method | VARCHAR(20) | NN, CHECK in (`delivery`,`pickup`) | |
| carrier / tracking_number / eta | VARCHAR | | Shipping details |
| subtotal | DECIMAL(10,2) | NN | Server-calculated |
| shipping_cost | DECIMAL(8,2) | NN, DF 15.00 | 0 for pickup |
| discount | DECIMAL(8,2) | NN, DF 0 | Promo + points discount |
| final_total | DECIMAL(10,2) | NN | Amount charged |
| points_earned | INT | NN, DF 50 | Krewe points awarded |
| payment_method | VARCHAR(50) | NN | Masked description, e.g. `Card (•••• 4242)` |
| recipient_first_name / last_name / email / phone | VARCHAR | NN | Contact |
| delivery_address / apartment / city / postal_code | VARCHAR | address & city NN | Destination |
| delivery_step | INT | NN, DF 1 | Tracker step (1–4) |
| created_at | TIMESTAMPTZ | NN | |

Indexes: `idx_orders_user`, `idx_orders_status`.

#### 8.3.10 `order_items`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGSERIAL | PK | |
| order_id | VARCHAR(32) | NN, FK → orders (CASCADE) | |
| item_type | VARCHAR(30) | NN, CHECK in (`beer`,`merch`,`custom_recipe`,`gift_card`) | |
| product_id | VARCHAR(64) | NN | Catalogue ID (polymorphic, no FK) |
| product_name | VARCHAR(150) | NN | Name copied at purchase time |
| unit_price | DECIMAL(8,2) | NN | Price copied at purchase time |
| quantity | INT | NN, DF 1 | |
| total_price | DECIMAL(10,2) | NN | unit_price × quantity |

#### 8.3.11 `custom_recipes`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | VARCHAR(64) | PK | `custom_<ts>_<n>` or `rec_###` |
| batch_id | VARCHAR(64) | NN, UQ, indexed | `BATCH-CRAFT-####` |
| user_id | VARCHAR(36) | NN, FK → users (CASCADE) | Creator |
| name | VARCHAR(150) | NN | Beer name |
| base_malt / hops / infusion | VARCHAR | NN | Recipe |
| abv | DECIMAL(4,2) | NN, DF 6.50 | |
| ibu | INT | NN, DF 35 | |
| price | DECIMAL(8,2) | NN, DF 25.00 | $25 or $175 (pilot) |
| status | VARCHAR(60) | NN | Current stage name |
| progress_percent / current_stage_index | INT | NN | Progress |
| temperature / gravity / est_completion | VARCHAR | | Telemetry |
| brewer_notes / notes | TEXT | | |
| created_at | TIMESTAMPTZ | NN | |

#### 8.3.12 `recipe_timeline_stages`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGSERIAL | PK | |
| recipe_id | VARCHAR(64) | NN, FK → custom_recipes (CASCADE) | |
| step_order | INT | NN | 1–5 |
| stage_name | VARCHAR(100) | NN | e.g. "Primary Fermentation" |
| description | TEXT | NN | |
| scheduled_date | VARCHAR(60) | NN | |
| status | VARCHAR(20) | NN, CHECK in (`completed`,`in_progress`,`upcoming`) | |
| icon | VARCHAR(50) | DF `flask-conical` | Lucide icon name |

#### 8.3.13 `reviews`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGSERIAL | PK | |
| beer_id | VARCHAR(64) | NN, FK → beers (CASCADE) | |
| user_id | VARCHAR(36) | FK → users (SET NULL) | Reviewer |
| user_display_name | VARCHAR(100) | NN | |
| rating | INT | NN, CHECK 1–5 | Star rating |
| comment | TEXT | NN | |
| created_at | TIMESTAMPTZ | NN | |

#### 8.3.14 `rewards` – Krewe rewards catalogue

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | SERIAL | PK | |
| name | VARCHAR(150) | NN, UQ | |
| description | TEXT | NN | |
| category | VARCHAR(50) | NN, indexed | Merchandise, Drinkware, Apparel, Discount, Rewards, Access, Experience, Prestige |
| points_required | INT | NN, CHECK > 0, indexed | Cost in points |
| cost_points | INT | GENERATED ALWAYS AS (points_required) STORED | Alias column kept for older code |
| reward_type | VARCHAR(30) | NN, CHECK in (`physical`,`discount`,`voucher`,`experience`) | Drives voucher prefix and starting status |
| image_url | VARCHAR(255) | NN | |
| availability_status | VARCHAR(30) | NN, CHECK in (`Available`,`Low Stock`,`Out of Stock`,`Unavailable`) | |
| stock_quantity | INT | NULL = unlimited, CHECK ≥ 0 | |
| redemption_limit | INT | NULL = unlimited, CHECK > 0 | Maximum redemptions per customer |
| is_active | BOOLEAN | NN, DF true, indexed | Only active rewards can be redeemed |
| created_at / updated_at | TIMESTAMPTZ | NN | |

**View `krewe_rewards`**: a read-only projection of `rewards`, kept for backward compatibility with earlier code.

#### 8.3.15 `user_points` – loyalty account (1:1 with users)

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGSERIAL | PK | |
| user_id | VARCHAR(36) | NN, **UQ**, FK → users (CASCADE) | One points account per user |
| available_points | INT | NN, DF 0, **CHECK ≥ 0** | Spendable balance; can never go negative |
| lifetime_points_earned | INT | NN, CHECK ≥ 0 | |
| lifetime_points_redeemed | INT | NN, CHECK ≥ 0 | |
| updated_at | TIMESTAMPTZ | NN | |

#### 8.3.16 `reward_redemptions`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGSERIAL | PK | |
| user_id | VARCHAR(36) | NN, FK → users (CASCADE) | Customer |
| reward_id | INT | NN, FK → rewards (**RESTRICT**) | A reward that has been redeemed cannot be deleted |
| points_spent | INT | NN, CHECK > 0 | Cost at time of redemption |
| redemption_reference | VARCHAR(64) | NN, **UQ** | `KRW-YYYYMMDD-XXXXXX` |
| voucher_code | VARCHAR(64) | **UQ** (nullable) | `JB-DSC-/VCH-/EXP-/CLM-XXXXXX` |
| status | VARCHAR(30) | NN, DF `Pending`, CHECK in (`Pending`,`Approved`,`Ready for Collection`,`Fulfilled`,`Cancelled`,`Refunded`) | |
| redeemed_at | TIMESTAMPTZ | NN | |
| fulfilled_at | TIMESTAMPTZ | | Set when status = Fulfilled |
| admin_notes | TEXT | | |
| created_at / updated_at | TIMESTAMPTZ | NN | |

Indexes: `(user_id, redeemed_at DESC)`, `reward_id`, `status`, `redemption_reference`.

#### 8.3.17 `points_transactions` – loyalty ledger

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGSERIAL | PK | |
| user_id | VARCHAR(36) | NN, FK → users (CASCADE) | |
| transaction_type | VARCHAR(40) | NN, CHECK in (`purchase_earn`,`checkout_redeem`,`reward_redeem`,`bonus`,`promotional`,`admin_adjustment`,`refund`,`order_reversal`,`expired`) | |
| points_amount | INT | NN, CHECK ≠ 0 | Positive = earned, negative = spent |
| description | VARCHAR(255) | NN | Human-readable reason |
| order_id | VARCHAR(32) | FK → orders (SET NULL) | Related order |
| redemption_id | BIGINT | FK → reward_redemptions (SET NULL) | Related redemption |
| created_by | VARCHAR(36) | | Admin ID for adjustments (audit trail) |
| created_at | TIMESTAMPTZ | NN | |

Indexes: `(user_id, created_at DESC)`, `order_id`, `redemption_id`.
**Partial unique index `uq_pt_order_purchase_earn`** on `(order_id, transaction_type)` WHERE `transaction_type IN ('purchase_earn','order_reversal')`. This stops an order from earning points twice or being reversed twice.

#### 8.3.18 `wishlist_items`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGSERIAL | PK | |
| user_id | VARCHAR(36) | NN, FK → users (CASCADE) | |
| product_id | VARCHAR(64) | NN | |
| product_type | VARCHAR(20) | NN, CHECK in (`beer`,`merch`) | |
| added_at | TIMESTAMPTZ | NN | |

Constraint: `UNIQUE (user_id, product_id)`.

#### 8.3.19 `blog_posts`

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | SERIAL | PK | |
| slug | VARCHAR(150) | NN, UQ | URL slug |
| title | VARCHAR(200) | NN | |
| excerpt / content | TEXT | NN | |
| author / category | VARCHAR | NN | |
| image_url | VARCHAR(255) | NN | |
| published_at | TIMESTAMPTZ | NN | |

#### 8.3.20 `activity_events` – admin live activity stream

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | VARCHAR(64) | PK | `EVT-XXXXXXXX` |
| user_id | VARCHAR(36) | FK → users (SET NULL) | |
| event_type | VARCHAR(30) | NN, CHECK in (`order`,`pickup`,`login`,`craft`,`points`,`wishlist`,`chatbot`,`recommendation`,`purchase`) | |
| customer_name | VARCHAR(100) | NN | |
| description | VARCHAR(255) | NN | |
| amount | VARCHAR(50) | | e.g. `$58.00 TTD`, `-750 pts` |
| source_component | VARCHAR(80) | NN | Class that logged it |
| rec_id | VARCHAR(64) | | Related order or redemption reference |
| created_at | TIMESTAMPTZ | NN | |

#### 8.3.21 `ai_recommendations` – recommendation analytics

| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGSERIAL | PK | |
| source_beer_id / target_beer_id | VARCHAR(64) | NN, FK → beers (CASCADE) | "Customers who like X → recommend Y" |
| match_quality | VARCHAR(30) | NN, CHECK in (`High`,`Moderate`,`Popularity-Based`) | |
| recommendations_count / clicks_count / cart_adds_count / purchases_count | INT | NN, DF 0 | Funnel counters |
| conversion_rate | DECIMAL(5,2) | NN | % |
| insights_note | TEXT | | |

### 8.4 Normalisation

- **1NF**: every column holds a single value. Multi-valued attributes (flavour tags, food pairings, badges, timeline stages) are in their own child tables.
- **2NF / 3NF**: non-key columns depend only on their table's key. Customer details live in `users`, the loyalty balance in `user_points`, and each order line in `order_items`.
- **Deliberate denormalisation**:
  - `order_items.product_name` / `unit_price` are copied at purchase time so old invoices never change when catalogue prices change.
  - `krewe_profiles.points` mirrors `user_points.available_points` for display and rank logic. Both are updated inside the same transaction.

### 8.5 Data integrity rules

| Rule | Enforced by |
|---|---|
| Unique email per account | `users.email UNIQUE` |
| Only one points account per user | `user_points.user_id UNIQUE` |
| Points balance can never be negative | `CHECK (available_points >= 0)` + application check |
| Redemption references and voucher codes are unique | `UNIQUE` constraints |
| An order cannot earn points twice | Partial unique index `uq_pt_order_purchase_earn` |
| A redeemed reward cannot be deleted | `ON DELETE RESTRICT` on `reward_redemptions.reward_id` |
| Valid statuses, roles and types only | `CHECK … IN (…)` constraints |
| Ratings between 1 and 5 | `CHECK (rating BETWEEN 1 AND 5)` |
| Reward stock and limits are valid | `CHECK (stock_quantity >= 0)`, `CHECK (redemption_limit > 0)` |
| Orders survive account deletion | `orders.user_id ON DELETE SET NULL` |
| Child data removed with parent | `ON DELETE CASCADE` (addresses, cards, badges, recipe stages, order items) |

### 8.6 Transactions & concurrency control

Every operation that moves points or stock runs inside a PostgreSQL transaction (`BEGIN … COMMIT`, with `ROLLBACK` on any error) and uses **row-level locks** (`SELECT … FOR UPDATE`) so two requests cannot change the same balance at the same time.

| Operation | Rows locked | Guarantees |
|---|---|---|
| Checkout (`CheckoutController`) | `user_points`, `krewe_profiles` | Points redemption checked against the real balance; stock decrement uses `WHERE stock >= qty`; the whole order rolls back on failure |
| Reward redemption (`redeemReward`) | `user_points`, `rewards` | No double-spending, no overselling stock, per-user limits respected, no negative balances |
| Status change / refund (`updateRedemptionStatus`) | `reward_redemptions`, `user_points` | A refund happens exactly once; stock is restored |
| Order cancellation (`reverseOrderPointsOnCancel`) | `points_transactions`, `user_points` | Earned points are reversed once only |
| Admin adjustment (`adminAdjustPoints`) | `user_points` | Rejected if the result would be below 0; audit row recorded |

### 8.7 Migrations & seed data

| File | Purpose |
|---|---|
| `schema.sql` | Drops and recreates all 24 tables and the view in one transaction |
| `migrations/001_krewe_rewards_system.sql` | Introduces the Krewe Rewards system: `rewards`, `user_points`, `reward_redemptions`, `points_transactions`, the `krewe_rewards` view, constraints and indexes |
| `seed.sql` | Demo data: users, Krewe profiles, badges, beers (with flavour tags and pairings), merch, reviews, the 16 rewards, user points, blog posts, sample orders, recipes, AI recommendation stats and activity events |

**Applying the database from scratch:**

```bash
psql "host=<HOST> dbname=postgres user=postgres" -f schema.sql
psql "host=<HOST> dbname=postgres user=postgres" -f seed.sql
```

### 8.8 Sample SQL queries

**Customer list with Krewe standing** (used for the admin user report):

```sql
SELECT u.id, u.name, u.email, u.role, u.location, u.member_since,
       COALESCE(kp.points, 0)                    AS krewe_points,
       COALESCE(kp.current_rank, 'Freshman Liming') AS current_rank,
       COALESCE(kp.tier, 'Road Crew')            AS tier,
       u.created_at
FROM users u
LEFT JOIN krewe_profiles kp ON u.id = kp.user_id
ORDER BY u.created_at DESC;
```

**A customer's points history:**

```sql
SELECT pt.created_at, pt.transaction_type, pt.points_amount, pt.description,
       rr.redemption_reference, rr.voucher_code
FROM points_transactions pt
LEFT JOIN reward_redemptions rr ON rr.id = pt.redemption_id
WHERE pt.user_id = 'usr_demo_cust'
ORDER BY pt.created_at DESC;
```

**Most-redeemed rewards:**

```sql
SELECT r.name, r.category, COUNT(rr.id) AS times_redeemed, SUM(rr.points_spent) AS points_spent
FROM rewards r
LEFT JOIN reward_redemptions rr
       ON rr.reward_id = r.id AND rr.status NOT IN ('Cancelled', 'Refunded')
GROUP BY r.id
ORDER BY times_redeemed DESC;
```

**Revenue by order status:**

```sql
SELECT status, COUNT(*) AS orders, SUM(final_total) AS revenue_ttd
FROM orders
GROUP BY status
ORDER BY revenue_ttd DESC;
```

**Check that every balance matches its ledger** (consistency audit):

```sql
SELECT up.user_id, up.available_points, COALESCE(SUM(pt.points_amount), 0) AS ledger_total
FROM user_points up
LEFT JOIN points_transactions pt ON pt.user_id = up.user_id
GROUP BY up.user_id, up.available_points
HAVING up.available_points <> COALESCE(SUM(pt.points_amount), 0);
```

---

## 9. Routes & API Reference

URL pattern: `/?route=<controller>/<action>`. Clean URLs such as `/<controller>/<action>` are rewritten to this form.

### 9.1 Pages (GET, HTML)

`home`, `shop`, `shop/detail&id=`, `merch`, `giftcards`, `craft`, `craft/timeline&id=`, `krewe`, `krewe/history`, `brewerGuide`, `blog`, `blog/detail&id=`, `about`, `vision`, `sustainability`, `contact`, `privacy`, `terms`, `erd`, `auth/login`, `auth/register`, `checkout`, `checkout/invoice&id=`, `profile`, `admin`.

### 9.2 Actions & JSON endpoints

| Route | Method | Access | Description |
|---|---|---|---|
| `auth/login` | POST | Public | Authenticate (email, password, role) |
| `auth/register` | POST | Public | Create account (+100 points) |
| `auth/logout` | GET | Logged in | End session |
| `cart/get` | GET | Public | Cart items, subtotal, count (JSON) |
| `cart/add` | POST | Public | Add item `{id, qty, custom_metadata?}` |
| `cart/update` | POST | Public | Change quantity `{id, qty}` |
| `cart/remove` | POST | Public | Remove item `{id}` |
| `cart/clear` | POST | Public | Empty the cart |
| `craft/addCustomToCart` | POST | Public | Save a custom recipe and add it to the cart |
| `checkout` | POST | Logged in | Place order (transactional) |
| `krewe/redeem` | POST | Logged in | Redeem reward `{reward_id}`; returns 401 when not logged in |
| `krewe/cancelRedemption` | POST | Owner | Cancel own Pending redemption (points refunded) |
| `profile/update` | POST | Logged in | Update profile details |
| `profile/saveAddress`, `profile/deleteAddress` | POST | Owner | Address book |
| `profile/saveCard`, `profile/deleteCard` | POST | Owner | Card vault |
| `profile/deleteRecipe` | POST | Logged in | Remove a saved recipe |
| `user/toggleWishlist` | POST | Logged in | Add or remove a wishlist item |
| `user/addPoints` | POST | Logged in | Session gamification hook (see section 15) |
| `chatbot/ask` | POST | Public | TriniChat message `{message, context}` |
| `chatbot/getRecommendations` | GET | Public | Top 4 scored beers |
| `chatbot/trackEvent` | POST | Public | Log a recommendation interaction |
| `admin/updateOrderStatus` | POST | Admin | Change order status (reverses points on cancel) |
| `admin/saveReward` | POST | Admin | Create or edit a reward |
| `admin/toggleRewardStatus` | POST | Admin | Activate or deactivate a reward |
| `admin/updateRedemptionStatus` | POST | Admin | Approve / Ready / Fulfil / Cancel / Refund |
| `admin/adjustCustomerPoints` | POST | Admin | Adjust points with a mandatory reason |
| `admin/addProduct`, `admin/updateProduct`, `admin/deleteProduct` | POST | Admin dashboard | Inventory management |
| `admin/updateBeerImage` | POST | Admin dashboard | Change a product image |
| `admin/exportReport&type=sales\|inventory&format=csv\|json` | GET | Admin dashboard | Download a report |

---

## 10. Business Rules

| Rule | Value |
|---|---|
| Currency | Trinidad & Tobago Dollar (TTD) |
| Delivery fee | $15.00 (TT-Post Express, 2–3 business days); taproom pickup is free |
| Points earned per order | 10 points per $1 of the final total, minimum 50 |
| Points discount at checkout | 500 points = $5.00 off |
| Promo codes | `LIME10` = 10% off subtotal, `KREWE5` = $5 off, `CARIBBEAN` = $10 off |
| Welcome bonus | 100 points + *Freshman Liming* badge |
| Craft batch price | $25.00; $175.00 with Pilot Batch |
| Gift card amounts | $25, $50, $100, $250, $500, $1,000 |
| Reward eligibility | Reward active, in stock, under the per-customer limit, and enough points |
| Reward starting status | Discount/voucher → Approved; physical/experience → Pending |
| Customer self-cancel | Pending redemptions only |
| Refunds | Cancelled/Refunded redemptions return points (`refund`) and restore stock |
| Order cancellation | Reverses `purchase_earn` points once (`order_reversal`) |
| Admin adjustments | Reason required; cannot push a balance below 0 |
| Age notice | 18+ legal drinking age shown at commerce touchpoints |
| Taproom | Estate Road 4, Couva Industrial Estate, Trinidad |

---

## 11. Security

| Area | Measure |
|---|---|
| Passwords | bcrypt hashing (`password_hash` / `password_verify`); plain-text passwords are never stored |
| SQL injection | All queries use PDO prepared statements with bound parameters |
| Authentication | `requireAuth()` on checkout, profile and invoices; `requireAdmin()` on the admin dashboard and reward management |
| Authorisation / IDOR | Invoices load only if `orders.user_id` = session user (or admin). Addresses, cards and redemptions are always filtered by `user_id` |
| Trusted values | Prices, discounts and points balances are always recalculated on the server; client-submitted totals are ignored |
| Payment data | Card numbers reduced to the last 4 digits; CVC and the full number are discarded; only a token and masked number are stored |
| Concurrency | Transactions + `SELECT … FOR UPDATE` row locks prevent double-spending and race conditions |
| Data integrity | Foreign keys, CHECK constraints, UNIQUE constraints and a partial unique index |
| Output escaping | `htmlspecialchars` on user-supplied values in views |
| Server config | `.htaccess` blocks access to dotfiles such as `.env` |
| Database network | Production connects through the private Cloud SQL socket; public-IP access is limited to allow-listed developer IPs |

---

## 12. Deployment & Environment

### 12.1 Production architecture

```mermaid
flowchart LR
    Dev["Developer PC: gcloud run deploy --source ."] --> Build["Cloud Build: Dockerfile"]
    Build --> Registry["Artifact Registry image"]
    Registry --> Run["Cloud Run service jeff-brewery (us-central1)"]
    Run -->|"Unix socket /cloudsql/..."| SQL[("Cloud SQL PostgreSQL: jeff-brewery")]
    Users["Public users"] -->|HTTPS| Run
```

### 12.2 Dockerfile

```dockerfile
FROM php:8.2-apache
RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*
COPY . /var/www/html/
RUN a2enmod rewrite
RUN sed -i 's/80/8080/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf
ENV PORT=8080
EXPOSE 8080
```

### 12.3 Environment variables

| Variable | Purpose | Example |
|---|---|---|
| `INSTANCE_CONNECTION_NAME` | When set, the app connects through the Cloud SQL socket `/cloudsql/<value>` | `cts-college-mystudymate-ai:us-central1:jeff-brewery` |
| `DB_HOST` | Database host (local development) | public IP of the instance |
| `DB_PORT` | Port | `5432` |
| `DB_NAME` | Database name | `postgres` |
| `DB_USER` | Database user | `postgres` |
| `DB_PASSWORD` | Database password | *(keep secret; do not commit)* |

Locally, the values are read from a `.env` file in the project root. That file is listed in `.gitignore`.

### 12.4 Deploy command

```powershell
gcloud run deploy jeff-brewery --source . `
  --add-cloudsql-instances=cts-college-mystudymate-ai:us-central1:jeff-brewery `
  --set-env-vars=INSTANCE_CONNECTION_NAME=cts-college-mystudymate-ai:us-central1:jeff-brewery `
  --region=us-central1 `
  --project=cts-college-mystudymate-ai `
  --allow-unauthenticated
```

The service name is `jeff-brewery`. Cloud Run generates the `-ef6cplcc6q-uc.a.run.app` part of the URL itself.

### 12.5 Running locally

```powershell
cd vacant-space
php -S localhost:8080 router.php
# open http://localhost:8080
```

Requirements: PHP 8.2+ with `pdo_pgsql` enabled, and your current public IP added to the Cloud SQL instance's **Authorized networks** (or the Cloud SQL Auth Proxy running locally).

---

## 13. Testing

### 13.1 Test plan

Fill in the Result column with your own runs and screenshots for the assignment.

| ID | Test case | Steps | Expected result | Result |
|---|---|---|---|---|
| T01 | Register new account | Register with a new email | User created, 100 points, welcome transaction, starter badge | |
| T02 | Duplicate email | Register with an existing email | "This email is already registered to the Krewe!" | |
| T03 | Login / wrong password | Log in with valid, then invalid, credentials | Valid → profile; invalid → "Invalid email or password mismatch." | |
| T04 | Add to cart | Add a beer from the Shop | Drawer opens, badge count increases | |
| T05 | Gift card | Configure a $100 card and add it to the cart | Preview updates live; cart shows the gift card with metadata | |
| T06 | Craft Your Own | Build a lager with Pilot Batch and add it to the cart | `custom_recipes` row created; cart line priced $175 | |
| T07 | Checkout earns points | Place an order totalling $58 | Order `JB-#####` saved; +580 points; `purchase_earn` row | |
| T08 | Points discount | Tick redeem 500 points at checkout | $5 discount; `checkout_redeem` −500 row | |
| T09 | Insufficient stock | Order more than a beer's stock | Order rolled back with an "Insufficient stock" message | |
| T10 | Redeem reward | Redeem a 250-point reward with ≥ 250 points | Modal shows balance after; success toast; reference + voucher code shown | |
| T11 | Insufficient points | Redeem a reward costing more than the balance | Error "You need N more points"; nothing deducted | |
| T12 | Out of stock | Redeem a reward with stock 0 | "currently out of stock"; nothing deducted | |
| T13 | Redemption limit | Redeem a limited reward past its limit | "reached the maximum redemption limit" | |
| T14 | Unauthorised redeem | Call `krewe/redeem` while logged out | HTTP 401 | |
| T15 | Double-click / duplicate | Submit the same redemption twice rapidly | Row lock means only valid redemptions succeed; balance never negative | |
| T16 | Profile history | Open Profile → My Krewe | New redemption and ledger entries visible | |
| T17 | Admin fulfilment | Admin marks a redemption Ready → Fulfilled | Customer sees the updated status; `fulfilled_at` set | |
| T18 | Cancel / refund | Admin cancels a redemption | Points returned via a `refund` row; stock restored | |
| T19 | Order cancel reversal | Admin cancels an order | `order_reversal` row; points deducted once only | |
| T20 | Admin adjustment | Adjust −10,000 on a 500-point account | Rejected (cannot drop below 0) | |
| T21 | Invoice IDOR | Customer A opens customer B's invoice URL | HTTP 403 and redirect to profile | |
| T22 | Admin access control | A customer opens `?route=admin` | Redirect to admin login with "Administrative privileges required" | |

### 13.2 Deployment verification (performed on the live site)

| Check | Result |
|---|---|
| Home page `GET /` | HTTP 200 ✅ |
| Login with an unknown account | "Invalid email or password mismatch" (database reached) ✅ |
| Krewe page loads rewards from the database | Reward images such as `krewe_sticker_pack`, `brewday_experience` rendered ✅ |

---

## 14. Codebase Metrics

Non-blank lines, excluding images and third-party libraries:

| Layer | Files | Lines |
|---|---:|---:|
| Controllers (`app/controllers`) | 23 | ≈ 2,730 |
| Models (`app/models`) | 4 | ≈ 1,740 |
| Views (`app/views`) | 25 | ≈ 11,460 |
| Front controller & router (`index.php`, `router.php`) | 2 | ≈ 190 |
| JavaScript (`public/js/app.js`) | 1 | ≈ 1,020 |
| CSS (`public/css/style.css`) | 1 | ≈ 290 |
| SQL (schema, seed, migration, queries) | 4 | ≈ 790 |
| HTML (interactive ERD) | 2 | ≈ 1,470 |
| **Total** | **62** | **≈ 19,700** |

Largest files: `admin/index.php` (≈ 2,240), `checkout/index.php` (≈ 1,590), `profile/index.php` (≈ 1,100), `public/erd.html` (≈ 1,460), `public/js/app.js` (≈ 1,020).

---

## 15. Known Limitations & Future Work

| # | Limitation | Recommended improvement |
|---|---|---|
| 1 | Payments are **simulated**: card details are masked and given a mock token, but no real gateway is charged | Integrate a real gateway (e.g. WiPay, Stripe) with server-side webhooks, and award points only on a confirmed payment |
| 2 | Admin KPI cards, charts and the CSV sales summary use static demonstration figures; the inventory export is live | Calculate KPIs with SQL aggregates over `orders`, `order_items` and `points_transactions` |
| 3 | `admin/addProduct`, `updateProduct`, `deleteProduct`, `updateBeerImage` and `exportReport` do not call `requireAdmin()` | Add `requireAdmin()` to every admin action |
| 4 | `deleteProduct` and `updateBeerImage` only change the session, not the database. `updateProduct` sets `beers.updated_at`, which `schema.sql` does not define | Persist both to `beers`, and add an `updated_at` column (or remove it from the query) |
| 5 | Wishlist, chatbot (+5) points and `user/addPoints` are stored only in the session and not in `points_transactions`; `addPoints` accepts a client-supplied amount | Write these to `wishlist_items` / `points_transactions` server-side with fixed values |
| 6 | The `?member=true` developer shortcut on the Krewe page logs a guest into a demo account | Remove before final production release |
| 7 | The database password has a hard-coded fallback in `Database.php`, and `.env` can be copied into the container | Store it in Google Secret Manager and inject it as an environment variable |
| 8 | Local development needs the developer's changing home IP allow-listed | Use the Cloud SQL Auth Proxy (IAM-based, no IP allow-list) |
| 9 | TriniChat is keyword-based, not a large language model | Integrate the Gemini API for natural-language answers grounded in the catalogue |
| 10 | No points expiry policy (the `expired` transaction type exists but is unused) | Add a scheduled job to expire points after, for example, 12 months of inactivity |
| 11 | No CSRF tokens on POST forms | Add per-session CSRF tokens to all forms and AJAX POSTs |
| 12 | No automated test suite | Add PHPUnit tests for `KreweRewardsManager` and checkout logic |

---

## 16. Glossary

| Term | Meaning |
|---|---|
| **ABV** | Alcohol by volume (%) |
| **IBU** | International Bitterness Units |
| **Krewe** | Jeff Brewery's loyalty community (from Carnival "krewes") |
| **Liming** | Trinidadian slang for hanging out and relaxing |
| **Road Crew / Mas Band / Section Leader / Inner Circle** | Krewe tiers, named after Carnival roles |
| **Redemption reference** | Unique ID for a reward redemption (`KRW-…`) |
| **Voucher code** | Code the customer presents to claim a reward (`JB-…`) |
| **Ledger** | The `points_transactions` table: a permanent history of every points movement |
| **Row-level lock** | `SELECT … FOR UPDATE`; stops other transactions changing a row until the current one finishes |
| **IDOR** | Insecure Direct Object Reference: accessing another user's data by changing an ID in the URL |
| **Cloud Run** | Google's serverless container hosting service |
| **Cloud SQL** | Google's managed PostgreSQL/MySQL service |
| **MVC** | Model–View–Controller architecture pattern |

---

*Jeff Brewery Industries — "Drink the Vision. Live the Culture." 🍻*
