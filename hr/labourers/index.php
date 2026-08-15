<?php
$page_title = "Labourer Management";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Labourer.php';
require_once __DIR__ . '/../../models/Project.php';
require_once __DIR__ . '/../../controllers/LabourerController.php';

AuthHelper::requireRoles(['Admin', 'HR Manager']);

$error = null;
$msg = $_GET['msg'] ?? null;

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create') {
            $error = LabourerController::handleCreate();
        } elseif ($_POST['action'] === 'update') {
            $id = (int)$_POST['id'];
            $error = LabourerController::handleUpdate($id);
        }
    }
}

// Handle Delete via GET
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        Labourer::delete($delete_id);
        header("Location: index.php?msg=Labourer deleted successfully");
        exit();
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$labourers = Labourer::getAll();
$projects = Project::getAll();

// Search filter
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $labourers = array_filter($labourers, function($lab) use ($search) {
        return stripos($lab['name'], $search) !== false || 
               stripos($lab['labour_id'], $search) !== false || 
               stripos($lab['NIC'], $search) !== false ||
               stripos($lab['job_type'], $search) !== false;
    });
}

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

<!-- Filters and Add -->
<div class="row g-3 mb-4 align-items-center">
    <div class="col-12 col-md-6 col-lg-4">
        <form method="GET" action="">
            <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Search by name, ID, NIC, or job type..." value="<?php echo FormatHelper::escape($search); ?>">
                <button type="submit" class="btn btn-outline-secondary"><i class="fas fa-search"></i></button>
                <?php if ($search !== ''): ?>
                    <a href="index.php" class="btn btn-outline-danger"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <div class="col-12 col-md-auto ms-md-auto">
        <button type="button" class="btn btn-primary rounded-3" data-bs-toggle="modal" data-bs-target="#addLabourModal">
            <i class="fas fa-plus me-1"></i> Add Daily Labourer
        </button>
    </div>
</div>

