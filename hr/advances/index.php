<?php
$page_title = "Salary Advance Approvals";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Advance.php';
require_once __DIR__ . '/../../controllers/RequestController.php';

AuthHelper::requireRoles(['Admin', 'HR Manager']);

$msg = $_GET['msg'] ?? null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['advance_id'])) {
    $id = (int)$_POST['advance_id'];
    $error = RequestController::handleAdvanceApproval($id);
}

$advances = Advance::getAll();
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

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-hand-holding-usd text-primary me-2"></i>Salary Advance Log</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Employee Name</th>
                        <th>Amount</th>
                        <th>Request Date</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($advances) > 0): ?>
                        <?php foreach ($advances as $adv): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?php echo FormatHelper::escape($adv['emp_code']); ?></td>
                                <td class="fw-bold"><?php echo FormatHelper::escape($adv['employee_name']); ?></td>
                                <td class="text-primary fw-semibold"><?php echo FormatHelper::currency($adv['amount']); ?></td>
                                <td><?php echo FormatHelper::date($adv['request_date']); ?></td>
                                <td>
                                    <?php 
                                    $badge = 'bg-secondary';
                                    if ($adv['status'] === 'Approved') $badge = 'bg-success';
                                    elseif ($adv['status'] === 'Rejected') $badge = 'bg-danger';
                                    elseif ($adv['status'] === 'Pending') $badge = 'bg-warning text-dark';
                                    ?>
                                    <span class="badge <?php echo $badge; ?>"><?php echo $adv['status']; ?></span>
                                </td>
                                <td class="text-end">
                                    <?php if ($adv['status'] === 'Pending'): ?>
                                        <form action="" method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="advance_id" value="<?php echo $adv['id']; ?>">
                                            <button type="submit" name="status" value="Approved" class="btn btn-sm btn-success rounded-3 me-2" onclick="return confirm('Approve this salary advance? (This will auto-deduct in payroll)');">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                            <button type="submit" name="status" value="Rejected" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Reject this advance request?');">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">Processed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">No advance requests found.</td>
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
