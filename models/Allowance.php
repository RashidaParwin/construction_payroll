<?php
require_once __DIR__ . '/../config/database.php';

class Allowance {
    /**
     * Fetch all allowance records
     */
    public static function getAll() {
        $db = Database::connect();
        return $db->query("SELECT a.*, e.name as employee_name, e.employee_id as emp_code FROM allowances a JOIN employees e ON a.employee_id = e.id ORDER BY a.month DESC, a.id DESC")->fetchAll();
    }

    /**
     * Fetch allowance by ID
     */
    public static function getById($id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT a.*, e.name as employee_name FROM allowances a JOIN employees e ON a.employee_id = e.id WHERE a.id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Fetch sum of all allowances for an employee in a specific month
     */
    public static function getByEmployeeMonth($employee_id, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT SUM(amount) as total_amount FROM allowances WHERE employee_id = :employee_id AND month = :month");
        $stmt->execute([
            ':employee_id' => $employee_id,
            ':month' => $month
        ]);
        $row = $stmt->fetch();
        return $row ? (float)($row['total_amount'] ?: 0.00) : 0.00;
    }

    /**
     * Create allowance record
     */
    public static function create($employee_id, $type, $amount, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO allowances (employee_id, type, amount, month) VALUES (:employee_id, :type, :amount, :month)");
        return $stmt->execute([
            ':employee_id' => $employee_id,
            ':type' => $type,
            ':amount' => $amount,
            ':month' => $month
        ]);
    }

    /**
     * Update allowance record
     */
    public static function update($id, $employee_id, $type, $amount, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("UPDATE allowances SET employee_id = :employee_id, type = :type, amount = :amount, month = :month WHERE id = :id");
        return $stmt->execute([
            ':employee_id' => $employee_id,
            ':type' => $type,
            ':amount' => $amount,
            ':month' => $month,
            ':id' => $id
        ]);
    }

    /**
     * Delete allowance record
     */
    public static function delete($id) {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM allowances WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
?>
