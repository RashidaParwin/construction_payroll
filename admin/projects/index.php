<?php
$page_title = "Project Management";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Project.php';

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
                $name = trim($_POST['project_name']);
                $location = trim($_POST['location']);
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'] ?: null;
                $status = $_POST['status'];

                if (empty($name) || empty($location) || empty($start_date) || empty($status)) {
                    $error = "Required fields cannot be empty.";
                } else {
                    try {
                        Project::create($name, $location, $start_date, $end_date, $status);
                        header("Location: index.php?msg=Project created successfully");
                        exit();
                    } catch (Exception $e) {
                        $error = "Error: " . $e->getMessage();
                    }
                }
            } elseif ($_POST['action'] === 'update') {
                $id = (int)$_POST['id'];
                $name = trim($_POST['project_name']);
                $location = trim($_POST['location']);
                $start_date = $_POST['start_date'];
                $end_date = $_POST['end_date'] ?: null;
                $status = $_POST['status'];

                if (empty($name) || empty($location) || empty($start_date) || empty($status)) {
                    $error = "Required fields cannot be empty.";
                } else {
                    try {
                        Project::update($id, $name, $location, $start_date, $end_date, $status);
                        header("Location: index.php?msg=Project updated successfully");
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
        Project::delete($delete_id);
        header("Location: index.php?msg=Project deleted successfully");
        exit();
    } catch (Exception $e) {
        $error = "Unable to delete project. It may be linked to active labourers.";
    }
}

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
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-building text-primary me-2"></i>Project List</h5>
        <button type="button" class="btn btn-primary rounded-3 btn-sm" data-bs-toggle="modal" data-bs-target="#addProjModal">
            <i class="fas fa-plus me-1"></i> Add Project
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Project Name</th>
                        <th>Location</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($projects) > 0): ?>
                        <?php foreach ($projects as $proj): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?php echo FormatHelper::escape($proj['project_name']); ?></td>
                                <td><?php echo FormatHelper::escape($proj['location']); ?></td>
                                <td><?php echo FormatHelper::date($proj['start_date']); ?></td>
                                <td><?php echo FormatHelper::date($proj['end_date']); ?></td>
                                <td>
                                    <?php 
                                    $badge = 'bg-secondary';
                                    if ($proj['status'] === 'Active') $badge = 'bg-success';
                                    elseif ($proj['status'] === 'Pending') $badge = 'bg-warning text-dark';
                                    ?>
                                    <span class="badge <?php echo $badge; ?>"><?php echo $proj['status']; ?></span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 me-2 edit-proj-btn" 
                                            data-id="<?php echo $proj['id']; ?>"
                                            data-name="<?php echo FormatHelper::escape($proj['project_name']); ?>"
                                            data-loc="<?php echo FormatHelper::escape($proj['location']); ?>"
                                            data-start="<?php echo $proj['start_date']; ?>"
                                            data-end="<?php echo $proj['end_date']; ?>"
                                            data-status="<?php echo $proj['status']; ?>"
                                            data-bs-toggle="modal" data-bs-target="#editProjModal">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <a href="index.php?delete=<?php echo $proj['id']; ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Are you sure you want to delete this project?');">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">No projects registered.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Proj Modal -->
<div class="modal fade" id="addProjModal" tabindex="-1" aria-labelledby="addProjModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="addProjModalLabel">Add Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Project Name</label>
                        <input type="text" name="project_name" class="form-control" required placeholder="e.g. City Center Plaza">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Location</label>
                        <input type="text" name="location" class="form-control" required placeholder="e.g. Colombo 03">
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Start Date</label>
                            <input type="date" name="start_date" class="form-control" required>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">End Date (Optional)</label>
                            <input type="date" name="end_date" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Pending">Pending</option>
                            <option value="Active">Active</option>
                            <option value="Completed">Completed</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3">Add Project</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Proj Modal -->
<div class="modal fade" id="editProjModal" tabindex="-1" aria-labelledby="editProjModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="id" id="edit_proj_id">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="editProjModalLabel">Edit Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Project Name</label>
                        <input type="text" name="project_name" id="edit_proj_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Location</label>
                        <input type="text" name="location" id="edit_proj_loc" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Start Date</label>
                            <input type="date" name="start_date" id="edit_proj_start" class="form-control" required>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">End Date (Optional)</label>
                            <input type="date" name="end_date" id="edit_proj_end" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Status</label>
                        <select name="status" id="edit_proj_status" class="form-select" required>
                            <option value="Pending">Pending</option>
                            <option value="Active">Active</option>
                            <option value="Completed">Completed</option>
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
    const editButtons = document.querySelectorAll(".edit-proj-btn");
    editButtons.forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("edit_proj_id").value = this.dataset.id;
            document.getElementById("edit_proj_name").value = this.dataset.name;
            document.getElementById("edit_proj_loc").value = this.dataset.loc;
            document.getElementById("edit_proj_start").value = this.dataset.start;
            document.getElementById("edit_proj_end").value = this.dataset.end || '';
            document.getElementById("edit_proj_status").value = this.dataset.status;
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
