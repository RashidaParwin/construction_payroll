<?php
$page_title = "Employee Management";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Employee.php';

AuthHelper::requireRoles(['Admin', 'HR Manager']);

$msg = $_GET['msg'] ?? null;
$error = $_GET['error'] ?? null;

// Handle Delete via GET
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        Employee::delete($delete_id);
        header("Location: index.php?msg=Employee deleted successfully");
        exit();
    } catch (Exception $e) {
        $error = "Error deleting employee: " . $e->getMessage();
    }
}

$employees = Employee::getAll();

// Handle search filter locally in PHP
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $employees = array_filter($employees, function($emp) use ($search) {
        return stripos($emp['name'], $search) !== false || 
               stripos($emp['employee_id'], $search) !== false || 
               stripos($emp['NIC'], $search) !== false ||
               stripos($emp['position'], $search) !== false;
    });
}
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

<!-- Filters and Add -->
<div class="row g-3 mb-4 align-items-center">
    <div class="col-12 col-md-6 col-lg-4">
        <form method="GET" action="">
            <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Search by name, ID, NIC, or position..." value="<?php echo FormatHelper::escape($search); ?>">
                <button type="submit" class="btn btn-outline-secondary"><i class="fas fa-search"></i></button>
                <?php if ($search !== ''): ?>
                    <a href="index.php" class="btn btn-outline-danger"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <div class="col-12 col-md-auto ms-md-auto">
        <a href="create.php" class="btn btn-primary rounded-3"><i class="fas fa-plus me-1"></i> Add New Employee</a>
    </div>
</div>

<!-- Employees Card Table -->
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-user-tie text-primary me-2"></i>Permanent Employees</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Position</th>
                        <th>Basic Salary</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($employees) > 0): ?>
                        <?php foreach ($employees as $emp): ?>
                            <tr>
                                <td>
                                    <?php if ($emp['photo']): ?>
                                        <img src="<?php echo $emp['photo']; ?>" class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            <i class="fas fa-user-tie"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold text-dark"><?php echo FormatHelper::escape($emp['employee_id']); ?></td>
                                <td class="fw-bold"><?php echo FormatHelper::escape($emp['name']); ?></td>
                                <td><?php echo FormatHelper::escape($emp['department_name']); ?></td>
                                <td><?php echo FormatHelper::escape($emp['position']); ?></td>
                                <td><?php echo FormatHelper::currency($emp['basic_salary']); ?></td>
                                <td>
                                    <?php 
                                    $status_badge = 'bg-secondary';
                                    if ($emp['status'] === 'Active') $status_badge = 'bg-success';
                                    elseif ($emp['status'] === 'Suspended') $status_badge = 'bg-warning text-dark';
                                    ?>
                                    <span class="badge <?php echo $status_badge; ?>"><?php echo $emp['status']; ?></span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-info rounded-3 me-2 view-profile-btn" 
                                            data-id="<?php echo $emp['id']; ?>"
                                            data-code="<?php echo FormatHelper::escape($emp['employee_id']); ?>"
                                            data-name="<?php echo FormatHelper::escape($emp['name']); ?>"
                                            data-nic="<?php echo FormatHelper::escape($emp['NIC']); ?>"
                                            data-gender="<?php echo FormatHelper::escape($emp['gender']); ?>"
                                            data-dob="<?php echo FormatHelper::date($emp['date_of_birth']); ?>"
                                            data-phone="<?php echo FormatHelper::escape($emp['phone']); ?>"
                                            data-email="<?php echo FormatHelper::escape($emp['email']); ?>"
                                            data-address="<?php echo FormatHelper::escape($emp['address']); ?>"
                                            data-dept="<?php echo FormatHelper::escape($emp['department_name']); ?>"
                                            data-pos="<?php echo FormatHelper::escape($emp['position']); ?>"
                                            data-join="<?php echo FormatHelper::date($emp['join_date']); ?>"
                                            data-salary="<?php echo FormatHelper::currency($emp['basic_salary']); ?>"
                                            data-bank="<?php echo FormatHelper::escape($emp['bank_account']); ?>"
                                            data-status="<?php echo $emp['status']; ?>"
                                            data-photo="<?php echo $emp['photo'] ?: ''; ?>"
                                            data-bs-toggle="modal" data-bs-target="#viewProfileModal">
                                        <i class="fas fa-eye"></i> View Profile
                                    </button>
                                    <a href="edit.php?id=<?php echo $emp['id']; ?>" class="btn btn-sm btn-outline-secondary rounded-3 me-2">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="index.php?delete=<?php echo $emp['id']; ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Are you sure you want to delete this employee record? This will also remove portal logins.');">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-5">No employees found matching the filters.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Profile Modal -->
