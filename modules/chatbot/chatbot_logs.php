<?php
$page_title = "Chatbot Conversation Logs";
require_once __DIR__ . '/../../includes/header.php';

AuthHelper::requireRoles(['Admin']);

$db = Database::connect();

// Clear logs action
if (isset($_POST['clear_logs'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!AuthHelper::validateCsrfToken($csrf_token)) {
        $error = "CSRF verification failed.";
    } else {
        try {
            $db->exec("DELETE FROM chatbot_logs");
            header("Location: chatbot_logs.php?msg=All chatbot conversation history cleared successfully.");
            exit();
        } catch (Exception $e) {
            $error = "Failed to clear logs: " . $e->getMessage();
        }
    }
}

// Fetch filter parameters
$search = trim($_GET['search'] ?? '');
$role_filter = trim($_GET['role'] ?? '');

$queryStr = "SELECT cl.*, u.name as user_name, u.email as user_email, u.role as user_role 
             FROM chatbot_logs cl 
             INNER JOIN users u ON cl.user_id = u.id";
$params = [];

if ($search !== '' || $role_filter !== '') {
    $conditions = [];
    if ($search !== '') {
        $conditions[] = "(cl.user_message LIKE :search_msg OR cl.bot_response LIKE :search_bot OR u.name LIKE :search_name)";
        $params[':search_msg'] = "%$search%";
        $params[':search_bot'] = "%$search%";
        $params[':search_name'] = "%$search%";
    }
    if ($role_filter !== '') {
        $conditions[] = "u.role = :role";
        $params[':role'] = $role_filter;
    }
    $queryStr .= " WHERE " . implode(" AND ", $conditions);
}

$queryStr .= " ORDER BY cl.id DESC LIMIT 200"; // Cap at 200 items for local performance
$stmt = $db->prepare($queryStr);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$csrf_token = AuthHelper::generateCsrfToken();
?>

<!-- Alerts -->
<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> <?php echo FormatHelper::escape($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?php echo FormatHelper::escape($_GET['msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Filters and Actions -->
<div class="row g-3 mb-4 align-items-end">
    <div class="col-12 col-md-5">
        <form method="GET" action="" id="filter-form">
            <div class="row g-2">
                <div class="col-8">
                    <label class="form-label small fw-semibold text-secondary">Search query or user name</label>
                    <input type="text" name="search" class="form-control" placeholder="Search logs..." value="<?php echo FormatHelper::escape($search); ?>">
                </div>
                <div class="col-4">
                    <label class="form-label small fw-semibold text-secondary">Role</label>
                    <select name="role" class="form-select" onchange="document.getElementById('filter-form').submit()">
                        <option value="">All</option>
                        <option value="Employee" <?php echo $role_filter === 'Employee' ? 'selected' : ''; ?>>Employee</option>
                        <option value="Labourer" <?php echo $role_filter === 'Labourer' ? 'selected' : ''; ?>>Labourer</option>
                    </select>
                </div>
            </div>
        </form>
    </div>
    
    <div class="col-12 col-md-auto ms-md-auto d-flex gap-2">
        <?php if ($search !== '' || $role_filter !== ''): ?>
            <a href="chatbot_logs.php" class="btn btn-outline-secondary rounded-3"><i class="fas fa-undo me-1"></i> Reset Filters</a>
        <?php endif; ?>
        
        <form action="" method="POST" onsubmit="return confirm('WARNING: Are you sure you want to permanently delete all chatbot conversation logs? This action is irreversible.');">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <button type="submit" name="clear_logs" class="btn btn-outline-danger rounded-3">
                <i class="fas fa-trash-alt me-1"></i> Clear Log History
            </button>
        </form>
    </div>
</div>

<!-- Logs list -->
<div class="card shadow-sm border-0 rounded-3 mb-4">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-clipboard-list text-primary me-2"></i>Audit Trail: HR Bot Interactions</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 15%">Timestamp</th>
                        <th style="width: 20%">User Details</th>
                        <th style="width: 30%">User Message Query</th>
                        <th style="width: 35%">Bot Resolved Response</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($logs) > 0): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="text-secondary small">
                                    <?php echo date('Y-m-d h:i A', strtotime($log['created_at'])); ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark mb-0"><?php echo FormatHelper::escape($log['user_name']); ?></div>
                                    <small class="text-muted d-block"><?php echo FormatHelper::escape($log['user_email']); ?></small>
                                    <?php 
                                    $role_badge = 'bg-secondary';
                                    if ($log['user_role'] === 'Employee') $role_badge = 'bg-info text-white';
                                    elseif ($log['user_role'] === 'Labourer') $role_badge = 'bg-success';
                                    ?>
                                    <span class="badge <?php echo $role_badge; ?> small mt-1"><?php echo $log['user_role']; ?></span>
                                </td>
                                <td>
                                    <div class="p-2 bg-light rounded-3 text-dark small" style="min-width: 120px;">
                                        <?php echo FormatHelper::escape($log['user_message']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="p-2 rounded-3 text-secondary small border" style="background-color: #fcfcfc;">
                                        <?php echo nl2br(FormatHelper::escape($log['bot_response'])); ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-secondary py-5">
                                <i class="fas fa-receipt fa-3x mb-3 text-muted"></i>
                                <p class="mb-0">No chatbot conversation history logs found.</p>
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
