<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/Labourer.php';
require_once __DIR__ . '/../models/Attendance.php';
require_once __DIR__ . '/../models/Overtime.php';
require_once __DIR__ . '/../models/Allowance.php';
require_once __DIR__ . '/../models/Deduction.php';

class Payroll {
    /**
     * Calculate monthly salary components for a permanent employee
     */
    public static function calculateEmployeeSalary($employee_id, $month, $bonus = 0.00) {
        $employee = Employee::getById($employee_id);
        if (!$employee) return null;

        $basic = (float)$employee['basic_salary'];
        
        // Aggregate allowances
        $allowance = Allowance::getByEmployeeMonth($employee_id, $month);
        
        // Aggregate overtime
        $ot_data = Overtime::getByEmployeeMonth($employee_id, $month);
        $overtime = (float)$ot_data['total_amount'];

        // Aggregate deductions
        $deduction = Deduction::getByEmployeeMonth($employee_id, $month);
        
        // Standard EPF calculation (8% of basic salary)
        $epf = $basic * 0.08;
        
        // Prevent double counting of EPF if it was explicitly added in the deductions database table
        $db = Database::connect();
        $stmt = $db->prepare("SELECT SUM(amount) as epf_amount FROM deductions WHERE employee_id = :employee_id AND month = :month AND type = 'EPF'");
        $stmt->execute([':employee_id' => $employee_id, ':month' => $month]);
        $epf_res = $stmt->fetch();
        
        if ($epf_res && $epf_res['epf_amount'] > 0) {
            $epf = (float)$epf_res['epf_amount'];
        } else {
            // Append standard EPF to deduction summary if not explicitly in DB
            $deduction += $epf;
        }

        // Fetch sum of all late fines for this employee in this month
        $stmt_late = $db->prepare("SELECT SUM(late_fine) as total_late_fine FROM attendance WHERE employee_id = :employee_id AND date LIKE :month");
        $stmt_late->execute([':employee_id' => $employee_id, ':month' => $month . '%']);
        $late_res = $stmt_late->fetch();
        $late_fine = $late_res ? (float)($late_res['total_late_fine'] ?: 0.00) : 0.00;

        // Apply Sri Lankan Labour rules: Fines cannot exceed 5% of basic salary
        $late_fine_cap = $basic * 0.05;
        if ($late_fine > $late_fine_cap) {
            $late_fine = $late_fine_cap;
        }

        $gross = $basic + $allowance + $overtime + $bonus;
        $net = $gross - $deduction - $late_fine;

        return [
            'employee_id' => $employee_id,
            'name' => $employee['name'],
            'employee_code' => $employee['employee_id'],
            'basic_salary' => $basic,
            'overtime' => $overtime,
            'allowance' => $allowance,
            'deduction' => $deduction,
            'bonus' => $bonus,
            'epf' => $epf,
            'late_fine' => $late_fine,
            'net_salary' => $net,
            'month' => $month
        ];
    }

    /**
     * Save employee payroll to database
     */
    public static function saveEmployeePayroll($data) {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO payroll (employee_id, month, basic_salary, overtime, allowance, deduction, bonus, epf, late_fine, net_salary, status) 
            VALUES (:employee_id, :month, :basic_salary, :overtime, :allowance, :deduction, :bonus, :epf, :late_fine, :net_salary, 'Pending')
            ON DUPLICATE KEY UPDATE 
                basic_salary = :basic_salary2,
                overtime = :overtime2,
                allowance = :allowance2,
                deduction = :deduction2,
                bonus = :bonus2,
                epf = :epf2,
                late_fine = :late_fine2,
                net_salary = :net_salary2");
        return $stmt->execute([
            ':employee_id' => $data['employee_id'],
            ':month' => $data['month'],
            ':basic_salary' => $data['basic_salary'],
            ':overtime' => $data['overtime'],
            ':allowance' => $data['allowance'],
            ':deduction' => $data['deduction'],
            ':bonus' => $data['bonus'],
            ':epf' => $data['epf'],
            ':late_fine' => $data['late_fine'],
            ':net_salary' => $data['net_salary'],
            ':basic_salary2' => $data['basic_salary'],
            ':overtime2' => $data['overtime'],
            ':allowance2' => $data['allowance'],
            ':deduction2' => $data['deduction'],
            ':bonus2' => $data['bonus'],
            ':epf2' => $data['epf'],
            ':late_fine2' => $data['late_fine'],
            ':net_salary2' => $data['net_salary']
        ]);
    }

