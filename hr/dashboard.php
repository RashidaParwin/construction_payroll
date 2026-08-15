<?php
$page_title = "HR Manager Dashboard";
require_once __DIR__ . '/../includes/header.php';
AuthHelper::requireRoles(['Admin', 'HR Manager']);

$db = Database::connect();

// Fetch metrics
$tot_employees = $db->query("SELECT COUNT(*) FROM employees WHERE status = 'Active'")->fetchColumn();
$tot_labourers = $db->query("SELECT COUNT(*) FROM labourers WHERE status = 'Active'")->fetchColumn();
$tot_projects = $db->query("SELECT COUNT(*) FROM projects WHERE status = 'Active'")->fetchColumn();
$pending_leaves = $db->query("SELECT COUNT(*) FROM leaves WHERE status = 'Pending'")->fetchColumn();
$pending_advances = $db->query("SELECT COUNT(*) FROM advances WHERE status = 'Pending'")->fetchColumn();

// Get summary lists
$leaves = $db->query("SELECT l.*, e.name as employee_name FROM leaves l JOIN employees e ON l.employee_id = e.id WHERE l.status = 'Pending' ORDER BY l.id DESC LIMIT 5")->fetchAll();
$advances = $db->query("SELECT a.*, e.name as employee_name FROM advances a JOIN employees e ON a.employee_id = e.id WHERE a.status = 'Pending' ORDER BY a.id DESC LIMIT 5")->fetchAll();
?>

<div class="row g-4 mb-4">
    <!-- Active Employees -->
    <div class="col-12 col-sm-6 col-lg-3">
        <a href="/construction_payroll/hr/employees/index.php" class="text-decoration-none text-reset">
            <div class="stat-card d-flex align-items-center">
                <div class="card-icon bg-light-blue me-3">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div>
                    <p class="text-secondary small mb-1 fw-bold">Active Employees</p>
                    <h4 class="mb-0 fw-bold"><?php echo $tot_employees; ?></h4>
                </div>
            </div>
        </a>
    </div>
    
    <!-- Active Labourers -->
    <div class="col-12 col-sm-6 col-lg-3">
        <a href="/construction_payroll/hr/labourers/index.php" class="text-decoration-none text-reset">
            <div class="stat-card d-flex align-items-center">
                <div class="card-icon bg-light-green me-3">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <p class="text-secondary small mb-1 fw-bold">Active Labourers</p>
                    <h4 class="mb-0 fw-bold"><?php echo $tot_labourers; ?></h4>
                </div>
            </div>
        </a>
    </div>

    <!-- Active Projects -->
    <div class="col-12 col-sm-6 col-lg-3">
        <a href="/construction_payroll/reports/index.php?report_type=project_cost_report" class="text-decoration-none text-reset">
            <div class="stat-card d-flex align-items-center">
                <div class="card-icon bg-light-purple me-3">
                    <i class="fas fa-building"></i>
                </div>
                <div>
                    <p class="text-secondary small mb-1 fw-bold">Active Projects</p>
                    <h4 class="mb-0 fw-bold"><?php echo $tot_projects; ?></h4>
                </div>
            </div>
        </a>
    </div>

    <!-- Pending Leaves -->
    <div class="col-12 col-sm-6 col-lg-3">
        <a href="/construction_payroll/hr/leaves/index.php" class="text-decoration-none text-reset">
            <div class="stat-card d-flex align-items-center">
                <div class="card-icon bg-light-red me-3">
                    <i class="fas fa-calendar-minus"></i>
                </div>
                <div>
                    <p class="text-secondary small mb-1 fw-bold">Pending Leaves</p>
                    <h4 class="mb-0 fw-bold"><?php echo $pending_leaves; ?></h4>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Quick Operations Panel -->
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-bolt text-warning me-2"></i>Quick HR Operations</h5>
    </div>
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <a href="/construction_payroll/hr/attendance/index.php" class="btn btn-outline-primary w-100 py-3 rounded-3 fw-bold">
                    <i class="fas fa-calendar-check d-block mb-2 fa-2x"></i> Mark Attendance
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="/construction_payroll/hr/payroll/index.php" class="btn btn-outline-success w-100 py-3 rounded-3 fw-bold">
                    <i class="fas fa-file-invoice-dollar d-block mb-2 fa-2x"></i> Process Payroll
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="/construction_payroll/hr/leaves/index.php" class="btn btn-outline-danger w-100 py-3 rounded-3 fw-bold position-relative">
                    <i class="fas fa-calendar-minus d-block mb-2 fa-2x"></i> Leave Approvals
                    <?php if ($pending_leaves > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $pending_leaves; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="/construction_payroll/hr/advances/index.php" class="btn btn-outline-info w-100 py-3 rounded-3 fw-bold text-info-emphasis position-relative">
                    <i class="fas fa-hand-holding-usd d-block mb-2 fa-2x"></i> Advance Approvals
                    <?php if ($pending_advances > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $pending_advances; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Pending Leaves Table -->
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-plane-departure text-danger me-2"></i>Pending Leaves</h5>
                <a href="/construction_payroll/hr/leaves/index.php" class="btn btn-sm btn-outline-danger rounded-3 small">Manage</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive border-0 rounded-0">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Dates</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($leaves) > 0): ?>
                                <?php foreach ($leaves as $leave): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo FormatHelper::escape($leave['employee_name']); ?></td>
                                        <td><?php echo FormatHelper::date($leave['start_date']); ?> to <?php echo FormatHelper::date($leave['end_date']); ?></td>
                                        <td><span class="badge bg-light text-dark"><?php echo $leave['leave_type']; ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-secondary py-4">No pending leave requests.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Advances Table -->
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-hand-holding-usd text-info me-2"></i>Pending Advances</h5>
                <a href="/construction_payroll/hr/advances/index.php" class="btn btn-sm btn-outline-info rounded-3 small">Manage</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive border-0 rounded-0">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Amount</th>
                                <th>Requested Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($advances) > 0): ?>
                                <?php foreach ($advances as $adv): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo FormatHelper::escape($adv['employee_name']); ?></td>
                                        <td><?php echo FormatHelper::currency($adv['amount']); ?></td>
                                        <td><?php echo FormatHelper::date($adv['request_date']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-secondary py-4">No pending advance requests.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
