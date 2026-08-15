<?php
$page_title = "My Salary Advances";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/Advance.php';
require_once __DIR__ . '/../controllers/RequestController.php';

AuthHelper::requireRoles(['Employee']);

$msg = $_GET['msg'] ?? null;
$error = null;

$user_id = $_SESSION['user_id'];
$emp = Employee::getByUserId($user_id);

if (!$emp) {
    die("Employee profile record not found.");
}

// Process advance request form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = RequestController::handleAdvanceRequest();
}

$advances = Advance::getByEmployeeId($emp['id']);
$csrf_token = AuthHelper::generateCsrfToken();
?>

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

<div class="row g-4">
    <!-- Request Form Column -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-hand-holding-usd text-primary me-2"></i>Request Salary Advance</h5>
            </div>
            <div class="card-body p-4">
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="employee_id" value="<?php echo $emp['id']; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Advance Amount Requested (Rs.)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary fw-semibold">Rs.</span>
                            <input type="number" name="amount" step="100" min="100" class="form-control" placeholder="0.00" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Target Date / Required Date</label>
                        <input type="date" name="request_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 rounded-3">Submit Advance Request</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Advances Log Table Column -->
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-history text-secondary me-2"></i>My Advance History</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Requested Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($advances) > 0): ?>
                                <?php foreach ($advances as $adv): ?>
                                    <tr>
                                        <td class="fw-semibold"><?php echo FormatHelper::date($adv['request_date']); ?></td>
                                        <td class="fw-bold text-primary"><?php echo FormatHelper::currency($adv['amount']); ?></td>
                                        <td>
                                            <?php 
                                            $col = 'bg-secondary';
                                            if ($adv['status'] === 'Approved') $col = 'bg-success';
                                            elseif ($adv['status'] === 'Rejected') $col = 'bg-danger';
                                            elseif ($adv['status'] === 'Pending') $col = 'bg-warning text-dark';
                                            ?>
                                            <span class="badge <?php echo $col; ?>"><?php echo $adv['status']; ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-secondary py-5">
                                        <i class="fas fa-money-bill-wave fa-3x mb-3 text-muted"></i>
                                        <p class="mb-0">No salary advance requests found.</p>
                                    </td>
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
