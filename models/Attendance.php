<?php
require_once __DIR__ . '/../config/database.php';

class Attendance {
    // ----------------------------------------
    // Permanent Employee Attendance
    // ----------------------------------------

    /**
     * Fetch attendance records for a specific employee and month
     */
    public static function getEmployeeAttendance($employee_id, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT * FROM attendance WHERE employee_id = :employee_id AND date LIKE :month ORDER BY date ASC");
        $stmt->execute([
            ':employee_id' => $employee_id,
            ':month' => $month . '%'
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Mark or update employee attendance
     */
    public static function markEmployeeAttendance($employee_id, $date, $check_in, $check_out, $status, $is_late = 0, $late_fine = 0.00) {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO attendance (employee_id, date, check_in, check_out, status, is_late, late_fine) 
            VALUES (:employee_id, :date, :check_in, :check_out, :status, :is_late, :late_fine)
            ON DUPLICATE KEY UPDATE check_in = :check_in2, check_out = :check_out2, status = :status2, is_late = :is_late2, late_fine = :late_fine2");
        return $stmt->execute([
            ':employee_id' => $employee_id,
            ':date' => $date,
            ':check_in' => empty($check_in) ? null : $check_in,
            ':check_out' => empty($check_out) ? null : $check_out,
            ':status' => $status,
            ':is_late' => $is_late,
            ':late_fine' => $late_fine,
            ':check_in2' => empty($check_in) ? null : $check_in,
            ':check_out2' => empty($check_out) ? null : $check_out,
            ':status2' => $status,
            ':is_late2' => $is_late,
            ':late_fine2' => $late_fine
        ]);
    }

    /**
     * Determine if a check-in time is late for a specific employee and return details.
     */
    public static function calculateEmployeeLateness($employee_id, $check_in) {
        if (empty($check_in)) {
            return ['is_late' => 0, 'late_fine' => 0.00, 'late_minutes' => 0];
        }

        $db = Database::connect();
        $stmt = $db->prepare("SELECT d.work_start_time, d.late_fine 
            FROM employees e 
            JOIN departments d ON e.department_id = d.id 
            WHERE e.id = :employee_id LIMIT 1");
        $stmt->execute([':employee_id' => $employee_id]);
        $settings = $stmt->fetch();

        if (!$settings) {
            return ['is_late' => 0, 'late_fine' => 0.00, 'late_minutes' => 0];
        }

        $work_start = strtotime(date('Y-m-d') . ' ' . $settings['work_start_time']);
        $check_in_time = strtotime(date('Y-m-d') . ' ' . $check_in);

        if ($check_in_time > $work_start) {
            $diff_seconds = $check_in_time - $work_start;
            $late_minutes = ceil($diff_seconds / 60);
            return [
                'is_late' => 1,
                'late_fine' => (float)$settings['late_fine'],
                'late_minutes' => $late_minutes
            ];
        }

        return ['is_late' => 0, 'late_fine' => 0.00, 'late_minutes' => 0];
    }

    /**
     * Compile monthly attendance counts (Present, Absent, Leave, Half Day)
     */
    public static function getEmployeeAttendanceSummary($employee_id, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT status, COUNT(*) as count FROM attendance WHERE employee_id = :employee_id AND date LIKE :month GROUP BY status");
        $stmt->execute([
            ':employee_id' => $employee_id,
            ':month' => $month . '%'
        ]);
        $rows = $stmt->fetchAll();
        
        $summary = ['Present' => 0, 'Absent' => 0, 'Leave' => 0, 'Half Day' => 0];
        foreach ($rows as $row) {
            $summary[$row['status']] = (int)$row['count'];
        }
        return $summary;
    }

    /**
     * Fetch attendance record for a specific employee and date
     */
    public static function getEmployeeAttendanceByDate($employee_id, $date) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT * FROM attendance WHERE employee_id = :employee_id AND date = :date LIMIT 1");
        $stmt->execute([
            ':employee_id' => $employee_id,
            ':date' => $date
        ]);
        return $stmt->fetch();
    }

    // ----------------------------------------
    // Daily Labourer Attendance
    // ----------------------------------------

    /**
     * Fetch attendance records for a specific labourer and month
     */
    public static function getLabourAttendance($labour_id, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT * FROM labour_attendance WHERE labour_id = :labour_id AND date LIKE :month ORDER BY date ASC");
        $stmt->execute([
            ':labour_id' => $labour_id,
            ':month' => $month . '%'
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Mark daily attendance for labourer
     */
    public static function markLabourAttendance($labour_id, $date, $status, $check_in = null, $check_out = null, $is_late = 0, $late_fine = 0.00) {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO labour_attendance (labour_id, date, status, check_in, check_out, is_late, late_fine) 
            VALUES (:labour_id, :date, :status, :check_in, :check_out, :is_late, :late_fine)
            ON DUPLICATE KEY UPDATE status = :status2, check_in = :check_in2, check_out = :check_out2, is_late = :is_late2, late_fine = :late_fine2");
        return $stmt->execute([
            ':labour_id' => $labour_id,
            ':date' => $date,
            ':status' => $status,
            ':check_in' => empty($check_in) ? null : $check_in,
            ':check_out' => empty($check_out) ? null : $check_out,
            ':is_late' => $is_late,
            ':late_fine' => $late_fine,
            ':status2' => $status,
            ':check_in2' => empty($check_in) ? null : $check_in,
            ':check_out2' => empty($check_out) ? null : $check_out,
            ':is_late2' => $is_late,
            ':late_fine2' => $late_fine
        ]);
    }

    /**
     * Determine if a labourer check-in is late and calculate the proportional hourly deduction.
     * Shift start is 08:00:00. Standard shift is 8 hours.
     */
    public static function calculateLabourLateness($labour_id, $check_in) {
        if (empty($check_in)) {
            return ['is_late' => 0, 'late_fine' => 0.00, 'late_minutes' => 0];
        }

        $db = Database::connect();
        $stmt = $db->prepare("SELECT daily_rate FROM labourers WHERE id = :labour_id LIMIT 1");
        $stmt->execute([':labour_id' => $labour_id]);
        $lab = $stmt->fetch();

        if (!$lab) {
            return ['is_late' => 0, 'late_fine' => 0.00, 'late_minutes' => 0];
        }

        $shift_start = strtotime("08:00:00");
        $check_in_time = strtotime($check_in);

        if ($check_in_time > $shift_start) {
            $diff_seconds = $check_in_time - $shift_start;
            $late_minutes = ceil($diff_seconds / 60);
            
            // Proportional deduction under Wages Board rule: (Daily Rate / 8) * (Late Hours)
            $hourly_rate = (float)$lab['daily_rate'] / 8.0;
            $late_hours = $diff_seconds / 3600.0;
            $late_fine = round($hourly_rate * $late_hours, 2);

            return [
                'is_late' => 1,
                'late_fine' => $late_fine,
                'late_minutes' => $late_minutes
            ];
        }

        return ['is_late' => 0, 'late_fine' => 0.00, 'late_minutes' => 0];
    }

    /**
     * Fetch sum of all late fines for a labourer in a specific month
     */
    public static function getLabourLateFines($labour_id, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT SUM(late_fine) as total_late_fine FROM labour_attendance WHERE labour_id = :labour_id AND date LIKE :month");
        $stmt->execute([
            ':labour_id' => $labour_id,
            ':month' => $month . '%'
        ]);
        $row = $stmt->fetch();
        return $row ? (float)($row['total_late_fine'] ?: 0.00) : 0.00;
    }

    /**
     * Calculate how many days a daily wage labourer was present
     */
    public static function getLabourWorkingDays($labour_id, $month) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM labour_attendance WHERE labour_id = :labour_id AND date LIKE :month AND status = 'Present'");
        $stmt->execute([
            ':labour_id' => $labour_id,
            ':month' => $month . '%'
        ]);
        $row = $stmt->fetch();
        return $row ? (int)$row['count'] : 0;
    }
}
?>
