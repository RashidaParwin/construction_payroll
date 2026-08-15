<?php
$page_title = "Overtime Records Management";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Employee.php';
require_once __DIR__ . '/../../models/Overtime.php';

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
                $date = $_POST['date'];
                $hours = (float)$_POST['hours'];
                $rate = (float)$_POST['rate'];

                if (empty($employee_id) || empty($date) || $hours <= 0 || $rate <= 0) {
                    $error = "Please fill in all details with valid numbers.";
                } else {
                    try {
                        Overtime::create($employee_id, $date, $hours, $rate);
                        header("Location: index.php?msg=Overtime record created successfully");
                        exit();
                    } catch (Exception $e) {
                        $error = "Error: " . $e->getMessage();
                    }
                }
            } elseif ($_POST['action'] === 'update') {
                $id = (int)$_POST['id'];
                $employee_id = (int)$_POST['employee_id'];
                $date = $_POST['date'];
                $hours = (float)$_POST['hours'];
                $rate = (float)$_POST['rate'];

                if (empty($employee_id) || empty($date) || $hours <= 0 || $rate <= 0) {
                    $error = "Please fill in all details with valid numbers.";
                } else {
                    try {
                        Overtime::update($id, $employee_id, $date, $hours, $rate);
                        header("Location: index.php?msg=Overtime record updated successfully");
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
        Overtime::delete($delete_id);
        header("Location: index.php?msg=Overtime record deleted successfully");
        exit();
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$overtimes = Overtime::getAll();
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
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-business-time text-primary me-2"></i>Employee Overtime Records</h5>
        <button type="button" class="btn btn-primary rounded-3 btn-sm" data-bs-toggle="modal" data-bs-target="#addOTModal">
            <i class="fas fa-plus me-1"></i> Add Overtime Record
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Employee Name</th>
                        <th>Work Date</th>
                        <th>Overtime Hours</th>
                        <th>Hourly Rate</th>
                        <th>Total Amount</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($overtimes) > 0): ?>
                        <?php foreach ($overtimes as $ot): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?php echo FormatHelper::escape($ot['emp_code']); ?></td>
                                <td class="fw-bold"><?php echo FormatHelper::escape($ot['employee_name']); ?></td>
                                <td><?php echo FormatHelper::date($ot['date']); ?></td>
                                <td><?php echo number_format($ot['hours'], 2); ?> Hours</td>
                                <td><?php echo FormatHelper::currency($ot['rate']); ?></td>
                                <td class="text-primary fw-semibold"><?php echo FormatHelper::currency($ot['amount']); ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 me-2 edit-ot-btn" 
                                            data-id="<?php echo $ot['id']; ?>"
                                            data-emp="<?php echo $ot['employee_id']; ?>"
                                            data-date="<?php echo $ot['date']; ?>"
                                            data-hours="<?php echo $ot['hours']; ?>"
                                            data-rate="<?php echo $ot['rate']; ?>"
                                            data-bs-toggle="modal" data-bs-target="#editOTModal">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <a href="index.php?delete=<?php echo $ot['id']; ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Are you sure you want to delete this overtime record?');">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-5">No overtime records registered.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add OT Modal -->
<div class="modal fade" id="addOTModal" tabindex="-1" aria-labelledby="addOTModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="addOTModalLabel">Log Overtime Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Select Employee</label>
                        <select name="employee_id" id="add_ot_emp" class="form-select" required>
                            <option value="">Choose Employee...</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>" data-basic="<?php echo $emp['basic_salary']; ?>" data-multiplier="<?php echo $emp['ot_multiplier']; ?>"><?php echo FormatHelper::escape($emp['name']); ?> (<?php echo $emp['employee_id']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Work Date</label>
                        <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Overtime Hours</label>
                            <input type="number" name="hours" step="0.5" class="form-control" placeholder="e.g. 3.5" required>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Hourly Rate (Rs.)</label>
                            <input type="number" name="rate" id="add_ot_rate" step="1.00" class="form-control" placeholder="e.g. 500" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3">Log Overtime</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit OT Modal -->
<div class="modal fade" id="editOTModal" tabindex="-1" aria-labelledby="editOTModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="" method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="id" id="edit_ot_id">
                
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="editOTModalLabel">Modify Overtime Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Select Employee</label>
                        <select name="employee_id" id="edit_ot_emp" class="form-select" required>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>" data-basic="<?php echo $emp['basic_salary']; ?>" data-multiplier="<?php echo $emp['ot_multiplier']; ?>"><?php echo FormatHelper::escape($emp['name']); ?> (<?php echo $emp['employee_id']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Work Date</label>
                        <input type="date" name="date" id="edit_ot_date" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Overtime Hours</label>
                            <input type="number" name="hours" id="edit_ot_hours" step="0.5" class="form-control" required>
                        </div>
                        <div class="col mb-3">
                            <label class="form-label small fw-semibold text-secondary">Hourly Rate (Rs.)</label>
                            <input type="number" name="rate" id="edit_ot_rate" step="1.00" class="form-control" required>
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
    const editButtons = document.querySelectorAll(".edit-ot-btn");
    editButtons.forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("edit_ot_id").value = this.dataset.id;
            document.getElementById("edit_ot_emp").value = this.dataset.emp;
            document.getElementById("edit_ot_date").value = this.dataset.date;
            document.getElementById("edit_ot_hours").value = this.dataset.hours;
            document.getElementById("edit_ot_rate").value = this.dataset.rate;
        });
    });

    // Dynamic OT rate calculations based on department multiplier
    const addEmpSelect = document.getElementById("add_ot_emp");
    const addRateInput = document.getElementById("add_ot_rate");
    if (addEmpSelect && addRateInput) {
        addEmpSelect.addEventListener("change", function() {
            const opt = this.options[this.selectedIndex];
            const basic = parseFloat(opt.dataset.basic || 0);
            const mult = parseFloat(opt.dataset.multiplier || 0);
            if (basic > 0 && mult > 0) {
                // Hourly rate = (Basic / 200 hours per month) * department multiplier
                const calculatedRate = (basic / 200) * mult;
                addRateInput.value = Math.round(calculatedRate);
            } else {
                addRateInput.value = "";
            }
        });
    }

    const editEmpSelect = document.getElementById("edit_ot_emp");
    const editRateInput = document.getElementById("edit_ot_rate");
    if (editEmpSelect && editRateInput) {
        editEmpSelect.addEventListener("change", function() {
            const opt = this.options[this.selectedIndex];
            const basic = parseFloat(opt.dataset.basic || 0);
            const mult = parseFloat(opt.dataset.multiplier || 0);
            if (basic > 0 && mult > 0) {
                const calculatedRate = (basic / 200) * mult;
                editRateInput.value = Math.round(calculatedRate);
            }
        });
    }
});
</script>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
