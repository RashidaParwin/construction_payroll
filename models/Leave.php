<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Attendance.php';

class Leave {
    /**
     * Fetch all leave requests
     */
    public static function getAll() {
        $db = Database::connect();
        return $db->query("SELECT l.*, e.name as employee_name, e.employee_id as emp_code FROM leaves l JOIN employees e ON l.employee_id = e.id ORDER BY l.id DESC")->fetchAll();
    }

    /**
     * Fetch leave request by ID
     */
    public static function getById($id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT l.*, e.name as employee_name, e.employee_id as emp_code FROM leaves l JOIN employees e ON l.employee_id = e.id WHERE l.id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Fetch leave requests by Employee ID
     */
    public static function getByEmployeeId($employee_id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT * FROM leaves WHERE employee_id = :employee_id ORDER BY id DESC");
        $stmt->execute([':employee_id' => $employee_id]);
        return $stmt->fetchAll();
    }

    /**
     * Submit a leave request
     */
    public static function create($employee_id, $leave_type, $start_date, $end_date, $reason) {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO leaves (employee_id, leave_type, start_date, end_date, reason, status) VALUES (:employee_id, :leave_type, :start_date, :end_date, :reason, 'Pending')");
        return $stmt->execute([
            ':employee_id' => $employee_id,
            ':leave_type' => $leave_type,
            ':start_date' => $start_date,
            ':end_date' => $end_date,
            ':reason' => $reason
        ]);
    }

    /**
     * Update leave request status (Approved/Rejected)
     * If approved, it automatically populates 'Leave' status into the attendance records.
     */
    public static function updateStatus($id, $status, $action_by) {
        $db = Database::connect();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("UPDATE leaves SET status = :status, action_by = :action_by, action_date = CURRENT_TIMESTAMP WHERE id = :id");
            $stmt->execute([
                ':status' => $status,
                ':action_by' => $action_by,
                ':id' => $id
            ]);

            // Auto-mark attendance records on Approval
            if ($status === 'Approved') {
                $leave = self::getById($id);
                $start = new DateTime($leave['start_date']);
                $end = new DateTime($leave['end_date']);
                $end->modify('+1 day'); // Include end_date in DatePeriod
                
                $interval = new DateInterval('P1D');
                $period = new DatePeriod($start, $interval, $end);

                foreach ($period as $date) {
                    $formattedDate = $date->format("Y-m-d");
                    Attendance::markEmployeeAttendance($leave['employee_id'], $formattedDate, null, null, 'Leave');
                }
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
