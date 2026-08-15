<?php
$page_title = "Edit Chatbot Intent Rule";
require_once __DIR__ . '/../../includes/header.php';

AuthHelper::requireRoles(['Admin']);

$id = (int)($_GET['id'] ?? 0);
$db = Database::connect();

// Fetch current details
$stmt = $db->prepare("SELECT * FROM chatbot_intents WHERE id = :id");
$stmt->execute([':id' => $id]);
$intent = $stmt->fetch();

if (!$intent) {
    header("Location: chatbot_intents.php?error=Intent rule not found");
    exit();
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!AuthHelper::validateCsrfToken($csrf_token)) {
        $error = "CSRF verification failed.";
    } else {
        $keywords = trim($_POST['keywords'] ?? '');
        $response_text = trim($_POST['response_text'] ?? '');
        $status = $_POST['status'] ?? 'Active';

        if (empty($keywords) || empty($response_text)) {
            $error = "Required fields cannot be empty.";
        } else {
            try {
                $up_stmt = $db->prepare("UPDATE chatbot_intents SET keywords = :keywords, response_text = :response_text, status = :status WHERE id = :id");
                $up_stmt->execute([
                    ':keywords' => $keywords,
                    ':response_text' => $response_text,
                    ':status' => $status,
                    ':id' => $id
                ]);
                header("Location: chatbot_intents.php?msg=Intent updated successfully");
                exit();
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
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-user-edit text-primary me-2"></i>Edit Intent Match Rule</h5>
    </div>
    <div class="card-body p-4">
        <form action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold text-secondary">Intent Identifier Name</label>
                    <input type="text" class="form-control bg-light" value="<?php echo FormatHelper::escape($intent['intent_name']); ?>" readonly>
                    <small class="text-muted">Dynamic intent identifier names are tied to dynamic queries and cannot be modified.</small>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold text-secondary">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="Active" <?php echo $intent['status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo $intent['status'] === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                
                <div class="col-12">
                    <label class="form-label small fw-semibold text-secondary">Trigger Keywords (Comma separated)</label>
                    <textarea name="keywords" class="form-control" rows="2" required><?php echo FormatHelper::escape($intent['keywords']); ?></textarea>
                    <small class="text-muted">If a user message contains any of these terms, the intent matches.</small>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold text-secondary">Default Static Response</label>
                    <textarea name="response_text" class="form-control" rows="4" required><?php echo FormatHelper::escape($intent['response_text']); ?></textarea>
                    <small class="text-muted">Supports markdown format like **bolding** and bullet points using • at the start of a line.</small>
                </div>
            </div>

            <!-- Action buttons -->
            <div class="border-top pt-3 d-flex justify-content-end">
                <a href="chatbot_intents.php" class="btn btn-secondary rounded-3 me-2">Cancel</a>
                <button type="submit" class="btn btn-primary rounded-3">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
