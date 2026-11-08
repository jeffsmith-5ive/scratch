<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/Database.php';

class AuthManager {

    /**
     * Registers a new island user, initializes their loyalty tracking wallet,
     * and maps their starting milestone profile in PostgreSQL.
     */
    public static function register($name, $email, $password, $role = 'customer') {
        try {
            $db = Database::connect();
        } catch (PDOException $e) {
            return ["success" => false, "db_unavailable" => true, "message" => "Database Link Failed: " . $e->getMessage()];
        }

        $role = in_array($role, ['customer', 'admin', 'brewer'], true) ? $role : 'customer';

        // Ensure email isn't already claimed
        $stmt = $db->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?)");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ["success" => false, "message" => "This email is already registered to the Krewe!"];
        }

        // Generate clean unique identifiers and hash password securely
        $userId = 'usr_' . bin2hex(random_bytes(12));
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $memberSince = date('F Y');

        try {
            $db->beginTransaction();

            // 1. Create base user record (schema column is password_hash)
            $stmt = $db->prepare("
                INSERT INTO users (id, name, email, password_hash, role, member_since, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $stmt->execute([$userId, $name, $email, $hashedPassword, $role, $memberSince]);

            // 2. Provision their starting Krewe loyalty card (100 welcome points, Road Crew tier)
            $stmt = $db->prepare("
                INSERT INTO krewe_profiles (user_id, points, current_rank, next_rank, next_rank_points, lifetime_points, tier, updated_at)
                VALUES (?, 100, 'Freshman Liming', 'Taste Explorer', 500, 100, 'Road Crew', NOW())
            ");
            $stmt->execute([$userId]);

            $stmt = $db->prepare("
                INSERT INTO user_points (user_id, available_points, lifetime_points_earned, lifetime_points_redeemed, updated_at)
                VALUES (?, 100, 100, 0, NOW())
                ON CONFLICT (user_id) DO NOTHING
            ");
            $stmt->execute([$userId]);

            $stmt = $db->prepare("
                INSERT INTO points_transactions (user_id, transaction_type, points_amount, description, created_at)
                VALUES (?, 'bonus', 100, 'Welcome to The Krewe Registration Bonus', NOW())
            ");
            $stmt->execute([$userId]);

            // 3. Award the 'Freshman Liming' ('newbie') starter badge
            $stmt = $db->prepare("
                INSERT INTO user_badges (user_id, badge_id, unlocked_at)
                VALUES (?, 'newbie', NOW())
                ON CONFLICT (user_id, badge_id) DO NOTHING
            ");
            $stmt->execute([$userId]);

            $db->commit();

            // Bind session variables
            self::bindSession([
                'id' => $userId,
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'phone' => '+1 (868) 555-0199',
                'location' => 'Port of Spain, Trinidad & Tobago',
                'member_since' => $memberSince,
                'points' => 100,
                'current_rank' => 'Freshman Liming',
                'next_rank' => 'Taste Explorer',
                'next_rank_points' => 500,
                'tier' => 'Road Crew',
            ]);

            return ["success" => true, "message" => "Welcome to the Krewe, $name! You earned 100 welcome points!"];
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            return ["success" => false, "message" => "Registration halted: " . $e->getMessage()];
        }
    }

    /**
     * Authenticates credentials against live PostgreSQL records and binds user state to active session variables.
     */
    public static function login($email, $password) {
        try {
            $db = Database::connect();
        } catch (PDOException $e) {
            return ["success" => false, "db_unavailable" => true, "message" => "Database Link Failed: " . $e->getMessage()];
        }

        $query = "
            SELECT u.id, u.name, u.email, u.password_hash, u.role, u.phone, u.location,
                   u.favorite_style, u.bio, u.member_since,
                   COALESCE(up.available_points, kp.points, 100) AS points,
                   kp.current_rank, kp.next_rank, kp.next_rank_points, kp.tier
            FROM users u
            LEFT JOIN krewe_profiles kp ON u.id = kp.user_id
            LEFT JOIN user_points up ON u.id = up.user_id
            WHERE LOWER(u.email) = LOWER(?)
        ";

        $stmt = $db->prepare($query);
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            self::bindSession($user, $db);
            return ["success" => true, "user" => $_SESSION['user'] ?? $_SESSION['admin_user']];
        }

        return ["success" => false, "message" => "Invalid email or password mismatch."];
    }

    /**
     * Populates session keys expected by both AuthManager and the existing storefront views.
     */
    private static function bindSession(array $user, ?PDO $db = null) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['krewe_points'] = (int)($user['points'] ?? 100);
        $_SESSION['krewe_tier'] = $user['tier'] ?? 'Road Crew';
        $_SESSION['auth_role'] = ($user['role'] === 'admin') ? 'admin' : 'customer';

        if ($user['role'] === 'admin') {
            $_SESSION['admin_user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => 'Administrator'
            ];
        }

        $badges = [
            ['id' => 'newbie', 'name' => 'Freshman Liming', 'icon' => 'palm-tree', 'description' => 'Joined the Krewe', 'unlocked_at' => date('M Y')]
        ];

        if ($db !== null) {
            try {
                $bStmt = $db->prepare("
                    SELECT b.id, b.name, b.icon, b.description, TO_CHAR(ub.unlocked_at, 'Mon YYYY') AS unlocked_at
                    FROM user_badges ub
                    JOIN badges b ON b.id = ub.badge_id
                    WHERE ub.user_id = ?
                ");
                $bStmt->execute([$user['id']]);
                $dbBadges = $bStmt->fetchAll();
                if (!empty($dbBadges)) {
                    $badges = $dbBadges;
                }
            } catch (Exception $e) {
                // Keep default badge list on error
            }
        }

        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? '+1 (868) 555-0199',
            'location' => $user['location'] ?? 'Port of Spain, Trinidad & Tobago',
            'member_since' => $user['member_since'] ?? date('F Y'),
            'points' => (int)($user['points'] ?? 100),
            'rank' => $user['current_rank'] ?? 'Freshman Liming',
            'next_rank' => $user['next_rank'] ?? 'Taste Explorer',
            'next_rank_points' => (int)($user['next_rank_points'] ?? 500),
            'tier' => $user['tier'] ?? 'Road Crew',
            'favorite_style' => $user['favorite_style'] ?? 'Island IPA',
            'bio' => $user['bio'] ?? 'Krewe member and Caribbean craft beer enthusiast.',
            'wishlist' => $_SESSION['user']['wishlist'] ?? ['brechin-castle', 'island-ipa'],
            'badges' => $badges,
            'saved_recipes' => $_SESSION['user']['saved_recipes'] ?? [],
            'order_history' => $_SESSION['user']['order_history'] ?? []
        ];
    }
}

