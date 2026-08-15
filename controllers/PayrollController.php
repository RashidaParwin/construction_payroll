<?php
require_once __DIR__ . '/../models/Payroll.php';
require_once __DIR__ . '/../helpers/AuthHelper.php';
require_once __DIR__ . '/../helpers/PdfHelper.php';
require_once __DIR__ . '/../helpers/FormatHelper.php';

class PayrollController {
    /**
     * Process employee payroll for a given month.
     */
    public static function handleProcessEmployee() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;
        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) return "CSRF verification failed.";

        $employee_id = (int)$_POST['employee_id'];
        $month = $_POST['month'];
        $bonus = isset($_POST['bonus']) ? (float)$_POST['bonus'] : 0.00;

        try {
            $data = Payroll::calculateEmployeeSalary($employee_id, $month, $bonus);
            if (!$data) return "Employee not found.";

            Payroll::saveEmployeePayroll($data);
            header("Location: index.php?msg=Payroll processed for " . $data['name'] . " (" . FormatHelper::month($month) . ")");
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /**
     * Process labourer payment for a given month.
     */
    public static function handleProcessLabour() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;
        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) return "CSRF verification failed.";

        $labour_id = (int)$_POST['labour_id'];
        $month = $_POST['month'];
        $overtime = isset($_POST['overtime']) ? (float)$_POST['overtime'] : 0.00;

        try {
            $data = Payroll::calculateLabourPayment($labour_id, $month, $overtime);
            if (!$data) return "Labourer not found.";

            Payroll::saveLabourPayment($data);
            header("Location: index.php?msg=Payment processed for " . $data['name'] . " (" . FormatHelper::month($month) . ")");
            exit();
        } catch (Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }

    /**
     * Generate payslip PDF for a payroll record.
     */
    public static function generatePayslipPdf($payroll_id) {
        $db = Database::connect();
        $stmt = $db->prepare("SELECT p.*, e.name, e.employee_id as emp_code, e.position, e.bank_account, d.department_name 
            FROM payroll p 
            JOIN employees e ON p.employee_id = e.id 
            JOIN departments d ON e.department_id = d.id 
            WHERE p.id = :id");
        $stmt->execute([':id' => $payroll_id]);
        $payroll = $stmt->fetch();

        if (!$payroll) {
            die("Payroll record not found.");
        }

        $gross = $payroll['basic_salary'] + $payroll['overtime'] + $payroll['allowance'] + $payroll['bonus'];

        $html = '
        <html><head><style>
            body { font-family: Arial, sans-serif; font-size: 12px; color: #333; }
            .header { text-align: center; border-bottom: 3px solid #0ea5e9; padding-bottom: 10px; margin-bottom: 20px; }
            .header h1 { color: #0f172a; margin: 0; font-size: 22px; }
            .header p { color: #64748b; margin: 5px 0 0; }
            .info-table { width: 100%; margin-bottom: 20px; }
            .info-table td { padding: 4px 8px; }
            .info-table .label { font-weight: bold; color: #64748b; width: 150px; }
            .salary-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            .salary-table th { background: #0f172a; color: #fff; padding: 10px; text-align: left; }
            .salary-table td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
            .salary-table .total-row td { font-weight: bold; background: #f8fafc; border-top: 2px solid #0ea5e9; }
            .net-box { background: #0ea5e9; color: #fff; padding: 15px; text-align: center; border-radius: 8px; font-size: 16px; }
            .footer { text-align: center; color: #94a3b8; margin-top: 30px; font-size: 10px; border-top: 1px solid #e2e8f0; padding-top: 10px; }
        </style></head><body>
        <div class="header">
            <h1>CONSTRUPAY CONSTRUCTION COMPANY</h1>
            <p>Salary Payslip for the Month of ' . FormatHelper::month($payroll['month']) . '</p>
        </div>
        <table class="info-table">
            <tr><td class="label">Employee Name:</td><td>' . FormatHelper::escape($payroll['name']) . '</td>
                <td class="label">Employee ID:</td><td>' . FormatHelper::escape($payroll['emp_code']) . '</td></tr>
            <tr><td class="label">Department:</td><td>' . FormatHelper::escape($payroll['department_name']) . '</td>
                <td class="label">Position:</td><td>' . FormatHelper::escape($payroll['position']) . '</td></tr>
            <tr><td class="label">Bank Account:</td><td>' . FormatHelper::escape($payroll['bank_account']) . '</td>
                <td class="label">Pay Period:</td><td>' . FormatHelper::month($payroll['month']) . '</td></tr>
        </table>
        <table class="salary-table">
            <thead><tr><th>Earnings</th><th style="text-align:right">Amount (Rs.)</th></tr></thead>
            <tbody>
                <tr><td>Basic Salary</td><td style="text-align:right">' . number_format($payroll['basic_salary'], 2) . '</td></tr>
                <tr><td>Overtime</td><td style="text-align:right">' . number_format($payroll['overtime'], 2) . '</td></tr>
                <tr><td>Allowances</td><td style="text-align:right">' . number_format($payroll['allowance'], 2) . '</td></tr>
                <tr><td>Bonus</td><td style="text-align:right">' . number_format($payroll['bonus'], 2) . '</td></tr>
                <tr class="total-row"><td>Gross Salary</td><td style="text-align:right">' . number_format($gross, 2) . '</td></tr>
            </tbody>
        </table>
        <table class="salary-table">
            <thead><tr><th>Deductions</th><th style="text-align:right">Amount (Rs.)</th></tr></thead>
            <tbody>
                <tr><td>EPF (Employee Contribution)</td><td style="text-align:right">' . number_format($payroll['epf'], 2) . '</td></tr>
                <tr><td>Late Attendance Fines</td><td style="text-align:right">' . number_format($payroll['late_fine'], 2) . '</td></tr>
                <tr><td>Other Deductions (Loans/Advances)</td><td style="text-align:right">' . number_format($payroll['deduction'] - $payroll['epf'], 2) . '</td></tr>
                <tr class="total-row"><td>Total Deductions</td><td style="text-align:right">' . number_format($payroll['deduction'] + $payroll['late_fine'], 2) . '</td></tr>
            </tbody>
        </table>
        <div class="net-box">
            <strong>Net Salary Payable: Rs. ' . number_format($payroll['net_salary'], 2) . '</strong>
        </div>
        <div class="footer">
            <p>This is a system-generated payslip. No signature required.</p>
            <p>Generated on ' . date('d M Y, h:i A') . '</p>
        </div>
        </body></html>';

        $filename = 'Payslip_' . $payroll['emp_code'] . '_' . $payroll['month'] . '.pdf';
        PdfHelper::generate($html, $filename, true, true);
    }
}
?>
