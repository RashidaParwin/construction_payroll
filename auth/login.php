<?php
$page_title = "Login";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../controllers/AuthController.php';

// Redirect if already logged in
if (AuthHelper::isLoggedIn()) {
    AuthHelper::redirectToDashboard();
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = AuthController::handleLogin();
}

$csrf_token = AuthHelper::generateCsrfToken();
?>
<?php
// Include Animate.css CDN for animations
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" integrity="sha512-bJ3W2O1BM+zfK1rVZDzxXASOjI6NshprppnwLGD1dzcgX6hZ6//YvD/MpFQ9UQ3vQ/6I8Rk2hPQneVowPpU5g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
<style>
/* Gradient background animation */
body {
  background: linear-gradient(135deg, #0ea5e9, #6366f1, #a855f7);
  background-size: 600% 600%;
  animation: gradientShift 12s ease infinite;
}
@keyframes gradientShift {
  0% {background-position: 0% 50%;}
  50% {background-position: 100% 50%;}
  100% {background-position: 0% 50%;}
}
/* Card fade‑in animation */
.login-card {
  animation: fadeInUp 1s ease both;
}
@keyframes fadeInUp {
  from {opacity: 0; transform: translateY(30px);}
  to {opacity: 1; transform: translateY(0);}
}
</style>
<div class="container d-flex align-items-center justify-content-center" style="min-height: 90vh;">
    <div class="card shadow-lg border-0 rounded-4 login-card" style="max-width: 440px; width: 100%;">
        <div class="card-body p-5">
            <div class="text-center mb-4 animate__animated animate__pulse animate__infinite infinite">
                <div class="d-inline-flex align-items-center justify-content-center bg-info bg-opacity-10 text-info rounded-circle mb-3" style="width: 72px; height: 72px;">
                    <i class="fas fa-hard-hat fa-2x"></i>
                </div>
                <h3 class="fw-bold text-dark">ConstruPay</h3>
                <p class="text-secondary small">Construction Payroll Management System</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?php echo FormatHelper::escape($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold text-secondary">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-envelope text-muted"></i></span>
                        <input type="email" class="form-control border-start-0" id="email" name="email" required placeholder="email@company.com">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label small fw-semibold text-secondary">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-lock text-muted"></i></span>
                        <input type="password" class="form-control border-start-0" id="password" name="password" required placeholder="••••••••">
                    </div>
                </div>

                <button type="submit" class="btn btn-info w-100 py-2.5 text-white fw-semibold rounded-3 shadow-sm" style="background-image: linear-gradient(to right, #0ea5e9, #0d9488); border: none;">
                    <i class="fas fa-sign-in-alt me-1"></i> Sign In
                </button>
            </form>
        </div>
    </div>
</div>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>
