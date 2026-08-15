<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';

class Employee {
    /**
     * Fetch all employees, joining with departments
     */
    public static function getAll() {
        $db = Database::connect();
        return $db->query("SELECT e.*, d.department_name, d.ot_multiplier, d.work_start_time, d.late_fine FROM employees e JOIN departments d ON e.department_id = d.id ORDER BY e.id DESC")->fetchAll();
    }

    /**
     * Fetch employee by ID
     */
    public static function getById($id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT e.*, d.department_name, d.ot_multiplier, d.work_start_time, d.late_fine, u.status as user_status FROM employees e JOIN departments d ON e.department_id = d.id LEFT JOIN users u ON e.user_id = u.id WHERE e.id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Fetch employee by User ID
     */
    public static function getByUserId($user_id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT e.*, d.department_name, d.ot_multiplier, d.work_start_time, d.late_fine FROM employees e JOIN departments d ON e.department_id = d.id WHERE e.user_id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetch();
    }

    /**
     * Create employee and optionally a portal user account
     */
    public static function create($data) {
        $db = Database::connect();
        $db->beginTransaction();
        try {
            $user_id = null;
            if (!empty($data['portal_access']) && $data['portal_access'] == 1 && !empty($data['password'])) {
                // Create user account first
                $user_id = User::create($data['name'], $data['email'], $data['password'], 'Employee', 'Active');
            }

            $stmt = $db->prepare("INSERT INTO employees (user_id, employee_id, name, NIC, gender, date_of_birth, phone, email, address, department_id, position, join_date, basic_salary, bank_account, status, photo) VALUES (:user_id, :employee_id, :name, :NIC, :gender, :date_of_birth, :phone, :email, :address, :department_id, :position, :join_date, :basic_salary, :bank_account, :status, :photo)");
            
            $stmt->execute([
                ':user_id' => $user_id,
                ':employee_id' => $data['employee_id'],
                ':name' => $data['name'],
                ':NIC' => $data['NIC'],
                ':gender' => $data['gender'],
                ':date_of_birth' => $data['date_of_birth'],
                ':phone' => $data['phone'],
                ':email' => $data['email'],
                ':address' => $data['address'],
                ':department_id' => $data['department_id'],
                ':position' => $data['position'],
                ':join_date' => $data['join_date'],
                ':basic_salary' => $data['basic_salary'],
                ':bank_account' => $data['bank_account'],
                ':status' => $data['status'],
                ':photo' => !empty($data['photo']) ? $data['photo'] : null
            ]);
            
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Update employee details and sync with their portal user account
     */
    public static function update($id, $data) {
        $db = Database::connect();
        $db->beginTransaction();
        try {
            $employee = self::getById($id);
            $user_id = $employee['user_id'];

            if (!empty($data['portal_access']) && $data['portal_access'] == 1) {
                if (empty($user_id)) {
                    // Create new user account
                    $user_id = User::create($data['name'], $data['email'], $data['password'] ?: 'employee123', 'Employee', 'Active');
                } else {
                    // Update user details
                    $user_status = ($data['status'] === 'Active') ? 'Active' : 'Inactive';
                    User::update($user_id, $data['name'], $data['email'], 'Employee', $user_status, $data['password'] ?: null);
                }
            } else {
                if (!empty($user_id)) {
                    // Deactivate portal account instead of delete to maintain historical link
                    User::update($user_id, $data['name'], $data['email'], 'Employee', 'Inactive');
                }
            }

            $stmt = $db->prepare("UPDATE employees SET user_id = :user_id, name = :name, NIC = :NIC, gender = :gender, date_of_birth = :date_of_birth, phone = :phone, email = :email, address = :address, department_id = :department_id, position = :position, join_date = :join_date, basic_salary = :basic_salary, bank_account = :bank_account, status = :status, photo = :photo WHERE id = :id");
            
            $stmt->execute([
                ':user_id' => $user_id,
                ':name' => $data['name'],
                ':NIC' => $data['NIC'],
                ':gender' => $data['gender'],
                ':date_of_birth' => $data['date_of_birth'],
                ':phone' => $data['phone'],
                ':email' => $data['email'],
                ':address' => $data['address'],
                ':department_id' => $data['department_id'],
                ':position' => $data['position'],
                ':join_date' => $data['join_date'],
                ':basic_salary' => $data['basic_salary'],
                ':bank_account' => $data['bank_account'],
                ':status' => $data['status'],
                ':photo' => !empty($data['photo']) ? $data['photo'] : $employee['photo'],
                ':id' => $id
            ]);

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Delete employee and user account
     */
    public static function delete($id) {
        $db = Database::connect();
        $employee = self::getById($id);
        $db->beginTransaction();
        try {
            if (!empty($employee['user_id'])) {
                User::delete($employee['user_id']);
            }
            $stmt = $db->prepare("DELETE FROM employees WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
?>
