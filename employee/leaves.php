<?php
$page_title = "My Leave Requests";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/Leave.php';
require_once __DIR__ . '/../controllers/RequestController.php';

AuthHelper::requireRoles(['Employee']);

$msg = $_GET['msg'] ?? null;
$error = null;

$user_id = $_SESSION['user_id'];
$emp = Employee::getByUserId($user_id);

if (!$emp) {
    die("Employee profile record not found.");
}

// Process leave application form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = RequestController::handleLeaveRequest();
}

$leaves = Leave::getByEmployeeId($emp['id']);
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
    <!-- Apply for Leave Form Column -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-plane-departure text-warning me-2"></i>Apply for Leave</h5>
            </div>
            <div class="card-body p-4">
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="employee_id" value="<?php echo $emp['id']; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Leave Type</label>
                        <select name="leave_type" class="form-select" required>
                            <option value="">Select leave type...</option>
                            <option value="Casual">Casual Leave</option>
                            <option value="Sick">Sick Leave</option>
                            <option value="Annual">Annual Leave</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Start Date</label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">End Date</label>
                        <input type="date" name="end_date" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Reason / Details</label>
                        <textarea name="reason" class="form-control" rows="3" placeholder="State reason for leave request..." required></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 rounded-3">Submit Request</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Leave Request History Log Column -->
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-history text-secondary me-2"></i>My Leave History</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Type</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Reason</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($leaves) > 0): ?>
                                <?php foreach ($leaves as $lv): ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark border"><?php echo $lv['leave_type']; ?></span></td>
                                        <td class="fw-semibold"><?php echo FormatHelper::date($lv['start_date']); ?></td>
                                        <td class="fw-semibold"><?php echo FormatHelper::date($lv['end_date']); ?></td>
                                        <td><span class="small text-secondary"><?php echo FormatHelper::escape($lv['reason']); ?></span></td>
                                        <td>
                                            <?php 
                                            $col = 'bg-secondary';
                                            if ($lv['status'] === 'Approved') $col = 'bg-success';
                                            elseif ($lv['status'] === 'Rejected') $col = 'bg-danger';
                                            elseif ($lv['status'] === 'Pending') $col = 'bg-warning text-dark';
                                            ?>
                                            <span class="badge <?php echo $col; ?>"><?php echo $lv['status']; ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-5">
                                        <i class="fas fa-plane-slash fa-3x mb-3 text-muted"></i>
                                        <p class="mb-0">No leave requests submitted yet.</p>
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
