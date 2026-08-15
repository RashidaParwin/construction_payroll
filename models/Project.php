<?php
require_once __DIR__ . '/../config/database.php';

class Project {
    /**
     * Fetch all projects
     */
    public static function getAll() {
        $db = Database::connect();
        return $db->query("SELECT * FROM projects ORDER BY id DESC")->fetchAll();
    }

    /**
     * Fetch project by ID
     */
    public static function getById($id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT * FROM projects WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Create project
     */
    public static function create($name, $location, $start_date, $end_date, $status) {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO projects (project_name, location, start_date, end_date, status) VALUES (:name, :location, :start_date, :end_date, :status)");
        return $stmt->execute([
            ':name' => $name,
            ':location' => $location,
            ':start_date' => $start_date,
            ':end_date' => empty($end_date) ? null : $end_date,
            ':status' => $status
        ]);
    }

    /**
     * Update project details
     */
    public static function update($id, $name, $location, $start_date, $end_date, $status) {
        $db = Database::connect();
        $stmt = $db->prepare("UPDATE projects SET project_name = :name, location = :location, start_date = :start_date, end_date = :end_date, status = :status WHERE id = :id");
        return $stmt->execute([
            ':name' => $name,
            ':location' => $location,
            ':start_date' => $start_date,
            ':end_date' => empty($end_date) ? null : $end_date,
            ':status' => $status,
            ':id' => $id
        ]);
    }

    /**
     * Delete project
     */
    public static function delete($id) {
        $db = Database::connect();
        $stmt = $db->prepare("DELETE FROM projects WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
?>
