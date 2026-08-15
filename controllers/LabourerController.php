<?php
require_once __DIR__ . '/../models/Labourer.php';
require_once __DIR__ . '/../helpers/AuthHelper.php';

class LabourerController {
    /**
     * Coordinate creating a labourer profile and optional portal account.
     */
    public static function handleCreate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;

        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF verification failed.";
        }

        $data = [
            'labour_id' => trim($_POST['labour_id']),
            'name' => trim($_POST['name']),
            'NIC' => trim($_POST['NIC']),
            'phone' => trim($_POST['phone']),
            'job_type' => $_POST['job_type'],
            'daily_rate' => (float)$_POST['daily_rate'],
            'assigned_project_id' => $_POST['assigned_project_id'],
            'status' => $_POST['status'],
            'portal_access' => isset($_POST['portal_access']) ? 1 : 0,
            'password' => $_POST['password'] ?? '',
            'email' => trim($_POST['email'] ?? '')
        ];

        try {
            Labourer::create($data);
            header("Location: index.php?msg=Labourer created successfully");
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /**
     * Coordinate updating a labourer profile.
     */
    public static function handleUpdate($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;

        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF verification failed.";
        }

        $data = [
            'name' => trim($_POST['name']),
            'NIC' => trim($_POST['NIC']),
            'phone' => trim($_POST['phone']),
            'job_type' => $_POST['job_type'],
            'daily_rate' => (float)$_POST['daily_rate'],
            'assigned_project_id' => $_POST['assigned_project_id'],
            'status' => $_POST['status'],
            'portal_access' => isset($_POST['portal_access']) ? 1 : 0,
            'password' => $_POST['password'] ?? '',
            'email' => trim($_POST['email'] ?? '')
        ];

        try {
            Labourer::update($id, $data);
            header("Location: index.php?msg=Labourer updated successfully");
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }
}
?>
