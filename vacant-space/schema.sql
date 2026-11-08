-- =====================================================================
-- Jeff Brewery Industries - Complete Relational Database Schema (ERD DDL)
-- Target DBMS: PostgreSQL 14+ (Native DDL)
-- Region: Couva & Port of Spain, Trinidad & Tobago
-- =====================================================================

BEGIN;

DROP TABLE IF EXISTS ai_recommendations CASCADE;
DROP TABLE IF EXISTS activity_events CASCADE;
DROP TABLE IF EXISTS blog_posts CASCADE;
DROP TABLE IF EXISTS wishlist_items CASCADE;
DROP TABLE IF EXISTS points_transactions CASCADE;
DROP TABLE IF EXISTS reward_redemptions CASCADE;
DROP VIEW IF EXISTS krewe_rewards CASCADE;
DROP TABLE IF EXISTS krewe_rewards CASCADE;
DROP TABLE IF EXISTS rewards CASCADE;
DROP TABLE IF EXISTS user_points CASCADE;
DROP TABLE IF EXISTS reviews CASCADE;
DROP TABLE IF EXISTS recipe_timeline_stages CASCADE;
DROP TABLE IF EXISTS custom_recipes CASCADE;
DROP TABLE IF EXISTS order_items CASCADE;
DROP TABLE IF EXISTS orders CASCADE;
DROP TABLE IF EXISTS merch_items CASCADE;
DROP TABLE IF EXISTS beer_food_pairings CASCADE;
DROP TABLE IF EXISTS beer_flavor_tags CASCADE;
DROP TABLE IF EXISTS beers CASCADE;
DROP TABLE IF EXISTS user_saved_cards CASCADE;
DROP TABLE IF EXISTS user_addresses CASCADE;
DROP TABLE IF EXISTS user_badges CASCADE;
DROP TABLE IF EXISTS badges CASCADE;
DROP TABLE IF EXISTS krewe_profiles CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- =====================================================================
-- 1. IDENTITY & USER DOMAIN
-- =====================================================================

