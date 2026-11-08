<?php

class Database {
    private static $pdo = null;

    /**
     * Establishes a secure connection to your live Google Cloud SQL PostgreSQL database
     * using environment configurations.
     */
    public static function connect() {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        // Load .env from project root if present
        $envFile = dirname(__DIR__, 2) . '/.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $k = trim($k);
                $v = trim(trim($v), "\"'");
                if ($k !== '' && getenv($k) === false) {
                    putenv("$k=$v");
                    $_ENV[$k] = $v;
                }
            }
        }

        // Pull connection details from .env / environment variables
        $host = getenv('DB_HOST') ?: '35.255.129.220';
        $port = getenv('DB_PORT') ?: '5432';
        $dbname = getenv('DB_NAME') ?: 'postgres';
        $username = getenv('DB_USER') ?: 'postgres';
        $password = getenv('DB_PASSWORD') ?: 'Create1357.';

        // On Cloud Run, connect through the attached Cloud SQL Unix socket
        // (/cloudsql/<INSTANCE_CONNECTION_NAME>) instead of the public IP.
        $instanceConnectionName = getenv('INSTANCE_CONNECTION_NAME');
        if (!empty($instanceConnectionName)) {
            $host = '/cloudsql/' . $instanceConnectionName;
        }

        // Build connection string matching Postgres requirements
        $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;connect_timeout=5";

        self::$pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        return self::$pdo;
    }

    public static $MOCK_REVIEWS = [
        ['id' => '1', 'user' => 'TriniMan', 'rating' => 5, 'comment' => 'Real vibes in this bottle!', 'date' => '2023-10-12'],
        ['id' => '2', 'user' => 'IsleSip', 'rating' => 4, 'comment' => 'Good flavor, stronger than I thought.', 'date' => '2023-11-01']
    ];

    public static $BADGES = [
        ['id' => 'newbie', 'name' => 'Freshman Liming', 'description' => 'Joined the Krewe', 'icon' => '🌴', 'requiredPoints' => 0],
        ['id' => 'taster', 'name' => 'Taste Explorer', 'description' => 'Reviewed 5 Beers', 'icon' => '🍺', 'requiredPoints' => 200],
        ['id' => 'collector', 'name' => 'Stocked Cooler', 'description' => 'Placed 3 Orders', 'icon' => '🧊', 'requiredPoints' => 500],
        ['id' => 'vip', 'name' => 'Carnival King', 'description' => 'Top Tier Loyalty', 'icon' => '👑', 'requiredPoints' => 1000]
    ];

    public static $BEERS = []; // Will initialize in a static initializer context conceptually, but PHP arrays don't allow complex initialization containing variables directly. Let's explicitly define it:

    public static $BLOG_POSTS = [
        [
            'id' => '1',
            'title' => 'The History & Evolution of Craft Brewing in Trinidad & Tobago',
            'excerpt' => 'From the historic sugar estates of Couva to modern craft microbreweries, explore how Trinidad transformed tropical ingredients into world-class beers.',
            'content' => "Sitting on the veranda watching the sun dip over the Gulf of Paria, there's nothing quite like cracking open a cold one. But not just any beer—something that speaks to the soul of the island.\n\nThe history of brewing in Trinidad & Tobago is as rich and complex as a well-aged stout. It dates back to colonial sugar estates like Brechin Castle in Couva, where workers and landowners alike brewed fermented beverages from sugarcane molasses, local fruits, and island yeasts.\n\nToday, Jeff Brewery Industries is leading a modern craft revolution. We take local ingredients like Tobago organic cacao, Moruga Scorpion peppers, and Maracas citrus, fusing traditional brewing science with bold Caribbean flavor engineering.",
            'date' => 'July 28, 2026',
            'image' => 'https://images.unsplash.com/photo-1559526324-4b87b5e36e44?auto=format&fit=crop&w=1200&q=80',
            'author' => 'Jeff Smith (Founder)',
            'category' => 'Brewery History'
        ],
        [
            'id' => '2',
            'title' => 'Pairing Island IPA with Spicy Trinidadian Geera Pork & Curry',
            'excerpt' => 'How the bright citrus hops and piney bitterness of West Coast IPAs cut through rich coconut curries and Scotch Bonnet pepper heat.',
            'content' => "Trinbagonian food is renowned worldwide for its intense spice, garlic depth, and bold curry profiles. Pairing wine with Geera Pork or Pepper Roti can be tricky, but an Island IPA is pure perfection.\n\nThe secret lies in the hop alpha acids. The crisp bitterness of Citra and Cascade hops cuts right through heavy coconut milk curries, while the tropical passionfruit aromas complement Scotch Bonnet heat without overwhelming your palate.\n\nPro-Tip from Chef Maria: Serve your Island IPA chilled at 6°C alongside hot Geera Pork or Doubles with extra pepper sauce for the ultimate weekend liming experience!",
            'date' => 'July 15, 2026',
            'image' => 'https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?auto=format&fit=crop&w=1200&q=80',
            'author' => 'Chef Maria Gonzales',
            'category' => 'Culinary & Pairings'
        ],
        [
            'id' => '3',
            'title' => 'Behind the Brew: Infusing Trinidad Moruga Scorpion & Tobago Cacao',
            'excerpt' => 'Discover how we balance extreme heat with dark roasted malts, organic Tobago cacao nibs, and local sorrel in our custom craft lab.',
            'content' => "In our Couva Brew Lab, experimentation is a religion. When we set out to create 'Jeff's Spicy Mango Haze' and 'Port of Spain Cocoa Stout', we knew we had to source ingredients directly from local island farmers.\n\nFor our cocoa stout, we steep roasted organic cacao nibs from Tobago in cold conditioning tanks for 72 hours. This produces a velvety, dark chocolate mouthfeel without adding heavy sweetness.\n\nFor our spicy fruit ales, we micro-extract Moruga Scorpion pepper oil to deliver a subtle warm glow on the finish without burning the throat. It is precision flavor engineering at its finest.",
            'date' => 'June 30, 2026',
            'image' => 'https://images.unsplash.com/photo-1566633806327-68e152aaf26d?auto=format&fit=crop&w=1200&q=80',
            'author' => 'Marcus Vance (Head Brewer)',
            'category' => 'Brew Lab Experiments'
        ],
        [
            'id' => '4',
            'title' => 'J\'ouvert Lager: The Science of Sustained Carnival Energy',
            'excerpt' => 'Why low-ABV crisp pilsners brewed with mineral-rich island spring water are the ultimate choice for road stamina and hot sun celebrations.',
            'content' => "Carnival Monday & Tuesday demand extraordinary physical endurance. Dancing behind the truck under the blazing Caribbean sun for 12 hours straight requires proper hydration and sessionable beverages.\n\nOur J'ouvert Lager is engineered specifically for 'road stamina'. Brewed to a clean 5.0% ABV with 100% pilsner malt and balanced island minerals, it delivers a crisp, refreshing mouthfeel that quenches thirst without causing early fatigue.\n\nKeep a cooler stocked with J'ouvert Lager for your band, drink plenty of water, and enjoy the sunrise on the road!",
            'date' => 'June 12, 2026',
            'image' => 'https://images.unsplash.com/photo-1518176258769-f227c798150e?auto=format&fit=crop&w=1200&q=80',
            'author' => 'Dr. Liam Hosein (Flavor Engineer)',
            'category' => 'Culture & Science'
        ],
        [
            'id' => '5',
            'title' => 'Sustainability at Couva Estate: Turning Spent Grain into Livestock Feed',
            'excerpt' => 'Our zero-waste initiative donates 100% of spent mashing grains to local dairy farmers in Couva, closing the loop on Caribbean agriculture.',
            'content' => "Craft brewing requires substantial agricultural inputs, but what happens to the malted barley after we extract all the fermentable sugars during mashing?\n\nAt Jeff Brewery, 100% of our spent grains are collected daily by local livestock and dairy farmers across the Couva estate region. Spent grains are high in protein and fiber, providing nutritious feed for cattle and pigs while keeping tons of organic waste out of Trinidadian landfills.\n\nSustainability isn't a buzzword for us; it's how we ensure the islands remain green and vibrant for generations to come.",
            'date' => 'May 22, 2026',
            'image' => 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1200&q=80',
            'author' => 'Sarah Boodhoo (Sustainability Lead)',
            'category' => 'Sustainability'
        ],
        [
            'id' => '6',
            'title' => 'The Rise of the Craft Beer Krewe: Loyalty Rewards & Community Brews',
            'excerpt' => 'How our digital Krewe points system lets beer lovers rank up from Freshmen Limers to Master Brewers and shape upcoming seasonal releases.',
            'content' => "Beer is inherently social. In Trinidad & Tobago, liming with friends is where ideas are born, stories are shared, and lifelong bonds are forged.\n\nWe created the Jeff Brewery Krewe Loyalty Program to give back to our community. Every purchase, product review, and custom recipe crafted in our lab earns you Krewe Points. As you rank up from Freshman Limer to Legendary Brewmaster, you unlock VIP discounts, free merch, taproom tasting passes, and even voting rights on our next seasonal release!\n\nJoin the Krewe today and help us write the next chapter of Caribbean craft beer.",
            'date' => 'May 05, 2026',
            'image' => 'https://images.unsplash.com/photo-1575444758702-4a6b9222336e?auto=format&fit=crop&w=1200&q=80',
            'author' => 'Jeff Smith (Founder)',
            'category' => 'Community & Vibes'
        ]
    ];

    public static $MERCH_ITEMS = [
        'm1' => ['name' => 'Logo Rope Hat - Assorted Colours', 'price' => 295, 'category' => 'Apparel', 'image' => 'https://placehold.co/600x750/00695C/FFFFFF.png?text=Logo+Rope+Hat\n(Assorted+Colours)'],
        'm2' => ['name' => 'Tin Tacker Sign - Island Series', 'price' => 250, 'category' => 'Accessories', 'soldOut' => true, 'image' => 'https://placehold.co/600x750/FF6F00/FFFFFF.png?text=Tin+Tacker+Sign\n(Island+Series)'],
        'm3' => ['name' => 'Island Series Willi Becher Glass - 16oz', 'price' => 75, 'category' => 'Glassware', 'image' => 'https://placehold.co/600x750/FFD54F/171717.png?text=Willi+Becher+Glass\n(16oz)'],
        'm4' => ['name' => 'Island Series Can Taster Glass - 5oz', 'price' => 55, 'category' => 'Glassware', 'image' => 'https://placehold.co/600x750/CE1126/FFFFFF.png?text=Can+Taster\n(5oz)'],
        'm5' => ['name' => 'Vintage Logo Trucker', 'price' => 275, 'category' => 'Apparel', 'image' => 'https://placehold.co/600x750/171717/FFFFFF.png?text=Vintage+Logo\nTrucker'],
        'm6' => ['name' => 'Logo Trucker', 'price' => 275, 'category' => 'Apparel', 'image' => 'https://placehold.co/600x750/00695C/FFFFFF.png?text=Logo+Trucker\n(Standard)'],
        'm7' => ['name' => 'Brewed for the Journey Trucker', 'price' => 275, 'category' => 'Apparel', 'image' => 'https://placehold.co/600x750/FF6F00/FFFFFF.png?text=Journey+Trucker\n(Mesh+Back)'],
        'm8' => ['name' => 'Logo Beach Towel', 'price' => 450, 'category' => 'Accessories', 'image' => 'https://placehold.co/600x750/00695C/FFFFFF.png?text=Logo+Beach+Towel\n(Oversized)'],
        'm9' => ['name' => 'Branded Can Taster Glass - 5oz', 'price' => 40, 'category' => 'Glassware', 'image' => 'https://placehold.co/600x750/FFD54F/171717.png?text=Branded+Taster\n(5oz)'],
        'm10' => ['name' => 'Branded Willi Becher Glass 2024 - 13oz', 'price' => 45, 'category' => 'Glassware', 'image' => 'https://placehold.co/600x750/171717/FFFFFF.png?text=Willi+Becher+2024\n(13oz)'],
        'm11' => ['name' => 'Branded Willi Becher Glass 2024 - 16oz', 'price' => 50, 'category' => 'Glassware', 'image' => 'https://placehold.co/600x750/171717/FFFFFF.png?text=Willi+Becher+2024\n(16oz)'],
        'm12' => ['name' => 'Logo Hoodie - French Terry Pullover', 'price' => 395, 'category' => 'Apparel', 'image' => 'https://placehold.co/600x750/333333/FFFFFF.png?text=French+Terry\nHoodie'],
        'm13' => ['name' => 'Unisex Logo T-Shirt', 'price' => 150, 'category' => 'Apparel', 'image' => 'https://placehold.co/600x750/FFFFFF/171717.png?text=Unisex+Logo+Tee'],
        'm14' => ['name' => 'Logo Jersey Hoodie', 'price' => 325, 'category' => 'Apparel', 'image' => 'https://placehold.co/600x750/CE1126/FFFFFF.png?text=Jersey+Hoodie\n(Lightweight)'],
        'm15' => ['name' => 'Branded Willi Becher Glass - 12oz', 'price' => 40, 'originalPrice' => 48, 'category' => 'Glassware', 'image' => 'https://placehold.co/600x750/FF6F00/FFFFFF.png?text=Willi+Becher\n(12oz)'],
        'm16' => ['name' => 'Branded Teku Glass - 11.2oz', 'price' => 72, 'originalPrice' => 80, 'category' => 'Glassware', 'image' => 'https://placehold.co/600x750/FFD54F/171717.png?text=Teku+Glass\n(11.2oz)'],
        'm17' => ['name' => 'Logo Tin Sign', 'price' => 199, 'category' => 'Accessories', 'image' => 'https://placehold.co/600x750/00695C/FFFFFF.png?text=Logo+Tin+Sign\n(Classic)'],
        'm18' => ['name' => 'Tap Handle', 'price' => 395, 'category' => 'Accessories', 'image' => 'https://placehold.co/600x750/171717/FFFFFF.png?text=Custom+Tap+Handle\n(Wood)'],
        'm19' => ['name' => 'Limited Edition Christmas Sweater 2023', 'price' => 350, 'originalPrice' => 359, 'category' => 'Apparel', 'image' => 'https://placehold.co/600x750/CE1126/FFFFFF.png?text=Xmas+Sweater\n(2023+Edition)'],
        'm20' => ['name' => 'Key Ring - Antique Brass', 'price' => 40, 'originalPrice' => 49, 'category' => 'Accessories', 'image' => 'https://placehold.co/600x750/B8860B/FFFFFF.png?text=Brass+Key+Ring'],
    ];

    public static function getBeerById($id) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['user']['saved_recipes'])) {
            foreach ($_SESSION['user']['saved_recipes'] as $recipe) {
                if (($recipe['id'] ?? '') === $id || ($recipe['batch_id'] ?? '') === $id) {
                    $unitPrice = isset($recipe['price']) ? floatval($recipe['price']) : (!empty($recipe['is_pilot']) ? 175.00 : 25.00);
                    return [
                        'id' => $recipe['id'],
                        'name' => $recipe['name'] . (!empty($recipe['is_pilot']) ? ' (Pilot Keg Batch)' : ' (Custom 6-Pack)'),
                        'tagline' => 'Custom Craft Brew Lab Creation',
                        'style' => strtoupper($recipe['base'] ?? 'CRAFT LAGER'),
                        'abv' => floatval($recipe['abv'] ?? 5.0),
                        'price' => $unitPrice,
                        'description' => 'Custom craft brew infused with ' . ($recipe['infusion'] ?? 'special spices') . '.',
                        'flavorProfile' => explode('&', $recipe['infusion'] ?? ''),
                        'pairing' => ['Custom Tastes', 'Island Vibe'],
                        'vibe' => 'Craft Lab Original',
                        'availability' => 'CUSTOM',
                        'image' => 'https://images.unsplash.com/photo-1566633806327-68e152aaf26d?auto=format&fit=crop&w=600&q=80',
                        'reviews' => []
                    ];
                }
            }
        }

        // Also check PostgreSQL custom_recipes table if recipe was purchased or saved across sessions
        if (str_starts_with($id, 'custom_') || str_starts_with($id, 'rec_')) {
            try {
                $db = self::connect();
                $stmt = $db->prepare("SELECT * FROM custom_recipes WHERE id = ? OR batch_id = ? LIMIT 1");
                $stmt->execute([$id, $id]);
                $dbRecipe = $stmt->fetch();
                if ($dbRecipe) {
                    return [
                        'id' => $dbRecipe['id'],
                        'name' => $dbRecipe['name'] . ' (Custom Batch)',
                        'tagline' => 'Handcrafted in Couva Estate Lab (' . $dbRecipe['batch_id'] . ')',
                        'style' => strtoupper($dbRecipe['base_malt'] ?? 'CUSTOM CRAFT LAGER'),
                        'abv' => (float)($dbRecipe['abv'] ?? 5.0),
                        'price' => (float)($dbRecipe['price'] ?? 25.00),
                        'description' => $dbRecipe['notes'] ?: ('Custom ' . $dbRecipe['base_malt'] . ' lager infused with ' . $dbRecipe['infusion'] . '.'),
                        'flavorProfile' => [$dbRecipe['hops'] ?? 'Island Hops', $dbRecipe['infusion'] ?? 'Clean Malt'],
                        'pairing' => ['Geera Pork', 'Shark & Bake', 'Doubles'],
                        'vibe' => 'Craft Lab Special',
                        'availability' => 'CUSTOM',
                        'image' => 'https://images.unsplash.com/photo-1566633806327-68e152aaf26d?auto=format&fit=crop&w=600&q=80',
                        'reviews' => []
                    ];
                }
            } catch (Exception $e) {
                // Fallback below
            }

            return [
                'id' => $id,
                'name' => 'Custom Brewmaster Batch',
                'tagline' => 'Handcrafted in Couva Estate Lab',
                'style' => 'CUSTOM CRAFT LAGER',
                'abv' => 5.0,
                'price' => 25.00,
                'description' => 'Custom Trinbagonian craft lager tailored to your exact taste profile with premium malts and island spices.',
                'flavorProfile' => ['Custom Infusion', 'Island Hops', 'Clean Malt'],
                'pairing' => ['Geera Pork', 'Shark & Bake', 'Doubles'],
                'vibe' => 'Craft Lab Special',
                'availability' => 'CUSTOM',
                'image' => 'https://images.unsplash.com/photo-1566633806327-68e152aaf26d?auto=format&fit=crop&w=600&q=80',
                'reviews' => []
            ];
        }

        if (str_starts_with($id, 'gift-card-')) {
            $parts = explode('-', $id);
            // format is: gift-card-{amount}-{timestamp}
            $amount = isset($parts[2]) ? floatval($parts[2]) : 50.0;
            $meta = $_SESSION['cart_metadata'][$id] ?? [];
            if (!empty($meta['amount'])) {
                $amount = floatval($meta['amount']);
            }
            $toLabel = !empty($meta['to_name']) ? (' for ' . $meta['to_name']) : '';
            $desc = !empty($meta['message'])
                ? ('"' . $meta['message'] . '" — Sent from ' . ($meta['from_name'] ?? 'Krewe Member') . ' to ' . ($meta['to_email'] ?? ''))
                : "A $$amount digital gift card redeemable for anything in the Jeff Brewery shop. The perfect gift for the craft beer lover in your life.";

            return [
                'id' => $id,
                'name' => 'Jeff Brewery Gift Voucher ($' . number_format($amount, 0) . ')' . $toLabel,
                'tagline' => !empty($meta['to_email']) ? ('Deliver to: ' . $meta['to_email']) : 'Give the gift of vibes.',
                'style' => 'Gift Card',
                'abv' => 0.0,
                'price' => $amount,
                'description' => $desc,
                'flavorProfile' => ['Digital', 'Instant', 'Vibes'],
                'pairing' => ['Birthdays', 'Anniversaries', 'Tabanca'],
                'vibe' => 'Celebration',
                'availability' => 'CORE',
                'image' => '/public/images/gift_card.jpg',
                'custom_metadata' => $meta,
                'reviews' => []
            ];
        }

        if (isset(self::$MERCH_ITEMS[$id])) {
            $item = self::$MERCH_ITEMS[$id];
            return [
                'id' => $id,
                'name' => $item['name'],
                'tagline' => $item['category'],
                'style' => 'Merch',
                'abv' => 0.0,
                'price' => $item['price'],
                'description' => 'Official Jeff Brewery Merchandise.',
                'flavorProfile' => [],
                'pairing' => [],
                'vibe' => 'Lifestyle',
                'availability' => isset($item['soldOut']) && $item['soldOut'] ? 'LIMITED' : 'CORE',
                'image' => $item['image'],
                'reviews' => []
            ];
        }

        foreach (self::getBeers() as $beer) {
            if ($beer['id'] === $id) {
                return $beer;
            }
        }
        return null;
    }

    public static function getBeers() {
        $beers = [
            [
                'id' => 'brechin-castle',
                'name' => 'Brechin Castle',
                'tagline' => 'Heritage in Every Pour.',
                'style' => 'HISTORIC BLONDE ALE',
                'abv' => 4.2,
                'ibu' => 25,
                'price' => 15,
                'description' => 'Inspired by the historic Brechin Castle Estate right here in Couva, this smooth English-inspired Blonde Ale is a direct tribute to the people, craftsmanship, and traditions that built Trinidad\'s sugar industry from the ground up. We compiled this brew using premium English malts and classic hops to output a gentle biscuit sweetness, floral aromas, and a crisp finish. It’s legacy hardware running flawlessly. Yuh done know, this is history in a glass.',
                'flavorProfile' => ['Biscuit Sweetness', 'Floral Aromas', 'Crisp Finish', 'Smooth Malt'],
                'pairing' => ['Pholourie', 'Fruit Cake', 'Christmas Ham'],
                'vibe' => 'Sugar Estate Heritage',
                'availability' => 'CORE',
                'image' => '/public/images/brechin_castle.jpg',
                'reviews' => [],
                'isNew' => true,
            ],
            [
                'id' => 'island-ipa',
                'name' => 'Island IPA',
                'tagline' => 'Bold confidence, island heat.',
                'style' => 'IPA',
                'abv' => 6.5,
                'price' => 18,
                'description' => 'A West Coast style IPA that captures the bold confidence of the islands. It hits with piney bitterness upfront and finishes dry, leaving lingering notes of passionfruit and citrus zest.',
                'flavorProfile' => ['Passionfruit', 'Citrus', 'Pine', 'Dry Finish'],
                'pairing' => ['Spicy Curry', 'Geera Pork', 'Buffalo Wings'],
                'vibe' => 'Island Heat',
                'availability' => 'CORE',
                'image' => '/public/images/island_ipa.jpg',
                'reviews' => self::$MOCK_REVIEWS,
                'isBestSeller' => true,
            ],
            [
                'id' => 'jouvert-lager',
                'name' => 'J\'ouvert Lager',
                'tagline' => 'Sunrise on the road.',
                'style' => 'LAGER',
                'abv' => 5.0,
                'price' => 15,
                'description' => 'The ultimate Caribbean Lager. Crisp, light malt profile with a slight sweetness that mimics the freshness of a Carnival sunrise. Engineered for "road vibes" and stamina.',
                'flavorProfile' => ['Light Malt', 'Crisp', 'Slight Sweetness'],
                'pairing' => ['Doubles', 'Corn Soup', 'Pholourie'],
                'vibe' => 'Carnival Sunrise',
                'availability' => 'CORE',
                'image' => '/public/images/jouvert_lager.jpg',
                'reviews' => [],
                'isBestSeller' => true,
            ],
            [
                'id' => 'bitter-truth',
                'name' => 'Bitter Truth Stout',
                'tagline' => 'Deep reflection in a glass.',
                'style' => 'STOUT',
                'abv' => 7.0,
                'price' => 20,
                'description' => 'An Export Stout for the serious drinker. It offers depth and maturity with rich molasses, roasted bitterness, and dark cocoa notes. A beer for sipping and reflecting.',
                'flavorProfile' => ['Molasses', 'Roasted Bitterness', 'Cocoa'],
                'pairing' => ['Rich Chocolate Cake', 'Oxtail Stew', 'Blue Cheese'],
                'vibe' => 'Maturity & Depth',
                'availability' => 'CORE',
                'image' => '/public/images/bitter_truth_stout.jpg',
                'reviews' => [],
            ],
            [
                'id' => 'ocd-saison',
                'name' => 'OCD Saison',
                'tagline' => 'Order within chaos.',
                'style' => 'SAISON',
                'abv' => 6.8,
                'price' => 24,
                'description' => 'A Belgian Saison that balances the chaos of farmhouse funky yeast with the order of lemongrass spice. A prestige pour for those who appreciate complexity.',
                'flavorProfile' => ['Dry Farmhouse', 'Spice', 'Lemongrass'],
                'pairing' => ['Grilled Seafood', 'Goat Cheese Salad', 'Thai Curry'],
                'vibe' => 'Order vs Chaos',
                'availability' => 'LIMITED',
                'image' => '/public/images/OCD Siason.png',
                'reviews' => [],
            ],
            [
                'id' => 'soca-sorrel',
                'name' => 'Soca Sorrel Ale',
                'tagline' => 'Celebration in every bubble.',
                'style' => 'ALE',
                'abv' => 5.8,
                'price' => 18,
                'description' => 'A Fruited Spiced Ale that tastes like Christmas. Tart sorrel (hibiscus), warm ginger, and clove come together to create a festive celebration in a glass.',
                'flavorProfile' => ['Tart Sorrel', 'Ginger', 'Clove'],
                'pairing' => ['Pastelles', 'Ham', 'Black Cake'],
                'vibe' => 'Christmas Celebration',
                'availability' => 'SEASONAL',
                'image' => '/public/images/Soca Sorrel Ale.png',
                'reviews' => [],
                'isNew' => true,
            ],
            [
                'id' => 'sugarcane-kolsch',
                'name' => 'Sugarcane Kölsch',
                'tagline' => 'Sweet heritage, crisp finish.',
                'style' => 'KOLSCH',
                'abv' => 5.2,
                'price' => 16,
                'description' => 'Paying homage to our sugar mill history, this Kölsch is brewed with fresh cane juice for a subtle sweetness, balanced by a clean malt body and a hint of lime.',
                'flavorProfile' => ['Clean Malt', 'Cane Sweetness', 'Lime'],
                'pairing' => ['Grilled Fish', 'Ceviche', 'Light Salads'],
                'vibe' => 'Heritage',
                'availability' => 'CORE',
                'image' => '/public/images/Sugarcne Kolsch.png',
                'reviews' => [],
            ],
            [
                'id' => 'tamarind-gose',
                'name' => 'Tamarind Gose',
                'tagline' => 'Street food soul.',
                'style' => 'GOSE',
                'abv' => 4.5,
                'price' => 19,
                'description' => 'An experimental Sour Gose that captures the essence of Trini street snacks. Bold tamarind tartness meets sea salt and coriander for a lip-smacking finish.',
                'flavorProfile' => ['Tamarind Tart', 'Sea Salt', 'Coriander'],
                'pairing' => ['Chow', 'Shark & Bake', 'Fried Calamari'],
                'vibe' => 'Street Food',
                'availability' => 'LIMITED',
                'image' => '/public/images/Tamarind Gose.png',
                'reviews' => [],
                'isNew' => true,
            ],
            [
                'id' => 'maracas-mist',
                'name' => 'Maracas Mist',
                'tagline' => 'North Coast breeze.',
                'style' => 'WHEAT',
                'abv' => 5.0,
                'price' => 16,
                'description' => 'A Citrus Wheat / Pale Ale hybrid that feels like a cool breeze on Maracas Bay. Soft wheat mouthfeel with refreshing citrus zest accents.',
                'flavorProfile' => ['Citrus Zest', 'Soft Wheat', 'Refreshing'],
                'pairing' => ['Bake & Shark', 'Fruit Salad', 'Grilled Shrimp'],
                'vibe' => 'Beach Breeze',
                'availability' => 'CORE',
                'image' => '/public/images/Maracas Mist.png',
                'reviews' => self::$MOCK_REVIEWS,
            ],
            [
                'id' => 'soca-starter',
                'name' => 'Soca Starter',
                'tagline' => 'Get de pump started.',
                'style' => 'IPA',
                'abv' => 4.8,
                'price' => 15,
                'description' => 'A Session IPA designed for pre-fete energy. Low bitterness but packed with tropical hops to get the vibes going without slowing you down.',
                'flavorProfile' => ['Tropical Hops', 'Low Bitterness', 'Citrus'],
                'pairing' => ['BBQ Chicken', 'Pizza', 'Chips'],
                'vibe' => 'Pre-fete Energy',
                'availability' => 'CORE',
                'image' => '/public/images/Soca Starter.png',
                'reviews' => [],
            ],
            [
                'id' => 'midnight-robber',
                'name' => 'Midnight Robber',
                'tagline' => 'Surrender to the taste.',
                'style' => 'STOUT',
                'abv' => 8.0,
                'price' => 25,
                'description' => 'A Strong Stout / Black Ale inspired by the Midnight Robber character. Intense dark roast, spicy molasses, and a high ABV that commands respect. A storytelling beer.',
                'flavorProfile' => ['Dark Roast', 'Molasses Spice', 'Intense'],
                'pairing' => ['Steak', 'Dark Chocolate', 'Strong Cheese'],
                'vibe' => 'Resistance & Power',
                'availability' => 'LIMITED',
                'image' => '/public/images/Midnight Robber.png',
                'reviews' => [],
            ],
        ];

        // Sync live stock, price, and metadata from Google Cloud SQL PostgreSQL `beers` table
        try {
            $pdo = self::connect();
            $stmt = $pdo->query("SELECT id, name, tagline, style, abv, ibu, price, stock, max_stock, description, availability, image_url FROM beers");
            $dbBeers = $stmt->fetchAll();
            $dbBeerMap = [];
            foreach ($dbBeers as $dbb) {
                $dbBeerMap[$dbb['id']] = $dbb;
            }
            foreach ($beers as &$beer) {
                if (isset($dbBeerMap[$beer['id']])) {
                    $dbb = $dbBeerMap[$beer['id']];
                    $beer['price'] = (float)$dbb['price'];
                    $beer['stock'] = (int)$dbb['stock'];
                    $beer['max_stock'] = (int)$dbb['max_stock'];
                    $beer['abv'] = (float)$dbb['abv'];
                    $beer['ibu'] = (int)$dbb['ibu'];
                    if (!empty($dbb['availability'])) {
                        $beer['availability'] = $dbb['availability'];
                    }
                    if (!empty($dbb['style'])) {
                        $beer['style'] = $dbb['style'];
                    }
                    unset($dbBeerMap[$beer['id']]);
                }
            }
            unset($beer);
            // Append any custom beers created in the database that aren't in the static catalog
            foreach ($dbBeerMap as $newDbBeer) {
                $beers[] = [
                    'id'            => $newDbBeer['id'],
                    'name'          => $newDbBeer['name'],
                    'tagline'       => $newDbBeer['tagline'] ?: 'Handcrafted Trinbagonian brew.',
                    'style'         => $newDbBeer['style'] ?: 'ALE',
                    'abv'           => (float)$newDbBeer['abv'],
                    'ibu'           => (int)$newDbBeer['ibu'],
                    'price'         => (float)$newDbBeer['price'],
                    'stock'         => (int)$newDbBeer['stock'],
                    'max_stock'     => (int)$newDbBeer['max_stock'],
                    'description'   => $newDbBeer['description'] ?: 'Craft beer created in Couva Brew Lab.',
                    'flavorProfile' => ['Tropical', 'Balanced Malt', 'Craft Freshness'],
                    'pairing'       => ['Local Caribbean Dishes', 'Grilled Meats'],
                    'vibe'          => 'Island Craft',
                    'availability'  => $newDbBeer['availability'] ?: 'CORE',
                    'image'         => $newDbBeer['image_url'] ?: '/public/images/soca_sorrel.jpg',
                    'reviews'       => []
                ];
            }
        } catch (Exception $e) {
            error_log("Database::getBeers PostgreSQL sync fallback: " . $e->getMessage());
        }

        // Apply session data overrides (prices, stock, styles, etc.)
        if (isset($_SESSION['beers_data_overrides'])) {
            foreach ($beers as &$beer) {
                if (isset($_SESSION['beers_data_overrides'][$beer['id']])) {
                    foreach ($_SESSION['beers_data_overrides'][$beer['id']] as $k => $v) {
                        $beer[$k] = $v;
                    }
                }
            }
        }


        // Add custom added beers from session
        if (isset($_SESSION['beers_custom']) && is_array($_SESSION['beers_custom'])) {
            foreach ($_SESSION['beers_custom'] as $customBeer) {
                $beers[] = $customBeer;
            }
        }

        // Remove deleted beers
        if (isset($_SESSION['beers_deleted']) && is_array($_SESSION['beers_deleted'])) {
            $beers = array_values(array_filter($beers, function($b) {
                return !in_array($b['id'], $_SESSION['beers_deleted']);
            }));
        }

        // Default stock fields if missing
        foreach ($beers as &$beer) {
            if (!isset($beer['stock'])) {
                $beer['stock'] = ($beer['availability'] === 'LIMITED') ? 12 : 142;
            }
            if (!isset($beer['max_stock'])) {
                $beer['max_stock'] = ($beer['availability'] === 'LIMITED') ? 50 : 200;
            }
            if (!isset($beer['ibu'])) {
                $style = strtoupper($beer['style'] ?? '');
                $beer['ibu'] = str_contains($style, 'IPA') ? 65 : (str_contains($style, 'STOUT') ? 55 : (str_contains($style, 'SAISON') ? 28 : 20));
            }
        }

        return $beers;
    }
}
