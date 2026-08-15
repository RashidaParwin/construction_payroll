<?php
$page_title = "Labourer Attendance Management";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../models/Labourer.php';
require_once __DIR__ . '/../../models/Attendance.php';
require_once __DIR__ . '/../../controllers/AttendanceController.php';

AuthHelper::requireRoles(['Admin', 'HR Manager']);

$msg = $_GET['msg'] ?? null;
$error = null;

$date = $_GET['date'] ?? date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = AttendanceController::handleMarkLabour();
}

$labourers = Labourer::getAll();
$db = Database::connect();

// Fetch marked attendance for this date
$stmt = $db->prepare("SELECT * FROM labour_attendance WHERE date = :date");
$stmt->execute([':date' => $date]);
$marked_rows = $stmt->fetchAll();
$marked_attendance = [];
foreach ($marked_rows as $row) {
    $marked_attendance[$row['labour_id']] = $row;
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
        <a href="index.php" class="btn btn-outline-secondary rounded-3"><i class="fas fa-user-tie me-1"></i> Employee Attendance</a>
        <a href="labour.php" class="btn btn-primary rounded-3"><i class="fas fa-users me-1"></i> Labourer Attendance</a>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-3 mb-4">
    <form action="" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
        <input type="hidden" name="date" value="<?php echo $date; ?>">

        <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-users text-primary me-2"></i>Daily Labour Attendance Sheet</h5>
            <div class="d-flex align-items-center gap-2">
                <input type="date" name="date_select" class="form-control form-control-sm rounded-3" value="<?php echo $date; ?>" onchange="location.href='labour.php?date='+this.value">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 text-nowrap" id="markAllPresent">Mark All Present</button>
            </div>
        </div>
        
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle table-wide">
                    <thead>
                        <tr>
                            <th>Labour ID</th>
                            <th>Labourer Name</th>
                            <th>Job Category</th>
                            <th>Assigned Project</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Is Late?</th>
                            <th>Deduction (Rs.)</th>
                            <th class="text-center" style="width: 200px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($labourers) > 0): ?>
                            <?php foreach ($labourers as $lab): 
                                $marked = $marked_attendance[$lab['id']] ?? null;
                                $status = $marked['status'] ?? 'Absent';
                                $check_in = $marked['check_in'] ?? '';
                                $check_out = $marked['check_out'] ?? '';
                                $is_late = $marked['is_late'] ?? 0;
                                $late_fine = $marked['late_fine'] ?? 0.00;
                            ?>
                                <tr class="attendance-row" data-daily-rate="<?php echo $lab['daily_rate']; ?>">
                                    <td class="fw-bold text-dark"><?php echo FormatHelper::escape($lab['labour_id']); ?></td>
                                    <td class="fw-bold"><?php echo FormatHelper::escape($lab['name']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo $lab['job_type']; ?></span></td>
                                    <td><?php echo $lab['project_name'] ? FormatHelper::escape($lab['project_name']) : '<span class="text-muted small">Not Assigned</span>'; ?></td>
                                    <td>
                                        <input type="time" name="attendance[<?php echo $lab['id']; ?>][check_in]" class="form-control form-control-sm rounded-3 check-in-time" value="<?php echo $check_in; ?>">
                                    </td>
                                    <td>
                                        <input type="time" name="attendance[<?php echo $lab['id']; ?>][check_out]" class="form-control form-control-sm rounded-3" value="<?php echo $check_out; ?>">
                                    </td>
                                    <td>
                                        <div class="form-check d-flex align-items-center justify-content-center">
                                            <input class="form-check-input is-late-check" type="checkbox" name="attendance[<?php echo $lab['id']; ?>][is_late]" value="1" <?php echo $is_late ? 'checked' : ''; ?>>
                                        </div>
                                        <div class="late-duration text-danger small fw-bold text-center mt-1" style="font-size: 0.75rem;"></div>
                                    </td>
                                    <td>
                                        <input type="number" name="attendance[<?php echo $lab['id']; ?>][late_fine]" class="form-control form-control-sm rounded-3 late-fine-input" style="width: 90px;" value="<?php echo number_format($late_fine, 2, '.', ''); ?>" step="1.00" min="0.00">
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-3">
                                            <div class="form-check">
                                                <input class="form-check-input attendance-radio-present status-radio" type="radio" name="attendance[<?php echo $lab['id']; ?>][status]" id="pres_<?php echo $lab['id']; ?>" value="Present" <?php echo $status === 'Present' ? 'checked' : ''; ?>>
                                                <label class="form-check-label text-success fw-bold small" for="pres_<?php echo $lab['id']; ?>">Present</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input attendance-radio-absent status-radio" type="radio" name="attendance[<?php echo $lab['id']; ?>][status]" id="abs_<?php echo $lab['id']; ?>" value="Absent" <?php echo $status === 'Absent' ? 'checked' : ''; ?>>
                                                <label class="form-check-label text-danger fw-bold small" for="abs_<?php echo $lab['id']; ?>">Absent</label>
                                            </div>
                                        </div>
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
        <div class="card-footer bg-white border-top p-3 d-flex justify-content-end">
            <button type="submit" class="btn btn-primary rounded-3 px-4"><i class="fas fa-save me-1"></i> Save Attendance Sheet</button>
        </div>
    </form>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Mark All Present button
    const markAllPresentBtn = document.getElementById("markAllPresent");
    if (markAllPresentBtn) {
        markAllPresentBtn.addEventListener("click", function() {
            const presentRadios = document.querySelectorAll(".attendance-radio-present");
            presentRadios.forEach(radio => {
                radio.checked = true;
                radio.dispatchEvent(new Event('change'));
            });
        });
    }

    // Status Radio Toggle logic
    const statusRadios = document.querySelectorAll(".status-radio");
    statusRadios.forEach(radio => {
        radio.addEventListener("change", function() {
            const row = this.closest("tr");
            const checkIn = row.querySelector(".check-in-time");
            const checkOut = row.querySelector("input[name*='[check_out]']");
            const isLate = row.querySelector(".is-late-check");
            const lateFine = row.querySelector(".late-fine-input");

            if (row.querySelector(".attendance-radio-absent").checked) {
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
        // Initial setup trigger
        if (radio.checked) {
            radio.dispatchEvent(new Event('change'));
        }
    });

    // Auto-calculate Labourer Lateness on check_in change (Standard start: 08:00 AM)
    const checkInInputs = document.querySelectorAll(".check-in-time");
    checkInInputs.forEach(input => {
        input.addEventListener("input", function() {
            const row = this.closest("tr");
            const isPresent = row.querySelector(".attendance-radio-present").checked;

            if (!isPresent) return;

            const checkInVal = this.value;
            if (!checkInVal) {
                row.querySelector(".is-late-check").checked = false;
                row.querySelector(".late-fine-input").value = "0.00";
                row.querySelector(".late-duration").textContent = "";
                return;
            }

            const dailyRate = parseFloat(row.dataset.dailyRate);
            const hourlyRate = dailyRate / 8.0;

            const [cHour, cMin] = checkInVal.split(':').map(Number);
            const startMins = 8 * 60; // 08:00 AM
            const checkInMins = cHour * 60 + cMin;

            if (checkInMins > startMins) {
                const lateMins = checkInMins - startMins;
                const lateHours = lateMins / 60.0;
                const deduction = Math.round(hourlyRate * lateHours * 100) / 100;

                row.querySelector(".is-late-check").checked = true;
                row.querySelector(".late-fine-input").value = deduction.toFixed(2);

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
            const [cHour, cMin] = input.value.split(':').map(Number);
            const startMins = 8 * 60;
            const checkInMins = cHour * 60 + cMin;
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
            const checkIn = row.querySelector(".check-in-time");
            const lateFine = row.querySelector(".late-fine-input");

            if (this.checked) {
                if (parseFloat(lateFine.value) === 0 && checkIn.value) {
                    checkIn.dispatchEvent(new Event('input'));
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
