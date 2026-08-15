<?php
$page_title = "My Attendance History";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/Attendance.php';

AuthHelper::requireRoles(['Employee']);

$user_id = $_SESSION['user_id'];
$emp = Employee::getByUserId($user_id);

if (!$emp) {
    die("Employee profile record not found.");
}

$month = $_GET['month'] ?? date('Y-m');
$attendance = Attendance::getEmployeeAttendance($emp['id'], $month);
$att_summary = Attendance::getEmployeeAttendanceSummary($emp['id'], $month);
?>

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-calendar-check text-success me-2"></i>My Attendance Sheets</h5>
        
        <!-- Month Filter Form -->
        <form method="GET" class="d-flex align-items-center gap-2">
            <input type="month" name="month" class="form-control form-control-sm" value="<?php echo FormatHelper::escape($month); ?>" onchange="this.form.submit()">
        </form>
    </div>
    
    <div class="card-body p-4">
        <!-- Attendance Stats Counters -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="p-3 bg-success bg-opacity-10 text-success rounded-3 text-center border border-success border-opacity-10">
                    <span class="small fw-semibold text-uppercase d-block mb-1">Present</span>
                    <h3 class="fw-bold mb-0"><?php echo $att_summary['Present']; ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 bg-warning bg-opacity-10 text-warning rounded-3 text-center border border-warning border-opacity-10 text-dark">
                    <span class="small fw-semibold text-uppercase d-block mb-1 text-warning-emphasis">On Leave</span>
                    <h3 class="fw-bold mb-0 text-warning-emphasis"><?php echo $att_summary['Leave']; ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-3 text-center border border-danger border-opacity-10">
                    <span class="small fw-semibold text-uppercase d-block mb-1">Absent</span>
                    <h3 class="fw-bold mb-0"><?php echo $att_summary['Absent']; ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 bg-info bg-opacity-10 text-info rounded-3 text-center border border-info border-opacity-10">
                    <span class="small fw-semibold text-uppercase d-block mb-1">Half Day</span>
                    <h3 class="fw-bold mb-0"><?php echo $att_summary['Half Day']; ?></h3>
                </div>
            </div>
        </div>

        <!-- Attendance Logs Table -->
        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Working Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($attendance) > 0): ?>
                        <?php foreach ($attendance as $att): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo FormatHelper::date($att['date']); ?></td>
                                <td class="text-secondary small"><?php echo date('l', strtotime($att['date'])); ?></td>
                                <td><?php echo $att['check_in'] ? FormatHelper::time($att['check_in']) : '<span class="text-muted">-</span>'; ?></td>
                                <td><?php echo $att['check_out'] ? FormatHelper::time($att['check_out']) : '<span class="text-muted">-</span>'; ?></td>
                                <td>
                                    <?php 
                                    $col = 'bg-secondary';
                                    if ($att['status'] === 'Present') $col = 'bg-success';
                                    elseif ($att['status'] === 'Leave') $col = 'bg-warning text-dark';
                                    elseif ($att['status'] === 'Absent') $col = 'bg-danger';
                                    elseif ($att['status'] === 'Half Day') $col = 'bg-info';
                                    ?>
                                    <span class="badge <?php echo $col; ?>"><?php echo $att['status']; ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-5">
                                <i class="fas fa-calendar-times fa-3x mb-3 text-muted"></i>
                                <p class="mb-0">No attendance records found for <?php echo date('F Y', strtotime($month . '-01')); ?>.</p>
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