<!-- Labourers List Card -->
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-users text-primary me-2"></i>Daily Labourers</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Labour ID</th>
                        <th>Name</th>
                        <th>NIC</th>
                        <th>Phone</th>
                        <th>Job Type</th>
                        <th>Daily Rate</th>
                        <th>Assigned Project</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($labourers) > 0): ?>
                        <?php foreach ($labourers as $lab): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?php echo FormatHelper::escape($lab['labour_id']); ?></td>
                                <td class="fw-bold"><?php echo FormatHelper::escape($lab['name']); ?></td>
                                <td><?php echo FormatHelper::escape($lab['NIC']); ?></td>
                                <td><?php echo FormatHelper::escape($lab['phone']); ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?php echo $lab['job_type']; ?></span>
                                </td>
                                <td><?php echo FormatHelper::currency($lab['daily_rate']); ?></td>
                                <td><?php echo $lab['project_name'] ? FormatHelper::escape($lab['project_name']) : '<span class="text-muted small">Not Assigned</span>'; ?></td>
                                <td>
                                    <?php if ($lab['status'] === 'Active'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success badge-custom">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger badge-custom">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 me-2 edit-labour-btn"
                                            data-id="<?php echo $lab['id']; ?>"
                                            data-code="<?php echo FormatHelper::escape($lab['labour_id']); ?>"
                                            data-name="<?php echo FormatHelper::escape($lab['name']); ?>"
                                            data-nic="<?php echo FormatHelper::escape($lab['NIC']); ?>"
                                            data-phone="<?php echo FormatHelper::escape($lab['phone']); ?>"
                                            data-type="<?php echo $lab['job_type']; ?>"
                                            data-rate="<?php echo $lab['daily_rate']; ?>"
                                            data-project="<?php echo $lab['assigned_project_id'] ?: ''; ?>"
                                            data-status="<?php echo $lab['status']; ?>"
                                            data-portal="<?php echo !empty($lab['user_id']) ? '1' : '0'; ?>"
                                            data-email="<?php echo !empty($lab['user_email']) ? FormatHelper::escape($lab['user_email']) : ''; ?>"
                                            data-bs-toggle="modal" data-bs-target="#editLabourModal">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <a href="index.php?delete=<?php echo $lab['id']; ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Are you sure you want to delete this labourer record?');">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-secondary py-5">No labourers registered.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Labour Modal -->
<div class="modal fade" id="addLabourModal" tabindex="-1" aria-labelledby="addLabourModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="addLabourModalLabel">Register Daily Labourer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Labour ID / Code</label>
                            <input type="text" name="labour_id" class="form-control" placeholder="e.g. LAB002" required>
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label small fw-semibold text-secondary">Full Name</label>
                            <input type="text" name="name" class="form-control" required placeholder="Full name">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold text-secondary">NIC Number</label>
                            <input type="text" name="NIC" class="form-control" required placeholder="Identity Card No">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Phone Number</label>
                            <input type="text" name="phone" class="form-control" required placeholder="Phone number">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Job Type</label>
                            <select name="job_type" class="form-select" required>
                                <option value="">Select Category</option>
                                <option value="Mason">Mason</option>
                                <option value="Carpenter">Carpenter</option>
                                <option value="Electrician">Electrician</option>
                                <option value="Helper">Helper</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Daily Wage Rate (Rs.)</label>
                            <select name="daily_rate" class="form-select" required>
                                <option value="">Select Rate</option>
                                <option value="1500.00">1500.00</option>
                                <option value="2000.00">2000.00</option>
                                <option value="2500.00">2500.00</option>
                                <option value="3000.00">3000.00</option>
                                <option value="3500.00">3500.00</option>
                                <option value="4000.00">4000.00</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Assigned Project</label>
                            <select name="assigned_project_id" class="form-select">
                                <option value="">Select Project (Optional)</option>
                                <?php foreach ($projects as $proj): ?>
                                    <option value="<?php echo $proj['id']; ?>"><?php echo FormatHelper::escape($proj['project_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                        
                        <!-- Portal Settings -->
                        <div class="col-12 border-top pt-3 mt-3">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="portalAddSwitch" name="portal_access" value="1">
                                <label class="form-check-label fw-semibold text-dark" for="portalAddSwitch">Enable Portal Access</label>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-6 d-none" id="portalAddFields">
                            <label class="form-label small fw-semibold text-secondary">Login Email (Optional)</label>
                            <input type="email" name="email" class="form-control" placeholder="Defaults to labourid@company.com">
                        </div>
                        <div class="col-12 col-md-6 d-none" id="portalAddPassField">
                            <label class="form-label small fw-semibold text-secondary">Portal Password</label>
                            <input type="password" name="password" id="portalAddPass" class="form-control" placeholder="••••••••">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3">Register Labourer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Labour Modal -->
<div class="modal fade" id="editLabourModal" tabindex="-1" aria-labelledby="editLabourModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="id" id="edit_lab_id">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="editLabourModalLabel">Modify Labourer Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold text-secondary">Labour ID / Code</label>
                            <input type="text" id="edit_lab_code" class="form-control bg-light" readonly>
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label small fw-semibold text-secondary">Full Name</label>
                            <input type="text" name="name" id="edit_lab_name" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold text-secondary">NIC Number</label>
                            <input type="text" name="NIC" id="edit_lab_nic" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Phone Number</label>
                            <input type="text" name="phone" id="edit_lab_phone" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Job Type</label>
                            <select name="job_type" id="edit_lab_type" class="form-select" required>
                                <option value="Mason">Mason</option>
                                <option value="Carpenter">Carpenter</option>
                                <option value="Electrician">Electrician</option>
                                <option value="Helper">Helper</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Daily Wage Rate (Rs.)</label>
                            <select name="daily_rate" id="edit_lab_rate" class="form-select" required>
                                <option value="">Select Rate</option>
                                <option value="1500.00">1500.00</option>
                                <option value="2000.00">2000.00</option>
                                <option value="2500.00">2500.00</option>
                                <option value="3000.00">3000.00</option>
                                <option value="3500.00">3500.00</option>
                                <option value="4000.00">4000.00</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Assigned Project</label>
                            <select name="assigned_project_id" id="edit_lab_project" class="form-select">
                                <option value="">Select Project (Optional)</option>
                                <?php foreach ($projects as $proj): ?>
                                    <option value="<?php echo $proj['id']; ?>"><?php echo FormatHelper::escape($proj['project_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Status</label>
                            <select name="status" id="edit_lab_status" class="form-select" required>
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                        
                        <!-- Portal Settings -->
                        <div class="col-12 border-top pt-3 mt-3">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="portalEditSwitch" name="portal_access" value="1">
                                <label class="form-check-label fw-semibold text-dark" for="portalEditSwitch">Enable Portal Access</label>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-6 d-none" id="portalEditFields">
                            <label class="form-label small fw-semibold text-secondary">Login Email</label>
                            <input type="email" name="email" id="edit_lab_email" class="form-control" placeholder="labourid@company.com">
                        </div>
                        <div class="col-12 col-md-6 d-none" id="portalEditPassField">
                            <label class="form-label small fw-semibold text-secondary">Password (Leave blank to keep current)</label>
                            <input type="password" name="password" id="portalEditPass" class="form-control" placeholder="••••••••">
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
    // Portal switch toggles for Add
    const portalAddSwitch = document.getElementById("portalAddSwitch");
    const portalAddFields = document.getElementById("portalAddFields");
    const portalAddPassField = document.getElementById("portalAddPassField");
    const portalAddPass = document.getElementById("portalAddPass");

    portalAddSwitch.addEventListener("change", function() {
        if (this.checked) {
            portalAddFields.classList.remove("d-none");
            portalAddPassField.classList.remove("d-none");
            portalAddPass.setAttribute("required", "required");
        } else {
            portalAddFields.classList.add("d-none");
            portalAddPassField.classList.add("d-none");
            portalAddPass.removeAttribute("required");
            portalAddPass.value = "";
        }
    });

    // Portal switch toggles for Edit
    const portalEditSwitch = document.getElementById("portalEditSwitch");
    const portalEditFields = document.getElementById("portalEditFields");
    const portalEditPassField = document.getElementById("portalEditPassField");

    portalEditSwitch.addEventListener("change", function() {
        if (this.checked) {
            portalEditFields.classList.remove("d-none");
            portalEditPassField.classList.remove("d-none");
        } else {
            portalEditFields.classList.add("d-none");
            portalEditPassField.classList.add("d-none");
        }
    });

    // Set Edit form values
    const editButtons = document.querySelectorAll(".edit-labour-btn");
    editButtons.forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("edit_lab_id").value = this.dataset.id;
            document.getElementById("edit_lab_code").value = this.dataset.code;
            document.getElementById("edit_lab_name").value = this.dataset.name;
            document.getElementById("edit_lab_nic").value = this.dataset.nic;
            document.getElementById("edit_lab_phone").value = this.dataset.phone;
            document.getElementById("edit_lab_type").value = this.dataset.type;
            document.getElementById("edit_lab_rate").value = this.dataset.rate;
            document.getElementById("edit_lab_project").value = this.dataset.project;
            document.getElementById("edit_lab_status").value = this.dataset.status;
            
            const isPortal = this.dataset.portal === '1';
            portalEditSwitch.checked = isPortal;
            document.getElementById("edit_lab_email").value = this.dataset.email;
            
            if (isPortal) {
                portalEditFields.classList.remove("d-none");
                portalEditPassField.classList.remove("d-none");
            } else {
                portalEditFields.classList.add("d-none");
                portalEditPassField.classList.add("d-none");
            }
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