<div class="modal fade" id="viewProfileModal" tabindex="-1" aria-labelledby="viewProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="viewProfileModalLabel">Employee Profile Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row align-items-center mb-4 border-bottom pb-4">
                    <div class="col-auto">
                        <img src="" id="prof_img" class="rounded-circle profile-avatar" alt="Avatar" style="width: 90px; height: 90px;">
                        <div id="prof_placeholder" class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 90px; height: 90px; font-size: 2rem;">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    </div>
                    <div class="col">
                        <h4 class="fw-bold mb-1 text-dark" id="prof_name"></h4>
                        <p class="text-secondary mb-1" id="prof_pos_dept"></p>
                        <span class="badge" id="prof_status"></span>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <p class="mb-1 text-secondary small fw-bold">Employee ID</p>
                        <p class="text-dark fw-semibold" id="prof_id_val"></p>
                    </div>
                    <div class="col-12 col-md-6">
                        <p class="mb-1 text-secondary small fw-bold">NIC Number</p>
                        <p class="text-dark fw-semibold" id="prof_nic"></p>
                    </div>
                    <div class="col-12 col-md-6">
                        <p class="mb-1 text-secondary small fw-bold">Gender</p>
                        <p class="text-dark fw-semibold" id="prof_gender"></p>
                    </div>
                    <div class="col-12 col-md-6">
                        <p class="mb-1 text-secondary small fw-bold">Date of Birth</p>
                        <p class="text-dark fw-semibold" id="prof_dob"></p>
                    </div>
                    <div class="col-12 col-md-6">
                        <p class="mb-1 text-secondary small fw-bold">Phone Number</p>
                        <p class="text-dark fw-semibold" id="prof_phone"></p>
                    </div>
                    <div class="col-12 col-md-6">
                        <p class="mb-1 text-secondary small fw-bold">Email Address</p>
                        <p class="text-dark fw-semibold" id="prof_email"></p>
                    </div>
                    <div class="col-12 col-md-6">
                        <p class="mb-1 text-secondary small fw-bold">Date of Joining</p>
                        <p class="text-dark fw-semibold" id="prof_join"></p>
                    </div>
                    <div class="col-12 col-md-6">
                        <p class="mb-1 text-secondary small fw-bold">Basic Salary</p>
                        <p class="text-dark fw-semibold text-primary" id="prof_salary"></p>
                    </div>
                    <div class="col-12 col-md-6">
                        <p class="mb-1 text-secondary small fw-bold">Bank Account Number</p>
                        <p class="text-dark fw-semibold" id="prof_bank"></p>
                    </div>
                    <div class="col-12">
                        <p class="mb-1 text-secondary small fw-bold">Residential Address</p>
                        <p class="text-dark fw-semibold" id="prof_address"></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Close Profile</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const viewButtons = document.querySelectorAll(".view-profile-btn");
    viewButtons.forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("prof_name").textContent = this.dataset.name;
            document.getElementById("prof_pos_dept").textContent = this.dataset.pos + " | " + this.dataset.dept;
            document.getElementById("prof_id_val").textContent = this.dataset.code;
            document.getElementById("prof_nic").textContent = this.dataset.nic;
            document.getElementById("prof_gender").textContent = this.dataset.gender;
            document.getElementById("prof_dob").textContent = this.dataset.dob;
            document.getElementById("prof_phone").textContent = this.dataset.phone;
            document.getElementById("prof_email").textContent = this.dataset.email;
            document.getElementById("prof_join").textContent = this.dataset.join;
            document.getElementById("prof_salary").textContent = this.dataset.salary;
            document.getElementById("prof_bank").textContent = this.dataset.bank;
            document.getElementById("prof_address").textContent = this.dataset.address;

            // Handle status badge
            const statusBadge = document.getElementById("prof_status");
            statusBadge.textContent = this.dataset.status;
            statusBadge.className = "badge";
            if (this.dataset.status === 'Active') {
                statusBadge.classList.add("bg-success");
            } else if (this.dataset.status === 'Suspended') {
                statusBadge.classList.add("bg-warning", "text-dark");
            } else {
                statusBadge.classList.add("bg-secondary");
            }

            // Handle image/avatar rendering
            const img = document.getElementById("prof_img");
            const placeholder = document.getElementById("prof_placeholder");
            if (this.dataset.photo) {
                img.src = this.dataset.photo;
                img.style.display = "block";
                placeholder.style.display = "none";
            } else {
                img.style.display = "none";
                placeholder.style.display = "flex";
            }
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
