<?php
require_once __DIR__ . '/../config/database.php';

class Department {
    /**
     * Fetch all departments
     */
    public static function getAll() {
        $db = Database::connect();
        return $db->query("SELECT * FROM departments ORDER BY id DESC")->fetchAll();
    }

    /**
     * Fetch department by ID
     */
    public static function getById($id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT * FROM departments WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Create department
     */
    public static function create($name, $description, $ot_multiplier = 1.50, $work_start_time = '08:30:00', $late_fine = 0.00) {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO departments (department_name, description, ot_multiplier, work_start_time, late_fine) VALUES (:name, :description, :ot_multiplier, :work_start_time, :late_fine)");
        return $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':ot_multiplier' => $ot_multiplier,
            ':work_start_time' => $work_start_time,
            ':late_fine' => $late_fine
        ]);
    }

    /**
     * Update department
     */
    public static function update($id, $name, $description, $ot_multiplier = 1.50, $work_start_time = '08:30:00', $late_fine = 0.00) {
        $db = Database::connect();
        $stmt = $db->prepare("UPDATE departments SET department_name = :name, description = :description, ot_multiplier = :ot_multiplier, work_start_time = :work_start_time, late_fine = :late_fine WHERE id = :id");
        return $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':ot_multiplier' => $ot_multiplier,
            ':work_start_time' => $work_start_time,
            ':late_fine' => $late_fine,
            ':id' => $id
        ]);
    }

    /**
     * Delete department
     */
    public static function delete($id) {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM departments WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
?>
