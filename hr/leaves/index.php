<?php
$page_title = "Leave Request Approvals";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Leave.php';
require_once __DIR__ . '/../../controllers/RequestController.php';

AuthHelper::requireRoles(['Admin', 'HR Manager']);

$msg = $_GET['msg'] ?? null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['leave_id'])) {
    $id = (int)$_POST['leave_id'];
    $error = RequestController::handleLeaveApproval($id);
}

$leaves = Leave::getAll();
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
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-calendar-minus text-primary me-2"></i>Leave Requests Log</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Employee Name</th>
                        <th>Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($leaves) > 0): ?>
                        <?php foreach ($leaves as $leave): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?php echo FormatHelper::escape($leave['emp_code']); ?></td>
                                <td class="fw-bold"><?php echo FormatHelper::escape($leave['employee_name']); ?></td>
                                <td><span class="badge bg-light text-dark border"><?php echo FormatHelper::escape($leave['leave_type']); ?></span></td>
                                <td><?php echo FormatHelper::date($leave['start_date']); ?></td>
                                <td><?php echo FormatHelper::date($leave['end_date']); ?></td>
                                <td><span class="small text-secondary" title="<?php echo FormatHelper::escape($leave['reason']); ?>"><?php echo strlen($leave['reason']) > 30 ? FormatHelper::escape(substr($leave['reason'], 0, 30)) . '...' : FormatHelper::escape($leave['reason']); ?></span></td>
                                <td>
                                    <?php 
                                    $badge = 'bg-secondary';
                                    if ($leave['status'] === 'Approved') $badge = 'bg-success';
                                    elseif ($leave['status'] === 'Rejected') $badge = 'bg-danger';
                                    elseif ($leave['status'] === 'Pending') $badge = 'bg-warning text-dark';
                                    ?>
                                    <span class="badge <?php echo $badge; ?>"><?php echo $leave['status']; ?></span>
                                </td>
                                <td class="text-end">
                                    <?php if ($leave['status'] === 'Pending'): ?>
                                        <form action="" method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="leave_id" value="<?php echo $leave['id']; ?>">
                                            <button type="submit" name="status" value="Approved" class="btn btn-sm btn-success rounded-3 me-2" onclick="return confirm('Approve this leave request?');">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                            <button type="submit" name="status" value="Rejected" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Reject this leave request?');">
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
                            <td colspan="8" class="text-center text-secondary py-5">No leave requests found.</td>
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
