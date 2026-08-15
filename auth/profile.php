<?php
$page_title = "My Profile Settings";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../controllers/AuthController.php';

// Safe check: User must be logged in to view profile (handled in header.php, but double checking here)
if (!AuthHelper::isLoggedIn()) {
    header("Location: /construction_payroll/auth/login.php");
    exit();
}

$msg = $_GET['msg'] ?? null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = AuthController::handleChangePassword();
}

$user_id = $_SESSION['user_id'];
$name = $_SESSION['user_name'];
$email = $_SESSION['user_email'];
$role = $_SESSION['user_role'];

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

<div class="row g-4 justify-content-center">
    <!-- User Profile Settings Card -->
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-user-circle text-primary me-2"></i>Account Profile Details</h5>
            </div>
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 60px; height: 60px; font-size: 1.8rem;">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0 text-dark"><?php echo FormatHelper::escape($name); ?></h4>
                        <span class="badge bg-secondary"><?php echo FormatHelper::escape($role); ?> Account</span>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <span class="text-secondary small fw-bold d-block">Email Address</span>
                        <span class="text-dark fw-semibold"><?php echo FormatHelper::escape($email); ?></span>
                    </div>
                    <div class="col-12">
                        <span class="text-secondary small fw-bold d-block">Account Status</span>
                        <span class="badge bg-success bg-opacity-10 text-success"><i class="fas fa-check-circle me-1"></i>Active</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white border-bottom p-3">
                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-key text-danger me-2"></i>Update Account Password</h5>
            </div>
            <div class="card-body p-4">
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required placeholder="Enter current password">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">New Password</label>
                        <input type="password" name="new_password" class="form-control" required placeholder="Minimum 6 characters">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required placeholder="Repeat new password">
                    </div>
                    
                    <button type="submit" class="btn btn-danger w-100 rounded-3">Change Account Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
