<?php

require_once BASE_PATH . '/app/models/AuthManager.php';

class AuthController extends Controller {

    public function login() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $role = $_GET['role'] ?? 'customer';
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $password = trim($_POST['password'] ?? '');
            $selectedRole = $_POST['role'] ?? 'customer';

            $result = AuthManager::login($email, $password);

            if ($result['success']) {
                if (($_SESSION['user_role'] ?? $selectedRole) === 'admin' || $selectedRole === 'admin') {
                    $_SESSION['auth_role'] = 'admin';
                    $_SESSION['flash_message'] = "Logged in successfully as Administrator (" . htmlspecialchars($_SESSION['user_name']) . ")!";
                    header('Location: ?route=admin');
                    exit;
                }

                $_SESSION['flash_message'] = "Welcome back, " . htmlspecialchars($_SESSION['user_name']) . "!";
                header('Location: ?route=profile');
                exit;
            }

            $error = $result['message'] ?? 'Invalid email or password.';
            $role = $selectedRole;
        }

        $this->render('auth/login', [
            'role' => $role,
            'error' => $error
        ]);
    }

    public function register() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $role = $_GET['role'] ?? 'customer';
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $selectedRole = $_POST['role'] ?? 'customer';

            $result = AuthManager::register($name, $email, $password, $selectedRole);

            if ($result['success']) {
                $_SESSION['flash_message'] = $result['message'];
                if ($selectedRole === 'admin') {
                    header('Location: ?route=admin');
                } else {
                    header('Location: ?route=profile');
                }
                exit;
            }

            $error = $result['message'] ?? 'Registration failed.';
            $role = $selectedRole;
        }

        $this->render('auth/register', [
            'role' => $role,
            'error' => $error
        ]);
    }

    public function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        unset($_SESSION['auth_role'], $_SESSION['admin_user'], $_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_role']);
        $_SESSION['flash_message'] = "You have been logged out.";
        header('Location: ?route=auth/login');
        exit;
    }
}
