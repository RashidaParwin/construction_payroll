<?php
$page_title = "Edit Employee Details";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Department.php';
require_once __DIR__ . '/../../controllers/EmployeeController.php';

AuthHelper::requireRoles(['Admin', 'HR Manager']);

$id = (int)($_GET['id'] ?? 0);
$emp = Employee::getById($id);

if (!$emp) {
    header("Location: index.php?error=Employee record not found");
    exit();
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = EmployeeController::handleUpdate($id);
}

$departments = Department::getAll();
$csrf_token = AuthHelper::generateCsrfToken();
?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> <?php echo FormatHelper::escape($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-user-edit text-primary me-2"></i>Edit Employee Profile</h5>
    </div>
    <div class="card-body p-4">
        <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="row g-4 mb-4">
                <!-- Personal Info Section -->
                <div class="col-12"><h6 class="fw-bold text-secondary border-bottom pb-2">Personal Details</h6></div>
                
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Employee Code / ID</label>
                    <input type="text" class="form-control bg-light" value="<?php echo FormatHelper::escape($emp['employee_id']); ?>" readonly>
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label small fw-semibold text-secondary">Full Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo FormatHelper::escape($emp['name']); ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">NIC Number</label>
                    <input type="text" name="NIC" class="form-control" value="<?php echo FormatHelper::escape($emp['NIC']); ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Gender</label>
                    <select name="gender" class="form-select" required>
                        <option value="Male" <?php echo $emp['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo $emp['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo $emp['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Date of Birth</label>
                    <input type="date" name="date_of_birth" class="form-control" value="<?php echo $emp['date_of_birth']; ?>" required>
                </div>

                <!-- Contact details -->
                <div class="col-12"><h6 class="fw-bold text-secondary border-bottom pb-2 mt-2">Contact Details</h6></div>
                
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold text-secondary">Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?php echo FormatHelper::escape($emp['phone']); ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold text-secondary">Email Address</label>
                    <input type="email" name="email" class="form-control" value="<?php echo FormatHelper::escape($emp['email']); ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold text-secondary">Residential Address</label>
                    <textarea name="address" class="form-control" rows="2" required><?php echo FormatHelper::escape($emp['address']); ?></textarea>
                </div>

                <!-- Placement details -->
                <div class="col-12"><h6 class="fw-bold text-secondary border-bottom pb-2 mt-2">Placement & Financials</h6></div>
                
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Department</label>
                    <select name="department_id" class="form-select" required>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>" <?php echo $emp['department_id'] == $dept['id'] ? 'selected' : ''; ?>>
                                <?php echo FormatHelper::escape($dept['department_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Position / Designation</label>
                    <input type="text" name="position" class="form-control" value="<?php echo FormatHelper::escape($emp['position']); ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Date of Joining</label>
                    <input type="date" name="join_date" class="form-control" value="<?php echo $emp['join_date']; ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Basic Salary (Rs.)</label>
                    <input type="number" name="basic_salary" step="0.01" class="form-control" value="<?php echo $emp['basic_salary']; ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Bank Account Number</label>
                    <input type="text" name="bank_account" class="form-control" value="<?php echo FormatHelper::escape($emp['bank_account']); ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="Active" <?php echo $emp['status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo $emp['status'] === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="Suspended" <?php echo $emp['status'] === 'Suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold text-secondary">Profile Photograph</label>
                    <?php if ($emp['photo']): ?>
                        <div class="mb-2">
                            <img src="<?php echo $emp['photo']; ?>" class="rounded border p-1" style="width: 80px; height: 80px; object-fit: cover;">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                </div>

                <!-- Portal access details -->
                <div class="col-12"><h6 class="fw-bold text-secondary border-bottom pb-2 mt-2">Login Portal Settings</h6></div>
                
                <div class="col-12">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="portalAccessSwitch" name="portal_access" value="1" <?php echo !empty($emp['user_id']) ? 'checked' : ''; ?>>
                        <label class="form-check-label fw-semibold text-dark" for="portalAccessSwitch">Enable Employee Portal Access</label>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 <?php echo empty($emp['user_id']) ? 'd-none' : ''; ?>" id="passwordFieldGroup">
                    <label class="form-label small fw-semibold text-secondary">Account Password (Leave blank to keep current)</label>
                    <input type="password" name="password" id="portalPassword" class="form-control" placeholder="••••••••">
                    <small class="text-muted">The employee will use their email and this password to log in.</small>
                </div>
            </div>

            <!-- Action buttons -->
            <div class="border-top pt-3 d-flex justify-content-end">
                <a href="index.php" class="btn btn-secondary rounded-3 me-2">Cancel</a>
                <button type="submit" class="btn btn-primary rounded-3">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const portalSwitch = document.getElementById("portalAccessSwitch");
    const passwordGroup = document.getElementById("passwordFieldGroup");
    const passwordInput = document.getElementById("portalPassword");
    
    portalSwitch.addEventListener("change", function() {
        if (this.checked) {
            passwordGroup.classList.remove("d-none");
        } else {
            passwordGroup.classList.add("d-none");
            passwordInput.value = "";
        }
    });
});
</script>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
