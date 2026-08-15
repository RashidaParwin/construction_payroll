<?php
require_once __DIR__ . '/../config/database.php';

class User {
    /**
     * Fetch all users
     */
    public static function getAll() {
        $db = Database::connect();
        return $db->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
    }

    /**
     * Fetch user by ID
     */
    public static function getById($id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Fetch user by email
     */
    public static function getByEmail($email) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }

    /**
     * Create user account
     */
    public static function create($name, $email, $password, $role, $status = 'Active') {
        $db = Database::connect();
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $db->prepare("INSERT INTO users (name, email, password, role, status) VALUES (:name, :email, :password, :role, :status)");
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => $hashed,
            ':role' => $role,
            ':status' => $status
        ]);
        return $db->lastInsertId();
    }

    /**
     * Update user details
     */
    public static function update($id, $name, $email, $role, $status, $password = null) {
        $db = Database::connect();
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE users SET name = :name, email = :email, role = :role, status = :status, password = :password WHERE id = :id");
            return $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':role' => $role,
                ':status' => $status,
                ':password' => $hashed,
                ':id' => $id
            ]);
        } else {
            $stmt = $db->prepare("UPDATE users SET name = :name, email = :email, role = :role, status = :status WHERE id = :id");
            return $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':role' => $role,
                ':status' => $status,
                ':id' => $id
            ]);
        }
    }

    /**
     * Delete user account
     */
    public static function delete($id) {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
?>
