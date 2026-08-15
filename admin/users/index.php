<?php
$page_title = "User Accounts Management";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Department.php';
require_once __DIR__ . '/../../models/Project.php';
require_once __DIR__ . '/../../models/Employee.php';
require_once __DIR__ . '/../../models/Labourer.php';

AuthHelper::requireRoles(['Admin']);

$error = null;
$msg = $_GET['msg'] ?? null;

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $csrf_token = $_POST['csrf_token'] ?? '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            $error = "CSRF security check failed.";
        } else {
            if ($_POST['action'] === 'create') {
                $name = trim($_POST['name']);
                $email = trim($_POST['email']);
                $password = $_POST['password'];
                $role = $_POST['role'];
                $status = $_POST['status'] ?? 'Active';

                if (empty($name) || empty($email) || empty($password) || empty($role)) {
                    $error = "All fields are required for new accounts.";
                } elseif (User::getByEmail($email)) {
                    $error = "An account with this email already exists.";
                } else {
                    try {
                        if ($role === 'Employee') {
                            // File upload setup
                            $photoPath = null;
                            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                                $uploadDir = __DIR__ . '/../../uploads/';
                                if (!is_dir($uploadDir)) {
                                    mkdir($uploadDir, 0777, true);
                                }
                                $fileExtension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                                $fileName = uniqid('emp_', true) . '.' . $fileExtension;
                                $photoPath = '/construction_payroll/uploads/' . $fileName;
                                move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $fileName);
                            }

                            $data = [
                                'employee_id' => trim($_POST['employee_id']),
                                'name' => $name,
                                'NIC' => trim($_POST['NIC']),
                                'gender' => $_POST['gender'],
                                'date_of_birth' => $_POST['date_of_birth'],
                                'phone' => trim($_POST['phone']),
                                'email' => $email,
                                'address' => trim($_POST['address']),
                                'department_id' => $_POST['department_id'],
                                'position' => trim($_POST['position']),
                                'join_date' => $_POST['join_date'],
                                'basic_salary' => (float)$_POST['basic_salary'],
                                'bank_account' => trim($_POST['bank_account']),
                                'status' => $status,
                                'portal_access' => 1,
                                'password' => $password,
                                'photo' => $photoPath
                            ];
                            Employee::create($data);
                        } elseif ($role === 'Labourer') {
                            $data = [
                                'labour_id' => trim($_POST['labour_id']),
                                'name' => $name,
                                'NIC' => trim($_POST['NIC']),
                                'phone' => trim($_POST['phone']),
                                'job_type' => $_POST['job_type'],
                                'daily_rate' => (float)$_POST['daily_rate'],
                                'assigned_project_id' => !empty($_POST['assigned_project_id']) ? $_POST['assigned_project_id'] : null,
                                'status' => $status,
                                'portal_access' => 1,
                                'password' => $password,
                                'email' => $email
                            ];
                            Labourer::create($data);
                        } else {
                            User::create($name, $email, $password, $role, $status);
                        }
                        header("Location: index.php?msg=User created successfully");
                        exit();
                    } catch (Exception $e) {
                        $error = "Error creating user: " . $e->getMessage();
                    }
                }
            } elseif ($_POST['action'] === 'update') {
                $id = (int)$_POST['id'];
                $name = trim($_POST['name']);
                $email = trim($_POST['email']);
                $password = $_POST['password'] ?: null; // Optional password update
                $role = $_POST['role'];
                $status = $_POST['status'];

                $existing = User::getByEmail($email);
                if (empty($name) || empty($email) || empty($role)) {
                    $error = "Required fields cannot be empty.";
                } elseif ($existing && $existing['id'] !== $id) {
                    $error = "An account with this email already exists.";
                } else {
                    try {
                        User::update($id, $name, $email, $role, $status, $password);

                        // Sync name to linked employee or labourer record
                        $sync_db = Database::connect();
                        $sync_stmt = $sync_db->prepare("UPDATE employees SET name = :name WHERE user_id = :uid");
                        $sync_stmt->execute([':name' => $name, ':uid' => $id]);
                        $sync_stmt = $sync_db->prepare("UPDATE labourers SET name = :name WHERE user_id = :uid");
                        $sync_stmt->execute([':name' => $name, ':uid' => $id]);

                        header("Location: index.php?msg=User updated successfully");
                        exit();
                    } catch (Exception $e) {
                        $error = "Error updating user: " . $e->getMessage();
                    }
                }
            }
        }
    }
}

