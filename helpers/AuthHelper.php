<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class AuthHelper {
    /**
     * Authenticate user and set session variables.
     */
    public static function login($user) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['last_activity'] = time();
    }

    /**
     * Check if user is authenticated.
     */
    public static function isLoggedIn() {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // Session timeout check (30 minutes)
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
            self::logout();
            return false;
        }
        $_SESSION['last_activity'] = time();
        return true;
    }

    /**
     * Log user out and destroy session.
     */
    public static function logout() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }

    /**
     * Restrict page to logged-in users with matching roles.
     * Redirects to login page if unauthorized.
     */
    public static function requireRoles(array $allowedRoles) {
        if (!self::isLoggedIn()) {
            header("Location: /construction_payroll/auth/login.php");
            exit();
        }

        if (!in_array($_SESSION['user_role'], $allowedRoles)) {
            // Redirect to appropriate dashboard based on role
            self::redirectToDashboard();
        }
    }

    /**
     * Redirect to the dashboard corresponding to user's role.
     */
    public static function redirectToDashboard() {
        if (!self::isLoggedIn()) {
            header("Location: /construction_payroll/auth/login.php");
            exit();
        }

        switch ($_SESSION['user_role']) {
            case 'Admin':
                header("Location: /construction_payroll/admin/dashboard.php");
                break;
            case 'HR Manager':
                header("Location: /construction_payroll/hr/dashboard.php");
                break;
            case 'Employee':
                header("Location: /construction_payroll/employee/dashboard.php");
                break;
            case 'Labourer':
                header("Location: /construction_payroll/labourer/dashboard.php");
                break;
            default:
                self::logout();
                header("Location: /construction_payroll/auth/login.php");
                break;
        }
        exit();
    }

    /**
     * Generate CSRF token.
     */
    public static function generateCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Validate CSRF token.
     */
    public static function validateCsrfToken($token) {
        if (!isset($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
}
?>
