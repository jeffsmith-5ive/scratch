<?php

require_once BASE_PATH . '/app/models/Database.php';
require_once BASE_PATH . '/app/models/ProfileVaultManager.php';
require_once BASE_PATH . '/app/models/KreweRewardsManager.php';

class CheckoutController extends Controller {

    public function index() {
        // 1. Enforce authentication before accessing checkout or invoices
        $this->requireAuth();

        $db = Database::connect();
        $sessionUserId = $_SESSION['user_id'];

        // 5. IDOR Mitigation: If viewing an existing invoice via ?route=checkout&order_id=JB-XXXX
        $requestedOrderId = trim($_GET['order_id'] ?? ($_GET['id'] ?? ''));
        if ($requestedOrderId !== '') {
            $orderData = $this->loadOwnedInvoice($db, $requestedOrderId, $sessionUserId);
            if (!$orderData) {
                http_response_code(403);
                $_SESSION['flash_message'] = "Security Alert: Invoice not found or you do not have permission to view it.";
                header('Location: ?route=profile');
                exit;
            }

            $this->render('checkout/index', [
                'cart' => $orderData['items'],
                'cartTotal' => $orderData['subtotal'],
                'defaultShipping' => 15.00,
                'user' => $_SESSION['user'] ?? [],
                'step' => 'success',
                'orderData' => $orderData
            ]);
            return;
        }

        // Fetch live user and Krewe points standing from PostgreSQL
        $uStmt = $db->prepare("
            SELECT u.id, u.name, u.email, u.phone, COALESCE(kp.points, 0) AS points, COALESCE(kp.current_rank, 'Freshman Liming') AS rank
            FROM users u
            LEFT JOIN krewe_profiles kp ON u.id = kp.user_id
            WHERE u.id = ?
        ");
        $uStmt->execute([$sessionUserId]);
        $dbUser = $uStmt->fetch();

        $user = $_SESSION['user'] ?? [];
        if ($dbUser) {
            $user['id'] = $dbUser['id'];
            $user['name'] = $dbUser['name'];
            $user['email'] = $dbUser['email'];
            $user['phone'] = $dbUser['phone'] ?? '+1 (868) 746-7332';
            $user['points'] = (int)$dbUser['points'];
            $user['rank'] = $dbUser['rank'];
            $_SESSION['user']['points'] = (int)$dbUser['points'];
        }

        // If cart is empty on initial GET, provide default testable items
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && (empty($_SESSION['cart']) || !is_array($_SESSION['cart']))) {
            $_SESSION['cart'] = [
                'island-ipa' => 1,
                'brechin-castle' => 1
            ];
        }

        // Build cart strictly from server-side catalog prices (never trust client prices)
        $sessionCart = $_SESSION['cart'] ?? [];
        $cart = [];
        $cartTotal = 0.00;

        foreach ($sessionCart as $id => $qty) {
            $qty = max(1, (int)$qty);
            $beer = Database::getBeerById($id);
            if ($beer) {
                $unitPrice = (float)$beer['price'];
                $itemTotal = $unitPrice * $qty;
                $cartTotal += $itemTotal;

                $itemType = 'beer';
                if (isset(Database::$MERCH_ITEMS[$id])) {
                    $itemType = 'merch';
                } elseif (str_starts_with($id, 'custom_') || str_starts_with($id, 'rec_')) {
                    $itemType = 'custom_recipe';
                } elseif (str_starts_with($id, 'gift-card-')) {
                    $itemType = 'gift_card';
                }

                $cart[] = [
                    'id' => $id,
                    'item_type' => $itemType,
                    'name' => $beer['name'],
                    'price' => $unitPrice,
                    'quantity' => $qty,
                    'qty' => $qty,
                    'image' => $beer['image'],
                    'style' => $beer['style'],
                    'totalPrice' => $itemTotal
                ];
            }
        }

        $step = 'details';
        $orderData = [];
        $checkoutError = null;
        $savedAddresses = ProfileVaultManager::getAddresses($sessionUserId);
        $savedCards = ProfileVaultManager::getCards($sessionUserId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($cart)) {
            $deliveryMethod = (($_POST['delivery_method'] ?? ($_POST['deliveryMethod'] ?? 'delivery')) === 'pickup') ? 'pickup' : 'delivery';
            $shippingCost = ($deliveryMethod === 'pickup') ? 0.00 : 15.00;

            // 4. Mask payment records immediately and purge raw sensitive fields from memory
            $rawPayMethod = strtolower(trim($_POST['payment_method'] ?? ($_POST['paymentMethod'] ?? 'card')));
            $rawCardNumber = $_POST['cardNumber'] ?? '';
            $rawCardDigits = preg_replace('/\D/', '', $rawCardNumber);
            $last4 = substr($rawCardDigits, -4) ?: '4242';
            $cardExpiry = trim($_POST['cardExpiry'] ?? '12/28');
            $cardName = trim($_POST['cardName'] ?? ($user['name'] ?? 'Krewe Member'));
            unset($_POST['cardNumber'], $_POST['cardCvc'], $_POST['cardExpiry']);

            if ($rawPayMethod === 'card') {
                $maskedPaymentMethod = 'Card (•••• ' . $last4 . ')';
            } elseif ($rawPayMethod === 'wipay') {
                $maskedPaymentMethod = 'WiPay Caribbean (TTD)';
            } elseif (in_array($rawPayMethod, ['apple', 'apple_pay', 'applepay'], true)) {
                $maskedPaymentMethod = 'Apple Pay';
            } elseif (in_array($rawPayMethod, ['google', 'google_pay', 'googlepay'], true)) {
                $maskedPaymentMethod = 'Google Pay';
            } elseif ($rawPayMethod === 'paypal') {
                $maskedPaymentMethod = 'PayPal';
            } else {
                $maskedPaymentMethod = 'Card (•••• ' . $last4 . ')';
            }

            // 2. Server-Side Discount & Point Redemption Verification (ignore any client dollar amount)
            $wantsRedeemPoints = ($_POST['redeem_points'] ?? '0') === '1';
            $promoCode = strtoupper(trim($_POST['promo_code'] ?? ''));

            $promoDiscount = 0.00;
            if ($promoCode === 'LIME10') {
                $promoDiscount = round($cartTotal * 0.10, 2);
            } elseif ($promoCode === 'KREWE5') {
                $promoDiscount = 5.00;
            } elseif ($promoCode === 'CARIBBEAN') {
                $promoDiscount = 10.00;
            }

            // 3. Atomic PostgreSQL Ledger Transaction
            try {
                // Ensure 1:1 user_points row exists before locking
                KreweRewardsManager::getUserAccount($sessionUserId, $db);

                $db->beginTransaction();

                // Lock the user's user_points and krewe_profiles rows to verify points balance atomically
                $upStmt = $db->prepare("SELECT available_points, lifetime_points_earned, lifetime_points_redeemed FROM user_points WHERE user_id = ? FOR UPDATE");
                $upStmt->execute([$sessionUserId]);
                $upRow = $upStmt->fetch();

                $kpStmt = $db->prepare("SELECT points, lifetime_points FROM krewe_profiles WHERE user_id = ? FOR UPDATE");
                $kpStmt->execute([$sessionUserId]);
                $kpRow = $kpStmt->fetch();

                $verifiedPoints = $upRow ? (int)$upRow['available_points'] : ($kpRow ? (int)$kpRow['points'] : 0);

                $pointsRedeemed = 0;
                $kreweDiscount = 0.00;
                if ($wantsRedeemPoints) {
                    if ($verifiedPoints < 500) {
                        throw new RuntimeException("Insufficient Krewe points to redeem (500 points required).");
                    }
                    $pointsRedeemed = 500;
                    $kreweDiscount = 5.00;
                }

                $totalDiscount = min($cartTotal + $shippingCost, $promoDiscount + $kreweDiscount);
                $finalTotal = max(0.00, ($cartTotal + $shippingCost) - $totalDiscount);
                // Earn 10 pts per $1 spent on the order (minimum 50 pts)
                $pointsEarned = max(50, (int)round($finalTotal * 10));

                $orderId = 'JB-' . random_int(10000, 99999);
                $orderStatus = ($deliveryMethod === 'pickup') ? 'Ready for Brewery Collection' : 'Brewing & Bottling';
                $carrier = ($deliveryMethod === 'pickup') ? 'Couva Taproom' : 'TT-Post Express Courier';
                $trackingNumber = 'TT-POST-' . random_int(1000000, 9999999);
                $eta = ($deliveryMethod === 'pickup') ? 'Ready Wed–Sun 12pm–10pm' : '2-3 Business Days';

                $firstName = trim($_POST['firstName'] ?? 'Krewe');
                $lastName = trim($_POST['lastName'] ?? 'Member');
                $recipientEmail = trim($_POST['email'] ?? ($user['email'] ?? ''));
                $recipientPhone = trim($_POST['phone'] ?? ($user['phone'] ?? ''));
                $deliveryAddress = trim($_POST['address'] ?? '14 Maraval Road');
                $deliveryApt = trim($_POST['apt'] ?? '');
                $deliveryCity = trim($_POST['city'] ?? 'Port of Spain');
                $deliveryPostal = trim($_POST['postalCode'] ?? '');

                // Insert into orders table
                $ordStmt = $db->prepare("
                    INSERT INTO orders (
                        id, user_id, status, delivery_method, carrier, tracking_number, eta,
                        subtotal, shipping_cost, discount, final_total, points_earned, payment_method,
                        recipient_first_name, recipient_last_name, recipient_email, recipient_phone,
                        delivery_address, delivery_apartment, delivery_city, delivery_postal_code, delivery_step
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?,
                        ?, ?, ?, ?, 1
                    )
                ");
                $ordStmt->execute([
                    $orderId, $sessionUserId, $orderStatus, $deliveryMethod, $carrier, $trackingNumber, $eta,
                    $cartTotal, $shippingCost, $totalDiscount, $finalTotal, $pointsEarned, $maskedPaymentMethod,
                    $firstName, $lastName, $recipientEmail, $recipientPhone,
                    $deliveryAddress, $deliveryApt ?: null, $deliveryCity, $deliveryPostal ?: null
                ]);

                // Insert order_items and atomically decrement beer stock
                $itemStmt = $db->prepare("
                    INSERT INTO order_items (order_id, item_type, product_id, product_name, unit_price, quantity, total_price)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stockStmt = $db->prepare("
                    UPDATE beers
                    SET stock = stock - ?
                    WHERE id = ? AND stock >= ?
                ");

                foreach ($cart as $item) {
                    $itemStmt->execute([
                        $orderId,
                        $item['item_type'],
                        $item['id'],
                        $item['name'],
                        $item['price'],
                        $item['quantity'],
                        $item['totalPrice']
                    ]);

                    if ($item['item_type'] === 'beer') {
                        $stockStmt->execute([$item['quantity'], $item['id'], $item['quantity']]);
                        if ($stockStmt->rowCount() === 0) {
                            throw new RuntimeException("Insufficient stock for " . $item['name'] . ".");
                        }
                    }
                }

                // Update user's Krewe points balance atomically in both user_points and krewe_profiles
                $newPointsBalance = max(0, $verifiedPoints - $pointsRedeemed + $pointsEarned);
                $newLifetimeEarned = ((int)($upRow['lifetime_points_earned'] ?? ($kpRow['lifetime_points'] ?? 0))) + $pointsEarned;
                $newLifetimeRedeemed = ((int)($upRow['lifetime_points_redeemed'] ?? 0)) + $pointsRedeemed;
                $rankInfo = KreweRewardsManager::calculateRankInfo(max($newPointsBalance, $newLifetimeEarned));

                $updUpStmt = $db->prepare("
                    UPDATE user_points
                    SET available_points = ?,
                        lifetime_points_earned = ?,
                        lifetime_points_redeemed = ?,
                        updated_at = NOW()
                    WHERE user_id = ?
                ");
                $updUpStmt->execute([$newPointsBalance, $newLifetimeEarned, $newLifetimeRedeemed, $sessionUserId]);

                $updPointsStmt = $db->prepare("
                    UPDATE krewe_profiles
                    SET points = ?,
                        lifetime_points = ?,
                        current_rank = ?,
                        next_rank = ?,
                        next_rank_points = ?,
                        tier = ?,
                        updated_at = NOW()
                    WHERE user_id = ?
                ");
                $updPointsStmt->execute([
                    $newPointsBalance,
                    $newLifetimeEarned,
                    $rankInfo['name'],
                    $rankInfo['next'],
                    $rankInfo['next_points'],
                    $rankInfo['name'],
                    $sessionUserId
                ]);

                // Record points transactions in points_transactions
                $ptInsert = $db->prepare("
                    INSERT INTO points_transactions (user_id, transaction_type, points_amount, description, order_id, created_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                if ($pointsRedeemed > 0) {
                    $ptInsert->execute([
                        $sessionUserId,
                        'checkout_redeem',
                        -$pointsRedeemed,
                        "Redeemed 500 Krewe Points for $5.00 discount on Order #{$orderId}",
                        $orderId
                    ]);
                }
                $ptInsert->execute([
                    $sessionUserId,
                    'purchase_earn',
                    $pointsEarned,
                    "Earned {$pointsEarned} Krewe Points from Order #{$orderId} ($" . number_format($finalTotal, 2) . ")",
                    $orderId
                ]);

                // Log purchase event in activity_events
                $evtId = 'EVT-' . strtoupper(bin2hex(random_bytes(4)));
                $itemSummary = implode(', ', array_map(fn($i) => $i['name'] . ' (x' . $i['quantity'] . ')', $cart));
                $evtStmt = $db->prepare("
                    INSERT INTO activity_events (id, user_id, event_type, customer_name, description, amount, source_component, rec_id)
                    VALUES (?, ?, 'purchase', ?, ?, ?, 'CheckoutController', ?)
                ");
                $evtStmt->execute([
                    $evtId,
                    $sessionUserId,
                    trim($firstName . ' ' . $lastName),
                    'Order ' . $orderId . ': ' . substr($itemSummary, 0, 200),
                    '$' . number_format($finalTotal, 2) . ' TTD',
                    $orderId
                ]);

                $db->commit();

                // Save delivery address to user's Address Book if requested
                if (!empty($_POST['save_address']) && $deliveryMethod === 'delivery') {
                    ProfileVaultManager::saveAddress($sessionUserId, [
                        'label' => trim($_POST['address_label'] ?? 'Home') ?: 'Home',
                        'recipient_name' => trim($firstName . ' ' . $lastName),
                        'street_address' => $deliveryAddress,
                        'apartment' => $deliveryApt,
                        'city' => $deliveryCity,
                        'postal_code' => $deliveryPostal,
                        'phone' => $recipientPhone,
                        'is_default' => true
                    ]);
                }

                // Tokenize and vault card to user's Krewe Vault if requested
                if (!empty($_POST['save_card']) && $rawPayMethod === 'card') {
                    ProfileVaultManager::saveCard($sessionUserId, [
                        'cardholder_name' => $cardName,
                        'card_number' => $rawCardDigits,
                        'expiry' => $cardExpiry,
                        'is_default' => true
                    ]);
                }

                // Update session state to match committed PostgreSQL ledger
                $step = 'success';
                $user['points'] = $newPointsBalance;
                $_SESSION['user']['points'] = $newPointsBalance;
                $_SESSION['krewe_points'] = $newPointsBalance;

                $orderData = [
                    'id' => $orderId,
                    'date' => date('F j, Y'),
                    'email' => $recipientEmail,
                    'firstName' => $firstName,
                    'lastName' => $lastName,
                    'address' => $deliveryAddress,
                    'apt' => $deliveryApt,
                    'city' => $deliveryCity,
                    'postalCode' => $deliveryPostal,
                    'phone' => $recipientPhone,
                    'deliveryMethod' => $deliveryMethod,
                    'shippingCost' => $shippingCost,
                    'discount' => $totalDiscount,
                    'subtotal' => $cartTotal,
                    'finalTotal' => $finalTotal,
                    'pointsEarned' => $pointsEarned,
                    'paymentMethod' => $maskedPaymentMethod,
                    'items' => $cart
                ];

                if (!isset($_SESSION['user']['order_history']) || !is_array($_SESSION['user']['order_history'])) {
                    $_SESSION['user']['order_history'] = [];
                }
                array_unshift($_SESSION['user']['order_history'], [
                    'id' => $orderId,
                    'date' => date('F j, Y'),
                    'status' => $orderStatus,
                    'delivery_type' => $deliveryMethod,
                    'carrier' => $carrier,
                    'tracking' => $trackingNumber,
                    'eta' => $eta,
                    'step' => 1,
                    'address' => $deliveryAddress . ', ' . $deliveryCity . ', Trinidad',
                    'items' => $cart,
                    'total' => $finalTotal,
                    'shipping' => ($shippingCost == 0) ? 'Free Taproom Pickup' : '$15.00 Island Delivery'
                ]);

                // Clear cart after successful atomic checkout
                $_SESSION['cart'] = [];
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                $checkoutError = "Order processing failed: " . $e->getMessage();
            }
        }

        $this->render('checkout/index', [
            'cart' => $cart,
            'cartTotal' => $cartTotal,
            'defaultShipping' => 15.00,
            'user' => $user,
            'step' => $step,
            'orderData' => $orderData,
            'checkoutError' => $checkoutError,
            'savedAddresses' => $savedAddresses,
            'savedCards' => $savedCards
        ]);
    }

    /**
     * Dedicated invoice endpoint (?route=checkout/invoice&id=JB-XXXX) with strict IDOR ownership guard.
     */
    public function invoice() {
        $this->requireAuth();
        $_GET['order_id'] = $_GET['id'] ?? ($_GET['order_id'] ?? '');
        $this->index();
    }

    /**
     * 5. IDOR Mitigation via Ownership Proof:
     * Ensures that an invoice can only be loaded if orders.user_id matches $_SESSION['user_id']
     * (or the requester is an authenticated admin).
     */
    private function loadOwnedInvoice(PDO $db, string $orderId, string $sessionUserId): ?array {
        $isAdmin = ($_SESSION['user_role'] ?? '') === 'admin';

        if ($isAdmin) {
            $stmt = $db->prepare("SELECT * FROM orders WHERE id = :order_id");
            $stmt->execute([':order_id' => $orderId]);
        } else {
            $stmt = $db->prepare("SELECT * FROM orders WHERE id = :order_id AND user_id = :session_user_id");
            $stmt->execute([
                ':order_id' => $orderId,
                ':session_user_id' => $sessionUserId
            ]);
        }

        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }

        $iStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC");
        $iStmt->execute([$orderId]);
        $dbItems = $iStmt->fetchAll();

        $items = [];
        foreach ($dbItems as $row) {
            $catalogItem = Database::getBeerById($row['product_id']);
            $items[] = [
                'id' => $row['product_id'],
                'name' => $row['product_name'],
                'price' => (float)$row['unit_price'],
                'quantity' => (int)$row['quantity'],
                'qty' => (int)$row['quantity'],
                'image' => $catalogItem['image'] ?? '/public/images/island_ipa.jpg',
                'style' => $catalogItem['style'] ?? strtoupper($row['item_type']),
                'totalPrice' => (float)$row['total_price']
            ];
        }

        return [
            'id' => $order['id'],
            'date' => date('F j, Y', strtotime($order['created_at'])),
            'email' => $order['recipient_email'],
            'firstName' => $order['recipient_first_name'],
            'lastName' => $order['recipient_last_name'],
            'address' => $order['delivery_address'],
            'apt' => $order['delivery_apartment'] ?? '',
            'city' => $order['delivery_city'],
            'postalCode' => $order['delivery_postal_code'] ?? '',
            'phone' => $order['recipient_phone'],
            'deliveryMethod' => $order['delivery_method'],
            'shippingCost' => (float)$order['shipping_cost'],
            'discount' => (float)$order['discount'],
            'subtotal' => (float)$order['subtotal'],
            'finalTotal' => (float)$order['final_total'],
            'pointsEarned' => (int)$order['points_earned'],
            'paymentMethod' => $order['payment_method'],
            'items' => $items
        ];
    }
}
