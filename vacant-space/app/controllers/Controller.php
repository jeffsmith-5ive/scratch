<?php

class Controller {
    /**
     * Rejects any non-authenticated session and redirects to the login screen.
     */
    protected function requireAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user_id'])) {
            $_SESSION['flash_message'] = "Please sign in to access your Krewe profile. 🍻";
            header('Location: ?route=auth/login');
            exit;
        }
    }

    /**
     * Restricts the route to admin account profiles exclusively.
     */
    protected function requireAdmin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
            $_SESSION['flash_message'] = "Security Clearance Alert: Administrative privileges required.";
            header('Location: ?route=auth/login&role=admin');
            exit;
        }
    }

    protected function render($view, $data = []) {
        // Extract data to make variables available in the view
        extract($data);
        
        // Start output buffering for the specific view
        ob_start();
        $viewFile = BASE_PATH . '/app/views/' . $view . '.php';
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            echo "View '$view' not found.";
        }
        $content = ob_get_clean();
        
        // Require the main layout, passing the $content
        require BASE_PATH . '/app/views/layouts/main.php';
    }

    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
