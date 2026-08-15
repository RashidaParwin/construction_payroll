<?php
$page_title = "Deductions Management";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Employee.php';
require_once __DIR__ . '/../../models/Deduction.php';

AuthHelper::requireRoles(['Admin', 'HR Manager']);

$msg = $_GET['msg'] ?? null;
$error = null;

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!AuthHelper::validateCsrfToken($csrf_token)) {
        $error = "CSRF verification failed.";
    } else {
        if (isset($_POST['action'])) {
            if ($_POST['action'] === 'create') {
                $employee_id = (int)$_POST['employee_id'];
                $type = $_POST['type'];
                $amount = (float)$_POST['amount'];
                $month = $_POST['month'];

                if (empty($employee_id) || empty($type) || $amount <= 0 || empty($month)) {
                    $error = "Please fill in all details with valid values.";
                } else {
                    try {
                        Deduction::create($employee_id, $type, $amount, $month);
                        header("Location: index.php?msg=Deduction record created successfully");
                        exit();
                    } catch (Exception $e) {
                        $error = "Error: " . $e->getMessage();
                    }
                }
            } elseif ($_POST['action'] === 'update') {
                $id = (int)$_POST['id'];
                $employee_id = (int)$_POST['employee_id'];
                $type = $_POST['type'];
                $amount = (float)$_POST['amount'];
                $month = $_POST['month'];

                if (empty($employee_id) || empty($type) || $amount <= 0 || empty($month)) {
                    $error = "Please fill in all details with valid values.";
                } else {
                    try {
                        Deduction::update($id, $employee_id, $type, $amount, $month);
                        header("Location: index.php?msg=Deduction record updated successfully");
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
        Deduction::delete($delete_id);
        header("Location: index.php?msg=Deduction record deleted successfully");
        exit();
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$deductions = Deduction::getAll();
$employees = Employee::getAll();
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

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-minus-circle text-danger me-2"></i>Employee Deductions Log</h5>
        <button type="button" class="btn btn-primary rounded-3 btn-sm" data-bs-toggle="modal" data-bs-target="#addDeductionModal">
            <i class="fas fa-plus me-1"></i> Add Deduction Record
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Employee Name</th>
                        <th>Deduction Type</th>
                        <th>Amount</th>
                        <th>Month</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($deductions) > 0): ?>
                        <?php foreach ($deductions as $ded): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?php echo FormatHelper::escape($ded['emp_code']); ?></td>
                                <td class="fw-bold"><?php echo FormatHelper::escape($ded['employee_name']); ?></td>
                                <td><span class="badge bg-light text-dark border"><?php echo $ded['type']; ?></span></td>
                                <td class="text-danger fw-semibold"><?php echo FormatHelper::currency($ded['amount']); ?></td>
                                <td><?php echo FormatHelper::month($ded['month']); ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 me-2 edit-ded-btn" 
                                            data-id="<?php echo $ded['id']; ?>"
                                            data-emp="<?php echo $ded['employee_id']; ?>"
                                            data-type="<?php echo $ded['type']; ?>"
                                            data-amount="<?php echo $ded['amount']; ?>"
                                            data-month="<?php echo $ded['month']; ?>"
                                            data-bs-toggle="modal" data-bs-target="#editDeductionModal">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <a href="index.php?delete=<?php echo $ded['id']; ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Are you sure you want to delete this deduction record?');">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">No deduction records registered.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Deduction Modal -->
<div class="modal fade" id="addDeductionModal" tabindex="-1" aria-labelledby="addDeductionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="addDeductionModalLabel">Log Deduction Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Select Employee</label>
                        <select name="employee_id" class="form-select" required>
                            <option value="">Choose Employee...</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>"><?php echo FormatHelper::escape($emp['name']); ?> (<?php echo $emp['employee_id']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Deduction Type</label>
                        <select name="type" class="form-select" required>
                            <option value="">Select Category...</option>
                            <option value="EPF">EPF</option>
                            <option value="Loan">Loan</option>
                            <option value="Advance Salary">Advance Salary</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Amount (Rs.)</label>
                            <input type="number" name="amount" step="100.00" class="form-control" placeholder="e.g. 3000" required>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Target Month</label>
                            <input type="month" name="month" class="form-control" value="<?php echo date('Y-m'); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3">Log Deduction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Deduction Modal -->
<div class="modal fade" id="editDeductionModal" tabindex="-1" aria-labelledby="editDeductionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="id" id="edit_ded_id">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="editDeductionModalLabel">Modify Deduction Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Select Employee</label>
                        <select name="employee_id" id="edit_ded_emp" class="form-select" required>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>"><?php echo FormatHelper::escape($emp['name']); ?> (<?php echo $emp['employee_id']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Deduction Type</label>
                        <select name="type" id="edit_ded_type" class="form-select" required>
                            <option value="EPF">EPF</option>
                            <option value="Loan">Loan</option>
                            <option value="Advance Salary">Advance Salary</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Amount (Rs.)</label>
                            <input type="number" name="amount" id="edit_ded_amount" step="100.00" class="form-control" required>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Target Month</label>
                            <input type="month" name="month" id="edit_ded_month" class="form-control" required>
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
    const editButtons = document.querySelectorAll(".edit-ded-btn");
    editButtons.forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("edit_ded_id").value = this.dataset.id;
            document.getElementById("edit_ded_emp").value = this.dataset.emp;
            document.getElementById("edit_ded_type").value = this.dataset.type;
            document.getElementById("edit_ded_amount").value = this.dataset.amount;
            document.getElementById("edit_ded_month").value = this.dataset.month;
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
