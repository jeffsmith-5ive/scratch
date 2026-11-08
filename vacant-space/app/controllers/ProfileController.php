<?php

require_once BASE_PATH . '/app/models/KreweRewardsManager.php';

class ProfileController extends Controller {
    public function index() {
        $this->requireAuth(); // Restricts view to logged-in members

        $userId = (string)$_SESSION['user_id'];
        $user = $_SESSION['user'] ?? [];

        // Sync live user data, points, and order history from PostgreSQL
        try {
            $pdo = Database::connect();

            // 1. Live User + Krewe Profile
            $stmtUser = $pdo->prepare("
                SELECT u.id, u.name, u.email, u.phone, u.location, u.favorite_style, u.bio, u.member_since,
                       kp.points, kp.current_rank AS rank, kp.next_rank, kp.next_rank_points
                FROM users u
                LEFT JOIN krewe_profiles kp ON kp.user_id = u.id
                WHERE u.id = :uid
                LIMIT 1
            ");
            $stmtUser->execute(['uid' => $userId]);
            $dbUser = $stmtUser->fetch();
            if ($dbUser) {
                $user['name'] = $dbUser['name'] ?? $user['name'];
                $user['email'] = $dbUser['email'] ?? $user['email'];
                $user['phone'] = $dbUser['phone'] ?? ($user['phone'] ?? '');
                $user['location'] = $dbUser['location'] ?? ($user['location'] ?? 'Port of Spain, Trinidad');
                $user['favorite_style'] = $dbUser['favorite_style'] ?? ($user['favorite_style'] ?? 'Maracas Mist & Soca Starter');
                $user['bio'] = $dbUser['bio'] ?? ($user['bio'] ?? '');
                $user['member_since'] = $dbUser['member_since'] ?? ($user['member_since'] ?? 'March 2024');
                if ($dbUser['points'] !== null) {
                    $user['points'] = (int)$dbUser['points'];
                    $user['rank'] = $dbUser['rank'] ?? 'Master Brew Limer';
                    $user['next_rank'] = $dbUser['next_rank'] ?? 'Legendary Brewmaster';
                    $user['next_rank_points'] = (int)($dbUser['next_rank_points'] ?? 2000);
                }
                $_SESSION['user'] = $user;
            }

            // 2. Live Orders + Order Items from PostgreSQL
            $stmtOrders = $pdo->prepare("
                SELECT * FROM orders
                WHERE user_id = :uid
                ORDER BY created_at DESC
            ");
            $stmtOrders->execute(['uid' => $userId]);
            $dbOrders = $stmtOrders->fetchAll();

            if (!empty($dbOrders)) {
                $stmtItems = $pdo->prepare("
                    SELECT * FROM order_items
                    WHERE order_id = :oid
                    ORDER BY id ASC
                ");

                $liveOrderHistory = [];
                foreach ($dbOrders as $ord) {
                    $stmtItems->execute(['oid' => $ord['id']]);
                    $rawItems = $stmtItems->fetchAll();
                    $itemsFormatted = [];
                    foreach ($rawItems as $ri) {
                        $catalogItem = Database::getBeerById($ri['product_id']);
                        $itemsFormatted[] = [
                            'id'    => $ri['product_id'],
                            'name'  => $ri['product_name'],
                            'qty'   => (int)$ri['quantity'],
                            'price' => (float)$ri['unit_price'],
                            'image' => $catalogItem['image'] ?? '/public/images/soca_sorrel.jpg'
                        ];
                    }

                    $delivMethod = $ord['delivery_method'] ?? 'delivery';
                    $shipCost = (float)($ord['shipping_cost'] ?? 0);

                    $liveOrderHistory[] = [
                        'id'             => $ord['id'],
                        'date'           => date('F j, Y', strtotime($ord['created_at'] ?? 'now')),
                        'status'         => $ord['status'] ?? 'Order Placed',
                        'delivery_type'  => $delivMethod,
                        'carrier'        => !empty($ord['carrier']) ? $ord['carrier'] : 'TT-Post Express Courier',
                        'tracking'       => !empty($ord['tracking_number']) ? $ord['tracking_number'] : 'TT-POST-PENDING',
                        'eta'            => !empty($ord['eta']) ? $ord['eta'] : '24-48 Hours',
                        'step'           => (int)($ord['delivery_step'] ?? 1),
                        'address'        => trim(($ord['delivery_address'] ?? '') . ', ' . ($ord['delivery_city'] ?? 'Port of Spain')),
                        'location'       => $ord['pickup_location'] ?? 'Jeff Brewery Taproom & Brewpub',
                        'pickup_address' => 'Estate Road 4, Couva Industrial Estate, Trinidad',
                        'pickup_code'    => $ord['pickup_code'] ?? ('PICKUP-' . substr($ord['id'], -4) . '-VIP'),
                        'hours'          => 'Mon - Sat: 10:00 AM - 9:00 PM',
                        'items'          => $itemsFormatted,
                        'total'          => (float)($ord['final_total'] ?? 0),
                        'shipping'       => $shipCost == 0 ? ($delivMethod === 'pickup' ? 'Taproom Pickup' : 'Free') : '$' . number_format($shipCost, 2)
                    ];
                }
                $user['order_history'] = $liveOrderHistory;
                $_SESSION['user']['order_history'] = $liveOrderHistory;
            }
        } catch (Exception $e) {
            error_log("ProfileController DB sync error: " . $e->getMessage());
        }

        // Load Saved Addresses & Vaulted Cards from ProfileVaultManager
        $savedAddresses = ProfileVaultManager::getAddresses($userId);
        $savedCards = ProfileVaultManager::getCards($userId);

        // Load Krewe Rewards & Loyalty Account, Catalogue, Redemptions, and Points Ledger
        $kreweAccount = KreweRewardsManager::getUserAccount($userId);
        $user['points'] = $kreweAccount['available_points'];
        $user['rank'] = $kreweAccount['current_rank'];
        $user['next_rank'] = $kreweAccount['next_rank'];
        $user['next_rank_points'] = $kreweAccount['next_rank_points'];
        $_SESSION['user']['points'] = $kreweAccount['available_points'];
        $_SESSION['krewe_points'] = $kreweAccount['available_points'];

        $kreweCatalogue = KreweRewardsManager::getCatalogue(true, $userId);
        $kreweRedemptions = KreweRewardsManager::getUserRedemptions($userId);
        $kreweTransactions = KreweRewardsManager::getUserTransactions($userId, 50);

        // Populate wishlist details
        $wishlistItems = [];
        if (!empty($user['wishlist'])) {
            foreach ($user['wishlist'] as $id) {
                $item = Database::getBeerById($id);
                if ($item) {
                    $wishlistItems[] = $item;
                }
            }
        }

        $flashMessage = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);

        $activeTab = $_GET['tab'] ?? 'orders';

        $this->render('profile/index', [
            'user'              => $user,
            'wishlistItems'     => $wishlistItems,
            'savedAddresses'    => $savedAddresses,
            'savedCards'        => $savedCards,
            'kreweAccount'      => $kreweAccount,
            'kreweCatalogue'    => $kreweCatalogue,
            'kreweRedemptions'  => $kreweRedemptions,
            'kreweTransactions' => $kreweTransactions,
            'flashMessage'      => $flashMessage,
            'activeTab'         => $activeTab
        ]);
    }

    public function update() {
        $this->requireAuth();
        $userId = (string)$_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? $_SESSION['user']['name']);
            $email = trim($_POST['email'] ?? $_SESSION['user']['email']);
            $phone = trim($_POST['phone'] ?? ($_SESSION['user']['phone'] ?? ''));
            $location = trim($_POST['location'] ?? ($_SESSION['user']['location'] ?? ''));
            $favoriteStyle = trim($_POST['favorite_style'] ?? ($_SESSION['user']['favorite_style'] ?? ''));
            $bio = trim($_POST['bio'] ?? ($_SESSION['user']['bio'] ?? ''));

            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['phone'] = $phone;
            $_SESSION['user']['location'] = $location;
            $_SESSION['user']['favorite_style'] = $favoriteStyle;
            $_SESSION['user']['bio'] = $bio;

            try {
                $pdo = Database::connect();
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET name = :name, email = :email, phone = :phone, location = :location,
                        favorite_style = :fav, bio = :bio, updated_at = NOW()
                    WHERE id = :uid
                ");
                $stmt->execute([
                    'name'     => $name,
                    'email'    => $email,
                    'phone'    => $phone,
                    'location' => $location,
                    'fav'      => $favoriteStyle,
                    'bio'      => $bio,
                    'uid'      => $userId
                ]);
            } catch (Exception $e) {
                error_log("ProfileController::update error: " . $e->getMessage());
            }

            $_SESSION['flash_message'] = "Profile details updated in Google Cloud SQL!";
        }
        header('Location: ?route=profile&tab=settings');
        exit;
    }

