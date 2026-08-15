<?php
require_once __DIR__ . '/../models/Attendance.php';
require_once __DIR__ . '/../helpers/AuthHelper.php';

class AttendanceController {
    /**
     * Handle single employee attendance submission.
     */
    public static function handleMarkEmployee() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;

        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF verification failed.";
        }

        $employee_id = $_POST['employee_id'];
        $date = $_POST['date'];
        $check_in = $_POST['check_in'] ?: null;
        $check_out = $_POST['check_out'] ?: null;
        $status = $_POST['status'];
        $is_late = isset($_POST['is_late']) ? 1 : 0;
        $late_fine = isset($_POST['late_fine']) ? (float)$_POST['late_fine'] : 0.00;

        try {
            Attendance::markEmployeeAttendance($employee_id, $date, $check_in, $check_out, $status, $is_late, $late_fine);
            header("Location: index.php?msg=Employee attendance logged successfully&date=" . $date);
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /**
     * Handle bulk labourer attendance sheet submissions.
     */
    public static function handleMarkLabour() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;

        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF verification failed.";
        }

        $date = $_POST['date'];
        $attendances = isset($_POST['attendance']) ? $_POST['attendance'] : [];

        try {
            foreach ($attendances as $labour_id => $data) {
                $status = $data['status'];
                $check_in = $data['check_in'] ?: null;
                $check_out = $data['check_out'] ?: null;
                $is_late = isset($data['is_late']) ? 1 : 0;
                $late_fine = isset($data['late_fine']) ? (float)$data['late_fine'] : 0.00;
                
                Attendance::markLabourAttendance($labour_id, $date, $status, $check_in, $check_out, $is_late, $late_fine);
            }
            header("Location: labour.php?msg=Labour attendance sheet saved&date=" . $date);
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /**
     * Handle self clock-in and clock-out for Employee role.
     */
    public static function handleSelfClock() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;

        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            return "CSRF verification failed.";
        }

        $employee_id = (int)$_POST['employee_id'];
        $action = $_POST['clock_action'] ?? '';
        $date = date('Y-m-d');
        $time = date('H:i:s');

        try {
            $existing = Attendance::getEmployeeAttendanceByDate($employee_id, $date);

            if ($action === 'clock_in') {
                if ($existing) {
                    return "You have already logged attendance for today (" . $existing['status'] . ").";
                }
                
                // Automatic check if late
                $calc = Attendance::calculateEmployeeLateness($employee_id, $time);
                
                Attendance::markEmployeeAttendance($employee_id, $date, $time, null, 'Present', $calc['is_late'], $calc['late_fine']);
                header("Location: dashboard.php?msg=Successfully Clocked In at " . FormatHelper::time($time));
                exit();
            } elseif ($action === 'clock_out') {
                if (!$existing) {
                    return "You must clock in first before you can clock out.";
                }
                if (!empty($existing['check_out'])) {
                    return "You have already clocked out for today.";
                }
                Attendance::markEmployeeAttendance($employee_id, $date, $existing['check_in'], $time, $existing['status'], $existing['is_late'], $existing['late_fine']);
                header("Location: dashboard.php?msg=Successfully Clocked Out at " . FormatHelper::time($time));
                exit();
            } else {
                return "Invalid clock action.";
            }
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }
}
?>
