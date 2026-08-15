<?php
require_once __DIR__ . '/../models/Leave.php';
require_once __DIR__ . '/../models/Advance.php';
require_once __DIR__ . '/../helpers/AuthHelper.php';
require_once __DIR__ . '/../helpers/MailHelper.php';
require_once __DIR__ . '/../models/Employee.php';

class RequestController {
    /**
     * Coordinate submitting a leave request (by an employee).
     */
    public static function handleLeaveRequest() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;

        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF verification failed.";
        }

        $employee_id = $_POST['employee_id'];
        $leave_type = $_POST['leave_type'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $reason = trim($_POST['reason']);

        try {
            Leave::create($employee_id, $leave_type, $start_date, $end_date, $reason);
            
            // Notify HR via email fallback
            $employee = Employee::getById($employee_id);
            $subject = "Leave Request Submitted: " . $employee['name'];
            $body = "<h3>Leave Request Submitted</h3>" .
                    "<p><strong>Staff:</strong> {$employee['name']} ({$employee['employee_id']})</p>" .
                    "<p><strong>Leave Type:</strong> {$leave_type}</p>" .
                    "<p><strong>Interval:</strong> {$start_date} to {$end_date}</p>" .
                    "<p><strong>Reason:</strong> {$reason}</p>";
            MailHelper::send('hr@gmail.com', $subject, $body);

            header("Location: dashboard.php?msg=Leave request submitted successfully");
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /**
     * Coordinate approving/rejecting a leave request (by HR Manager/Admin).
     */
    public static function handleLeaveApproval($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;

        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF verification failed.";
        }

        $status = $_POST['status'];
        $action_by = $_SESSION['user_id'];

        try {
            Leave::updateStatus($id, $status, $action_by);
            
            // Notify Employee
            $leave = Leave::getById($id);
            $employee = Employee::getById($leave['employee_id']);
            $subject = "Leave Request Decision: " . $status;
            $body = "<p>Dear {$employee['name']},</p>" .
                    "<p>Your leave request for the period <strong>{$leave['start_date']} to {$leave['end_date']}</strong> has been <strong>{$status}</strong>.</p>";
            MailHelper::send($employee['email'], $subject, $body);

            header("Location: index.php?msg=Leave request status updated to " . $status);
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /**
     * Coordinate submitting a salary advance request (by an employee).
     */
    public static function handleAdvanceRequest() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;

        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF verification failed.";
        }

        $employee_id = $_POST['employee_id'];
        $amount = (float)$_POST['amount'];
        $request_date = $_POST['request_date'];

        try {
            Advance::create($employee_id, $amount, $request_date);
            
            // Notify HR
            $employee = Employee::getById($employee_id);
            $subject = "Salary Advance Requested: " . $employee['name'];
            $body = "<h3>Advance Payment Request</h3>" .
                    "<p><strong>Staff:</strong> {$employee['name']}</p>" .
                    "<p><strong>Amount:</strong> Rs. " . number_format($amount, 2) . "</p>" .
                    "<p><strong>Target Date:</strong> {$request_date}</p>";
            MailHelper::send('hr@gmail.com', $subject, $body);

            header("Location: dashboard.php?msg=Advance request submitted successfully");
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /**
     * Coordinate approving/rejecting a salary advance request (by HR Manager/Admin).
     */
    public static function handleAdvanceApproval($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;

        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF verification failed.";
        }

        $status = $_POST['status'];
        $action_by = $_SESSION['user_id'];

        try {
            Advance::updateStatus($id, $status, $action_by);
            
            // Notify Employee
            $advance = Advance::getById($id);
            $employee = Employee::getById($advance['employee_id']);
            $subject = "Salary Advance Update: " . $status;
            $body = "<p>Dear {$employee['name']},</p>" .
                    "<p>Your request for an advance of Rs. " . number_format($advance['amount'], 2) . " has been <strong>{$status}</strong>.</p>";
            MailHelper::send($employee['email'], $subject, $body);

            header("Location: index.php?msg=Advance request status updated to " . $status);
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }
}
?>
