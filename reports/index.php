<?php
$page_title = "Report Generation System";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../models/Department.php';
require_once __DIR__ . '/../models/Project.php';

AuthHelper::requireRoles(['Admin', 'HR Manager']);

$report_type = $_GET['report_type'] ?? 'employee_report';
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-1 month'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$search = trim($_GET['search'] ?? '');
$project_id = $_GET['project_id'] ?? '';
$department_id = $_GET['department_id'] ?? '';

$db = Database::connect();
$results = [];

// Fetch data based on filters
switch ($report_type) {
    case 'employee_report':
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
        $results = $stmt->fetchAll();
        break;

    case 'labour_report':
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
        $results = $stmt->fetchAll();
        break;

    case 'attendance_report':
        // Merged query to search employee checkins
        $query = "SELECT a.*, e.name as staff_name, e.employee_id as staff_code, 'Employee' as category FROM attendance a JOIN employees e ON a.employee_id = e.id WHERE a.date BETWEEN :start AND :end";
        $params = [':start' => $start_date, ':end' => $end_date];
        if ($search !== '') {
            $query .= " AND e.name LIKE :search";
            $params[':search'] = '%' . $search . '%';
        }
        $query .= " ORDER BY a.date DESC";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
        break;

    case 'payroll_report':
        $query = "SELECT p.*, e.name as employee_name, e.employee_id as emp_code FROM payroll p JOIN employees e ON p.employee_id = e.id WHERE 1=1";
        $params = [];
        if ($search !== '') {
            $query .= " AND e.name LIKE :search";
            $params[':search'] = '%' . $search . '%';
        }
        $query .= " ORDER BY p.month DESC, p.id DESC";
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
        break;

    case 'project_cost_report':
        // Calculate labour costs per project
        $query = "SELECT p.project_name, p.location, COUNT(l.id) as total_labourers, IFNULL(SUM(lp.total_payment), 0) as total_cost 
                  FROM projects p 
                  LEFT JOIN labourers l ON l.assigned_project_id = p.id 
                  LEFT JOIN labour_payments lp ON lp.labour_id = l.id 
                  GROUP BY p.id ORDER BY total_cost DESC";
        $results = $db->query($query)->fetchAll();
        break;

    case 'expense_report':
        // Summarized company salary and wage expenses month-wise
        $query = "SELECT month, SUM(basic_salary + overtime + allowance + bonus) as gross_salary, SUM(epf) as total_epf, SUM(net_salary) as net_payout, 'Employee Payroll' as type 
                  FROM payroll GROUP BY month
                  UNION 
                  SELECT month, 0.00 as gross_salary, 0.00 as total_epf, SUM(total_payment) as net_payout, 'Labourer Payments' as type 
                  FROM labour_payments GROUP BY month 
                  ORDER BY month DESC";
        $results = $db->query($query)->fetchAll();
        break;
}

$departments = Department::getAll();
$projects = Project::getAll();
?>