CREATE TABLE users (
    id VARCHAR(36) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'customer'
        CHECK (role IN ('customer', 'admin', 'brewer')),
    phone VARCHAR(30) NULL,
    location VARCHAR(150) DEFAULT 'Port of Spain, Trinidad & Tobago',
    favorite_style VARCHAR(100) NULL,
    bio TEXT NULL,
    avatar_url VARCHAR(255) NULL,
    member_since VARCHAR(50) DEFAULT 'March 2024',
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_users_email ON users (email);
CREATE INDEX idx_users_role ON users (role);

CREATE TABLE krewe_profiles (
    user_id VARCHAR(36) PRIMARY KEY,
    points INT NOT NULL DEFAULT 100,
    current_rank VARCHAR(50) NOT NULL DEFAULT 'Freshman Liming',
    next_rank VARCHAR(50) NOT NULL DEFAULT 'Taste Explorer',
    next_rank_points INT NOT NULL DEFAULT 500,
    lifetime_points INT NOT NULL DEFAULT 100,
    tier VARCHAR(30) NOT NULL DEFAULT 'Road Crew'
        CHECK (tier IN ('Road Crew', 'Mas Band', 'Section Leader', 'Inner Circle')),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_krewe_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE badges (
    id VARCHAR(50) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL,
    icon VARCHAR(50) NOT NULL,
    required_points INT NOT NULL DEFAULT 0,
    category VARCHAR(50) DEFAULT 'Milestone'
);

CREATE TABLE user_badges (
    id BIGSERIAL PRIMARY KEY,
    user_id VARCHAR(36) NOT NULL,
    badge_id VARCHAR(50) NOT NULL,
    unlocked_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_user_badge UNIQUE (user_id, badge_id),
    CONSTRAINT fk_ub_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ub_badge FOREIGN KEY (badge_id) REFERENCES badges(id) ON DELETE CASCADE
);

CREATE TABLE user_addresses (
    id BIGSERIAL PRIMARY KEY,
    user_id VARCHAR(36) NOT NULL,
    label VARCHAR(50) NOT NULL DEFAULT 'Home',
    recipient_name VARCHAR(100) NOT NULL,
    street_address VARCHAR(255) NOT NULL,
    apartment VARCHAR(80) NULL,
    city VARCHAR(100) NOT NULL DEFAULT 'Port of Spain',
    postal_code VARCHAR(20) NULL,
    phone VARCHAR(30) NOT NULL,
    is_default BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ua_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX idx_ua_user ON user_addresses (user_id);

CREATE TABLE user_saved_cards (
    id BIGSERIAL PRIMARY KEY,
    user_id VARCHAR(36) NOT NULL,
    cardholder_name VARCHAR(100) NOT NULL,
    brand VARCHAR(30) NOT NULL DEFAULT 'Visa',
    masked_number VARCHAR(30) NOT NULL,
    last4 VARCHAR(4) NOT NULL,
    expiry VARCHAR(7) NOT NULL,
    gateway_token VARCHAR(100) NOT NULL UNIQUE,
    is_default BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX idx_usc_user ON user_saved_cards (user_id);

-- =====================================================================
-- 2. CATALOG & INVENTORY DOMAIN (BEERS & MERCHANDISE)
-- =====================================================================

CREATE TABLE beers (
    id VARCHAR(64) PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    tagline VARCHAR(255) NULL,
    style VARCHAR(80) NOT NULL,
    abv DECIMAL(4,2) NOT NULL,
    ibu INT NOT NULL DEFAULT 20,
    price DECIMAL(8,2) NOT NULL,
    description TEXT NOT NULL,
    vibe VARCHAR(100) NULL,
    availability VARCHAR(20) NOT NULL DEFAULT 'CORE'
        CHECK (availability IN ('CORE', 'LIMITED', 'SEASONAL', 'CUSTOM')),
    stock INT NOT NULL DEFAULT 142,
    max_stock INT NOT NULL DEFAULT 200,
    image_url VARCHAR(255) NOT NULL,
    is_new BOOLEAN NOT NULL DEFAULT FALSE,
    is_bestseller BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_beers_style ON beers (style);
CREATE INDEX idx_beers_availability ON beers (availability);

CREATE TABLE beer_flavor_tags (
    id BIGSERIAL PRIMARY KEY,
    beer_id VARCHAR(64) NOT NULL,
    tag VARCHAR(60) NOT NULL,
    CONSTRAINT fk_bft_beer FOREIGN KEY (beer_id) REFERENCES beers(id) ON DELETE CASCADE
);

CREATE INDEX idx_bft_tag ON beer_flavor_tags (tag);

CREATE TABLE beer_food_pairings (
    id BIGSERIAL PRIMARY KEY,
    beer_id VARCHAR(64) NOT NULL,
    dish VARCHAR(120) NOT NULL,
    CONSTRAINT fk_bfp_beer FOREIGN KEY (beer_id) REFERENCES beers(id) ON DELETE CASCADE
);

CREATE TABLE merch_items (
    id VARCHAR(32) PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    price DECIMAL(8,2) NOT NULL,
    original_price DECIMAL(8,2) NULL,
    category VARCHAR(30) NOT NULL
        CHECK (category IN ('Apparel', 'Glassware', 'Accessories')),
    sold_out BOOLEAN NOT NULL DEFAULT FALSE,
    image_url VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_merch_category ON merch_items (category);

-- =====================================================================
-- 3. ORDERS & COMMERCE FULFILLMENT DOMAIN
-- =====================================================================

CREATE TABLE orders (
    id VARCHAR(32) PRIMARY KEY, -- e.g. JB-9842
    user_id VARCHAR(36) NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'Order Placed'
        CHECK (status IN (
            'Order Placed',
            'Brewing & Bottling',
            'Out for Delivery',
            'Ready for Brewery Collection',
            'Delivered',
            'Cancelled'
        )),
    delivery_method VARCHAR(20) NOT NULL DEFAULT 'delivery'
        CHECK (delivery_method IN ('delivery', 'pickup')),
    carrier VARCHAR(100) DEFAULT 'TT-Post Express Courier',
    tracking_number VARCHAR(100) NULL,
    eta VARCHAR(100) NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    shipping_cost DECIMAL(8,2) NOT NULL DEFAULT 15.00,
    discount DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    final_total DECIMAL(10,2) NOT NULL,
    points_earned INT NOT NULL DEFAULT 50,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'card',
    recipient_first_name VARCHAR(50) NOT NULL,
    recipient_last_name VARCHAR(50) NOT NULL,
    recipient_email VARCHAR(150) NOT NULL,
    recipient_phone VARCHAR(30) NOT NULL,
    delivery_address VARCHAR(255) NOT NULL,
    delivery_apartment VARCHAR(50) NULL,
    delivery_city VARCHAR(100) NOT NULL DEFAULT 'Port of Spain',
    delivery_postal_code VARCHAR(20) NULL,
    delivery_step INT NOT NULL DEFAULT 1,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX idx_orders_user ON orders (user_id);
CREATE INDEX idx_orders_status ON orders (status);

CREATE TABLE order_items (
    id BIGSERIAL PRIMARY KEY,
    order_id VARCHAR(32) NOT NULL,
    item_type VARCHAR(30) NOT NULL
        CHECK (item_type IN ('beer', 'merch', 'custom_recipe', 'gift_card')),
    product_id VARCHAR(64) NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    unit_price DECIMAL(8,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    total_price DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- =====================================================================
-- 4. CRAFT YOUR OWN BREW LAB DOMAIN
-- =====================================================================

CREATE TABLE custom_recipes (
    id VARCHAR(64) PRIMARY KEY, -- rec_101 or custom_169...
    batch_id VARCHAR(64) NOT NULL UNIQUE, -- BATCH-MNG-9842
    user_id VARCHAR(36) NOT NULL,
    name VARCHAR(150) NOT NULL,
    base_malt VARCHAR(100) NOT NULL,
    hops VARCHAR(100) NOT NULL,
    infusion VARCHAR(150) NOT NULL,
    abv DECIMAL(4,2) NOT NULL DEFAULT 6.50,
    ibu INT NOT NULL DEFAULT 35,
    price DECIMAL(8,2) NOT NULL DEFAULT 25.00,
    status VARCHAR(60) NOT NULL DEFAULT 'Primary Fermentation',
    progress_percent INT NOT NULL DEFAULT 10,
    current_stage_index INT NOT NULL DEFAULT 1,
    temperature VARCHAR(20) DEFAULT '18.5 °C',
    gravity VARCHAR(40) DEFAULT '1.014 SG',
    est_completion VARCHAR(80) NULL,
    brewer_notes TEXT NULL,
    notes TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX idx_custom_batch ON custom_recipes (batch_id);

CREATE TABLE recipe_timeline_stages (
    id BIGSERIAL PRIMARY KEY,
    recipe_id VARCHAR(64) NOT NULL,
    step_order INT NOT NULL,
    stage_name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    scheduled_date VARCHAR(60) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'upcoming'
        CHECK (status IN ('completed', 'in_progress', 'upcoming')),
    icon VARCHAR(50) DEFAULT 'flask-conical',
    CONSTRAINT fk_rts_recipe FOREIGN KEY (recipe_id) REFERENCES custom_recipes(id) ON DELETE CASCADE
);

-- =====================================================================
-- 5. REVIEWS, ENGAGEMENT & KREWE REWARDS DOMAIN
-- =====================================================================

CREATE TABLE reviews (
    id BIGSERIAL PRIMARY KEY,
    beer_id VARCHAR(64) NOT NULL,
    user_id VARCHAR(36) NULL,
    user_display_name VARCHAR(100) NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rev_beer FOREIGN KEY (beer_id) REFERENCES beers(id) ON DELETE CASCADE,
    CONSTRAINT fk_rev_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE rewards (
    id SERIAL PRIMARY KEY,
    name VARCHAR(150) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    category VARCHAR(50) NOT NULL,
    points_required INT NOT NULL CHECK (points_required > 0),
    cost_points INT GENERATED ALWAYS AS (points_required) STORED,
    reward_type VARCHAR(30) NOT NULL DEFAULT 'physical'
        CHECK (reward_type IN ('physical', 'discount', 'voucher', 'experience')),
    image_url VARCHAR(255) NOT NULL,
    availability_status VARCHAR(30) NOT NULL DEFAULT 'Available'
        CHECK (availability_status IN ('Available', 'Low Stock', 'Out of Stock', 'Unavailable')),
    stock_quantity INT NULL CHECK (stock_quantity IS NULL OR stock_quantity >= 0),
    redemption_limit INT NULL CHECK (redemption_limit IS NULL OR redemption_limit > 0),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_rewards_category ON rewards (category);
CREATE INDEX idx_rewards_active ON rewards (is_active);
CREATE INDEX idx_rewards_points ON rewards (points_required);

CREATE OR REPLACE VIEW krewe_rewards AS
SELECT
    id, name, description, category, points_required, cost_points,
    reward_type, image_url, availability_status, stock_quantity,
    redemption_limit, is_active, created_at, updated_at
FROM rewards;

CREATE TABLE user_points (
    id BIGSERIAL PRIMARY KEY,
    user_id VARCHAR(36) NOT NULL UNIQUE,
    available_points INT NOT NULL DEFAULT 0 CHECK (available_points >= 0),
    lifetime_points_earned INT NOT NULL DEFAULT 0 CHECK (lifetime_points_earned >= 0),
    lifetime_points_redeemed INT NOT NULL DEFAULT 0 CHECK (lifetime_points_redeemed >= 0),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_up_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX idx_up_user ON user_points (user_id);

CREATE TABLE reward_redemptions (
    id BIGSERIAL PRIMARY KEY,
    user_id VARCHAR(36) NOT NULL,
    reward_id INT NOT NULL,
    points_spent INT NOT NULL CHECK (points_spent > 0),
    redemption_reference VARCHAR(64) NOT NULL UNIQUE,
    voucher_code VARCHAR(64) NULL UNIQUE,
    status VARCHAR(30) NOT NULL DEFAULT 'Pending'
        CHECK (status IN (
            'Pending',
            'Approved',
            'Ready for Collection',
            'Fulfilled',
            'Cancelled',
            'Refunded'
        )),
    redeemed_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fulfilled_at TIMESTAMPTZ NULL,
    admin_notes TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_rr_reward FOREIGN KEY (reward_id) REFERENCES rewards(id) ON DELETE RESTRICT
);

CREATE INDEX idx_rr_user ON reward_redemptions (user_id, redeemed_at DESC);
CREATE INDEX idx_rr_reward ON reward_redemptions (reward_id);
CREATE INDEX idx_rr_status ON reward_redemptions (status);
CREATE INDEX idx_rr_ref ON reward_redemptions (redemption_reference);

CREATE TABLE points_transactions (
    id BIGSERIAL PRIMARY KEY,
    user_id VARCHAR(36) NOT NULL,
    transaction_type VARCHAR(40) NOT NULL
        CHECK (transaction_type IN (
            'purchase_earn',
            'checkout_redeem',
            'reward_redeem',
            'bonus',
            'promotional',
            'admin_adjustment',
            'refund',
            'order_reversal',
            'expired'
        )),
    points_amount INT NOT NULL CHECK (points_amount <> 0),
    description VARCHAR(255) NOT NULL,
    order_id VARCHAR(32) NULL,
    redemption_id BIGINT NULL,
    created_by VARCHAR(36) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_pt_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    CONSTRAINT fk_pt_redemption FOREIGN KEY (redemption_id) REFERENCES reward_redemptions(id) ON DELETE SET NULL
);

CREATE INDEX idx_pt_user ON points_transactions (user_id, created_at DESC);
CREATE INDEX idx_pt_order ON points_transactions (order_id);
CREATE INDEX idx_pt_redemption ON points_transactions (redemption_id);

CREATE UNIQUE INDEX uq_pt_order_purchase_earn
    ON points_transactions (order_id, transaction_type)
    WHERE order_id IS NOT NULL AND transaction_type IN ('purchase_earn', 'order_reversal');

CREATE TABLE wishlist_items (
    id BIGSERIAL PRIMARY KEY,
    user_id VARCHAR(36) NOT NULL,
    product_id VARCHAR(64) NOT NULL,
    product_type VARCHAR(20) NOT NULL DEFAULT 'beer'
        CHECK (product_type IN ('beer', 'merch')),
    added_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_user_product_wishlist UNIQUE (user_id, product_id),
    CONSTRAINT fk_wl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE blog_posts (
    id SERIAL PRIMARY KEY,
    slug VARCHAR(150) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    excerpt TEXT NOT NULL,
    content TEXT NOT NULL,
    author VARCHAR(100) NOT NULL,
    category VARCHAR(80) NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    published_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
-- 6. AUDIT, EVENT STREAM & AI RECOMMENDATION DOMAIN
-- =====================================================================

CREATE TABLE activity_events (
    id VARCHAR(64) PRIMARY KEY, -- e.g. EVT-39F8A1
    user_id VARCHAR(36) NULL,
    event_type VARCHAR(30) NOT NULL
        CHECK (event_type IN (
            'order',
            'pickup',
            'login',
            'craft',
            'points',
            'wishlist',
            'chatbot',
            'recommendation',
            'purchase'
        )),
    customer_name VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount VARCHAR(50) NULL,
    source_component VARCHAR(80) NOT NULL,
    rec_id VARCHAR(64) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ae_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX idx_ae_type ON activity_events (event_type);

CREATE TABLE ai_recommendations (
    id BIGSERIAL PRIMARY KEY,
    source_beer_id VARCHAR(64) NOT NULL,
    target_beer_id VARCHAR(64) NOT NULL,
    match_quality VARCHAR(30) NOT NULL DEFAULT 'High'
        CHECK (match_quality IN ('High', 'Moderate', 'Popularity-Based')),
    recommendations_count INT NOT NULL DEFAULT 0,
    clicks_count INT NOT NULL DEFAULT 0,
    cart_adds_count INT NOT NULL DEFAULT 0,
    purchases_count INT NOT NULL DEFAULT 0,
    conversion_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    insights_note TEXT NULL,
    CONSTRAINT fk_air_source FOREIGN KEY (source_beer_id) REFERENCES beers(id) ON DELETE CASCADE,
    CONSTRAINT fk_air_target FOREIGN KEY (target_beer_id) REFERENCES beers(id) ON DELETE CASCADE
);

COMMIT;
