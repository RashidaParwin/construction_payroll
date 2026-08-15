<?php
$page_title = "Admin Dashboard";
require_once __DIR__ . '/../includes/header.php';
AuthHelper::requireRoles(['Admin']);

$db = Database::connect();

// 1. Total Employees
$tot_employees = $db->query("SELECT COUNT(*) FROM employees")->fetchColumn();

// 2. Total Labourers
$tot_labourers = $db->query("SELECT COUNT(*) FROM labourers")->fetchColumn();

// 3. Total Projects
$tot_projects = $db->query("SELECT COUNT(*) FROM projects")->fetchColumn();

// 4. Pending Leave Requests
$pending_leaves = $db->query("SELECT COUNT(*) FROM leaves WHERE status = 'Pending'")->fetchColumn();

// 5. Monthly Payroll (Current Month)
$current_month = date('Y-m');
$emp_payroll_sum = $db->prepare("SELECT SUM(net_salary) FROM payroll WHERE month = :month");
$emp_payroll_sum->execute([':month' => $current_month]);
$emp_sum = $emp_payroll_sum->fetchColumn() ?: 0.00;

$lab_payroll_sum = $db->prepare("SELECT SUM(total_payment) FROM labour_payments WHERE month = :month");
$lab_payroll_sum->execute([':month' => $current_month]);
$lab_sum = $lab_payroll_sum->fetchColumn() ?: 0.00;

$total_monthly_payroll = $emp_sum + $lab_sum;

// Get Projects List for dashboard view
$projects = $db->query("SELECT * FROM projects ORDER BY id DESC LIMIT 5")->fetchAll();

// Get Pending Leave List for dashboard view
$leaves = $db->query("SELECT l.*, e.name as employee_name FROM leaves l JOIN employees e ON l.employee_id = e.id WHERE l.status = 'Pending' ORDER BY l.id DESC LIMIT 5")->fetchAll();

?>

<div class="row g-4 mb-4">
    <!-- Total Employees -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="/construction_payroll/admin/users/index.php" class="text-decoration-none text-reset">
            <div class="stat-card d-flex align-items-center">
                <div class="card-icon bg-light-blue me-3">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div>
                    <p class="text-secondary small mb-1 fw-bold">Employees</p>
                    <h4 class="mb-0 fw-bold"><?php echo $tot_employees; ?></h4>
                </div>
            </div>
        </a>
    </div>
    
    <!-- Total Labourers -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="/construction_payroll/admin/users/index.php" class="text-decoration-none text-reset">
            <div class="stat-card d-flex align-items-center">
                <div class="card-icon bg-light-green me-3">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <p class="text-secondary small mb-1 fw-bold">Labourers</p>
                    <h4 class="mb-0 fw-bold"><?php echo $tot_labourers; ?></h4>
                </div>
            </div>
        </a>
    </div>

    <!-- Total Projects -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="/construction_payroll/admin/projects/index.php" class="text-decoration-none text-reset">
            <div class="stat-card d-flex align-items-center">
                <div class="card-icon bg-light-purple me-3">
                    <i class="fas fa-building"></i>
                </div>
                <div>
                    <p class="text-secondary small mb-1 fw-bold">Total Projects</p>
                    <h4 class="mb-0 fw-bold"><?php echo $tot_projects; ?></h4>
                </div>
            </div>
        </a>
    </div>

    <!-- Monthly Payroll -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="/construction_payroll/reports/index.php" class="text-decoration-none text-reset">
            <div class="stat-card d-flex align-items-center">
                <div class="card-icon bg-light-orange me-3">
                    <i class="fas fa-wallet"></i>
                </div>
                <div>
                    <p class="text-secondary small mb-1 fw-bold">Payroll (<?php echo date('F'); ?>)</p>
                    <h4 class="mb-0 fw-bold" style="font-size: 1.15rem;"><?php echo FormatHelper::currency($total_monthly_payroll); ?></h4>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Pending Leaves Count Warning -->
    <?php if ($pending_leaves > 0): ?>
        <div class="col-12">
            <div class="alert alert-warning border-0 shadow-sm rounded-3 d-flex align-items-center mb-0" role="alert">
                <i class="fas fa-exclamation-triangle me-3 fa-lg"></i>
                <div>
                    <strong>Attention Admin!</strong> There are <strong><?php echo $pending_leaves; ?> pending leave requests</strong> waiting for action.
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="row g-4">
    <!-- Projects Overview -->
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-tasks me-2 text-primary"></i>Recent Projects</h5>
                <a href="/construction_payroll/admin/projects/index.php" class="btn btn-sm btn-outline-primary rounded-3 small">Manage Projects</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive border-0 rounded-0">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Project Name</th>
                                <th>Location</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($projects) > 0): ?>
                                <?php foreach ($projects as $project): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo FormatHelper::escape($project['project_name']); ?></td>
                                        <td><?php echo FormatHelper::escape($project['location']); ?></td>
                                        <td>
                                            <?php 
                                            $badge_class = 'bg-secondary';
                                            if ($project['status'] === 'Active') $badge_class = 'bg-success';
                                            elseif ($project['status'] === 'Pending') $badge_class = 'bg-warning text-dark';
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>"><?php echo $project['status']; ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-secondary py-4">No projects registered.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Leave Requests -->
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-calendar-minus me-2 text-danger"></i>Pending Leaves</h5>
            </div>
            <div class="card-body p-3">
                <?php if (count($leaves) > 0): ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($leaves as $leave): ?>
                            <li class="list-group-item px-0 py-3 border-bottom d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-0 fw-bold text-dark"><?php echo FormatHelper::escape($leave['employee_name']); ?></p>
                                    <small class="text-muted"><?php echo $leave['leave_type']; ?> Leave | <?php echo FormatHelper::date($leave['start_date']); ?></small>
                                </div>
                                <span class="badge bg-warning text-dark">Pending</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="text-center text-secondary py-5">
                        <i class="fas fa-check-circle text-success fa-2x mb-2"></i>
                        <p class="mb-0">All leave requests processed.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
