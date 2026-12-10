<?php

require_once __DIR__ . '/Database.php';

class KreweRewardsManager {

    /**
     * Returns the official Krewe tier definitions.
     */
    public static function getRanks(): array {
        return [
            ['name' => 'Road Crew', 'range' => '0–999', 'icon' => 'music', 'color' => 'text-gray-400', 'min' => 0, 'next' => 'Mas Band', 'next_points' => 1000],
            ['name' => 'Mas Band', 'range' => '1,000–2,999', 'icon' => 'sparkles', 'color' => 'text-jeff-teal', 'min' => 1000, 'next' => 'Section Leader', 'next_points' => 3000],
            ['name' => 'Section Leader', 'range' => '3,000–6,999', 'icon' => 'zap', 'color' => 'text-jeff-orange', 'min' => 3000, 'next' => 'Inner Circle', 'next_points' => 7000],
            ['name' => 'Inner Circle', 'range' => '7,000+', 'icon' => 'crown', 'color' => 'text-jeff-gold', 'min' => 7000, 'next' => 'Inner Circle Legend', 'next_points' => 10000],
        ];
    }

    /**
     * Computes rank metadata for a given points total.
     */
    public static function calculateRankInfo(int $points): array {
        $ranks = self::getRanks();
        $current = $ranks[0];
        foreach (array_reverse($ranks) as $r) {
            if ($points >= $r['min']) {
                $current = $r;
                break;
            }
        }
        return $current;
    }

