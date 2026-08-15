<?php
$page_title = "Chatbot Intents Management";
require_once __DIR__ . '/../../includes/header.php';

AuthHelper::requireRoles(['Admin']);

$error = null;
$msg = $_GET['msg'] ?? null;

$db = Database::connect();

// Handle Delete via GET
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM chatbot_intents WHERE id = :id");
        $stmt->execute([':id' => $delete_id]);
        header("Location: chatbot_intents.php?msg=Intent deleted successfully");
        exit();
    } catch (Exception $e) {
        $error = "Failed to delete intent: " . $e->getMessage();
    }
}

// Handle status toggling via GET
if (isset($_GET['toggle_status']) && isset($_GET['id'])) {
    $toggle_id = (int)$_GET['id'];
    $new_status = $_GET['toggle_status'] === 'Active' ? 'Active' : 'Inactive';
    try {
        $stmt = $db->prepare("UPDATE chatbot_intents SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $new_status, ':id' => $toggle_id]);
        header("Location: chatbot_intents.php?msg=Intent status updated successfully");
        exit();
    } catch (Exception $e) {
        $error = "Failed to toggle status: " . $e->getMessage();
    }
}

// Search and filter query
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $db->prepare("SELECT * FROM chatbot_intents WHERE intent_name LIKE :search_name OR keywords LIKE :search_kws OR response_text LIKE :search_resp ORDER BY intent_name ASC");
    $stmt->execute([
        ':search_name' => "%$search%",
        ':search_kws' => "%$search%",
        ':search_resp' => "%$search%"
    ]);
} else {
    $stmt = $db->query("SELECT * FROM chatbot_intents ORDER BY intent_name ASC");
}
$intents = $stmt->fetchAll();

// Get statistics
$totalIntents = $db->query("SELECT COUNT(*) FROM chatbot_intents")->fetchColumn();
$activeIntents = $db->query("SELECT COUNT(*) FROM chatbot_intents WHERE status = 'Active'")->fetchColumn();
$totalLogs = $db->query("SELECT COUNT(*) FROM chatbot_logs")->fetchColumn();

// Retrieve top queries
$topQueries = $db->query("SELECT user_message, COUNT(*) as qty FROM chatbot_logs GROUP BY user_message ORDER BY qty DESC LIMIT 3")->fetchAll();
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

<!-- Stats Overview widgets -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-bold text-uppercase">Total Intents</span>
                    <h3 class="mb-0 fw-bold mt-1 text-dark"><?php echo $activeIntents; ?> / <?php echo $totalIntents; ?> Active</h3>
                </div>
                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle">
                    <i class="fas fa-robot fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-bold text-uppercase">Total Chat Queries</span>
                    <h3 class="mb-0 fw-bold mt-1 text-dark"><?php echo $totalLogs; ?> Logs</h3>
                </div>
                <div class="bg-info bg-opacity-10 text-info p-3 rounded-circle">
                    <i class="fas fa-comments fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-bold text-uppercase">Top User Request</span>
                    <h5 class="mb-0 fw-bold mt-1 text-dark text-truncate" style="max-width: 220px;">
                        <?php echo count($topQueries) > 0 ? '"' . FormatHelper::escape($topQueries[0]['user_message']) . '"' : 'None yet'; ?>
                    </h5>
                </div>
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle">
                    <i class="fas fa-chart-line fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters and Actions -->
<div class="row g-3 mb-4 align-items-center">
    <div class="col-12 col-md-6 col-lg-4">
        <form method="GET" action="">
            <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Search intents or keywords..." value="<?php echo FormatHelper::escape($search); ?>">
                <button type="submit" class="btn btn-outline-secondary"><i class="fas fa-search"></i></button>
                <?php if ($search !== ''): ?>
                    <a href="chatbot_intents.php" class="btn btn-outline-danger"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <div class="col-12 col-md-auto ms-md-auto">
        <a href="chatbot_create.php" class="btn btn-primary rounded-3"><i class="fas fa-plus me-1"></i> Add Intent Rule</a>
    </div>
</div>

<!-- Intents Table -->
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-brain text-primary me-2"></i>NLP Chatbot Intent Rules</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Intent Name</th>
                        <th>Keywords / Triggers</th>
                        <th>Default Response Text</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($intents) > 0): ?>
                        <?php foreach ($intents as $intent): ?>
                            <tr>
                                <td class="fw-bold text-dark">
                                    <code><?php echo FormatHelper::escape($intent['intent_name']); ?></code>
                                </td>
                                <td>
                                    <?php 
                                    $kws = explode(',', $intent['keywords']);
                                    foreach ($kws as $kw):
                                        if (empty(trim($kw))) continue;
                                    ?>
                                        <span class="badge bg-light text-secondary border me-1 mb-1"><?php echo FormatHelper::escape(trim($kw)); ?></span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <div class="text-truncate small text-secondary" style="max-width: 250px;" title="<?php echo FormatHelper::escape($intent['response_text']); ?>">
                                        <?php echo FormatHelper::escape($intent['response_text']); ?>
                                    </div>
                                    <?php if (in_array($intent['intent_name'], ['attendance_query', 'leave_query', 'payroll_query', 'advance_query', 'payslip_query'])): ?>
                                        <span class="badge bg-info bg-opacity-10 text-info border small mt-1"><i class="fas fa-sync-alt me-1"></i>Dynamic DB Match</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($intent['status'] === 'Active'): ?>
                                        <a href="chatbot_intents.php?id=<?php echo $intent['id']; ?>&toggle_status=Inactive" class="badge bg-success text-white text-decoration-none" title="Click to Deactivate">
                                            <i class="fas fa-check-circle me-1"></i>Active
                                        </a>
                                    <?php else: ?>
                                        <a href="chatbot_intents.php?id=<?php echo $intent['id']; ?>&toggle_status=Active" class="badge bg-danger text-white text-decoration-none" title="Click to Activate">
                                            <i class="fas fa-times-circle me-1"></i>Inactive
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="chatbot_edit.php?id=<?php echo $intent['id']; ?>" class="btn btn-sm btn-outline-secondary rounded-3 me-2">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="chatbot_intents.php?delete=<?php echo $intent['id']; ?>" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('Are you sure you want to delete this chatbot intent rule?');">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-5">
                                <i class="fas fa-robot fa-3x mb-3 text-muted"></i>
                                <p class="mb-0">No active intent match configurations found.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../../includes/footer.php';
?>
