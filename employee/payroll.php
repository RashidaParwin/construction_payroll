<?php
$page_title = "My Payslip History";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/Payroll.php';

AuthHelper::requireRoles(['Employee']);

$user_id = $_SESSION['user_id'];
$emp = Employee::getByUserId($user_id);

if (!$emp) {
    die("Employee profile record not found.");
}

// Fetch salary history
$db = Database::connect();
$stmt = $db->prepare("SELECT * FROM payroll WHERE employee_id = :employee_id ORDER BY month DESC");
$stmt->execute([':employee_id' => $emp['id']]);
$payrolls = $stmt->fetchAll();
?>

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>My Salary History & Payslips</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Month</th>
                        <th>Basic Salary</th>
                        <th>Overtime</th>
                        <th>Allowances</th>
                        <th>Deductions</th>
                        <th>Late Fines</th>
                        <th>Net Salary</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($payrolls) > 0): ?>
                        <?php foreach ($payrolls as $pr): ?>
                            <tr>
                                <td class="fw-bold"><?php echo FormatHelper::month($pr['month']); ?></td>
                                <td><?php echo FormatHelper::currency($pr['basic_salary']); ?></td>
                                <td><?php echo FormatHelper::currency($pr['overtime']); ?></td>
                                <td><?php echo FormatHelper::currency($pr['allowance']); ?></td>
                                <td class="text-danger"><?php echo FormatHelper::currency($pr['deduction']); ?></td>
                                <td class="text-danger"><?php echo FormatHelper::currency($pr['late_fine']); ?></td>
                                <td class="fw-bold text-success"><?php echo FormatHelper::currency($pr['net_salary']); ?></td>
                                <td class="text-end">
                                    <a href="/construction_payroll/controllers/download_payslip.php?id=<?php echo $pr['id']; ?>" class="btn btn-sm btn-outline-danger rounded-3">
                                        <i class="fas fa-file-pdf me-1"></i> Download PDF
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-5">
                                <i class="fas fa-file-invoice-dollar fa-3x mb-3 text-muted"></i>
                                <p class="mb-0">No salary or payment records available yet.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
