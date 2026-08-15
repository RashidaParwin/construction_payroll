<?php
$page_title = "Labourer Dashboard";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../models/Labourer.php';
require_once __DIR__ . '/../models/Attendance.php';

AuthHelper::requireRoles(['Labourer']);

$user_id = $_SESSION['user_id'];
$labour = Labourer::getByUserId($user_id);

if (!$labour) {
    die("Labourer profile record not found. Contact administrator.");
}

$month = date('Y-m');
$working_days = Attendance::getLabourWorkingDays($labour['id'], $month);
$late_fines = Attendance::getLabourLateFines($labour['id'], $month);

// Fetch last payment
$db = Database::connect();
$stmt = $db->prepare("SELECT * FROM labour_payments WHERE labour_id = :labour_id ORDER BY month DESC LIMIT 1");
$stmt->execute([':labour_id' => $labour['id']]);
$last_payment = $stmt->fetch();
$last_pay_amt = $last_payment ? $last_payment['total_payment'] : 0.00;
?>

<!-- Welcome Banner -->
<div class="alert alert-info border-0 shadow-sm rounded-3 p-4 mb-4" style="background-image: linear-gradient(135deg, #e0f2fe, #ccfbf1); color: #0369a1;">
    <h4 class="fw-bold mb-1"><i class="fas fa-hard-hat me-2 text-info"></i>Welcome back, <?php echo FormatHelper::escape($labour['name']); ?>!</h4>
    <p class="mb-0 small">Keep track of your site assignments, working days, and wage payment records here.</p>
</div>

<!-- Stats Dashboard Widgets -->
<div class="row g-3 mb-4">
    <!-- Daily Rate -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 rounded-3 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold">Daily Wage Rate</span>
                    <h3 class="fw-bold text-dark mt-1 mb-0"><?php echo FormatHelper::currency($labour['daily_rate']); ?></h3>
                </div>
                <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3">
                    <i class="fas fa-money-bill-wave fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Working Days -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 rounded-3 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold">Days Worked (<?php echo date('M'); ?>)</span>
                    <h3 class="fw-bold text-success mt-1 mb-0"><?php echo $working_days; ?> Days</h3>
                </div>
                <div class="bg-success bg-opacity-10 text-success rounded-3 p-3">
                    <i class="fas fa-calendar-check fa-lg"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Late Deductions -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 rounded-3 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold">Late Deductions</span>
                    <h3 class="fw-bold text-danger mt-1 mb-0"><?php echo FormatHelper::currency($late_fines); ?></h3>
                </div>
                <div class="bg-danger bg-opacity-10 text-danger rounded-3 p-3">
                    <i class="fas fa-minus-circle fa-lg"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Last Payment -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 rounded-3 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold">Last Payment</span>
                    <h3 class="fw-bold text-info mt-1 mb-0"><?php echo FormatHelper::currency($last_pay_amt); ?></h3>
                </div>
                <div class="bg-info bg-opacity-10 text-info rounded-3 p-3">
                    <i class="fas fa-hand-holding-usd fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Profile Info Column -->
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-user-circle text-primary me-2"></i>My Profile Details</h5>
            </div>
            <div class="card-body p-4 text-center">
                <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 100px; height: 100px; font-size: 2.5rem;">
                    <i class="fas fa-user"></i>
                </div>
                <h4 class="fw-bold mb-1 text-dark"><?php echo FormatHelper::escape($labour['name']); ?></h4>
                <p class="text-secondary small mb-2"><?php echo FormatHelper::escape($labour['job_type']); ?></p>
                <span class="badge bg-success bg-opacity-10 text-success badge-custom mb-3"><i class="fas fa-check-circle me-1"></i>Active Labourer</span>
                
                <hr>
                
                <div class="text-start g-2">
                    <div class="row mb-2">
                        <div class="col-5 text-secondary small fw-bold"><i class="fas fa-id-card me-2"></i>Labour ID:</div>
                        <div class="col-7 text-dark small fw-semibold"><?php echo FormatHelper::escape($labour['labour_id']); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-5 text-secondary small fw-bold"><i class="fas fa-fingerprint me-2"></i>NIC:</div>
                        <div class="col-7 text-dark small fw-semibold"><?php echo FormatHelper::escape($labour['NIC']); ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-5 text-secondary small fw-bold"><i class="fas fa-phone-alt me-2"></i>Phone:</div>
                        <div class="col-7 text-dark small fw-semibold"><?php echo FormatHelper::escape($labour['phone']); ?></div>
                    </div>
                    <div class="row mb-0">
                        <div class="col-5 text-secondary small fw-bold"><i class="fas fa-building me-2"></i>Project:</div>
                        <div class="col-7 text-dark small fw-semibold"><?php echo $labour['project_name'] ? FormatHelper::escape($labour['project_name']) : 'Not Assigned'; ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Site/Labor Rules Info -->
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-info-circle text-info me-2"></i>Wages Board & Site Work Guidelines</h5>
            </div>
            <div class="card-body p-4">
                <p class="text-secondary small">Your wage payments and working hours conform to the **Sri Lankan Wages Board decisions for the Building & Construction Trade**:</p>
                <div class="list-group list-group-flush">
                    <div class="list-group-item bg-transparent border-0 px-0 py-2 d-flex align-items-start">
                        <i class="fas fa-clock text-primary mt-1 me-3"></i>
                        <div>
                            <h6 class="mb-0 fw-bold text-dark">Standard Shift Duration</h6>
                            <small class="text-secondary">Standard working shift is 8 hours per day, excluding 1 hour lunch break (08:00 AM to 05:00 PM).</small>
                        </div>
                    </div>
                    <div class="list-group-item bg-transparent border-0 px-0 py-2 d-flex align-items-start">
                        <i class="fas fa-exclamation-triangle text-warning mt-1 me-3"></i>
                        <div>
                            <h6 class="mb-0 fw-bold text-dark">Lateness Deductions</h6>
                            <small class="text-secondary">Lateness past 08:00 AM is calculated to the minute. Proportional wage deductions are automatically applied to late clock-ins under the hourly wage formula: `(Daily Wage / 8) * Late Hours`.</small>
                        </div>
                    </div>
                    <div class="list-group-item bg-transparent border-0 px-0 py-2 d-flex align-items-start">
                        <i class="fas fa-hand-holding-usd text-success mt-1 me-3"></i>
                        <div>
                            <h6 class="mb-0 fw-bold text-dark">Wages Disbursements</h6>
                            <small class="text-secondary">Payments are processed monthly. Contact the site supervisor or HR manager for advance salary queries.</small>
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
