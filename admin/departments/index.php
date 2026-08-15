<?php
$page_title = "Department Management";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Department.php';

AuthHelper::requireRoles(['Admin']);

$error = null;
$msg = $_GET['msg'] ?? null;

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $csrf_token = $_POST['csrf_token'] ?? '';
        if (!AuthHelper::validateCsrfToken($csrf_token)) {
            $error = "CSRF verification failed.";
        } else {
            if ($_POST['action'] === 'create') {
                $name = trim($_POST['department_name']);
                $description = trim($_POST['description']);
                $ot_multiplier = (float)($_POST['ot_multiplier'] ?? 1.50);
                $work_start_time = $_POST['work_start_time'] ?? '08:30:00';
                $late_fine = (float)($_POST['late_fine'] ?? 0.00);

                if (empty($name)) {
                    $error = "Department name is required.";
                } else {
                    try {
                        Department::create($name, $description, $ot_multiplier, $work_start_time, $late_fine);
                        header("Location: index.php?msg=Department created successfully");
                        exit();
                    } catch (Exception $e) {
                        $error = "Error: " . $e->getMessage();
                    }
                }
            } elseif ($_POST['action'] === 'update') {
                $id = (int)$_POST['id'];
                $name = trim($_POST['department_name']);
                $description = trim($_POST['description']);
                $ot_multiplier = (float)($_POST['ot_multiplier'] ?? 1.50);
                $work_start_time = $_POST['work_start_time'] ?? '08:30:00';
                $late_fine = (float)($_POST['late_fine'] ?? 0.00);

                if (empty($name)) {
                    $error = "Department name cannot be empty.";
                } else {
                    try {
                        Department::update($id, $name, $description, $ot_multiplier, $work_start_time, $late_fine);
                        header("Location: index.php?msg=Department updated successfully");
                        exit();
                    } catch (Exception $e) {
                        $error = "Error: " . $e->getMessage();
                    }
                }
            }
        }
    }
}

// Handle Delete via GET
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        Department::delete($delete_id);
        header("Location: index.php?msg=Department deleted successfully");
        exit();
    } catch (Exception $e) {
        $error = "Unable to delete department. It may be linked to active employees.";
    }
}

$departments = Department::getAll();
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
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-sitemap text-primary me-2"></i>Department List</h5>
        <button type="button" class="btn btn-primary rounded-3 btn-sm" data-bs-toggle="modal" data-bs-target="#addDeptModal">
            <i class="fas fa-plus me-1"></i> Add Department
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th style="width: 20%;">Department Name</th>
                        <th style="width: 25%;">Description</th>
                        <th style="width: 15%;">OT Multiplier</th>
                        <th style="width: 15%;">Shift Start</th>
                        <th style="width: 10%;">Late Fine</th>
                        <th style="width: 15%;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($departments) > 0): ?>
                        <?php foreach ($departments as $dept): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?php echo FormatHelper::escape($dept['department_name']); ?></td>
                                <td class="text-secondary"><?php echo FormatHelper::escape($dept['description']); ?></td>
                                <td class="fw-bold text-primary"><?php echo number_format($dept['ot_multiplier'], 2); ?>x</td>
                                <td><?php echo FormatHelper::time($dept['work_start_time']); ?></td>
                                <td class="text-danger fw-bold"><?php echo FormatHelper::currency($dept['late_fine']); ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 me-2 edit-dept-btn" 
                                             data-id="<?php echo $dept['id']; ?>"
                                             data-name="<?php echo FormatHelper::escape($dept['department_name']); ?>"
                                             data-desc="<?php echo FormatHelper::escape($dept['description']); ?>"
                                             data-multiplier="<?php echo $dept['ot_multiplier']; ?>"
                                             data-start="<?php echo $dept['work_start_time']; ?>"
                                             data-fine="<?php echo $dept['late_fine']; ?>"
                                             data-bs-toggle="modal" data-bs-target="#editDeptModal">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <a href="index.php?delete=<?php echo $dept['id']; ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Are you sure you want to delete this department?');">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-secondary py-5">No departments registered.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Dept Modal -->
<div class="modal fade" id="addDeptModal" tabindex="-1" aria-labelledby="addDeptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="addDeptModalLabel">Add Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Department Name</label>
                        <input type="text" name="department_name" class="form-control" required placeholder="e.g. Electrical">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Brief details about the department operations..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Overtime Multiplier Rate (x)</label>
                        <input type="number" name="ot_multiplier" step="0.05" min="1.00" max="3.00" class="form-control" value="1.50" required>
                        <small class="text-muted">Overtime wage = (Basic Hourly Rate) × Multiplier.</small>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label small fw-semibold text-secondary">Shift Start Time</label>
                            <input type="time" name="work_start_time" class="form-control" value="08:30" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label small fw-semibold text-secondary">Late Fine Amount (Rs.)</label>
                            <input type="number" name="late_fine" step="1.00" min="0.00" class="form-control" value="0.00" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3">Add Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Dept Modal -->
<div class="modal fade" id="editDeptModal" tabindex="-1" aria-labelledby="editDeptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="id" id="edit_dept_id">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="editDeptModalLabel">Edit Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Department Name</label>
                        <input type="text" name="department_name" id="edit_dept_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Description</label>
                        <textarea name="description" id="edit_dept_desc" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Overtime Multiplier Rate (x)</label>
                        <input type="number" name="ot_multiplier" id="edit_dept_multiplier" step="0.05" min="1.00" max="3.00" class="form-control" required>
                        <small class="text-muted">Overtime wage = (Basic Hourly Rate) × Multiplier.</small>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label small fw-semibold text-secondary">Shift Start Time</label>
                            <input type="time" name="work_start_time" id="edit_dept_start" class="form-control" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label small fw-semibold text-secondary">Late Fine Amount (Rs.)</label>
                            <input type="number" name="late_fine" id="edit_dept_fine" step="1.00" min="0.00" class="form-control" required>
                        </div>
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
    const editButtons = document.querySelectorAll(".edit-dept-btn");
    editButtons.forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("edit_dept_id").value = this.dataset.id;
            document.getElementById("edit_dept_name").value = this.dataset.name;
            document.getElementById("edit_dept_desc").value = this.dataset.desc;
            document.getElementById("edit_dept_multiplier").value = this.dataset.multiplier;
            document.getElementById("edit_dept_start").value = this.dataset.start;
            document.getElementById("edit_dept_fine").value = this.dataset.fine;
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
