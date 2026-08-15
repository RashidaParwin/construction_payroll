<?php
$page_title = "Payroll & Payment Hub";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Employee.php';
require_once __DIR__ . '/../../models/Labourer.php';
require_once __DIR__ . '/../../models/Payroll.php';
require_once __DIR__ . '/../../controllers/PayrollController.php';

AuthHelper::requireRoles(['Admin', 'HR Manager']);

$msg = $_GET['msg'] ?? null;
$error = null;

// Catch PDF Download request
if (isset($_GET['pdf_id'])) {
    $pdf_id = (int)$_GET['pdf_id'];
    PayrollController::generatePayslipPdf($pdf_id);
    exit();
}

// Handle Process Form Posts
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['process_type'])) {
        if ($_POST['process_type'] === 'employee') {
            $error = PayrollController::handleProcessEmployee();
        } elseif ($_POST['process_type'] === 'labour') {
            $error = PayrollController::handleProcessLabour();
        }
    }
}

// Fetch lists
$employees = Employee::getAll();
$labourers = Labourer::getAll();
$processed_employees = Payroll::getEmployeePayrollList();
$processed_labourers = Payroll::getLabourPaymentsList();

$csrf_token = AuthHelper::generateCsrfToken();
?>

<!-- Alerts -->
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> <?php echo FormatHelper::escape($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($msg): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?php echo FormatHelper::escape($msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Process Panel Tabs -->
<div class="row g-4 mb-4">
    <!-- Process Employee Payroll -->
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-user-tie text-primary me-2"></i>Process Employee Payroll</h5>
            </div>
            <div class="card-body p-4">
                <form action="" method="POST">
                    <input type="hidden" name="process_type" value="employee">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Select Employee</label>
                        <select name="employee_id" class="form-select" required>
                            <option value="">Choose Employee...</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>"><?php echo FormatHelper::escape($emp['name']); ?> (<?php echo $emp['employee_id']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Month</label>
                            <input type="month" name="month" class="form-control" value="<?php echo date('Y-m'); ?>" required>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Bonus (Rs. - Optional)</label>
                            <input type="number" name="bonus" step="0.01" class="form-control" placeholder="0.00" value="0.00">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary rounded-3 w-100 py-2.5">
                        <i class="fas fa-cog me-1"></i> Calculate & Save Payroll
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Process Labour Payment -->
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-users text-success me-2"></i>Process Labourer Payment</h5>
            </div>
            <div class="card-body p-4">
                <form action="" method="POST">
                    <input type="hidden" name="process_type" value="labour">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Select Labourer</label>
                        <select name="labour_id" class="form-select" required>
                            <option value="">Choose Labourer...</option>
                            <?php foreach ($labourers as $lab): ?>
                                <option value="<?php echo $lab['id']; ?>"><?php echo FormatHelper::escape($lab['name']); ?> (<?php echo $lab['labour_id']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Month</label>
                            <input type="month" name="month" class="form-control" value="<?php echo date('Y-m'); ?>" required>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">OT Payment (Rs. - Optional)</label>
                            <input type="number" name="overtime" step="0.01" class="form-control" placeholder="0.00" value="0.00">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success rounded-3 w-100 py-2.5">
                        <i class="fas fa-cog me-1"></i> Calculate & Save Wages
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Processed Employees Log -->
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>Permanent Employee Processed Payroll</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Month</th>
                        <th>Basic Salary</th>
                        <th>OT</th>
                        <th>Allowances</th>
                        <th>Deductions</th>
                        <th>EPF (8%)</th>
                        <th>Late Fines</th>
                        <th>Net Salary</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($processed_employees) > 0): ?>
                        <?php foreach ($processed_employees as $pe): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?php echo FormatHelper::escape($pe['emp_code']); ?></td>
                                <td class="fw-bold"><?php echo FormatHelper::escape($pe['employee_name']); ?></td>
                                <td><?php echo FormatHelper::month($pe['month']); ?></td>
                                <td><?php echo FormatHelper::currency($pe['basic_salary']); ?></td>
                                <td><?php echo FormatHelper::currency($pe['overtime']); ?></td>
                                <td><?php echo FormatHelper::currency($pe['allowance']); ?></td>
                                <td><?php echo FormatHelper::currency($pe['deduction']); ?></td>
                                <td class="text-danger fw-bold"><?php echo FormatHelper::currency($pe['epf']); ?></td>
                                <td class="text-danger fw-bold"><?php echo FormatHelper::currency($pe['late_fine']); ?></td>
                                <td class="text-success fw-bold"><?php echo FormatHelper::currency($pe['net_salary']); ?></td>
                                <td class="text-end">
                                    <a href="index.php?pdf_id=<?php echo $pe['id']; ?>" class="btn btn-sm btn-outline-danger rounded-3" target="_blank">
                                        <i class="fas fa-file-pdf me-1"></i> Payslip PDF
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11" class="text-center text-secondary py-4">No employee payrolls processed yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Processed Labourers Log -->
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-file-invoice-dollar text-success me-2"></i>Labourer Processed Payments</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Labour ID</th>
                        <th>Name</th>
                        <th>Month</th>
                        <th>Working Days</th>
                        <th>Daily Rate</th>
                        <th>OT Payment</th>
                        <th>Late Deductions</th>
                        <th>Total Payment</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($processed_labourers) > 0): ?>
                        <?php foreach ($processed_labourers as $pl): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?php echo FormatHelper::escape($pl['lab_code']); ?></td>
                                <td class="fw-bold"><?php echo FormatHelper::escape($pl['labour_name']); ?></td>
                                <td><?php echo FormatHelper::month($pl['month']); ?></td>
                                <td><?php echo $pl['working_days']; ?> Days</td>
                                <td><?php echo FormatHelper::currency($pl['daily_rate']); ?></td>
                                <td><?php echo FormatHelper::currency($pl['overtime']); ?></td>
                                <td class="text-danger fw-bold"><?php echo FormatHelper::currency($pl['late_fine']); ?></td>
                                <td class="text-success fw-bold"><?php echo FormatHelper::currency($pl['total_payment']); ?></td>
                                <td>
                                    <span class="badge bg-success bg-opacity-10 text-success badge-custom">Paid</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-secondary py-4">No labour payments processed yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