    /**
     * Calculate monthly payment components for a daily labourer
     */
    public static function calculateLabourPayment($labour_id, $month, $overtime = 0.00) {
        $labour = Labourer::getById($labour_id);
        if (!$labour) return null;

        $daily_rate = (float)$labour['daily_rate'];
        $working_days = Attendance::getLabourWorkingDays($labour_id, $month);
        $late_fine = Attendance::getLabourLateFines($labour_id, $month);
        
        $total_payment = ($working_days * $daily_rate) + $overtime - $late_fine;

        return [
            'labour_id' => $labour_id,
            'name' => $labour['name'],
            'labour_code' => $labour['labour_id'],
            'daily_rate' => $daily_rate,
            'working_days' => $working_days,
            'overtime' => $overtime,
            'late_fine' => $late_fine,
            'total_payment' => $total_payment,
            'month' => $month
        ];
    }

    /**
     * Save labourer payment to database
     */
    public static function saveLabourPayment($data) {
        $db = Database::connect();
        $stmt = $db->prepare("INSERT INTO labour_payments (labour_id, month, working_days, daily_rate, overtime, late_fine, total_payment, status) 
            VALUES (:labour_id, :month, :working_days, :daily_rate, :overtime, :late_fine, :total_payment, 'Pending')
            ON DUPLICATE KEY UPDATE 
                working_days = :working_days2,
                daily_rate = :daily_rate2,
                overtime = :overtime2,
                late_fine = :late_fine2,
                total_payment = :total_payment2");
        return $stmt->execute([
            ':labour_id' => $data['labour_id'],
            ':month' => $data['month'],
            ':working_days' => $data['working_days'],
            ':daily_rate' => $data['daily_rate'],
            ':overtime' => $data['overtime'],
            ':late_fine' => $data['late_fine'],
            ':total_payment' => $data['total_payment'],
            ':working_days2' => $data['working_days'],
            ':daily_rate2' => $data['daily_rate'],
            ':overtime2' => $data['overtime'],
            ':late_fine2' => $data['late_fine'],
            ':total_payment2' => $data['total_payment']
        ]);
    }

    /**
     * Mark employee payroll status
     */
    public static function updateEmployeePayrollStatus($payroll_id, $status) {
        $db = Database::connect();
        $stmt = $db->prepare("UPDATE payroll SET status = :status WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => $payroll_id]);
    }

    /**
     * Mark daily labourer payment status
     */
    public static function updateLabourPaymentStatus($payment_id, $status) {
        $db = Database::connect();
        $stmt = $db->prepare("UPDATE labour_payments SET status = :status WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => $payment_id]);
    }

    /**
     * Fetch payroll records for all employees
     */
    public static function getEmployeePayrollList() {
        $db = Database::connect();
        return $db->query("SELECT p.*, e.name as employee_name, e.employee_id as emp_code FROM payroll p JOIN employees e ON p.employee_id = e.id ORDER BY p.month DESC, p.id DESC")->fetchAll();
    }

    /**
     * Fetch payment records for all labourers
     */
    public static function getLabourPaymentsList() {
        $db = Database::connect();
        return $db->query("SELECT lp.*, l.name as labour_name, l.labour_id as lab_code FROM labour_payments lp JOIN labourers l ON lp.labour_id = l.id ORDER BY lp.month DESC, lp.id DESC")->fetchAll();
    }
}
?>
