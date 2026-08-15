<?php
require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../helpers/AuthHelper.php';

class ProjectController {
    public static function handleCreate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;
        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) return "CSRF verification failed.";

        try {
            Project::create(
                trim($_POST['project_name']),
                trim($_POST['location']),
                $_POST['start_date'],
                $_POST['end_date'] ?? null,
                $_POST['status']
            );
            header("Location: index.php?msg=Project created successfully");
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
            Project::update(
                $id,
                trim($_POST['project_name']),
                trim($_POST['location']),
                $_POST['start_date'],
                $_POST['end_date'] ?? null,
                $_POST['status']
            );
            header("Location: index.php?msg=Project updated successfully");
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }
}
?>