// Handle Delete Action via GET query string for ease
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    // Prevent self deletion
    if ($delete_id === $_SESSION['user_id']) {
        $error = "You cannot delete your own logged-in account.";
    } else {
        try {
            User::delete($delete_id);
            header("Location: index.php?msg=User deleted successfully");
            exit();
        } catch (Exception $e) {
            $error = "Error deleting user: " . $e->getMessage();
        }
    }
}

$users = User::getAll();
$departments = Department::getAll();
$projects = Project::getAll();
$csrf_token = AuthHelper::generateCsrfToken();
?>

<!-- Alerts -->
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> <?php echo FormatHelper::escape($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($msg): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?php echo FormatHelper::escape($msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-users-cog text-primary me-2"></i>System User List</h5>
        <button type="button" class="btn btn-primary rounded-3 btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fas fa-plus me-1"></i> Add New User
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) > 0): ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="fw-bold"><?php echo FormatHelper::escape($user['name']); ?></td>
                                <td><?php echo FormatHelper::escape($user['email']); ?></td>
                                <td>
                                    <?php 
                                    $role_badge = 'bg-secondary';
                                    if ($user['role'] === 'Admin') $role_badge = 'bg-danger';
                                    elseif ($user['role'] === 'HR Manager') $role_badge = 'bg-primary';
                                    elseif ($user['role'] === 'Employee') $role_badge = 'bg-info text-white';
                                    elseif ($user['role'] === 'Labourer') $role_badge = 'bg-success';
                                    ?>
                                    <span class="badge <?php echo $role_badge; ?>"><?php echo $user['role']; ?></span>
                                </td>
                                <td>
                                    <?php if ($user['status'] === 'Active'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success badge-custom"><i class="fas fa-check-circle me-1"></i>Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger badge-custom"><i class="fas fa-times-circle me-1"></i>Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo FormatHelper::date($user['created_at']); ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 me-2 edit-user-btn" 
                                            data-id="<?php echo $user['id']; ?>"
                                            data-name="<?php echo FormatHelper::escape($user['name']); ?>"
                                            data-email="<?php echo FormatHelper::escape($user['email']); ?>"
                                            data-role="<?php echo $user['role']; ?>"
                                            data-status="<?php echo $user['status']; ?>"
                                            data-bs-toggle="modal" data-bs-target="#editUserModal">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                        <a href="index.php?delete=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Are you sure you want to delete this user?');">
                                            <i class="fas fa-trash-alt"></i> Delete
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">No user accounts found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="addUserModalLabel">Create New User Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Role</label>
                            <select name="role" id="add_role_select" class="form-select" required>
                                <option value="">Select Role</option>
                                <option value="Admin">Admin</option>
                                <option value="HR Manager">HR Manager</option>
                                <option value="Employee">Employee</option>
                                <option value="Labourer">Labourer</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Full Name</label>
                            <input type="text" name="name" class="form-control" required placeholder="John Doe">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Email Address</label>
                            <input type="email" name="email" class="form-control" required placeholder="john@company.com">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Password</label>
                            <input type="password" name="password" class="form-control" required placeholder="••••••••">
                        </div>
                    </div>

                    <!-- Employee specific fields container -->
                    <div id="employee_fields_container" class="d-none border-top pt-3 mt-3">
                        <h6 class="fw-bold text-secondary mb-3"><i class="fas fa-id-card me-2"></i>Employee Profile Details</h6>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Employee Code / ID</label>
                                <input type="text" name="employee_id" class="form-control" placeholder="e.g. EMP002" required disabled>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">NIC Number</label>
                                <input type="text" name="NIC" class="form-control" placeholder="National Identity Card No" required disabled>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Gender</label>
                                <select name="gender" class="form-select" required disabled>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Date of Birth</label>
                                <input type="date" name="date_of_birth" class="form-control" required disabled>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Phone Number</label>
                                <input type="text" name="phone" class="form-control" placeholder="e.g. +94771234567" required disabled>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Department</label>
                                <select name="department_id" class="form-select" required disabled>
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo $dept['id']; ?>"><?php echo FormatHelper::escape($dept['department_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Position / Designation</label>
                                <input type="text" name="position" class="form-control" placeholder="e.g. Supervisor" required disabled>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Date of Joining</label>
                                <input type="date" name="join_date" class="form-control" required disabled>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Basic Salary (Rs.)</label>
                                <input type="number" name="basic_salary" step="0.01" class="form-control" placeholder="e.g. 50000.00" required disabled>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold text-secondary">Bank Account Number</label>
                                <input type="text" name="bank_account" class="form-control" placeholder="Bank and account details..." required disabled>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold text-secondary">Profile Photograph</label>
                                <input type="file" name="photo" class="form-control" accept="image/*" disabled>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-secondary">Residential Address</label>
                                <textarea name="address" class="form-control" rows="2" placeholder="Full home address details..." required disabled></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Labourer specific fields container -->
                    <div id="labourer_fields_container" class="d-none border-top pt-3 mt-3">
                        <h6 class="fw-bold text-secondary mb-3"><i class="fas fa-hard-hat me-2"></i>Labourer Profile Details</h6>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Labour ID / Code</label>
                                <input type="text" name="labour_id" class="form-control" placeholder="e.g. LAB001" required disabled>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">NIC Number</label>
                                <input type="text" name="NIC" class="form-control" placeholder="NIC Number" required disabled>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Phone Number</label>
                                <input type="text" name="phone" class="form-control" placeholder="e.g. +94771234567" required disabled>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Job Type / Skill</label>
                                <select name="job_type" class="form-select" required disabled>
                                    <option value="">Select Job Type</option>
                                    <option value="Mason">Mason</option>
                                    <option value="Helper">Helper</option>
                                    <option value="Carpenter">Carpenter</option>
                                    <option value="Electrician">Electrician</option>
                                    <option value="Plumber">Plumber</option>
                                    <option value="Supervisor">Supervisor</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Daily Rate (Rs.)</label>
                                <input type="number" name="daily_rate" step="0.01" class="form-control" placeholder="e.g. 2500.00" required disabled>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold text-secondary">Assigned Project</label>
                                <select name="assigned_project_id" class="form-select" disabled>
                                    <option value="">Not Assigned</option>
                                    <?php foreach ($projects as $proj): ?>
                                        <option value="<?php echo $proj['id']; ?>"><?php echo FormatHelper::escape($proj['project_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="id" id="edit_user_id">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="editUserModalLabel">Modify User Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Full Name</label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Email Address</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Password (Leave blank to keep current)</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Role</label>
                        <select name="role" id="edit_role" class="form-select" required>
                            <option value="Admin">Admin</option>
                            <option value="HR Manager">HR Manager</option>
                            <option value="Employee">Employee</option>
                            <option value="Labourer">Labourer</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Status</label>
                        <select name="status" id="edit_status" class="form-select" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const editButtons = document.querySelectorAll(".edit-user-btn");
    editButtons.forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("edit_user_id").value = this.dataset.id;
            document.getElementById("edit_name").value = this.dataset.name;
            document.getElementById("edit_email").value = this.dataset.email;
            document.getElementById("edit_role").value = this.dataset.role;
            document.getElementById("edit_status").value = this.dataset.status;
        });
    });

    const roleSelect = document.getElementById("add_role_select");
    const empContainer = document.getElementById("employee_fields_container");
    const labContainer = document.getElementById("labourer_fields_container");

    roleSelect.addEventListener("change", function() {
        const val = this.value;
        if (val === 'Employee') {
            empContainer.classList.remove("d-none");
            labContainer.classList.add("d-none");
            
            empContainer.querySelectorAll("input, select, textarea").forEach(el => el.removeAttribute("disabled"));
            labContainer.querySelectorAll("input, select, textarea").forEach(el => el.setAttribute("disabled", "disabled"));
        } else if (val === 'Labourer') {
            labContainer.classList.remove("d-none");
            empContainer.classList.add("d-none");
            
            labContainer.querySelectorAll("input, select, textarea").forEach(el => el.removeAttribute("disabled"));
            empContainer.querySelectorAll("input, select, textarea").forEach(el => el.setAttribute("disabled", "disabled"));
        } else {
            empContainer.classList.add("d-none");
            labContainer.classList.add("d-none");
            
            empContainer.querySelectorAll("input, select, textarea").forEach(el => el.setAttribute("disabled", "disabled"));
            labContainer.querySelectorAll("input, select, textarea").forEach(el => el.setAttribute("disabled", "disabled"));
        }
    });
});
</script>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
