-- =====================================================================
-- Migration 001: Jeff Brewery – Krewe Rewards & Loyalty System
-- Target DBMS: PostgreSQL 14+ (Google Cloud SQL)
-- =====================================================================

BEGIN;

-- Drop legacy empty reward_redemptions and krewe_rewards table so we can replace with full schema + view
DROP TABLE IF EXISTS points_transactions CASCADE;
DROP TABLE IF EXISTS reward_redemptions CASCADE;
DROP VIEW IF EXISTS krewe_rewards CASCADE;
DROP TABLE IF EXISTS krewe_rewards CASCADE;
DROP TABLE IF EXISTS rewards CASCADE;
DROP TABLE IF EXISTS user_points CASCADE;

-- 1. rewards table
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

-- Backwards-compatible view for krewe_rewards
CREATE OR REPLACE VIEW krewe_rewards AS
SELECT
    id,
    name,
    description,
    category,
    points_required,
    cost_points,
    reward_type,
    image_url,
    availability_status,
    stock_quantity,
    redemption_limit,
    is_active,
    created_at,
    updated_at
FROM rewards;

-- 2. user_points table (1:1 with users, synced with krewe_profiles)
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

-- 3. reward_redemptions table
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

-- 4. points_transactions table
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

-- Prevent duplicate order-point award or reversal transactions per order
CREATE UNIQUE INDEX uq_pt_order_purchase_earn
    ON points_transactions (order_id, transaction_type)
    WHERE order_id IS NOT NULL AND transaction_type IN ('purchase_earn', 'order_reversal');

COMMIT;

