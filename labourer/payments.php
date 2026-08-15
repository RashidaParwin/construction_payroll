<?php
$page_title = "My Payment History";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../models/Labourer.php';

AuthHelper::requireRoles(['Labourer']);

$user_id = $_SESSION['user_id'];
$labour = Labourer::getByUserId($user_id);

if (!$labour) {
    die("Labourer profile record not found.");
}

// Fetch payment history
$db = Database::connect();
$stmt = $db->prepare("SELECT * FROM labour_payments WHERE labour_id = :labour_id ORDER BY month DESC");
$stmt->execute([':labour_id' => $labour['id']]);
$payments = $stmt->fetchAll();
?>

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>My Salary Payments & Wage Statements</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive border-0 rounded-0">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Month</th>
                        <th>Working Days</th>
                        <th>Daily Rate</th>
                        <th>Overtime Payment</th>
                        <th>Late Deductions</th>
                        <th>Total Payment</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($payments) > 0): ?>
                        <?php foreach ($payments as $pay): ?>
                            <tr>
                                <td class="fw-bold"><?php echo FormatHelper::month($pay['month']); ?></td>
                                <td><?php echo $pay['working_days']; ?> Days</td>
                                <td><?php echo FormatHelper::currency($pay['daily_rate']); ?></td>
                                <td><?php echo FormatHelper::currency($pay['overtime']); ?></td>
                                <td class="text-danger fw-bold"><?php echo FormatHelper::currency($pay['late_fine']); ?></td>
                                <td class="fw-bold text-success"><?php echo FormatHelper::currency($pay['total_payment']); ?></td>
                                <td>
                                    <?php if ($pay['status'] === 'Paid'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border"><i class="fas fa-check-circle me-1"></i>Paid</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning bg-opacity-10 text-warning border"><i class="fas fa-clock me-1"></i>Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-5">
                                <i class="fas fa-file-invoice-dollar fa-3x mb-3 text-muted"></i>
                                <p class="mb-0">No payment or wage records available yet.</p>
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
