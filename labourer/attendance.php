<?php
$page_title = "My Attendance History";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../models/Labourer.php';
require_once __DIR__ . '/../models/Attendance.php';

AuthHelper::requireRoles(['Labourer']);

$user_id = $_SESSION['user_id'];
$labour = Labourer::getByUserId($user_id);

if (!$labour) {
    die("Labourer profile record not found.");
}

$month = $_GET['month'] ?? date('Y-m');
$attendance = Attendance::getLabourAttendance($labour['id'], $month);
$working_days = Attendance::getLabourWorkingDays($labour['id'], $month);
$late_fines = Attendance::getLabourLateFines($labour['id'], $month);
?>

<!-- Month Filter & Summary Cards -->
<div class="row g-4 mb-4 align-items-center">
    <div class="col-12 col-md-auto">
        <form method="GET" action="" class="d-flex align-items-center gap-2">
            <label class="form-label small fw-bold text-secondary mb-0 text-nowrap">Select Month</label>
            <input type="month" name="month" class="form-control form-control-sm rounded-3" value="<?php echo $month; ?>" onchange="this.form.submit()">
        </form>
    </div>
    <div class="col-12 col-md-auto ms-auto d-flex gap-3">
        <div class="card shadow-sm border-0 rounded-3 px-4 py-2 bg-success bg-opacity-10 text-success border">
            <span class="small fw-semibold d-block">Days Present</span>
            <span class="fs-5 fw-bold"><?php echo $working_days; ?> Days</span>
        </div>
        <div class="card shadow-sm border-0 rounded-3 px-4 py-2 bg-danger bg-opacity-10 text-danger border">
            <span class="small fw-semibold d-block">Total Late Deductions</span>
            <span class="fs-5 fw-bold"><?php echo FormatHelper::currency($late_fines); ?></span>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-calendar-check text-primary me-2"></i>My Attendance Logs (<?php echo FormatHelper::month($month); ?>)</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Is Late?</th>
                        <th>Deduction</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($attendance) > 0): ?>
                        <?php foreach ($attendance as $att): ?>
                            <tr>
                                <td class="fw-bold"><?php echo FormatHelper::date($att['date']); ?></td>
                                <td><?php echo $att['check_in'] ? FormatHelper::time($att['check_in']) : '<span class="text-muted">-</span>'; ?></td>
                                <td><?php echo $att['check_out'] ? FormatHelper::time($att['check_out']) : '<span class="text-muted">-</span>'; ?></td>
                                <td>
                                    <?php if ($att['is_late']): ?>
                                        <span class="badge bg-warning text-dark"><i class="fas fa-exclamation-circle me-1"></i>Late</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-secondary border">No</span>
                                    <?php endif; ?>
                                </td>
                                <td class="<?php echo $att['late_fine'] > 0 ? 'text-danger fw-semibold' : 'text-muted'; ?>">
                                    <?php echo $att['late_fine'] > 0 ? FormatHelper::currency($att['late_fine']) : '-'; ?>
                                </td>
                                <td>
                                    <?php 
                                    $col = ($att['status'] === 'Present') ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger';
                                    ?>
                                    <span class="badge <?php echo $col; ?> border"><?php echo $att['status']; ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">
                                <i class="fas fa-calendar-times fa-3x mb-3 text-muted"></i>
                                <p class="mb-0">No attendance logs available for this month.</p>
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