    public function saveAddress() {
        $this->requireAuth();
        $userId = (string)$_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            ProfileVaultManager::saveAddress($userId, $_POST);
            $_SESSION['flash_message'] = "Delivery address saved to your Address Book! 📍";
        }
        header('Location: ?route=profile&tab=vault');
        exit;
    }

    public function deleteAddress() {
        $this->requireAuth();
        $userId = (string)$_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $addressId = (int)($_POST['address_id'] ?? 0);
            if ($addressId > 0) {
                ProfileVaultManager::deleteAddress($userId, $addressId);
                $_SESSION['flash_message'] = "Address removed from your Address Book.";
            }
        }
        header('Location: ?route=profile&tab=vault');
        exit;
    }

    public function saveCard() {
        $this->requireAuth();
        $userId = (string)$_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $res = ProfileVaultManager::saveCard($userId, $_POST);
            $_SESSION['flash_message'] = "Card vaulted securely as " . ($res['masked_number'] ?? '•••• 4242') . " (Token: " . ($res['gateway_token'] ?? '') . ") 🔒";
        }
        header('Location: ?route=profile&tab=vault');
        exit;
    }

    public function deleteCard() {
        $this->requireAuth();
        $userId = (string)$_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $cardId = (int)($_POST['card_id'] ?? 0);
            if ($cardId > 0) {
                ProfileVaultManager::deleteCard($userId, $cardId);
                $_SESSION['flash_message'] = "Vaulted payment card removed.";
            }
        }
        header('Location: ?route=profile&tab=vault');
        exit;
    }

    public function deleteRecipe() {
        $this->requireAuth();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $recipeId = $_POST['recipe_id'] ?? null;
            if ($recipeId && isset($_SESSION['user']['saved_recipes'])) {
                $_SESSION['user']['saved_recipes'] = array_values(array_filter(
                    $_SESSION['user']['saved_recipes'],
                    function($recipe) use ($recipeId) {
                        return $recipe['id'] !== $recipeId;
                    }
                ));
                $_SESSION['flash_message'] = "Recipe removed from your lab.";
            }
        }
        header('Location: ?route=profile&tab=recipes');
        exit;
    }
}
