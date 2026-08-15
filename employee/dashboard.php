<?php
$page_title = "Employee Portal Dashboard";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/Attendance.php';
require_once __DIR__ . '/../models/Leave.php';
require_once __DIR__ . '/../models/Advance.php';
require_once __DIR__ . '/../controllers/AttendanceController.php';

AuthHelper::requireRoles(['Employee']);

$msg = $_GET['msg'] ?? null;
$error = $_GET['error'] ?? null;

$user_id = $_SESSION['user_id'];
$emp = Employee::getByUserId($user_id);

if (!$emp) {
    die("Employee profile record not found. Contact administrator.");
}

// Handle self-clock actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clock_action'])) {
    $error = AttendanceController::handleSelfClock();
}

$month = date('Y-m');
$att_summary = Attendance::getEmployeeAttendanceSummary($emp['id'], $month);

// Get today's attendance record
$today_attendance = Attendance::getEmployeeAttendanceByDate($emp['id'], date('Y-m-d'));

// Get recent leave and advance request stats
$leaves = Leave::getByEmployeeId($emp['id']);
$advances = Advance::getByEmployeeId($emp['id']);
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

<div class="row g-4 mb-4">
    <!-- Welcome banner -->
    <div class="col-12">
        <div class="card border-0 bg-primary text-white rounded-3 shadow-sm overflow-hidden position-relative">
            <div class="card-body p-4 p-md-5 position-relative z-1">
                <h2 class="fw-bold mb-2">Welcome Back, <?php echo FormatHelper::escape($emp['name']); ?>!</h2>
                <p class="mb-0 opacity-75">Access your attendance sheets, submit leave requests, request salary advances, and view your monthly payslips.</p>
            </div>
            <div class="position-absolute end-0 bottom-0 opacity-10 p-5 d-none d-md-block" style="font-size: 8rem;">
                <i class="fas fa-user-shield"></i>
            </div>
        </div>
    </div>

    <!-- Quick stats overview -->
    <div class="col-12 col-md-3">
        <a href="attendance.php" class="text-decoration-none">
            <div class="card border-0 shadow-sm rounded-3 h-100 hover-card p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary small fw-bold text-uppercase mb-1">Days Present</h6>
                        <h3 class="mb-0 fw-bold text-success"><?php echo $att_summary['Present']; ?></h3>
                    </div>
                    <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle">
                        <i class="fas fa-calendar-check fa-lg"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-12 col-md-3">
        <a href="leaves.php" class="text-decoration-none">
            <div class="card border-0 shadow-sm rounded-3 h-100 hover-card p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary small fw-bold text-uppercase mb-1">Leave Requests</h6>
                        <h3 class="mb-0 fw-bold text-warning"><?php echo count($leaves); ?></h3>
                    </div>
                    <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-circle">
                        <i class="fas fa-plane-departure fa-lg"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-12 col-md-3">
        <a href="advances.php" class="text-decoration-none">
            <div class="card border-0 shadow-sm rounded-3 h-100 hover-card p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary small fw-bold text-uppercase mb-1">Salary Advances</h6>
                        <h3 class="mb-0 fw-bold text-info"><?php echo count($advances); ?></h3>
                    </div>
                    <div class="bg-info bg-opacity-10 text-info p-3 rounded-circle">
                        <i class="fas fa-hand-holding-usd fa-lg"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="col-12 col-md-3">
        <a href="payroll.php" class="text-decoration-none">
            <div class="card border-0 shadow-sm rounded-3 h-100 hover-card p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary small fw-bold text-uppercase mb-1">Pay Grade</h6>
                        <h5 class="mb-0 fw-bold text-primary text-truncate"><?php echo FormatHelper::currency($emp['basic_salary']); ?></h5>
                    </div>
                    <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle">
                        <i class="fas fa-file-invoice-dollar fa-lg"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Full Profile Details -->
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-id-card text-primary me-2"></i>My Profile Details</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-12 col-md-4 text-center border-end-md pb-4 pb-md-0">
                        <?php if ($emp['photo']): ?>
                            <img src="<?php echo $emp['photo']; ?>" class="rounded-circle border p-1 mb-3" style="width: 120px; height: 120px; object-fit: cover;">
                        <?php else: ?>
                            <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 120px; height: 120px; font-size: 3rem;">
                                <i class="fas fa-user-tie"></i>
                            </div>
                        <?php endif; ?>
                        <h4 class="fw-bold mb-1 text-dark"><?php echo FormatHelper::escape($emp['name']); ?></h4>
                        <span class="badge bg-success bg-opacity-10 text-success badge-custom"><?php echo FormatHelper::escape($emp['status']); ?> Staff</span>
                    </div>

                    <div class="col-12 col-md-8 ps-md-4">
                        <div class="row g-3">
                            <div class="col-6">
                                <span class="text-secondary small fw-bold d-block">Employee Code</span>
                                <span class="text-dark fw-semibold"><?php echo FormatHelper::escape($emp['employee_id']); ?></span>
                            </div>
                            <div class="col-6">
                                <span class="text-secondary small fw-bold d-block">Department</span>
                                <span class="text-dark fw-semibold"><?php echo FormatHelper::escape($emp['department_name']); ?></span>
                            </div>
                            <div class="col-6">
                                <span class="text-secondary small fw-bold d-block">Position</span>
                                <span class="text-dark fw-semibold"><?php echo FormatHelper::escape($emp['position']); ?></span>
                            </div>
                            <div class="col-6">
                                <span class="text-secondary small fw-bold d-block">Date of Joining</span>
                                <span class="text-dark fw-semibold"><?php echo FormatHelper::date($emp['join_date']); ?></span>
                            </div>
                            <div class="col-6">
                                <span class="text-secondary small fw-bold d-block">NIC Number</span>
                                <span class="text-dark fw-semibold"><?php echo FormatHelper::escape($emp['NIC']); ?></span>
                            </div>
                            <div class="col-6">
                                <span class="text-secondary small fw-bold d-block">Gender</span>
                                <span class="text-dark fw-semibold"><?php echo FormatHelper::escape($emp['gender']); ?></span>
                            </div>
                            <div class="col-6">
                                <span class="text-secondary small fw-bold d-block">Phone</span>
                                <span class="text-dark fw-semibold"><?php echo FormatHelper::escape($emp['phone']); ?></span>
                            </div>
                            <div class="col-6">
                                <span class="text-secondary small fw-bold d-block">Email</span>
                                <span class="text-dark fw-semibold"><?php echo FormatHelper::escape($emp['email']); ?></span>
                            </div>
                            <div class="col-12">
                                <span class="text-secondary small fw-bold d-block">Residential Address</span>
                                <span class="text-dark fw-semibold"><?php echo FormatHelper::escape($emp['address']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column (Financial & Bank details) -->
    <div class="col-12 col-lg-4">
        <!-- Attendance Clock Widget -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-user-clock text-primary me-2"></i>Daily Attendance Clock</h5>
            </div>
            <div class="card-body p-4 text-center">
                <p class="text-secondary small mb-3">Today is <strong><?php echo date('d M Y'); ?></strong></p>
                
                <?php if (!$today_attendance): ?>
                    <!-- Not Clocked In yet -->
                    <div class="alert alert-warning border-0 small mb-3">
                        <i class="fas fa-exclamation-triangle me-1"></i> You haven't clocked in today yet.
                    </div>
                    <form action="" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="employee_id" value="<?php echo $emp['id']; ?>">
                        <input type="hidden" name="clock_action" value="clock_in">
                        <button type="submit" class="btn btn-success btn-lg w-100 rounded-3 shadow-sm py-3 fw-bold">
                            <i class="fas fa-sign-in-alt me-2"></i> CLOCK IN NOW
                        </button>
                    </form>
                <?php elseif (empty($today_attendance['check_out'])): ?>
                    <!-- Clocked In, waiting to Clock Out -->
                    <div class="alert alert-success border-0 small mb-3">
                        <i class="fas fa-check-circle me-1"></i> Clocked In today at <strong><?php echo FormatHelper::time($today_attendance['check_in']); ?></strong>
                    </div>
                    <form action="" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="employee_id" value="<?php echo $emp['id']; ?>">
                        <input type="hidden" name="clock_action" value="clock_out">
                        <button type="submit" class="btn btn-warning btn-lg w-100 rounded-3 shadow-sm py-3 fw-bold">
                            <i class="fas fa-sign-out-alt me-2"></i> CLOCK OUT NOW
                        </button>
                    </form>
                <?php else: ?>
                    <!-- Fully Clocked Out -->
                    <div class="p-3 bg-light rounded-3">
                        <h6 class="text-success fw-bold mb-2"><i class="fas fa-check-double me-1"></i>Shift Completed</h6>
                        <span class="small text-secondary d-block">Clock In: <strong><?php echo FormatHelper::time($today_attendance['check_in']); ?></strong></span>
                        <span class="small text-secondary d-block">Clock Out: <strong><?php echo FormatHelper::time($today_attendance['check_out']); ?></strong></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-university text-primary me-2"></i>Bank & Salary Info</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-4">
                    <span class="text-secondary small fw-bold d-block mb-1">Basic monthly salary</span>
                    <h3 class="text-primary fw-bold mb-0"><?php echo FormatHelper::currency($emp['basic_salary']); ?></h3>
                    <small class="text-muted">Calculated on calendar month with statutory additions & deductions.</small>
                </div>

                <hr>

                <div class="mt-4">
                    <span class="text-secondary small fw-bold d-block mb-2">Registered Bank Account</span>
                    <div class="p-3 bg-light rounded-3 d-flex align-items-center">
                        <div class="text-primary me-3" style="font-size: 1.5rem;">
                            <i class="fas fa-university"></i>
                        </div>
                        <div>
                            <span class="text-secondary small d-block">Direct Deposit Account Number</span>
                            <span class="text-dark fw-bold"><?php echo FormatHelper::escape($emp['bank_account']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include_once __DIR__ . '/../modules/chatbot/chatbot_widget.php';
require_once __DIR__ . '/../includes/footer.php';
?>
