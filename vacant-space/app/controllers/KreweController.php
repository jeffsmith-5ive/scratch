<?php

require_once BASE_PATH . '/app/models/Database.php';
require_once BASE_PATH . '/app/models/KreweRewardsManager.php';

class KreweController extends Controller {

    public function index() {
        $isLoggedIn = !empty($_SESSION['user_id']);
        $isMemberParam = isset($_GET['member']) && $_GET['member'] === 'true';

        // If user clicked "Dev: View as Member" while not logged in, bind the demo PostgreSQL account
        if (!$isLoggedIn && $isMemberParam) {
            $_SESSION['user_id'] = 'usr_demo_cust';
            $_SESSION['user_name'] = 'Jeff Smith';
            $_SESSION['user_role'] = 'customer';
            $_SESSION['auth_role'] = 'customer';
            $isLoggedIn = true;
        }

        $isMember = $isLoggedIn || $isMemberParam;
        $userId = $_SESSION['user_id'] ?? null;

        $account = [
            'available_points'         => 0,
            'lifetime_points_earned'   => 0,
            'lifetime_points_redeemed' => 0,
            'rewards_redeemed_count'   => 0,
            'current_rank'             => 'Road Crew',
            'next_rank'                => 'Mas Band',
            'next_rank_points'         => 1000,
            'tier'                     => 'Road Crew'
        ];

        $userRedemptions = [];
        $userTransactions = [];

        if ($isMember && $userId) {
            $account = KreweRewardsManager::getUserAccount((string)$userId);
            $userRedemptions = KreweRewardsManager::getUserRedemptions((string)$userId);
            $userTransactions = KreweRewardsManager::getUserTransactions((string)$userId, 25);
            $_SESSION['user']['points'] = $account['available_points'];
            $_SESSION['krewe_points'] = $account['available_points'];
        }

        $points = (int)$account['available_points'];
        $rewards = KreweRewardsManager::getCatalogue(true, $userId ? (string)$userId : null);
        $ranks = KreweRewardsManager::getRanks();
        $currentRank = KreweRewardsManager::calculateRankInfo(max($points, (int)$account['lifetime_points_earned']));

        // Extract unique categories for category filtering
        $categories = ['All'];
        foreach ($rewards as $rw) {
            if (!in_array($rw['category'], $categories, true)) {
                $categories[] = $rw['category'];
            }
        }

        $flashMessage = $_SESSION['flash_message'] ?? null;
        unset($_SESSION['flash_message']);

        $this->render('krewe/index', [
            'isMember'         => $isMember,
            'isLoggedIn'       => $isLoggedIn,
            'points'           => $points,
            'account'          => $account,
            'rewards'          => $rewards,
            'categories'       => $categories,
            'ranks'            => $ranks,
            'currentRank'      => $currentRank,
            'userRedemptions'  => $userRedemptions,
            'userTransactions' => $userTransactions,
            'flashMessage'     => $flashMessage
        ]);
    }

    /**
     * POST ?route=krewe/redeem
     * Atomically validates and redeems a Krewe reward in PostgreSQL.
     */
    public function redeem() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $isJsonRequest = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');

        if (empty($_SESSION['user_id'])) {
            if ($isJsonRequest) {
                $this->json(['success' => false, 'error' => 'Please sign in to your Krewe account to redeem rewards.'], 401);
            }
            $_SESSION['flash_message'] = "Please sign in to access Krewe Rewards. 🍻";
            header('Location: ?route=auth/login');
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $rewardId = (int)($input['reward_id'] ?? ($input['id'] ?? 0));
        $userId = (string)$_SESSION['user_id'];

        $result = KreweRewardsManager::redeemReward($userId, $rewardId);

        if ($isJsonRequest) {
            if ($result['success']) {
                $this->json($result);
            } else {
                $this->json($result, 400);
            }
        }

        if ($result['success']) {
            $_SESSION['flash_message'] = "Redeemed '{$result['reward_name']}'! Ref: {$result['redemption_reference']} | Voucher: {$result['voucher_code']}";
        } else {
            $_SESSION['flash_message'] = "Redemption Error: " . ($result['error'] ?? 'Unable to redeem reward.');
        }

        $returnTo = $input['return_to'] ?? 'krewe';
        if ($returnTo === 'profile') {
            header('Location: ?route=profile&tab=krewe');
        } else {
            header('Location: ?route=krewe');
        }
        exit;
    }

    /**
     * POST ?route=krewe/cancelRedemption
     * Allows a customer to cancel their own Pending redemption and receive an automatic points refund.
     */
    public function cancelRedemption() {
        $this->requireAuth();

        $isJsonRequest = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $redemptionId = (int)($input['redemption_id'] ?? 0);
        $userId = (string)$_SESSION['user_id'];

        $res = KreweRewardsManager::cancelCustomerRedemption($userId, $redemptionId);

        if ($isJsonRequest) {
            $this->json($res, $res['success'] ? 200 : 400);
        }

        if ($res['success']) {
            $_SESSION['flash_message'] = "Redemption cancelled and {$res['points_refunded']} Krewe Points refunded to your balance.";
        } else {
            $_SESSION['flash_message'] = "Error: " . ($res['error'] ?? 'Could not cancel redemption.');
        }

        header('Location: ?route=profile&tab=krewe');
        exit;
    }

    /**
     * GET ?route=krewe/history
     * Returns authenticated user's live points balance, redemptions, and transaction ledger as JSON.
     */
    public function history() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            $this->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }
        $userId = (string)$_SESSION['user_id'];
        $account = KreweRewardsManager::getUserAccount($userId);
        $redemptions = KreweRewardsManager::getUserRedemptions($userId);
        $transactions = KreweRewardsManager::getUserTransactions($userId, 50);

        $this->json([
            'success'      => true,
            'account'      => $account,
            'redemptions'  => $redemptions,
            'transactions' => $transactions
        ]);
    }
}
