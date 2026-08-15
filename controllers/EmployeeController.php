<?php
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../helpers/AuthHelper.php';

class EmployeeController {
    /**
     * Coordinate creating an employee profile and optional user login.
     */
    public static function handleCreate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;

        // CSRF security check
        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF verification failed.";
        }

        // File upload setup
        $photoPath = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $fileExtension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $fileName = uniqid('emp_', true) . '.' . $fileExtension;
            $photoPath = '/construction_payroll/uploads/' . $fileName;
            move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $fileName);
        }

        $data = [
            'employee_id' => trim($_POST['employee_id']),
            'name' => trim($_POST['name']),
            'NIC' => trim($_POST['NIC']),
            'gender' => $_POST['gender'],
            'date_of_birth' => $_POST['date_of_birth'],
            'phone' => trim($_POST['phone']),
            'email' => trim($_POST['email']),
            'address' => trim($_POST['address']),
            'department_id' => $_POST['department_id'],
            'position' => trim($_POST['position']),
            'join_date' => $_POST['join_date'],
            'basic_salary' => (float)$_POST['basic_salary'],
            'bank_account' => trim($_POST['bank_account']),
            'status' => $_POST['status'],
            'portal_access' => isset($_POST['portal_access']) ? 1 : 0,
            'password' => $_POST['password'] ?? '',
            'photo' => $photoPath
        ];

        try {
            Employee::create($data);
            header("Location: index.php?msg=Employee created successfully");
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /**
     * Coordinate updating an employee record.
     */
    public static function handleUpdate($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;

        // CSRF security check
        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF verification failed.";
        }

        $photoPath = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $fileExtension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $fileName = uniqid('emp_', true) . '.' . $fileExtension;
            $photoPath = '/construction_payroll/uploads/' . $fileName;
            move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $fileName);
        }

        $data = [
            'name' => trim($_POST['name']),
            'NIC' => trim($_POST['NIC']),
            'gender' => $_POST['gender'],
            'date_of_birth' => $_POST['date_of_birth'],
            'phone' => trim($_POST['phone']),
            'email' => trim($_POST['email']),
            'address' => trim($_POST['address']),
            'department_id' => $_POST['department_id'],
            'position' => trim($_POST['position']),
            'join_date' => $_POST['join_date'],
            'basic_salary' => (float)$_POST['basic_salary'],
            'bank_account' => trim($_POST['bank_account']),
            'status' => $_POST['status'],
            'portal_access' => isset($_POST['portal_access']) ? 1 : 0,
            'password' => $_POST['password'] ?? '',
            'photo' => $photoPath
        ];

        try {
            Employee::update($id, $data);
            header("Location: index.php?msg=Employee updated successfully");
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }
}
?>
