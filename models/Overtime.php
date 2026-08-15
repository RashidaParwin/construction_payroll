<?php
require_once __DIR__ . '/../config/database.php';

class Overtime {
    /**
     * Fetch all overtime records
     */
    public static function getAll() {
        $db = Database::connect();
        return $db->query("SELECT o.*, e.name as employee_name, e.employee_id as emp_code FROM overtime o JOIN employees e ON o.employee_id = e.id ORDER BY o.date DESC")->fetchAll();
    }

    /**
     * Fetch overtime by ID
     */
    public static function getById($id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT o.*, e.name as employee_name FROM overtime o JOIN employees e ON o.employee_id = e.id WHERE o.id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Fetch sum of overtime hours and amount for an employee in a specific month
     */
    public static function getByEmployeeMonth($employee_id, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT SUM(amount) as total_amount, SUM(hours) as total_hours FROM overtime WHERE employee_id = :employee_id AND date LIKE :month");
        $stmt->execute([
            ':employee_id' => $employee_id,
            ':month' => $month . '%'
        ]);
        $res = $stmt->fetch();
        return [
            'total_amount' => $res['total_amount'] ?: 0.00,
            'total_hours' => $res['total_hours'] ?: 0.00
        ];
    }

    /**
     * Create overtime record
     */
    public static function create($employee_id, $date, $hours, $rate) {
        $db = Database::connect();
        $amount = $hours * $rate;
        $stmt = $db->prepare("INSERT INTO overtime (employee_id, date, hours, rate, amount) VALUES (:employee_id, :date, :hours, :rate, :amount)");
        return $stmt->execute([
            ':employee_id' => $employee_id,
            ':date' => $date,
            ':hours' => $hours,
            ':rate' => $rate,
            ':amount' => $amount
        ]);
    }

    /**
     * Update overtime record
     */
    public static function update($id, $employee_id, $date, $hours, $rate) {
        $db = Database::connect();
        $amount = $hours * $rate;
        $stmt = $db->prepare("UPDATE overtime SET employee_id = :employee_id, date = :date, hours = :hours, rate = :rate, amount = :amount WHERE id = :id");
        return $stmt->execute([
            ':employee_id' => $employee_id,
            ':date' => $date,
            ':hours' => $hours,
            ':rate' => $rate,
            ':amount' => $amount,
            ':id' => $id
        ]);
    }

    /**
     * Delete overtime record
     */
    public static function delete($id) {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM overtime WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
?>
