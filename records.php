<?php
require_once 'config/config.php';
requireLogin();

$pageTitle = 'Records Management';
require_once 'includes/header.php';

$conn = getDBConnection();
$message = '';
$messageType = '';

// Only super admin and admin can create/update/delete records
$canManageRecords = in_array($_SESSION['user_role'], ['super_admin', 'admin']);

// Create uploads directory if it doesn't exist
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

// Handle form submissions (only for admin / super admin)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!$canManageRecords) {
        $message = 'You do not have permission to modify records.';
        $messageType = 'danger';
    } else {
        if (isset($_POST['action'])) {
            $action = $_POST['action'];

            if ($action == 'create') {
                $title = sanitizeInput($_POST['title']);
                $description = sanitizeInput($_POST['description']);
                $category = sanitizeInput($_POST['category']);
                $created_by = $_SESSION['user_id'];

                $file_path = null;
                if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
                    $file_name = time() . '_' . basename($_FILES['file']['name']);
                    $target_file = UPLOAD_DIR . $file_name;

                    if (move_uploaded_file($_FILES['file']['tmp_name'], $target_file)) {
                        $file_path = 'uploads/' . $file_name;
                    }
                }

                $stmt = $conn->prepare("INSERT INTO records (title, description, category, file_path, created_by) VALUES (?, ?, ?, ?, ?)");

                if ($stmt->execute([$title, $description, $category, $file_path, $created_by])) {
                    $new_record_id = $conn->lastInsertId();
                    logActivity($conn, 'create', 'records', $new_record_id, "Created record: $title");
                    $message = 'Record created successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Error creating record.';
                    $messageType = 'danger';
                }
            } elseif ($action == 'update') {
                $record_id = intval($_POST['record_id']);
                $title = sanitizeInput($_POST['title']);
                $description = sanitizeInput($_POST['description']);
                $category = sanitizeInput($_POST['category']);
                $status = sanitizeInput($_POST['status']);

                // Check if record exists
                $stmt = $conn->prepare("SELECT created_by FROM records WHERE id = ?");
                $stmt->execute([$record_id]);
                $record = $stmt->fetch();

                if (!$record) {
                    $message = 'Record not found.';
                    $messageType = 'danger';
                } else {
                    $file_path = null;
                    if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
                        $file_name = time() . '_' . basename($_FILES['file']['name']);
                        $target_file = UPLOAD_DIR . $file_name;

                        if (move_uploaded_file($_FILES['file']['tmp_name'], $target_file)) {
                            $file_path = 'uploads/' . $file_name;
                        }
                    }

                    if ($file_path) {
                        $stmt = $conn->prepare("UPDATE records SET title = ?, description = ?, category = ?, status = ?, file_path = ? WHERE id = ?");
                        $update_success = $stmt->execute([$title, $description, $category, $status, $file_path, $record_id]);
                    } else {
                        $stmt = $conn->prepare("UPDATE records SET title = ?, description = ?, category = ?, status = ? WHERE id = ?");
                        $update_success = $stmt->execute([$title, $description, $category, $status, $record_id]);
                    }

                    if ($update_success) {
                        logActivity($conn, 'update', 'records', $record_id, "Updated record: $title");
                        $message = 'Record updated successfully.';
                        $messageType = 'success';
                    } else {
                        $message = 'Error updating record.';
                        $messageType = 'danger';
                    }
                }
            } elseif ($action == 'delete') {
                $record_id = intval($_POST['record_id']);

                // Check if record exists
                $stmt = $conn->prepare("SELECT created_by, title FROM records WHERE id = ?");
                $stmt->execute([$record_id]);
                $record = $stmt->fetch();

                if (!$record) {
                    $message = 'Record not found.';
                    $messageType = 'danger';
                } else {
                    $stmt = $conn->prepare("UPDATE records SET status = 'deleted' WHERE id = ?");

                    if ($stmt->execute([$record_id])) {
                        logActivity($conn, 'delete', 'records', $record_id, "Deleted record: " . $record['title']);
                        $message = 'Record deleted successfully.';
                        $messageType = 'success';
                    } else {
                        $message = 'Error deleting record.';
                        $messageType = 'danger';
                    }
                }
            }
        }
    }
}

// Get records - all non-deleted records visible to every role
$where_clause = "WHERE r.status != 'deleted'";
$categoryFilter = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';

if ($categoryFilter !== '') {
    $query = "SELECT r.*, u.full_name as creator_name
              FROM records r
              LEFT JOIN users u ON r.created_by = u.id
              $where_clause AND (r.category = ?)
              ORDER BY r.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([$categoryFilter]);
    $records = $stmt->fetchAll();
} else {
    $query = "SELECT r.*, u.full_name as creator_name 
              FROM records r 
              LEFT JOIN users u ON r.created_by = u.id 
              $where_clause
              ORDER BY r.created_at DESC";
    $records = $conn->query($query)->fetchAll();
}

// Get record for viewing/editing
$view_record = null;
if (isset($_GET['view'])) {
    $view_id = intval($_GET['view']);
    $stmt = $conn->prepare("SELECT r.*, u.full_name as creator_name FROM records r LEFT JOIN users u ON r.created_by = u.id WHERE r.id = ?");
    $stmt->execute([$view_id]);
    $view_record = $stmt->fetch();
}

// Get record for editing
$edit_record = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM records WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_record = $stmt->fetch();

    // Check permission
    if ($edit_record && $edit_record['created_by'] != $_SESSION['user_id'] && !in_array($_SESSION['user_role'], ['super_admin', 'admin'])) {
        $edit_record = null;
        $message = 'You do not have permission to edit this record.';
        $messageType = 'danger';
    }
}