    /**
     * Ensures the user has a synchronized 1:1 record in both `user_points` and `krewe_profiles`,
     * and returns their complete PostgreSQL-backed loyalty account summary.
     */
    public static function getUserAccount(string $userId, ?PDO $externalDb = null): array {
        try {
            $db = $externalDb ?: Database::connect();
        } catch (Exception $e) {
            error_log("KreweRewardsManager::getUserAccount DB error: " . $e->getMessage());
            $rankInfo = self::calculateRankInfo(0);
            return [
                'user_id'                  => $userId,
                'available_points'         => 0,
                'lifetime_points_earned'   => 0,
                'lifetime_points_redeemed' => 0,
                'rewards_redeemed_count'   => 0,
                'current_rank'             => $rankInfo['name'],
                'next_rank'                => $rankInfo['next'],
                'next_rank_points'         => $rankInfo['next_points'],
                'tier'                     => $rankInfo['name'],
                'rank_info'                => $rankInfo
            ];
        }

        // Check user_points first
        $stmt = $db->prepare("
            SELECT up.*, kp.current_rank, kp.next_rank, kp.next_rank_points, kp.tier, kp.points AS kp_points, kp.lifetime_points AS kp_lifetime
            FROM users u
            LEFT JOIN user_points up ON up.user_id = u.id
            LEFT JOIN krewe_profiles kp ON kp.user_id = u.id
            WHERE u.id = ?
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        $available = (int)($row['available_points'] ?? ($row['kp_points'] ?? 100));
        $lifetimeEarned = (int)($row['lifetime_points_earned'] ?? ($row['kp_lifetime'] ?? max(100, $available)));
        $lifetimeRedeemed = (int)($row['lifetime_points_redeemed'] ?? max(0, $lifetimeEarned - $available));

        $rankInfo = self::calculateRankInfo(max($available, $lifetimeEarned));

        if ($row && $row['id'] === null) {
            // Initialize missing user_points row
            $insUp = $db->prepare("
                INSERT INTO user_points (user_id, available_points, lifetime_points_earned, lifetime_points_redeemed, updated_at)
                VALUES (?, ?, ?, ?, NOW())
                ON CONFLICT (user_id) DO NOTHING
            ");
            $insUp->execute([$userId, $available, $lifetimeEarned, $lifetimeRedeemed]);
        }

        if ($row && $row['current_rank'] === null) {
            $insKp = $db->prepare("
                INSERT INTO krewe_profiles (user_id, points, current_rank, next_rank, next_rank_points, lifetime_points, tier, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ON CONFLICT (user_id) DO NOTHING
            ");
            $insKp->execute([
                $userId,
                $available,
                $rankInfo['name'],
                $rankInfo['next'],
                $rankInfo['next_points'],
                $lifetimeEarned,
                $rankInfo['name']
            ]);
        }

        // Count total rewards redeemed (excluding Cancelled/Refunded)
        $cntStmt = $db->prepare("
            SELECT COUNT(*) FROM reward_redemptions
            WHERE user_id = ? AND status NOT IN ('Cancelled', 'Refunded')
        ");
        $cntStmt->execute([$userId]);
        $rewardsRedeemedCount = (int)$cntStmt->fetchColumn();

        return [
            'user_id'                  => $userId,
            'available_points'         => $available,
            'lifetime_points_earned'   => $lifetimeEarned,
            'lifetime_points_redeemed' => $lifetimeRedeemed,
            'rewards_redeemed_count'   => $rewardsRedeemedCount,
            'current_rank'             => $row['current_rank'] ?? $rankInfo['name'],
            'next_rank'                => $row['next_rank'] ?? $rankInfo['next'],
            'next_rank_points'         => (int)($row['next_rank_points'] ?? $rankInfo['next_points']),
            'tier'                     => $row['tier'] ?? $rankInfo['name'],
            'rank_info'                => $rankInfo
        ];
    }

    /**
     * Fetches the rewards catalogue from PostgreSQL `rewards`.
     * If $userId is provided, includes `user_redemptions_count` and eligibility flags for each reward.
     */
    public static function getCatalogue(bool $activeOnly = true, ?string $userId = null): array {
        try {
            $db = Database::connect();
        } catch (Exception $e) {
            error_log("KreweRewardsManager::getCatalogue DB error: " . $e->getMessage());
            return [];
        }

        $sql = "SELECT * FROM rewards";
        if ($activeOnly) {
            $sql .= " WHERE is_active = TRUE";
        }
        $sql .= " ORDER BY points_required ASC, id ASC";

        $stmt = $db->query($sql);
        $rewards = $stmt->fetchAll();

        $userRedemptionCounts = [];
        $userAvailablePoints = 0;

        if ($userId !== null && $userId !== '') {
            $acct = self::getUserAccount($userId, $db);
            $userAvailablePoints = $acct['available_points'];

            $rStmt = $db->prepare("
                SELECT reward_id, COUNT(*) AS cnt
                FROM reward_redemptions
                WHERE user_id = ? AND status NOT IN ('Cancelled', 'Refunded')
                GROUP BY reward_id
            ");
            $rStmt->execute([$userId]);
            foreach ($rStmt->fetchAll() as $rRow) {
                $userRedemptionCounts[(int)$rRow['reward_id']] = (int)$rRow['cnt'];
            }
        }

        foreach ($rewards as &$rw) {
            $rid = (int)$rw['id'];
            $ptsReq = (int)$rw['points_required'];
            $stock = $rw['stock_quantity'] !== null ? (int)$rw['stock_quantity'] : null;
            $limit = $rw['redemption_limit'] !== null ? (int)$rw['redemption_limit'] : null;
            $userCnt = $userRedemptionCounts[$rid] ?? 0;

            $isOutOfStock = ($stock !== null && $stock <= 0) || in_array($rw['availability_status'], ['Out of Stock', 'Unavailable'], true);
            $isLimitReached = ($limit !== null && $userCnt >= $limit);
            $canAfford = ($userAvailablePoints >= $ptsReq);
            $pointsNeeded = max(0, $ptsReq - $userAvailablePoints);

            $rw['id'] = $rid;
            $rw['cost'] = $ptsReq;
            $rw['points_required'] = $ptsReq;
            $rw['image'] = $rw['image_url'];
            $rw['stock_quantity'] = $stock;
            $rw['redemption_limit'] = $limit;
            $rw['user_redemptions_count'] = $userCnt;
            $rw['is_out_of_stock'] = $isOutOfStock;
            $rw['is_limit_reached'] = $isLimitReached;
            $rw['can_afford'] = $canAfford;
            $rw['points_needed'] = $pointsNeeded;
            $rw['can_redeem'] = ((bool)$rw['is_active']) && !$isOutOfStock && !$isLimitReached && $canAfford;
        }
        unset($rw);

        return $rewards;
    }

    /**
     * Atomically redeems a reward for an authenticated customer using row-level locking (`FOR UPDATE`).
     */
    public static function redeemReward(string $userId, int $rewardId): array {
        if ($userId === '' || $rewardId <= 0) {
            return ['success' => false, 'error' => 'Invalid user or reward selection.'];
        }

        $db = Database::connect();
        // Ensure account row exists before locking
        self::getUserAccount($userId, $db);

        try {
            $db->beginTransaction();

            // 1. Lock customer's points row
            $upStmt = $db->prepare("SELECT * FROM user_points WHERE user_id = ? FOR UPDATE");
            $upStmt->execute([$userId]);
            $userPointsRow = $upStmt->fetch();
            if (!$userPointsRow) {
                throw new RuntimeException("Customer loyalty account not found.");
            }

            // 2. Lock target reward row
            $rwStmt = $db->prepare("SELECT * FROM rewards WHERE id = ? FOR UPDATE");
            $rwStmt->execute([$rewardId]);
            $reward = $rwStmt->fetch();
            if (!$reward) {
                throw new RuntimeException("Selected reward does not exist.");
            }

            if (empty($reward['is_active']) || in_array($reward['availability_status'], ['Out of Stock', 'Unavailable'], true)) {
                throw new RuntimeException("This reward is currently unavailable for redemption.");
            }

            $stock = $reward['stock_quantity'] !== null ? (int)$reward['stock_quantity'] : null;
            if ($stock !== null && $stock <= 0) {
                throw new RuntimeException("Sorry, '" . $reward['name'] . "' is currently out of stock.");
            }

            // 3. Check per-customer redemption limit
            $limit = $reward['redemption_limit'] !== null ? (int)$reward['redemption_limit'] : null;
            if ($limit !== null) {
                $limStmt = $db->prepare("
                    SELECT COUNT(*) FROM reward_redemptions
                    WHERE user_id = ? AND reward_id = ? AND status NOT IN ('Cancelled', 'Refunded')
                ");
                $limStmt->execute([$userId, $rewardId]);
                $alreadyRedeemed = (int)$limStmt->fetchColumn();
                if ($alreadyRedeemed >= $limit) {
                    throw new RuntimeException("You have reached the maximum redemption limit ({$limit}) for '{$reward['name']}'.");
                }
            }

            // 4. Verify sufficient points balance
            $availablePoints = (int)$userPointsRow['available_points'];
            $pointsRequired = (int)$reward['points_required'];
            if ($availablePoints < $pointsRequired) {
                $shortfall = $pointsRequired - $availablePoints;
                throw new RuntimeException("Insufficient Krewe Points. You need " . number_format($shortfall) . " more points to redeem this reward.");
            }

            // 5. Generate unique redemption reference & voucher code
            $redemptionRef = 'KRW-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $rType = strtolower($reward['reward_type'] ?? 'physical');
            $prefixMap = [
                'discount'   => 'JB-DSC-',
                'voucher'    => 'JB-VCH-',
                'experience' => 'JB-EXP-',
                'physical'   => 'JB-CLM-'
            ];
            $vPrefix = $prefixMap[$rType] ?? 'JB-KRW-';
            $voucherCode = $vPrefix . strtoupper(bin2hex(random_bytes(3)));

            $initialStatus = in_array($rType, ['discount', 'voucher'], true) ? 'Approved' : 'Pending';

            // 6. Deduct points from user_points and sync krewe_profiles
            $newBalance = $availablePoints - $pointsRequired;
            $newRedeemedTotal = (int)$userPointsRow['lifetime_points_redeemed'] + $pointsRequired;

            $updUp = $db->prepare("
                UPDATE user_points
                SET available_points = ?,
                    lifetime_points_redeemed = ?,
                    updated_at = NOW()
                WHERE user_id = ?
            ");
            $updUp->execute([$newBalance, $newRedeemedTotal, $userId]);

            $updKp = $db->prepare("
                UPDATE krewe_profiles
                SET points = ?,
                    updated_at = NOW()
                WHERE user_id = ?
            ");
            $updKp->execute([$newBalance, $userId]);

            // 7. Decrement reward stock if applicable
            $newStock = $stock;
            if ($stock !== null) {
                $newStock = $stock - 1;
                $newAvailStatus = $newStock <= 0 ? 'Out of Stock' : ($newStock <= 10 ? 'Low Stock' : 'Available');
                $updRw = $db->prepare("
                    UPDATE rewards
                    SET stock_quantity = ?,
                        availability_status = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $updRw->execute([$newStock, $newAvailStatus, $rewardId]);
            }

            // 8. Create redemption record in reward_redemptions
            $insRed = $db->prepare("
                INSERT INTO reward_redemptions (
                    user_id, reward_id, points_spent, redemption_reference, voucher_code, status, redeemed_at, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), NOW())
                RETURNING id, redeemed_at
            ");
            $insRed->execute([
                $userId,
                $rewardId,
                $pointsRequired,
                $redemptionRef,
                $voucherCode,
                $initialStatus
            ]);
            $redRow = $insRed->fetch();
            $redemptionId = (int)$redRow['id'];

            // 9. Record points transaction in points_transactions
            $insPt = $db->prepare("
                INSERT INTO points_transactions (
                    user_id, transaction_type, points_amount, description, redemption_id, created_at
                ) VALUES (?, 'reward_redeem', ?, ?, ?, NOW())
            ");
            $insPt->execute([
                $userId,
                -$pointsRequired,
                "Redeemed {$reward['name']} (Ref: {$redemptionRef})",
                $redemptionId
            ]);

            // 10. Log activity event for Admin real-time stream
            $uStmt = $db->prepare("SELECT name FROM users WHERE id = ?");
            $uStmt->execute([$userId]);
            $uName = $uStmt->fetchColumn() ?: 'Krewe Member';

            $evtId = 'EVT-' . strtoupper(bin2hex(random_bytes(4)));
            $evtStmt = $db->prepare("
                INSERT INTO activity_events (id, user_id, event_type, customer_name, description, amount, source_component, rec_id)
                VALUES (?, ?, 'points', ?, ?, ?, 'KreweRewardsManager', ?)
            ");
            $evtStmt->execute([
                $evtId,
                $userId,
                $uName,
                "Redeemed Krewe Reward: {$reward['name']} ({$redemptionRef})",
                '-' . number_format($pointsRequired) . ' pts',
                $redemptionRef
            ]);

            $db->commit();

            // Sync session balance immediately
            if (isset($_SESSION['user'])) {
                $_SESSION['user']['points'] = $newBalance;
            }
            $_SESSION['krewe_points'] = $newBalance;

            return [
                'success'              => true,
                'redemption_id'        => $redemptionId,
                'reward_id'            => $rewardId,
                'reward_name'          => $reward['name'],
                'reward_category'      => $reward['category'],
                'reward_type'          => $reward['reward_type'],
                'points_spent'         => $pointsRequired,
                'new_balance'          => $newBalance,
                'redemption_reference' => $redemptionRef,
                'voucher_code'         => $voucherCode,
                'status'               => $initialStatus,
                'redeemed_at'          => date('F j, Y g:i A', strtotime($redRow['redeemed_at'])),
                'remaining_stock'      => $newStock
            ];
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return [
                'success' => false,
                'error'   => $e->getMessage()
            ];
        }
    }

    /**
     * Retrieves all reward redemptions belonging to a specific customer.
     */
    public static function getUserRedemptions(string $userId): array {
        try {
            $db = Database::connect();
            $stmt = $db->prepare("
                SELECT rr.*,
                       r.name AS reward_name,
                       r.description AS reward_description,
                       r.category AS reward_category,
                       r.reward_type,
                       r.image_url AS reward_image
                FROM reward_redemptions rr
                JOIN rewards r ON r.id = rr.reward_id
                WHERE rr.user_id = ?
                ORDER BY rr.redeemed_at DESC, rr.id DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("KreweRewardsManager::getUserRedemptions error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieves the points transaction history for a specific customer.
     */
    public static function getUserTransactions(string $userId, int $limit = 50): array {
        try {
            $db = Database::connect();
            $stmt = $db->prepare("
                SELECT pt.*,
                       rr.redemption_reference,
                       rr.voucher_code
                FROM points_transactions pt
                LEFT JOIN reward_redemptions rr ON rr.id = pt.redemption_id
                WHERE pt.user_id = ?
                ORDER BY pt.created_at DESC, pt.id DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("KreweRewardsManager::getUserTransactions error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Allows a customer to cancel their own 'Pending' redemption and receive an automatic points refund.
     */
    public static function cancelCustomerRedemption(string $userId, int $redemptionId): array {
        $db = Database::connect();
        try {
            $stmt = $db->prepare("SELECT id, user_id, status FROM reward_redemptions WHERE id = ? AND user_id = ?");
            $stmt->execute([$redemptionId, $userId]);
            $row = $stmt->fetch();
            if (!$row) {
                return ['success' => false, 'error' => 'Redemption record not found or access denied.'];
            }
            if ($row['status'] !== 'Pending') {
                return ['success' => false, 'error' => 'Only Pending redemptions can be self-cancelled. Please contact the Taproom team.'];
            }
            return self::updateRedemptionStatus($redemptionId, 'Cancelled', $userId, 'Cancelled by customer');
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Reverses earned order points if an order is Cancelled, preventing double-reversals.
     */
    public static function reverseOrderPointsOnCancel(string $orderId, ?string $actorUserId = null): array {
        $db = Database::connect();
        try {
            $db->beginTransaction();

            // Find the original purchase_earn transaction for this order
            $ptStmt = $db->prepare("
                SELECT * FROM points_transactions
                WHERE order_id = ? AND transaction_type = 'purchase_earn'
                FOR UPDATE
            ");
            $ptStmt->execute([$orderId]);
            $earnTx = $ptStmt->fetch();
            if (!$earnTx) {
                $db->commit();
                return ['success' => true, 'reversed' => false, 'message' => 'No purchase points found to reverse.'];
            }

            // Check if already reversed
            $revCheck = $db->prepare("
                SELECT id FROM points_transactions
                WHERE order_id = ? AND transaction_type = 'order_reversal'
            ");
            $revCheck->execute([$orderId]);
            if ($revCheck->fetch()) {
                $db->commit();
                return ['success' => true, 'reversed' => false, 'message' => 'Order points already reversed.'];
            }

            $userId = $earnTx['user_id'];
            $pointsToReverse = abs((int)$earnTx['points_amount']);

            $upStmt = $db->prepare("SELECT * FROM user_points WHERE user_id = ? FOR UPDATE");
            $upStmt->execute([$userId]);
            $upRow = $upStmt->fetch();

            if ($upRow && $pointsToReverse > 0) {
                $newAvail = max(0, (int)$upRow['available_points'] - $pointsToReverse);
                $newLifetime = max(0, (int)$upRow['lifetime_points_earned'] - $pointsToReverse);
                $rankInfo = self::calculateRankInfo($newLifetime);

                $db->prepare("
                    UPDATE user_points
                    SET available_points = ?, lifetime_points_earned = ?, updated_at = NOW()
                    WHERE user_id = ?
                ")->execute([$newAvail, $newLifetime, $userId]);

                $db->prepare("
                    UPDATE krewe_profiles
                    SET points = ?, lifetime_points = ?, current_rank = ?, next_rank = ?, next_rank_points = ?, tier = ?, updated_at = NOW()
                    WHERE user_id = ?
                ")->execute([
                    $newAvail, $newLifetime, $rankInfo['name'], $rankInfo['next'], $rankInfo['next_points'], $rankInfo['name'], $userId
                ]);

                $db->prepare("
                    INSERT INTO points_transactions (user_id, transaction_type, points_amount, description, order_id, created_by, created_at)
                    VALUES (?, 'order_reversal', ?, ?, ?, ?, NOW())
                ")->execute([
                    $userId,
                    -$pointsToReverse,
                    "Reversed points from cancelled Order #{$orderId}",
                    $orderId,
                    $actorUserId
                ]);
            }

            $db->commit();
            return ['success' => true, 'reversed' => true, 'points_reversed' => $pointsToReverse];
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // =========================================================================
    // ADMIN REWARDS & LOYALTY MANAGEMENT METHODS
    // =========================================================================

    /**
     * Creates or updates a reward in the PostgreSQL `rewards` catalogue.
     */
    public static function saveReward(array $data, ?int $rewardId = null): array {
        $db = Database::connect();

        $name = trim($data['name'] ?? '');
        $description = trim($data['description'] ?? 'Exclusive Jeff Brewery Krewe reward.');
        $category = trim($data['category'] ?? 'Merchandise');
        $pointsRequired = max(1, (int)($data['points_required'] ?? ($data['cost'] ?? 500)));
        $rewardType = strtolower(trim($data['reward_type'] ?? 'physical'));
        if (!in_array($rewardType, ['physical', 'discount', 'voucher', 'experience'], true)) {
            $rewardType = 'physical';
        }
        $imageUrl = trim($data['image_url'] ?? ($data['image'] ?? 'https://images.unsplash.com/photo-1559526324-4b87b5e36e44?auto=format&fit=crop&w=600&q=80'));
        $stockRaw = $data['stock_quantity'] ?? ($data['stock'] ?? '');
        $stockQuantity = ($stockRaw === '' || $stockRaw === null) ? null : max(0, (int)$stockRaw);
        $limitRaw = $data['redemption_limit'] ?? '';
        $redemptionLimit = ($limitRaw === '' || $limitRaw === null || (int)$limitRaw <= 0) ? null : (int)$limitRaw;
        $isActive = isset($data['is_active']) ? (bool)$data['is_active'] : true;

        $availabilityStatus = trim($data['availability_status'] ?? '');
        if (!in_array($availabilityStatus, ['Available', 'Low Stock', 'Out of Stock', 'Unavailable'], true)) {
            if (!$isActive) {
                $availabilityStatus = 'Unavailable';
            } elseif ($stockQuantity !== null && $stockQuantity <= 0) {
                $availabilityStatus = 'Out of Stock';
            } elseif ($stockQuantity !== null && $stockQuantity <= 10) {
                $availabilityStatus = 'Low Stock';
            } else {
                $availabilityStatus = 'Available';
            }
        }

        if ($name === '') {
            return ['success' => false, 'error' => 'Reward name is required.'];
        }

        try {
            if ($rewardId !== null && $rewardId > 0) {
                $stmt = $db->prepare("
                    UPDATE rewards
                    SET name = ?,
                        description = ?,
                        category = ?,
                        points_required = ?,
                        reward_type = ?,
                        image_url = ?,
                        availability_status = ?,
                        stock_quantity = ?,
                        redemption_limit = ?,
                        is_active = ?,
                        updated_at = NOW()
                    WHERE id = ?
                    RETURNING *
                ");
                $stmt->execute([
                    $name, $description, $category, $pointsRequired, $rewardType,
                    $imageUrl, $availabilityStatus, $stockQuantity, $redemptionLimit,
                    $isActive ? 'true' : 'false', $rewardId
                ]);
                $saved = $stmt->fetch();
            } else {
                $stmt = $db->prepare("
                    INSERT INTO rewards (
                        name, description, category, points_required, reward_type,
                        image_url, availability_status, stock_quantity, redemption_limit, is_active, created_at, updated_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                    RETURNING *
                ");
                $stmt->execute([
                    $name, $description, $category, $pointsRequired, $rewardType,
                    $imageUrl, $availabilityStatus, $stockQuantity, $redemptionLimit,
                    $isActive ? 'true' : 'false'
                ]);
                $saved = $stmt->fetch();
            }

            return ['success' => true, 'reward' => $saved];
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Failed to save reward: ' . $e->getMessage()];
        }
    }

    /**
     * Retrieves all customer redemptions for Admin management with optional search and status filter.
     */
    public static function getAllRedemptions(string $search = '', string $statusFilter = ''): array {
        try {
            $db = Database::connect();
            $sql = "
                SELECT rr.*,
                       r.name AS reward_name,
                       r.category AS reward_category,
                       r.reward_type,
                       r.image_url AS reward_image,
                       u.name AS customer_name,
                       u.email AS customer_email
                FROM reward_redemptions rr
                JOIN rewards r ON r.id = rr.reward_id
                JOIN users u ON u.id = rr.user_id
                WHERE 1=1
            ";
            $params = [];

            if ($statusFilter !== '' && $statusFilter !== 'all') {
                $sql .= " AND rr.status = ?";
                $params[] = $statusFilter;
            }
            if ($search !== '') {
                $sql .= " AND (rr.redemption_reference ILIKE ? OR COALESCE(rr.voucher_code, '') ILIKE ? OR u.name ILIKE ? OR u.email ILIKE ? OR r.name ILIKE ?)";
                $like = '%' . $search . '%';
                array_push($params, $like, $like, $like, $like, $like);
            }

            $sql .= " ORDER BY rr.redeemed_at DESC, rr.id DESC LIMIT 100";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("KreweRewardsManager::getAllRedemptions error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Updates a redemption's status (Pending, Approved, Ready for Collection, Fulfilled, Cancelled, Refunded).
     * Automatically refunds points and restores stock if transitioning to Cancelled or Refunded.
     */
    public static function updateRedemptionStatus(int $redemptionId, string $newStatus, ?string $actorUserId = null, string $adminNotes = ''): array {
        $validStatuses = ['Pending', 'Approved', 'Ready for Collection', 'Fulfilled', 'Cancelled', 'Refunded'];
        if (!in_array($newStatus, $validStatuses, true)) {
            return ['success' => false, 'error' => 'Invalid redemption status.'];
        }

        $db = Database::connect();
        try {
            $db->beginTransaction();

            $stmt = $db->prepare("
                SELECT rr.*, r.name AS reward_name, r.stock_quantity
                FROM reward_redemptions rr
                JOIN rewards r ON r.id = rr.reward_id
                WHERE rr.id = ?
                FOR UPDATE
            ");
            $stmt->execute([$redemptionId]);
            $redemption = $stmt->fetch();
            if (!$redemption) {
                throw new RuntimeException("Redemption record not found.");
            }

            $oldStatus = $redemption['status'];
            if ($oldStatus === $newStatus) {
                $db->commit();
                return ['success' => true, 'status' => $newStatus, 'refunded' => false];
            }

            $wasRefundedOrCancelled = in_array($oldStatus, ['Cancelled', 'Refunded'], true);
            $isNowRefundedOrCancelled = in_array($newStatus, ['Cancelled', 'Refunded'], true);

            if ($wasRefundedOrCancelled && !$isNowRefundedOrCancelled) {
                throw new RuntimeException("Cannot reactivate a redemption that has already been {$oldStatus} and refunded.");
            }

            $fulfilledAtSql = ($newStatus === 'Fulfilled') ? 'NOW()' : 'fulfilled_at';
            $updStmt = $db->prepare("
                UPDATE reward_redemptions
                SET status = ?,
                    admin_notes = COALESCE(NULLIF(?, ''), admin_notes),
                    fulfilled_at = CASE WHEN ? = 'Fulfilled' THEN NOW() ELSE fulfilled_at END,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $updStmt->execute([$newStatus, $adminNotes, $newStatus, $redemptionId]);

            $pointsRefunded = 0;
            if (!$wasRefundedOrCancelled && $isNowRefundedOrCancelled) {
                $pointsRefunded = (int)$redemption['points_spent'];
                $targetUserId = $redemption['user_id'];

                // Lock user_points and return points
                $upStmt = $db->prepare("SELECT * FROM user_points WHERE user_id = ? FOR UPDATE");
                $upStmt->execute([$targetUserId]);
                $upRow = $upStmt->fetch();

                $newAvail = ((int)($upRow['available_points'] ?? 0)) + $pointsRefunded;
                $newRedeemed = max(0, ((int)($upRow['lifetime_points_redeemed'] ?? 0)) - $pointsRefunded);

                $db->prepare("
                    UPDATE user_points
                    SET available_points = ?, lifetime_points_redeemed = ?, updated_at = NOW()
                    WHERE user_id = ?
                ")->execute([$newAvail, $newRedeemed, $targetUserId]);

                $db->prepare("
                    UPDATE krewe_profiles
                    SET points = ?, updated_at = NOW()
                    WHERE user_id = ?
                ")->execute([$newAvail, $targetUserId]);

                // Restore reward stock if stock-tracked
                if ($redemption['stock_quantity'] !== null) {
                    $restoredStock = (int)$redemption['stock_quantity'] + 1;
                    $restoredAvail = $restoredStock > 10 ? 'Available' : 'Low Stock';
                    $db->prepare("
                        UPDATE rewards
                        SET stock_quantity = ?, availability_status = ?, updated_at = NOW()
                        WHERE id = ?
                    ")->execute([$restoredStock, $restoredAvail, (int)$redemption['reward_id']]);
                }

                // Record refund transaction in points_transactions
                $db->prepare("
                    INSERT INTO points_transactions (
                        user_id, transaction_type, points_amount, description, redemption_id, created_by, created_at
                    ) VALUES (?, 'refund', ?, ?, ?, ?, NOW())
                ")->execute([
                    $targetUserId,
                    $pointsRefunded,
                    "Refunded points for {$newStatus} reward: {$redemption['reward_name']} (Ref: {$redemption['redemption_reference']})",
                    $redemptionId,
                    $actorUserId
                ]);

                if (isset($_SESSION['user_id']) && $_SESSION['user_id'] === $targetUserId) {
                    $_SESSION['user']['points'] = $newAvail;
                    $_SESSION['krewe_points'] = $newAvail;
                }
            }

            $db->commit();
            return [
                'success'         => true,
                'redemption_id'   => $redemptionId,
                'status'          => $newStatus,
                'points_refunded' => $pointsRefunded
            ];
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Retrieves all loyalty point transactions across all customers for Admin audit.
     */
    public static function getAllTransactions(int $limit = 100, string $search = ''): array {
        try {
            $db = Database::connect();
            $sql = "
                SELECT pt.*,
                       u.name AS customer_name,
                       u.email AS customer_email,
                       rr.redemption_reference
                FROM points_transactions pt
                JOIN users u ON u.id = pt.user_id
                LEFT JOIN reward_redemptions rr ON rr.id = pt.redemption_id
                WHERE 1=1
            ";
            $params = [];
            if ($search !== '') {
                $sql .= " AND (u.name ILIKE ? OR u.email ILIKE ? OR pt.description ILIKE ? OR COALESCE(pt.order_id, '') ILIKE ?)";
                $like = '%' . $search . '%';
                array_push($params, $like, $like, $like, $like);
            }
            $sql .= " ORDER BY pt.created_at DESC, pt.id DESC LIMIT ?";
            $params[] = $limit;

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("KreweRewardsManager::getAllTransactions error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Allows an authorized administrator to adjust a customer's points balance with a mandatory reason and audit trail.
     */
    public static function adminAdjustPoints(string $targetUserId, int $pointsDelta, string $transactionType, string $reason, string $adminUserId): array {
        $reason = trim($reason);
        if ($targetUserId === '' || $pointsDelta === 0) {
            return ['success' => false, 'error' => 'A valid customer and non-zero points amount are required.'];
        }
        if ($reason === '') {
            return ['success' => false, 'error' => 'A mandatory audit reason is required for point adjustments.'];
        }

        $allowedTypes = ['admin_adjustment', 'bonus', 'promotional', 'refund', 'expired'];
        if (!in_array($transactionType, $allowedTypes, true)) {
            $transactionType = 'admin_adjustment';
        }

        $db = Database::connect();
        self::getUserAccount($targetUserId, $db);

        try {
            $db->beginTransaction();

            $upStmt = $db->prepare("SELECT * FROM user_points WHERE user_id = ? FOR UPDATE");
            $upStmt->execute([$targetUserId]);
            $upRow = $upStmt->fetch();
            if (!$upRow) {
                throw new RuntimeException("Customer points account not found.");
            }

            $currentAvailable = (int)$upRow['available_points'];
            $newAvailable = $currentAvailable + $pointsDelta;
            if ($newAvailable < 0) {
                throw new RuntimeException("Adjustment rejected: Customer only has {$currentAvailable} available points (cannot drop below 0).");
            }

            $newLifetimeEarned = (int)$upRow['lifetime_points_earned'] + ($pointsDelta > 0 ? $pointsDelta : 0);
            $rankInfo = self::calculateRankInfo(max($newAvailable, $newLifetimeEarned));

            $db->prepare("
                UPDATE user_points
                SET available_points = ?,
                    lifetime_points_earned = ?,
                    updated_at = NOW()
                WHERE user_id = ?
            ")->execute([$newAvailable, $newLifetimeEarned, $targetUserId]);

            $db->prepare("
                UPDATE krewe_profiles
                SET points = ?,
                    lifetime_points = ?,
                    current_rank = ?,
                    next_rank = ?,
                    next_rank_points = ?,
                    tier = ?,
                    updated_at = NOW()
                WHERE user_id = ?
            ")->execute([
                $newAvailable,
                $newLifetimeEarned,
                $rankInfo['name'],
                $rankInfo['next'],
                $rankInfo['next_points'],
                $rankInfo['name'],
                $targetUserId
            ]);

            $db->prepare("
                INSERT INTO points_transactions (
                    user_id, transaction_type, points_amount, description, created_by, created_at
                ) VALUES (?, ?, ?, ?, ?, NOW())
            ")->execute([
                $targetUserId,
                $transactionType,
                $pointsDelta,
                "Admin Adjustment: " . $reason,
                $adminUserId
            ]);

            $db->commit();

            if (isset($_SESSION['user_id']) && $_SESSION['user_id'] === $targetUserId) {
                $_SESSION['user']['points'] = $newAvailable;
                $_SESSION['krewe_points'] = $newAvailable;
            }

            return [
                'success'       => true,
                'user_id'       => $targetUserId,
                'points_delta'  => $pointsDelta,
                'new_balance'   => $newAvailable,
                'current_rank'  => $rankInfo['name']
            ];
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Lists all customers with their live points balances for the Admin Loyalty Manager.
     */
    public static function getAllCustomerPointAccounts(): array {
        try {
            $db = Database::connect();
            $stmt = $db->query("
                SELECT u.id AS user_id, u.name, u.email, u.role,
                       COALESCE(up.available_points, kp.points, 0) AS available_points,
                       COALESCE(up.lifetime_points_earned, kp.lifetime_points, 0) AS lifetime_points_earned,
                       COALESCE(up.lifetime_points_redeemed, 0) AS lifetime_points_redeemed,
                       COALESCE(kp.current_rank, 'Road Crew') AS current_rank
                FROM users u
                LEFT JOIN user_points up ON up.user_id = u.id
                LEFT JOIN krewe_profiles kp ON kp.user_id = u.id
                ORDER BY available_points DESC, u.name ASC
            ");
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }
}

