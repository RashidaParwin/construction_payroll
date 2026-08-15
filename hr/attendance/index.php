<?php
$page_title = "Employee Attendance Management";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Employee.php';
require_once __DIR__ . '/../../models/Attendance.php';
require_once __DIR__ . '/../../controllers/AttendanceController.php';

AuthHelper::requireRoles(['Admin', 'HR Manager']);

$msg = $_GET['msg'] ?? null;
$error = null;

$date = $_GET['date'] ?? date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = AttendanceController::handleMarkEmployee();
}

$employees = Employee::getAll();
$db = Database::connect();

// Fetch marked attendance for this date
$stmt = $db->prepare("SELECT * FROM attendance WHERE date = :date");
$stmt->execute([':date' => $date]);
$marked_rows = $stmt->fetchAll();
$marked_attendance = [];
foreach ($marked_rows as $row) {
    $marked_attendance[$row['employee_id']] = $row;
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

<!-- Quick Module Selector -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-auto">
        <a href="index.php" class="btn btn-primary rounded-3"><i class="fas fa-user-tie me-1"></i> Employee Attendance</a>
        <a href="labour.php" class="btn btn-outline-secondary rounded-3"><i class="fas fa-users me-1"></i> Labourer Attendance</a>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-calendar-check text-primary me-2"></i>Employee Attendance Date</h5>
        <form method="GET" action="" class="d-flex align-items-center gap-2">
            <input type="date" name="date" class="form-control form-control-sm rounded-3" value="<?php echo $date; ?>" onchange="this.form.submit()">
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle table-wide">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Position</th>
                        <th>Date</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Is Late?</th>
                        <th>Fine (Rs.)</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($employees) > 0): ?>
                        <?php foreach ($employees as $emp): 
                            $marked = $marked_attendance[$emp['id']] ?? null;
                            $status = $marked['status'] ?? 'Absent';
                            $check_in = $marked['check_in'] ?? '';
                            $check_out = $marked['check_out'] ?? '';
                            $is_late = $marked['is_late'] ?? 0;
                            $late_fine = $marked['late_fine'] ?? 0.00;
                        ?>
                            <tr class="attendance-row" data-work-start="<?php echo $emp['work_start_time'] ?? '08:30:00'; ?>" data-late-fine="<?php echo $emp['late_fine'] ?? '0.00'; ?>">
                                <td class="fw-bold text-dark"><?php echo FormatHelper::escape($emp['employee_id']); ?></td>
                                <td class="fw-bold"><?php echo FormatHelper::escape($emp['name']); ?></td>
                                <td><?php echo FormatHelper::escape($emp['position']); ?></td>
                                <td><?php echo FormatHelper::date($date); ?></td>
                                <td>
                                    <input type="time" name="check_in" class="form-control form-control-sm rounded-3 check-in-time" value="<?php echo $check_in; ?>" form="form_<?php echo $emp['id']; ?>">
                                </td>
                                <td>
                                    <input type="time" name="check_out" class="form-control form-control-sm rounded-3" value="<?php echo $check_out; ?>" form="form_<?php echo $emp['id']; ?>">
                                </td>
                                <td>
                                    <div class="form-check d-flex align-items-center justify-content-center">
                                        <input type="checkbox" name="is_late" class="form-check-input is-late-check" value="1" <?php echo $is_late ? 'checked' : ''; ?> form="form_<?php echo $emp['id']; ?>">
                                        <label class="form-check-label ms-1"></label>
                                    </div>
                                    <div class="late-duration text-danger small fw-bold text-center mt-1" style="font-size: 0.75rem;"></div>
                                </td>
                                <td>
                                    <input type="number" name="late_fine" class="form-control form-control-sm rounded-3 late-fine-input" style="width: 90px;" value="<?php echo number_format($late_fine, 2, '.', ''); ?>" step="1.00" min="0.00" form="form_<?php echo $emp['id']; ?>">
                                </td>
                                <td>
                                    <select name="status" class="form-select form-select-sm rounded-3 status-select" data-emp-id="<?php echo $emp['id']; ?>" required form="form_<?php echo $emp['id']; ?>">
                                        <option value="Present" <?php echo $status === 'Present' ? 'selected' : ''; ?>>Present</option>
                                        <option value="Absent" <?php echo $status === 'Absent' ? 'selected' : ''; ?>>Absent</option>
                                        <option value="Leave" <?php echo $status === 'Leave' ? 'selected' : ''; ?>>Leave</option>
                                        <option value="Half Day" <?php echo $status === 'Half Day' ? 'selected' : ''; ?>>Half Day</option>
                                    </select>
                                </td>
                                <td class="text-end">
                                    <button type="submit" class="btn btn-sm btn-success rounded-3 px-3" form="form_<?php echo $emp['id']; ?>"><i class="fas fa-save me-1"></i> Save</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center text-secondary py-5">No employees registered.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <!-- Hidden Forms associated with each row -->
        <?php foreach ($employees as $emp): ?>
            <form id="form_<?php echo $emp['id']; ?>" action="" method="POST" style="display: none;">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="employee_id" value="<?php echo $emp['id']; ?>">
                <input type="hidden" name="date" value="<?php echo $date; ?>">
            </form>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Status handler: disable inputs if absent/leave
    const statusSelects = document.querySelectorAll(".status-select");
    statusSelects.forEach(select => {
        select.addEventListener("change", function() {
            const row = this.closest("tr");
            const checkIn = row.querySelector("input[name='check_in']");
            const checkOut = row.querySelector("input[name='check_out']");
            const isLate = row.querySelector(".is-late-check");
            const lateFine = row.querySelector(".late-fine-input");
            
            if (this.value === 'Absent' || this.value === 'Leave') {
                checkIn.value = '';
                checkOut.value = '';
                checkIn.setAttribute('readonly', true);
                checkOut.setAttribute('readonly', true);
                isLate.checked = false;
                isLate.setAttribute('disabled', true);
                lateFine.value = '0.00';
                lateFine.setAttribute('readonly', true);
                row.querySelector(".late-duration").textContent = "";
            } else {
                checkIn.removeAttribute('readonly');
                checkOut.removeAttribute('readonly');
                isLate.removeAttribute('disabled');
                lateFine.removeAttribute('readonly');
            }
        });
        // trigger initial check
        select.dispatchEvent(new Event('change'));
    });

    // Auto-calculate Lateness on check_in change
    const checkInInputs = document.querySelectorAll(".check-in-time");
    checkInInputs.forEach(input => {
        input.addEventListener("input", function() {
            const row = this.closest("tr");
            const statusSelect = row.querySelector(".status-select");
            
            // Only auto-calc if marked present or half day
            if (statusSelect.value !== 'Present' && statusSelect.value !== 'Half Day') {
                return;
            }

            const checkInVal = this.value;
            if (!checkInVal) {
                row.querySelector(".is-late-check").checked = false;
                row.querySelector(".late-fine-input").value = "0.00";
                row.querySelector(".late-duration").textContent = "";
                return;
            }

            const workStart = row.dataset.workStart; // e.g. "08:30:00"
            const stdFine = parseFloat(row.dataset.lateFine);

            const [cHour, cMin] = checkInVal.split(':').map(Number);
            const [sHour, sMin] = workStart.split(':').map(Number);

            const checkInMins = cHour * 60 + cMin;
            const startMins = sHour * 60 + sMin;

            if (checkInMins > startMins) {
                const lateMins = checkInMins - startMins;
                row.querySelector(".is-late-check").checked = true;
                row.querySelector(".late-fine-input").value = stdFine.toFixed(2);
                
                let durText = lateMins + " mins late";
                if (lateMins >= 60) {
                    const hours = Math.floor(lateMins / 60);
                    const mins = lateMins % 60;
                    durText = hours + "h " + mins + "m late";
                }
                row.querySelector(".late-duration").textContent = durText;
            } else {
                row.querySelector(".is-late-check").checked = false;
                row.querySelector(".late-fine-input").value = "0.00";
                row.querySelector(".late-duration").textContent = "";
            }
        });

        // Trigger check on load if check-in is set and already late
        const row = input.closest("tr");
        const isLateCheck = row.querySelector(".is-late-check");
        if (input.value && isLateCheck.checked) {
            const workStart = row.dataset.workStart;
            const [cHour, cMin] = input.value.split(':').map(Number);
            const [sHour, sMin] = workStart.split(':').map(Number);
            const checkInMins = cHour * 60 + cMin;
            const startMins = sHour * 60 + sMin;
            if (checkInMins > startMins) {
                const lateMins = checkInMins - startMins;
                let durText = lateMins + " mins late";
                if (lateMins >= 60) {
                    const hours = Math.floor(lateMins / 60);
                    const mins = lateMins % 60;
                    durText = hours + "h " + mins + "m late";
                }
                row.querySelector(".late-duration").textContent = durText;
            }
        }
    });

    // Checkbox override handler
    const lateCheckboxes = document.querySelectorAll(".is-late-check");
    lateCheckboxes.forEach(chk => {
        chk.addEventListener("change", function() {
            const row = this.closest("tr");
            const lateFine = row.querySelector(".late-fine-input");
            const stdFine = parseFloat(row.dataset.lateFine);
            
            if (this.checked) {
                if (parseFloat(lateFine.value) === 0) {
                    lateFine.value = stdFine.toFixed(2);
                }
            } else {
                lateFine.value = "0.00";
                row.querySelector(".late-duration").textContent = "";
            }
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
