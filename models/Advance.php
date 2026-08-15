<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Deduction.php';

class Advance {
    /**
     * Fetch all advance requests
     */
    public static function getAll() {
        $db = Database::connect();
        return $db->query("SELECT a.*, e.name as employee_name, e.employee_id as emp_code FROM advances a JOIN employees e ON a.employee_id = e.id ORDER BY a.id DESC")->fetchAll();
    }

    /**
     * Fetch advance request by ID
     */
    public static function getById($id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT a.*, e.name as employee_name, e.employee_id as emp_code FROM advances a JOIN employees e ON a.employee_id = e.id WHERE a.id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Fetch advance requests by Employee ID
     */
    public static function getByEmployeeId($employee_id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT * FROM advances WHERE employee_id = :employee_id ORDER BY id DESC");
        $stmt->execute([':employee_id' => $employee_id]);
        return $stmt->fetchAll();
    }

    /**
     * Create advance request (made by employee)
     */
    public static function create($employee_id, $amount, $request_date) {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO advances (employee_id, amount, request_date, status) VALUES (:employee_id, :amount, :request_date, 'Pending')");
        return $stmt->execute([
            ':employee_id' => $employee_id,
            ':amount' => $amount,
            ':request_date' => $request_date
        ]);
    }

    /**
     * Update advance request status (Approved/Rejected)
     * If approved, it automatically inserts an 'Advance Salary' record into deductions.
     */
    public static function updateStatus($id, $status, $action_by) {
        $db = Database::connect();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("UPDATE advances SET status = :status, action_by = :action_by, action_date = CURRENT_TIMESTAMP WHERE id = :id");
            $stmt->execute([
                ':status' => $status,
                ':action_by' => $action_by,
                ':id' => $id
            ]);

            // Auto-deduct from next salary on Approval
            if ($status === 'Approved') {
                $advance = self::getById($id);
                // Compute month target: YYYY-MM based on the request date
                $month = date('Y-m', strtotime($advance['request_date']));
                Deduction::create($advance['employee_id'], 'Advance Salary', $advance['amount'], $month);
            }

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
?>
