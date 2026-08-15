<?php
$page_title = "Add Chatbot Intent Rule";
require_once __DIR__ . '/../../includes/header.php';

AuthHelper::requireRoles(['Admin']);

$error = null;
$db = Database::connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!AuthHelper::validateCsrfToken($csrf_token)) {
        $error = "CSRF verification failed.";
    } else {
        $intent_name = trim($_POST['intent_name'] ?? '');
        $keywords = trim($_POST['keywords'] ?? '');
        $response_text = trim($_POST['response_text'] ?? '');
        $status = $_POST['status'] ?? 'Active';

        if (empty($intent_name) || empty($keywords) || empty($response_text)) {
            $error = "All form fields are required.";
        } else {
            try {
                // Check if name is duplicate
                $check_stmt = $db->prepare("SELECT id FROM chatbot_intents WHERE intent_name = :name");
                $check_stmt->execute([':name' => $intent_name]);
                if ($check_stmt->fetch()) {
                    $error = "An intent with this name already exists.";
                } else {
                    $stmt = $db->prepare("INSERT INTO chatbot_intents (intent_name, keywords, response_text, status) VALUES (:name, :keywords, :response_text, :status)");
                    $stmt->execute([
                        ':name' => $intent_name,
                        ':keywords' => $keywords,
                        ':response_text' => $response_text,
                        ':status' => $status
                    ]);
                    header("Location: chatbot_intents.php?msg=Intent added successfully");
                    exit();
                }
            } catch (Exception $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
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

<div class="card shadow-sm border-0 rounded-3">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-plus text-primary me-2"></i>New Chatbot Intent Match Rule</h5>
    </div>
    <div class="card-body p-4">
        <form action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold text-secondary">Intent Identifier Name</label>
                    <input type="text" name="intent_name" class="form-control" placeholder="e.g. check_shift_schedule" required>
                    <small class="text-muted">Use lowercase alphanumeric and underscores (e.g. <code>custom_intent</code>).</small>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold text-secondary">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                
                <div class="col-12">
                    <label class="form-label small fw-semibold text-secondary">Trigger Keywords (Comma separated)</label>
                    <textarea name="keywords" class="form-control" rows="2" placeholder="e.g. schedule, work shift, what time, hours, timing" required></textarea>
                    <small class="text-muted">If a user message contains any of these comma-separated terms, the intent score will increase.</small>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold text-secondary">Default Static Response</label>
                    <textarea name="response_text" class="form-control" rows="4" placeholder="Type the message details the bot will return..." required></textarea>
                    <small class="text-muted">Supports markdown format like **bolding** and bullet points using • at the start of a line.</small>
                </div>
            </div>

            <!-- Action buttons -->
            <div class="border-top pt-3 d-flex justify-content-end">
                <a href="chatbot_intents.php" class="btn btn-secondary rounded-3 me-2">Cancel</a>
                <button type="submit" class="btn btn-primary rounded-3">Register Intent</button>
            </div>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
