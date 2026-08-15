<?php
require_once __DIR__ . '/../config/database.php';

class Deduction {
    /**
     * Fetch all deductions
     */
    public static function getAll() {
        $db = Database::connect();
        return $db->query("SELECT d.*, e.name as employee_name, e.employee_id as emp_code FROM deductions d JOIN employees e ON d.employee_id = e.id ORDER BY d.month DESC, d.id DESC")->fetchAll();
    }

    /**
     * Fetch deduction by ID
     */
    public static function getById($id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT d.*, e.name as employee_name FROM deductions d JOIN employees e ON d.employee_id = e.id WHERE d.id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Fetch sum of all deductions for an employee in a specific month
     */
    public static function getByEmployeeMonth($employee_id, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT SUM(amount) as total_amount FROM deductions WHERE employee_id = :employee_id AND month = :month");
        $stmt->execute([
            ':employee_id' => $employee_id,
            ':month' => $month
        ]);
        $row = $stmt->fetch();
        return $row ? (float)($row['total_amount'] ?: 0.00) : 0.00;
    }

    /**
     * Create deduction record
     */
    public static function create($employee_id, $type, $amount, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO deductions (employee_id, type, amount, month) VALUES (:employee_id, :type, :amount, :month)");
        return $stmt->execute([
            ':employee_id' => $employee_id,
            ':type' => $type,
            ':amount' => $amount,
            ':month' => $month
        ]);
    }

    /**
     * Update deduction record
     */
    public static function update($id, $employee_id, $type, $amount, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("UPDATE deductions SET employee_id = :employee_id, type = :type, amount = :amount, month = :month WHERE id = :id");
        return $stmt->execute([
            ':employee_id' => $employee_id,
            ':type' => $type,
            ':amount' => $amount,
            ':month' => $month,
            ':id' => $id
        ]);
    }

    /**
     * Delete deduction record
     */
    public static function delete($id) {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM deductions WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
?>
