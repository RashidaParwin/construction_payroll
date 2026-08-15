<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../helpers/AuthHelper.php';
require_once __DIR__ . '/../config/database.php';

AuthHelper::requireRoles(['Admin', 'HR Manager']);

$report_type = $_GET['report_type'] ?? 'employee_report';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$search = trim($_GET['search'] ?? '');
$project_id = $_GET['project_id'] ?? '';
$department_id = $_GET['department_id'] ?? '';

$db = Database::connect();
$filename = $report_type . "_" . date('Ymd_His') . ".csv";

// Output headers to trigger attachment download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Open standard PHP output stream
$output = fopen('php://output', 'w');

// Write UTF-8 BOM to prevent Excel display errors on UTF-8 characters
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

switch ($report_type) {
    case 'employee_report':
        fputcsv($output, ['Employee ID', 'Name', 'NIC', 'Gender', 'DOB', 'Phone', 'Email', 'Address', 'Department', 'Position', 'Join Date', 'Basic Salary (Rs.)', 'Bank Account', 'Status']);
        
        $query = "SELECT e.*, d.department_name FROM employees e JOIN departments d ON e.department_id = d.id WHERE 1=1";
        $params = [];
        if ($search !== '') {
            $query .= " AND (e.name LIKE :search OR e.employee_id LIKE :search OR e.NIC LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }
        if ($department_id !== '') {
            $query .= " AND e.department_id = :department_id";
            $params[':department_id'] = $department_id;
        }
        $query .= " ORDER BY e.employee_id ASC";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                $row['employee_id'],
                $row['name'],
                $row['NIC'],
                $row['gender'],
                $row['date_of_birth'],
                $row['phone'],
                $row['email'],
                $row['address'],
                $row['department_name'],
                $row['position'],
                $row['join_date'],
                number_format($row['basic_salary'], 2, '.', ''),
                $row['bank_account'],
                $row['status']
            ]);
        }
        break;

    case 'labour_report':
        fputcsv($output, ['Labour ID', 'Name', 'NIC', 'Phone', 'Job Type', 'Daily Rate (Rs.)', 'Assigned Project', 'Status']);
        
        $query = "SELECT l.*, p.project_name FROM labourers l LEFT JOIN projects p ON l.assigned_project_id = p.id WHERE 1=1";
        $params = [];
        if ($search !== '') {
            $query .= " AND (l.name LIKE :search OR l.labour_id LIKE :search OR l.NIC LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }
        if ($project_id !== '') {
            $query .= " AND l.assigned_project_id = :project_id";
            $params[':project_id'] = $project_id;
        }
        $query .= " ORDER BY l.labour_id ASC";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                $row['labour_id'],
                $row['name'],
                $row['NIC'],
                $row['phone'],
                $row['job_type'],
                number_format($row['daily_rate'], 2, '.', ''),
                $row['project_name'] ?: 'Not Assigned',
                $row['status']
            ]);
        }
        break;

    case 'attendance_report':
        fputcsv($output, ['Date', 'ID Code', 'Staff Name', 'Check In', 'Check Out', 'Status']);
        
        $query = "SELECT a.*, e.name as staff_name, e.employee_id as staff_code FROM attendance a JOIN employees e ON a.employee_id = e.id WHERE a.date BETWEEN :start AND :end";
        $params = [':start' => $start_date, ':end' => $end_date];
        if ($search !== '') {
            $query .= " AND e.name LIKE :search";
            $params[':search'] = '%' . $search . '%';
        }
        $query .= " ORDER BY a.date DESC";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                $row['date'],
                $row['staff_code'],
                $row['staff_name'],
                $row['check_in'] ?: '-',
                $row['check_out'] ?: '-',
                $row['status']
            ]);
        }
        break;

    case 'payroll_report':
        fputcsv($output, ['Employee ID', 'Name', 'Month', 'Basic Salary (Rs.)', 'Overtime (Rs.)', 'Allowance (Rs.)', 'Deduction (Rs.)', 'EPF (Rs.)', 'Net Salary (Rs.)']);
        
        $query = "SELECT p.*, e.name as employee_name, e.employee_id as emp_code FROM payroll p JOIN employees e ON p.employee_id = e.id WHERE 1=1";
        $params = [];
        if ($search !== '') {
            $query .= " AND e.name LIKE :search";
            $params[':search'] = '%' . $search . '%';
        }
        $query .= " ORDER BY p.month DESC, p.id DESC";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                $row['emp_code'],
                $row['employee_name'],
                $row['month'],
                number_format($row['basic_salary'], 2, '.', ''),
                number_format($row['overtime'], 2, '.', ''),
                number_format($row['allowance'], 2, '.', ''),
                number_format($row['deduction'], 2, '.', ''),
                number_format($row['epf'], 2, '.', ''),
                number_format($row['net_salary'], 2, '.', '')
            ]);
        }
        break;

    case 'project_cost_report':
        fputcsv($output, ['Project Name', 'Location', 'Total Assigned Labourers', 'Total Wages Expenses (Rs.)']);
        
        $query = "SELECT p.project_name, p.location, COUNT(l.id) as total_labourers, IFNULL(SUM(lp.total_payment), 0) as total_cost 
                  FROM projects p 
                  LEFT JOIN labourers l ON l.assigned_project_id = p.id 
                  LEFT JOIN labour_payments lp ON lp.labour_id = l.id 
                  GROUP BY p.id ORDER BY total_cost DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                $row['project_name'],
                $row['location'],
                $row['total_labourers'],
                number_format($row['total_cost'], 2, '.', '')
            ]);
        }
        break;

    case 'expense_report':
        fputcsv($output, ['Month', 'Type', 'Gross Earnings (Rs.)', 'Total EPF (Rs.)', 'Net Pay / Payout (Rs.)']);
        
        $query = "SELECT month, SUM(basic_salary + overtime + allowance + bonus) as gross_salary, SUM(epf) as total_epf, SUM(net_salary) as net_payout, 'Employee Payroll' as type 
                  FROM payroll GROUP BY month
                  UNION 
                  SELECT month, 0.00 as gross_salary, 0.00 as total_epf, SUM(total_payment) as net_payout, 'Labourer Payments' as type 
                  FROM labour_payments GROUP BY month 
                  ORDER BY month DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                $row['month'],
                $row['type'],
                number_format($row['gross_salary'], 2, '.', ''),
                number_format($row['total_epf'], 2, '.', ''),
                number_format($row['net_payout'], 2, '.', '')
            ]);
        }
        break;
}

fclose($output);
exit();
?>