$conn = null;
?>

<div class="container-fluid">
    <!-- Glass Page Header -->
    <div class="page-header-block"
        style="background: var(--glass-bg); backdrop-filter: var(--glass-blur); border: 1px solid var(--glass-border); border-radius: 24px; padding: 30px; margin-bottom: 30px; box-shadow: var(--glass-shadow);">
        <div>
            <h2 style="font-size: 28px; font-weight: 800; color: var(--primary-dark); margin-bottom: 5px;">
                <i class="bi bi-file-earmark-text me-2"></i> Records Management
            </h2>
            <div style="font-size: 14px; color: var(--text-light); font-weight: 600;">Secure document storage and
                tracking</div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($canManageRecords): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createRecordModal">
                    <i class="bi bi-plus-lg me-2"></i> Add New Record
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- View Record Modal -->
    <?php if ($view_record): ?>
        <div class="modal fade show" id="viewRecordModal" tabindex="-1" style="display: block;">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php echo htmlspecialchars($view_record['title']); ?></h5>
                        <a href="records.php" class="btn-close"></a>
                    </div>
                    <div class="modal-body">
                        <table class="table">
                            <tr>
                                <th width="150">Title:</th>
                                <td><?php echo htmlspecialchars($view_record['title']); ?></td>
                            </tr>
                            <tr>
                                <th>Category:</th>
                                <td><span
                                        class="badge bg-secondary"><?php echo htmlspecialchars($view_record['category'] ?? 'N/A'); ?></span>
                                </td>
                            </tr>
                            <tr>
                                <th>Description:</th>
                                <td><?php echo nl2br(htmlspecialchars($view_record['description'] ?? 'N/A')); ?></td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td>
                                    <span
                                        class="badge bg-<?php echo $view_record['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($view_record['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Created By:</th>
                                <td><?php echo htmlspecialchars($view_record['creator_name']); ?></td>
                            </tr>
                            <tr>
                                <th>Created At:</th>
                                <td><?php echo date('F d, Y h:i A', strtotime($view_record['created_at'])); ?></td>
                            </tr>
                            <?php if ($view_record['file_path']): ?>
                                <tr>
                                    <th>File:</th>
                                    <td>
                                        <a href="<?php echo BASE_URL . $view_record['file_path']; ?>" target="_blank"
                                            class="btn btn-sm btn-info">
                                            <i class="bi bi-download"></i> Download File
                                        </a>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                    <div class="modal-footer">
                        <a href="records.php" class="btn btn-secondary">Close</a>
                        <?php if ($canManageRecords): ?>
                            <a href="?edit=<?php echo $view_record['id']; ?>" class="btn btn-warning">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">All Records</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Created By</th>
                            <th>Date Created</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($records && count($records) > 0): ?>
                            <?php foreach ($records as $record): ?>
                                <tr>
                                    <td><?php echo $record['id']; ?></td>
                                    <td><?php echo htmlspecialchars($record['title']); ?></td>
                                    <td><span
                                            class="badge bg-secondary"><?php echo htmlspecialchars($record['category'] ?? 'N/A'); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['creator_name']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($record['created_at'])); ?></td>
                                    <td>
                                        <span
                                            class="badge bg-<?php echo $record['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($record['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="?view=<?php echo $record['id']; ?>" class="btn btn-sm btn-info">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                        <?php if ($canManageRecords): ?>
                                            <a href="?edit=<?php echo $record['id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="bi bi-pencil"></i> Edit
                                            </a>
                                            <form method="POST" style="display: inline;"
                                                onsubmit="return confirm('Are you sure you want to delete this record?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="record_id" value="<?php echo $record['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">No records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create Record Modal -->
<?php if ($canManageRecords): ?>
    <div class="modal fade" id="createRecordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" class="form-control" name="category"
                                placeholder="e.g., Document, Report, etc.">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="4"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">File (Optional)</label>
                            <input type="file" class="form-control" name="file"
                                accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png">
                            <small class="text-muted">Max file size: 5MB</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Edit Record Modal -->
<?php if ($canManageRecords && $edit_record): ?>
    <div class="modal fade show" id="editRecordModal" tabindex="-1" style="display: block;">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Record</h5>
                    <a href="records.php" class="btn-close"></a>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="record_id" value="<?php echo $edit_record['id']; ?>">
                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" class="form-control" name="title"
                                value="<?php echo htmlspecialchars($edit_record['title']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <input type="text" class="form-control" name="category"
                                value="<?php echo htmlspecialchars($edit_record['category'] ?? ''); ?>"
                                placeholder="e.g., Document, Report, etc.">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description"
                                rows="4"><?php echo htmlspecialchars($edit_record['description'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" required>
                                <option value="active" <?php echo $edit_record['status'] == 'active' ? 'selected' : ''; ?>>
                                    Active</option>
                                <option value="archived" <?php echo $edit_record['status'] == 'archived' ? 'selected' : ''; ?>>Archived</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Update File (Optional)</label>
                            <input type="file" class="form-control" name="file"
                                accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png">
                            <small class="text-muted">Leave empty to keep current file. Max file size: 5MB</small>
                            <?php if ($edit_record['file_path']): ?>
                                <small class="text-muted d-block mt-1">Current file: <a
                                        href="<?php echo BASE_URL . $edit_record['file_path']; ?>"
                                        target="_blank">View</a></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="records.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
