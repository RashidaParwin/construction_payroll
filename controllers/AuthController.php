<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/AuthHelper.php';

class AuthController {
    /**
     * Handle user login request.
     * Returns error message on failure, or redirects on success.
     */
    public static function handleLogin() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return null;
        }

        // Validate CSRF
        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF Token Validation Failed. Please try again.";
        }

        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if (empty($email) || empty($password)) {
            return "Please provide both email and password.";
        }

        try {
            $db = Database::connect();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] !== 'Active') {
                    return "Your account is deactivated. Contact Admin.";
                }

                // Authenticate
                AuthHelper::login($user);
                
                // Redirect
                AuthHelper::redirectToDashboard();
            } else {
                return "Invalid email or password.";
            }
        } catch (PDOException $e) {
            return "Database connection error: " . $e->getMessage();
        }
    }

    /**
     * Handle user password change.
     */
    public static function handleChangePassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return null;
        }

        // Validate CSRF
        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF Token Validation Failed.";
        }

        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            return "All password fields are required.";
        }

        if ($new_password !== $confirm_password) {
            return "New password and confirmation do not match.";
        }

        if (strlen($new_password) < 6) {
            return "New password must be at least 6 characters long.";
        }

        $user_id = $_SESSION['user_id'];

        try {
            $db = Database::connect();
            $stmt = $db->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $user_id]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($current_password, $user['password'])) {
                return "Incorrect current password.";
            }

            // Hash new password
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE users SET password = :password WHERE id = :id");
            $stmt->execute([
                ':password' => $hashed_password,
                ':id' => $user_id
            ]);

            header("Location: profile.php?msg=Password updated successfully");
            exit();
        } catch (PDOException $e) {
            return "Database error: " . $e->getMessage();
        }
    }
}
?>
