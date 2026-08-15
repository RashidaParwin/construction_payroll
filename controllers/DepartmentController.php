<?php
require_once __DIR__ . '/../models/Department.php';
require_once __DIR__ . '/../helpers/AuthHelper.php';

class DepartmentController {
    public static function handleCreate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;
        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) return "CSRF verification failed.";

        try {
            $ot_multiplier = isset($_POST['ot_multiplier']) ? (float)$_POST['ot_multiplier'] : 1.50;
            Department::create(trim($_POST['department_name']), trim($_POST['description']), $ot_multiplier);
            header("Location: index.php?msg=Department created successfully");
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    public static function handleUpdate($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;
        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) return "CSRF verification failed.";

        try {
            $ot_multiplier = isset($_POST['ot_multiplier']) ? (float)$_POST['ot_multiplier'] : 1.50;
            Department::update($id, trim($_POST['department_name']), trim($_POST['description']), $ot_multiplier);
            header("Location: index.php?msg=Department updated successfully");
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }
}
?>