<!-- Filter Card -->
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-filter text-primary me-2"></i>Report Filters</h5>
    </div>
    <div class="card-body p-4">
        <form method="GET" action="" id="filterForm">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Report Category</label>
                    <select name="report_type" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="employee_report" <?php echo $report_type === 'employee_report' ? 'selected' : ''; ?>>Employee Profile Report</option>
                        <option value="labour_report" <?php echo $report_type === 'labour_report' ? 'selected' : ''; ?>>Daily Labourer Report</option>
                        <option value="attendance_report" <?php echo $report_type === 'attendance_report' ? 'selected' : ''; ?>>Attendance Audit Report</option>
                        <option value="payroll_report" <?php echo $report_type === 'payroll_report' ? 'selected' : ''; ?>>Monthly Payroll Summary</option>
                        <option value="project_cost_report" <?php echo $report_type === 'project_cost_report' ? 'selected' : ''; ?>>Project Labour Cost Analysis</option>
                        <option value="expense_report" <?php echo $report_type === 'expense_report' ? 'selected' : ''; ?>>Salary/Wages Expense Report</option>
                    </select>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Search Keyword</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by name, ID..." value="<?php echo FormatHelper::escape($search); ?>">
                </div>

                <!-- Conditional Fields -->
                <?php if ($report_type === 'employee_report'): ?>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Department</label>
                        <select name="department_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?php echo $d['id']; ?>" <?php echo $department_id == $d['id'] ? 'selected' : ''; ?>><?php echo FormatHelper::escape($d['department_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php elseif ($report_type === 'labour_report'): ?>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold text-secondary">Assigned Project</label>
                        <select name="project_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Projects</option>
                            <?php foreach ($projects as $p): ?>
                                <option value="<?php echo $p['id']; ?>" <?php echo $project_id == $p['id'] ? 'selected' : ''; ?>><?php echo FormatHelper::escape($p['project_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php elseif ($report_type === 'attendance_report'): ?>
                    <div class="col-12 col-md-2">
                        <label class="form-label small fw-semibold text-secondary">Start Date</label>
                        <input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo $start_date; ?>">
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label small fw-semibold text-secondary">End Date</label>
                        <input type="date" name="end_date" class="form-control form-control-sm" value="<?php echo $end_date; ?>">
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="mt-3 d-flex gap-2 justify-content-end">
                <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3"><i class="fas fa-sync-alt me-1"></i> Apply Filters</button>
                <a href="export.php?<?php echo http_build_query($_GET); ?>&format=csv" class="btn btn-sm btn-success rounded-3 px-3"><i class="fas fa-file-excel me-1"></i> Export Excel</a>
            </div>
        </form>
    </div>
</div>

<!-- Results Preview Card -->
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-table text-primary me-2"></i>Report Results Preview</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <!-- Dynamic Tables based on Category Selection -->
            <?php if ($report_type === 'employee_report'): ?>
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>NIC</th>
                            <th>Phone</th>
                            <th>Department</th>
                            <th>Position</th>
                            <th>Basic Salary</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($results) > 0): ?>
                            <?php foreach ($results as $res): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?php echo FormatHelper::escape($res['employee_id']); ?></td>
                                    <td class="fw-bold"><?php echo FormatHelper::escape($res['name']); ?></td>
                                    <td><?php echo FormatHelper::escape($res['NIC']); ?></td>
                                    <td><?php echo FormatHelper::escape($res['phone']); ?></td>
                                    <td><?php echo FormatHelper::escape($res['department_name']); ?></td>
                                    <td><?php echo FormatHelper::escape($res['position']); ?></td>
                                    <td class="fw-semibold text-primary"><?php echo FormatHelper::currency($res['basic_salary']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center text-secondary py-4">No records match the filter.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            
            <?php elseif ($report_type === 'labour_report'): ?>
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Labour ID</th>
                            <th>Name</th>
                            <th>NIC</th>
                            <th>Phone</th>
                            <th>Job Category</th>
                            <th>Daily Rate</th>
                            <th>Assigned Project</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($results) > 0): ?>
                            <?php foreach ($results as $res): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?php echo FormatHelper::escape($res['labour_id']); ?></td>
                                    <td class="fw-bold"><?php echo FormatHelper::escape($res['name']); ?></td>
                                    <td><?php echo FormatHelper::escape($res['NIC']); ?></td>
                                    <td><?php echo FormatHelper::escape($res['phone']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo $res['job_type']; ?></span></td>
                                    <td class="fw-semibold text-primary"><?php echo FormatHelper::currency($res['daily_rate']); ?></td>
                                    <td><?php echo $res['project_name'] ? FormatHelper::escape($res['project_name']) : '<span class="text-muted small">Not Assigned</span>'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center text-secondary py-4">No records match the filter.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php elseif ($report_type === 'attendance_report'): ?>
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>ID Code</th>
                            <th>Staff Name</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($results) > 0): ?>
                            <?php foreach ($results as $res): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?php echo FormatHelper::date($res['date']); ?></td>
                                    <td><?php echo FormatHelper::escape($res['staff_code']); ?></td>
                                    <td class="fw-bold"><?php echo FormatHelper::escape($res['staff_name']); ?></td>
                                    <td><?php echo $res['check_in'] ? FormatHelper::time($res['check_in']) : '-'; ?></td>
                                    <td><?php echo $res['check_out'] ? FormatHelper::time($res['check_out']) : '-'; ?></td>
                                    <td>
                                        <?php 
                                        $badge = 'bg-secondary';
                                        if ($res['status'] === 'Present') $badge = 'bg-success';
                                        elseif ($res['status'] === 'Leave') $badge = 'bg-warning text-dark';
                                        elseif ($res['status'] === 'Absent') $badge = 'bg-danger';
                                        ?>
                                        <span class="badge <?php echo $badge; ?>"><?php echo $res['status']; ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-secondary py-4">No logs found in this date range.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php elseif ($report_type === 'payroll_report'): ?>
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Employee</th>
                            <th>Month</th>
                            <th>Basic Salary</th>
                            <th>Overtime</th>
                            <th>Allowance</th>
                            <th>Deduction</th>
                            <th>EPF (8%)</th>
                            <th>Net Pay</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($results) > 0): ?>
                            <?php foreach ($results as $res): ?>
                                <tr>
                                    <td><?php echo FormatHelper::escape($res['emp_code']); ?></td>
                                    <td class="fw-bold"><?php echo FormatHelper::escape($res['employee_name']); ?></td>
                                    <td><?php echo FormatHelper::month($res['month']); ?></td>
                                    <td><?php echo FormatHelper::currency($res['basic_salary']); ?></td>
                                    <td><?php echo FormatHelper::currency($res['overtime']); ?></td>
                                    <td><?php echo FormatHelper::currency($res['allowance']); ?></td>
                                    <td><?php echo FormatHelper::currency($res['deduction']); ?></td>
                                    <td><?php echo FormatHelper::currency($res['epf']); ?></td>
                                    <td class="text-success fw-bold"><?php echo FormatHelper::currency($res['net_salary']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="9" class="text-center text-secondary py-4">No processed payroll records.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php elseif ($report_type === 'project_cost_report'): ?>
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Project Name</th>
                            <th>Location</th>
                            <th>Total Assigned Labourers</th>
                            <th>Total Wages Expenses</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($results) > 0): ?>
                            <?php foreach ($results as $res): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?php echo FormatHelper::escape($res['project_name']); ?></td>
                                    <td><?php echo FormatHelper::escape($res['location']); ?></td>
                                    <td><?php echo $res['total_labourers']; ?> Labourers</td>
                                    <td class="text-success fw-bold"><?php echo FormatHelper::currency($res['total_cost']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-secondary py-4">No project metrics registered.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php elseif ($report_type === 'expense_report'): ?>
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Type</th>
                            <th>Gross Earnings (Employee)</th>
                            <th>Total EPF</th>
                            <th>Net Pay / Payout</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($results) > 0): ?>
                            <?php foreach ($results as $res): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?php echo FormatHelper::month($res['month']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo $res['type']; ?></span></td>
                                    <td><?php echo $res['gross_salary'] > 0 ? FormatHelper::currency($res['gross_salary']) : '-'; ?></td>
                                    <td><?php echo $res['total_epf'] > 0 ? FormatHelper::currency($res['total_epf']) : '-'; ?></td>
                                    <td class="text-primary fw-semibold"><?php echo FormatHelper::currency($res['net_payout']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center text-secondary py-4">No payout records registered.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
