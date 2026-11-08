-- =====================================================================
-- Jeff Brewery Industries - PostgreSQL Seed Data
-- Run after schema.sql to populate all 19 tables with initial data
-- =====================================================================

BEGIN;

-- 1. Seed Users
INSERT INTO users (id, name, email, password_hash, role, phone, location, favorite_style, bio, member_since)
VALUES
    ('usr_admin_01', 'Jeff Smith', 'admin@jeffbrewery.tt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '+1 (868) 555-0100', 'Couva Estate, Trinidad & Tobago', 'IPA', 'Founder & Master Brewer at Jeff Brewery Industries.', 'January 2024'),
    ('usr_brewer_01', 'Marcus Vance', 'marcus@jeffbrewery.tt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'brewer', '+1 (868) 555-0101', 'Couva, Trinidad & Tobago', 'STOUT', 'Head Brewer specializing in Tobago cacao and Moruga Scorpion infusions.', 'February 2024'),
    ('usr_cust_01', 'Devon Maharaj', 'devon@example.tt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '+1 (868) 555-0199', 'Port of Spain, Trinidad & Tobago', 'IPA', 'Carnival enthusiast and craft beer explorer.', 'March 2024'),
    ('usr_cust_02', 'Keisha Charles', 'keisha@example.tt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '+1 (868) 555-0244', 'San Fernando, Trinidad & Tobago', 'GOSE', 'Loves tart island brews and street food pairings.', 'April 2024')
ON CONFLICT (id) DO NOTHING;

-- 2. Seed Krewe Profiles
INSERT INTO krewe_profiles (user_id, points, current_rank, next_rank, next_rank_points, lifetime_points, tier)
VALUES
    ('usr_admin_01', 2500, 'Carnival King', 'Carnival King', 2500, 3200, 'Inner Circle'),
    ('usr_brewer_01', 1200, 'Carnival King', 'Carnival King', 1000, 1500, 'Inner Circle'),
    ('usr_cust_01', 640, 'Stocked Cooler', 'Carnival King', 1000, 840, 'Section Leader'),
    ('usr_cust_02', 250, 'Taste Explorer', 'Stocked Cooler', 500, 250, 'Mas Band')
ON CONFLICT (user_id) DO NOTHING;

-- 3. Seed Badges
INSERT INTO badges (id, name, description, icon, required_points, category)
VALUES
    ('newbie', 'Freshman Liming', 'Joined the Krewe', '🌴', 0, 'Milestone'),
    ('taster', 'Taste Explorer', 'Reviewed 5 Beers', '🍺', 200, 'Engagement'),
    ('collector', 'Stocked Cooler', 'Placed 3 Orders', '🧊', 500, 'Commerce'),
    ('vip', 'Carnival King', 'Top Tier Loyalty', '👑', 1000, 'VIP')
ON CONFLICT (id) DO NOTHING;

-- 4. Seed User Badges
INSERT INTO user_badges (user_id, badge_id)
VALUES
    ('usr_admin_01', 'newbie'),
    ('usr_admin_01', 'taster'),
    ('usr_admin_01', 'collector'),
    ('usr_admin_01', 'vip'),
    ('usr_cust_01', 'newbie'),
    ('usr_cust_01', 'taster'),
    ('usr_cust_01', 'collector'),
    ('usr_cust_02', 'newbie'),
    ('usr_cust_02', 'taster')
ON CONFLICT (user_id, badge_id) DO NOTHING;

-- 5. Seed Beers
INSERT INTO beers (id, name, tagline, style, abv, ibu, price, description, vibe, availability, stock, max_stock, image_url, is_new, is_bestseller)
VALUES
    ('brechin-castle', 'Brechin Castle', 'Heritage in Every Pour.', 'HISTORIC BLONDE ALE', 4.20, 25, 15.00, 'Inspired by the historic Brechin Castle Estate right here in Couva, this smooth English-inspired Blonde Ale is a direct tribute to the people, craftsmanship, and traditions that built Trinidad''s sugar industry from the ground up.', 'Sugar Estate Heritage', 'CORE', 142, 200, '/public/images/brechin_castle.jpg', TRUE, FALSE),
    ('island-ipa', 'Island IPA', 'Bold confidence, island heat.', 'IPA', 6.50, 65, 18.00, 'A West Coast style IPA that captures the bold confidence of the islands. It hits with piney bitterness upfront and finishes dry, leaving lingering notes of passionfruit and citrus zest.', 'Island Heat', 'CORE', 142, 200, '/public/images/island_ipa.jpg', FALSE, TRUE),
    ('jouvert-lager', 'J''ouvert Lager', 'Sunrise on the road.', 'LAGER', 5.00, 20, 15.00, 'The ultimate Caribbean Lager. Crisp, light malt profile with a slight sweetness that mimics the freshness of a Carnival sunrise. Engineered for "road vibes" and stamina.', 'Carnival Sunrise', 'CORE', 142, 200, '/public/images/jouvert_lager.jpg', FALSE, TRUE),
    ('bitter-truth', 'Bitter Truth Stout', 'Deep reflection in a glass.', 'STOUT', 7.00, 55, 20.00, 'An Export Stout for the serious drinker. It offers depth and maturity with rich molasses, roasted bitterness, and dark cocoa notes. A beer for sipping and reflecting.', 'Maturity & Depth', 'CORE', 142, 200, '/public/images/bitter_truth_stout.jpg', FALSE, FALSE),
    ('ocd-saison', 'OCD Saison', 'Order within chaos.', 'SAISON', 6.80, 28, 24.00, 'A Belgian Saison that balances the chaos of farmhouse funky yeast with the order of lemongrass spice. A prestige pour for those who appreciate complexity.', 'Order vs Chaos', 'LIMITED', 12, 50, '/public/images/OCD Siason.png', FALSE, FALSE),
    ('soca-sorrel', 'Soca Sorrel Ale', 'Celebration in every bubble.', 'ALE', 5.80, 20, 18.00, 'A Fruited Spiced Ale that tastes like Christmas. Tart sorrel (hibiscus), warm ginger, and clove come together to create a festive celebration in a glass.', 'Christmas Celebration', 'SEASONAL', 142, 200, '/public/images/Soca Sorrel Ale.png', TRUE, FALSE),
    ('sugarcane-kolsch', 'Sugarcane Kölsch', 'Sweet heritage, crisp finish.', 'KOLSCH', 5.20, 20, 16.00, 'Paying homage to our sugar mill history, this Kölsch is brewed with fresh cane juice for a subtle sweetness, balanced by a clean malt body and a hint of lime.', 'Heritage', 'CORE', 142, 200, '/public/images/Sugarcne Kolsch.png', FALSE, FALSE),
    ('tamarind-gose', 'Tamarind Gose', 'Street food soul.', 'GOSE', 4.50, 20, 19.00, 'An experimental Sour Gose that captures the essence of Trini street snacks. Bold tamarind tartness meets sea salt and coriander for a lip-smacking finish.', 'Street Food', 'LIMITED', 12, 50, '/public/images/Tamarind Gose.png', TRUE, FALSE),
    ('maracas-mist', 'Maracas Mist', 'North Coast breeze.', 'WHEAT', 5.00, 20, 16.00, 'A Citrus Wheat / Pale Ale hybrid that feels like a cool breeze on Maracas Bay. Soft wheat mouthfeel with refreshing citrus zest accents.', 'Beach Breeze', 'CORE', 142, 200, '/public/images/Maracas Mist.png', FALSE, FALSE),
    ('soca-starter', 'Soca Starter', 'Get de pump started.', 'IPA', 4.80, 65, 15.00, 'A Session IPA designed for pre-fete energy. Low bitterness but packed with tropical hops to get the vibes going without slowing you down.', 'Pre-fete Energy', 'CORE', 142, 200, '/public/images/Soca Starter.png', FALSE, FALSE),
    ('midnight-robber', 'Midnight Robber', 'Surrender to the taste.', 'STOUT', 8.00, 55, 25.00, 'A Strong Stout / Black Ale inspired by the Midnight Robber character. Intense dark roast, spicy molasses, and a high ABV that commands respect.', 'Resistance & Power', 'LIMITED', 12, 50, '/public/images/Midnight Robber.png', FALSE, FALSE)
ON CONFLICT (id) DO NOTHING;

-- 6. Seed Beer Flavor Tags
INSERT INTO beer_flavor_tags (beer_id, tag)
VALUES
    ('brechin-castle', 'Biscuit Sweetness'),
    ('brechin-castle', 'Floral Aromas'),
    ('brechin-castle', 'Crisp Finish'),
    ('brechin-castle', 'Smooth Malt'),
    ('island-ipa', 'Passionfruit'),
    ('island-ipa', 'Citrus'),
    ('island-ipa', 'Pine'),
    ('island-ipa', 'Dry Finish'),
    ('jouvert-lager', 'Light Malt'),
    ('jouvert-lager', 'Crisp'),
    ('jouvert-lager', 'Slight Sweetness'),
    ('bitter-truth', 'Molasses'),
    ('bitter-truth', 'Roasted Bitterness'),
    ('bitter-truth', 'Cocoa'),
    ('ocd-saison', 'Dry Farmhouse'),
    ('ocd-saison', 'Spice'),
    ('ocd-saison', 'Lemongrass'),
    ('soca-sorrel', 'Tart Sorrel'),
    ('soca-sorrel', 'Ginger'),
    ('soca-sorrel', 'Clove'),
    ('sugarcane-kolsch', 'Clean Malt'),
    ('sugarcane-kolsch', 'Cane Sweetness'),
    ('sugarcane-kolsch', 'Lime'),
    ('tamarind-gose', 'Tamarind Tart'),
    ('tamarind-gose', 'Sea Salt'),
    ('tamarind-gose', 'Coriander'),
    ('maracas-mist', 'Citrus Zest'),
    ('maracas-mist', 'Soft Wheat'),
    ('maracas-mist', 'Refreshing'),
    ('soca-starter', 'Tropical Hops'),
    ('soca-starter', 'Low Bitterness'),
    ('soca-starter', 'Citrus'),
    ('midnight-robber', 'Dark Roast'),
    ('midnight-robber', 'Molasses Spice'),
    ('midnight-robber', 'Intense');

-- 7. Seed Beer Food Pairings
INSERT INTO beer_food_pairings (beer_id, dish)
VALUES
    ('brechin-castle', 'Pholourie'),
    ('brechin-castle', 'Fruit Cake'),
    ('brechin-castle', 'Christmas Ham'),
    ('island-ipa', 'Spicy Curry'),
    ('island-ipa', 'Geera Pork'),
    ('island-ipa', 'Buffalo Wings'),
    ('jouvert-lager', 'Doubles'),
    ('jouvert-lager', 'Corn Soup'),
    ('jouvert-lager', 'Pholourie'),
    ('bitter-truth', 'Rich Chocolate Cake'),
    ('bitter-truth', 'Oxtail Stew'),
    ('bitter-truth', 'Blue Cheese'),
    ('ocd-saison', 'Grilled Seafood'),
    ('ocd-saison', 'Goat Cheese Salad'),
    ('ocd-saison', 'Thai Curry'),
    ('soca-sorrel', 'Pastelles'),
    ('soca-sorrel', 'Ham'),
    ('soca-sorrel', 'Black Cake'),
    ('sugarcane-kolsch', 'Grilled Fish'),
    ('sugarcane-kolsch', 'Ceviche'),
    ('sugarcane-kolsch', 'Light Salads'),
    ('tamarind-gose', 'Chow'),
    ('tamarind-gose', 'Shark & Bake'),
    ('tamarind-gose', 'Fried Calamari'),
    ('maracas-mist', 'Bake & Shark'),
    ('maracas-mist', 'Fruit Salad'),
    ('maracas-mist', 'Grilled Shrimp'),
    ('soca-starter', 'BBQ Chicken'),
    ('soca-starter', 'Pizza'),
    ('soca-starter', 'Chips'),
    ('midnight-robber', 'Steak'),
    ('midnight-robber', 'Dark Chocolate'),
    ('midnight-robber', 'Strong Cheese');

-- 8. Seed Merchandise Items
INSERT INTO merch_items (id, name, price, original_price, category, sold_out, image_url)
VALUES
    ('m1', 'Logo Rope Hat - Assorted Colours', 295.00, NULL, 'Apparel', FALSE, 'https://placehold.co/600x750/00695C/FFFFFF.png?text=Logo+Rope+Hat'),
    ('m2', 'Tin Tacker Sign - Island Series', 250.00, NULL, 'Accessories', TRUE, 'https://placehold.co/600x750/FF6F00/FFFFFF.png?text=Tin+Tacker+Sign'),
    ('m3', 'Island Series Willi Becher Glass - 16oz', 75.00, NULL, 'Glassware', FALSE, 'https://placehold.co/600x750/FFD54F/171717.png?text=Willi+Becher+Glass'),
    ('m4', 'Island Series Can Taster Glass - 5oz', 55.00, NULL, 'Glassware', FALSE, 'https://placehold.co/600x750/CE1126/FFFFFF.png?text=Can+Taster'),
    ('m5', 'Vintage Logo Trucker', 275.00, NULL, 'Apparel', FALSE, 'https://placehold.co/600x750/171717/FFFFFF.png?text=Vintage+Logo+Trucker'),
    ('m8', 'Logo Beach Towel', 450.00, NULL, 'Accessories', FALSE, 'https://placehold.co/600x750/00695C/FFFFFF.png?text=Logo+Beach+Towel'),
    ('m12', 'Logo Hoodie - French Terry Pullover', 395.00, NULL, 'Apparel', FALSE, 'https://placehold.co/600x750/333333/FFFFFF.png?text=French+Terry+Hoodie'),
    ('m13', 'Unisex Logo T-Shirt', 150.00, NULL, 'Apparel', FALSE, 'https://placehold.co/600x750/FFFFFF/171717.png?text=Unisex+Logo+Tee'),
    ('m15', 'Branded Willi Becher Glass - 12oz', 40.00, 48.00, 'Glassware', FALSE, 'https://placehold.co/600x750/FF6F00/FFFFFF.png?text=Willi+Becher+12oz'),
    ('m16', 'Branded Teku Glass - 11.2oz', 72.00, 80.00, 'Glassware', FALSE, 'https://placehold.co/600x750/FFD54F/171717.png?text=Teku+Glass')
ON CONFLICT (id) DO NOTHING;

-- 9. Seed Reviews
INSERT INTO reviews (beer_id, user_id, user_display_name, rating, comment)
VALUES
    ('island-ipa', 'usr_cust_01', 'TriniMan', 5, 'Real vibes in this bottle!'),
    ('island-ipa', 'usr_cust_02', 'IsleSip', 4, 'Good flavor, stronger than I thought.'),
    ('maracas-mist', 'usr_cust_01', 'TriniMan', 5, 'Best cold one after a swim at Maracas Bay.');

-- 10. Seed Krewe Rewards (Original 4 + 12 Expanded Catalogue Rewards)
INSERT INTO rewards (name, description, category, points_required, reward_type, image_url, availability_status, stock_quantity, redemption_limit, is_active)
VALUES
    ('Limited Edition Island Teku Glass', 'Hand-blown 11.2oz stemmed Teku craft beer glass etched with the Jeff Brewery Couva Estate crest.', 'Drinkware', 350, 'physical', '/public/images/limited_edition_teku_glass.jpg', 'Available', 40, 2, TRUE),
    ('Free 6-Pack of J''ouvert Lager', 'Redeem for a chilled 6-pack of our signature crisp 5.0% ABV J''ouvert Lager at the Couva Taproom or with your next island delivery.', 'Rewards', 400, 'voucher', '/public/images/jouvert_lager.jpg', 'Available', 50, 3, TRUE),
    ('Custom Brew Lab 20% Batch Discount Voucher', 'Unlock 20% off your next custom small-batch fermentation recipe in the Couva Craft Your Own Brew Lab.', 'Discount', 500, 'discount', '/public/images/brew_lab_discount_voucher.jpg', 'Available', NULL, 5, TRUE),
    ('Couva Estate VIP Taproom Tasting Pass (2 Guests)', 'Guided sensory tasting and cellar tour for two guests at the historic Couva Industrial Estate Brewpub.', 'Experience', 750, 'experience', '/public/images/vip_taproom_tasting_pass.jpg', 'Available', 25, 2, TRUE),
    ('Krewe Sticker Pack', 'Weatherproof die-cut vinyl sticker pack featuring Midnight Robber, Maracas Mist, Island IPA, and the Jeff Brewery crest.', 'Merchandise', 250, 'physical', '/public/images/krewe_sticker_pack.jpg', 'Available', 100, 5, TRUE),
    ('Jeff Brewery Can Glass', '16oz nucleation-etched craft can glass engineered to lock in tropical hop aromatics and a creamy head.', 'Drinkware', 600, 'physical', '/public/images/jeff_brewery_can_glass.jpg', 'Available', 45, 4, TRUE),
    ('10% Off Next Order', 'Instant digital discount voucher valid for 10% off your next online beer, merch, or custom brew order.', 'Discount', 750, 'discount', '/public/images/coupon_10_off_next_order.jpg', 'Available', NULL, 10, TRUE),
    ('Krewe Brewery Cap', 'Structured 6-panel snapback cap with embroidered gold Jeff Brewery Krewe insignia and breathable mesh back.', 'Apparel', 850, 'physical', '/public/images/krewe_brewery_cap.jpg', 'Available', 30, 2, TRUE),
    ('Krewe T-Shirt (Limited)', 'Heavyweight combed-cotton streetwear tee featuring limited-run Carnival Krewe back print and woven hem tag.', 'Apparel', 1200, 'physical', '/public/images/krewe_tshirt_limited.jpg', 'Available', 20, 2, TRUE),
    ('Free Beer Voucher (330ml)', 'Single-bottle or draft pour voucher redeemable for any Core or Seasonal 330ml Jeff Brewery craft beer.', 'Rewards', 1500, 'voucher', '/public/images/free_beer_voucher_330ml.jpg', 'Available', 60, 4, TRUE),
    ('Krewe Gift Box', 'Curated presentation collector box containing 4 signature Trini craft brews, a branded coaster set, and tasting notes.', 'Merchandise', 1800, 'physical', '/public/images/krewe_gift_box.jpg', 'Available', 15, 2, TRUE),
    ('Limited Drop Early Access', 'Priority 48-hour VIP allocation pass to reserve small-batch barrel-aged and Carnival limited releases before public launch.', 'Access', 2000, 'voucher', '/public/images/limited_drop_early_access.jpg', 'Available', 30, 1, TRUE),
    ('Free Tasting Flight', 'Complimentary 6-pour artisanal tasting flight paddle at the Couva Taproom with paired Trinidadian cutter bites.', 'Experience', 2500, 'experience', '/public/images/free_tasting_flight.jpg', 'Available', 25, 2, TRUE),
    ('Personalised Krewe Glass', 'Custom laser-engraved 500ml tankard featuring your name, Krewe rank, and member year.', 'Merchandise', 3000, 'physical', '/public/images/personalised_krewe_glass.jpg', 'Low Stock', 8, 1, TRUE),
    ('Krewe Members Night', 'All-inclusive VIP invitation to our quarterly Krewe Members Lock-In Night with live parang/soca acoustics and experimental keg taps.', 'Experience', 3500, 'experience', '/public/images/krewe_members_night.jpg', 'Available', 20, 2, TRUE),
    ('Brewday Experience', 'Spend a full day in the Couva brewhouse alongside Head Brewer Marcus Vance—mash in, hop the kettle, enjoy lunch, and take home a case from the batch.', 'Prestige', 5000, 'experience', '/public/images/brewday_experience.jpg', 'Low Stock', 5, 1, TRUE)
ON CONFLICT (name) DO NOTHING;

INSERT INTO user_points (user_id, available_points, lifetime_points_earned, lifetime_points_redeemed)
SELECT id, 100, 100, 0 FROM users
ON CONFLICT (user_id) DO NOTHING;

-- 11. Seed Blog Posts
INSERT INTO blog_posts (slug, title, excerpt, content, author, category, image_url)
VALUES
    ('history-of-craft-brewing-trinidad', 'The History & Evolution of Craft Brewing in Trinidad & Tobago', 'From the historic sugar estates of Couva to modern craft microbreweries, explore how Trinidad transformed tropical ingredients into world-class beers.', 'Sitting on the veranda watching the sun dip over the Gulf of Paria, there is nothing quite like cracking open a cold one. Today, Jeff Brewery Industries is leading a modern craft revolution with Tobago organic cacao, Moruga Scorpion peppers, and Maracas citrus.', 'Jeff Smith (Founder)', 'Brewery History', 'https://images.unsplash.com/photo-1559526324-4b87b5e36e44?auto=format&fit=crop&w=1200&q=80'),
    ('pairing-island-ipa-geera-pork', 'Pairing Island IPA with Spicy Trinidadian Geera Pork & Curry', 'How the bright citrus hops and piney bitterness of West Coast IPAs cut through rich coconut curries and Scotch Bonnet pepper heat.', 'The secret lies in the hop alpha acids. The crisp bitterness of Citra and Cascade hops cuts right through heavy coconut milk curries, while tropical passionfruit aromas complement Scotch Bonnet heat.', 'Chef Maria Gonzales', 'Culinary & Pairings', 'https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?auto=format&fit=crop&w=1200&q=80'),
    ('behind-the-brew-moruga-cacao', 'Behind the Brew: Infusing Trinidad Moruga Scorpion & Tobago Cacao', 'Discover how we balance extreme heat with dark roasted malts, organic Tobago cacao nibs, and local sorrel in our custom craft lab.', 'In our Couva Brew Lab, experimentation is a religion. We steep roasted organic cacao nibs from Tobago in cold conditioning tanks for 72 hours for a velvety dark chocolate mouthfeel.', 'Marcus Vance (Head Brewer)', 'Brew Lab Experiments', 'https://images.unsplash.com/photo-1566633806327-68e152aaf26d?auto=format&fit=crop&w=1200&q=80')
ON CONFLICT (slug) DO NOTHING;

-- 12. Seed Sample Order & Order Items
INSERT INTO orders (id, user_id, status, delivery_method, carrier, tracking_number, eta, subtotal, shipping_cost, discount, final_total, points_earned, payment_method, recipient_first_name, recipient_last_name, recipient_email, recipient_phone, delivery_address, delivery_city, delivery_step)
VALUES
    ('JB-9842', 'usr_cust_01', 'Out for Delivery', 'delivery', 'TT-Post Express Courier', 'TTP-8849201-TT', 'Today by 5:00 PM', 72.00, 15.00, 0.00, 87.00, 87, 'card', 'Devon', 'Maharaj', 'devon@example.tt', '+1 (868) 555-0199', '14 Ariapita Avenue, Woodbrook', 'Port of Spain', 3)
ON CONFLICT (id) DO NOTHING;

INSERT INTO order_items (order_id, item_type, product_id, product_name, unit_price, quantity, total_price)
VALUES
    ('JB-9842', 'beer', 'island-ipa', 'Island IPA', 18.00, 2, 36.00),
    ('JB-9842', 'beer', 'jouvert-lager', 'J''ouvert Lager', 15.00, 1, 15.00),
    ('JB-9842', 'beer', 'brechin-castle', 'Brechin Castle', 15.00, 1, 15.00);

-- 13. Seed Sample Custom Recipe & Timeline
INSERT INTO custom_recipes (id, batch_id, user_id, name, base_malt, hops, infusion, abv, ibu, price, status, progress_percent, current_stage_index, temperature, gravity, est_completion, brewer_notes)
VALUES
    ('rec_101', 'BATCH-MNG-9842', 'usr_cust_01', 'Moruga Mango Haze', 'Maris Otter Pale Malt', 'Citra & Mosaic', 'Julie Mango & Moruga Scorpion', 6.80, 48, 28.00, 'Primary Fermentation', 55, 2, '19.2 °C', '1.016 SG', '4 Days Remaining', 'Active krausen formation; tropical mango esters balanced with gentle pepper warmth.')
ON CONFLICT (id) DO NOTHING;

INSERT INTO recipe_timeline_stages (recipe_id, step_order, stage_name, description, scheduled_date, status, icon)
VALUES
    ('rec_101', 1, 'Mashing & Wort Boil', 'Milled Maris Otter grains mashed at 66°C with late-addition Citra hops.', 'Completed', 'completed', 'flame'),
    ('rec_101', 2, 'Primary Fermentation & Botanical Infusion', 'Fermenting with tropical ale yeast and steeping Julie mango + micro-dosed Moruga extract.', 'In Progress', 'in_progress', 'flask-conical'),
    ('rec_101', 3, 'Cold Crash & Bright Tank Conditioning', 'Chilling to 2°C for clarity and carbonation.', 'Upcoming', 'upcoming', 'snowflake'),
    ('rec_101', 4, 'Canning & Couva Dispatch', 'Custom-labeled 4-pack ready for delivery or taproom collection.', 'Upcoming', 'upcoming', 'package-check');

-- 14. Seed AI Recommendations
INSERT INTO ai_recommendations (source_beer_id, target_beer_id, match_quality, recommendations_count, clicks_count, cart_adds_count, purchases_count, conversion_rate, insights_note)
VALUES
    ('island-ipa', 'soca-starter', 'High', 340, 142, 88, 64, 18.82, 'Customers who enjoy bold West Coast hops frequently add Soca Starter as a daytime session companion.'),
    ('bitter-truth', 'midnight-robber', 'High', 210, 95, 61, 45, 21.43, 'Strong cross-sell affinity among dark roasted malt and Tobago cacao fans.'),
    ('jouvert-lager', 'maracas-mist', 'Moderate', 415, 160, 92, 58, 13.98, 'Popular beach and cooler bundle pairing.');

-- 15. Seed Activity Events
INSERT INTO activity_events (id, user_id, event_type, customer_name, description, amount, source_component, rec_id)
VALUES
    ('EVT-39F8A1', 'usr_cust_01', 'order', 'Devon Maharaj', 'Placed order JB-9842 (Island IPA, J''ouvert Lager, Brechin Castle)', '$87.00 TTD', 'CheckoutController', NULL),
    ('EVT-39F8A2', 'usr_cust_01', 'craft', 'Devon Maharaj', 'Submitted custom recipe BATCH-MNG-9842 (Moruga Mango Haze)', '$28.00 TTD', 'CraftController', 'rec_101'),
    ('EVT-39F8A3', 'usr_cust_02', 'recommendation', 'Keisha Charles', 'LimeBot recommended Tamarind Gose for Shark & Bake pairing', NULL, 'LimeBot AI', NULL)
ON CONFLICT (id) DO NOTHING;

COMMIT;

