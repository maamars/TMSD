<?php
require_once 'config/config.php';
requireRole(['super_admin', 'admin']);

$pageTitle = 'User Management';
require_once 'includes/header.php';

$conn = getDBConnection();
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action == 'create') {
            $username = sanitizeInput($_POST['username']);
            $email = sanitizeInput($_POST['email']);
            $password = $_POST['password'];
            $full_name = sanitizeInput($_POST['full_name']);
            $role = sanitizeInput($_POST['role']);
            $status = sanitizeInput($_POST['status']);

            // Validate role assignment
            if ($_SESSION['user_role'] == 'admin' && $role == 'super_admin') {
                $message = 'You do not have permission to create super admin users.';
                $messageType = 'danger';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $created_by = $_SESSION['user_id'];

                $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, role, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");

                if ($stmt->execute([$username, $email, $hashed_password, $full_name, $role, $status, $created_by])) {
                    $new_user_id = $conn->lastInsertId();
                    logActivity($conn, 'create', 'users', $new_user_id, "Created user: $username");
                    $message = 'User created successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Error creating user.';
                    $messageType = 'danger';
                }
            }
        } elseif ($action == 'update') {
            $user_id = intval($_POST['user_id']);
            $email = sanitizeInput($_POST['email']);
            $full_name = sanitizeInput($_POST['full_name']);
            $role = sanitizeInput($_POST['role']);
            $status = sanitizeInput($_POST['status']);

            // Get current user role
            $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $current_user = $stmt->fetch();

            // Validate role assignment
            if ($_SESSION['user_role'] == 'admin' && ($role == 'super_admin' || $current_user['role'] == 'super_admin')) {
                $message = 'You do not have permission to modify super admin users.';
                $messageType = 'danger';
            } else {
                $stmt = $conn->prepare("UPDATE users SET email = ?, full_name = ?, role = ?, status = ? WHERE id = ?");

                if ($stmt->execute([$email, $full_name, $role, $status, $user_id])) {
                    logActivity($conn, 'update', 'users', $user_id, "Updated user: $full_name");
                    $message = 'User updated successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Error updating user.';
                    $messageType = 'danger';
                }
            }
        } elseif ($action == 'delete') {
            $user_id = intval($_POST['user_id']);

            // Prevent deleting own account
            if ($user_id == $_SESSION['user_id']) {
                $message = 'You cannot delete your own account.';
                $messageType = 'danger';
            } else {
                // Get user info before deletion
                $stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();

                // Prevent admin from deleting super_admin
                if ($_SESSION['user_role'] == 'admin' && $user['role'] == 'super_admin') {
                    $message = 'You do not have permission to delete super admin users.';
                    $messageType = 'danger';
                } else {
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");

                    if ($stmt->execute([$user_id])) {
                        logActivity($conn, 'delete', 'users', $user_id, "Deleted user: " . $user['username']);
                        $message = 'User deleted successfully.';
                        $messageType = 'success';
                    } else {
                        $message = 'Error deleting user.';
                        $messageType = 'danger';
                    }
                }
            }
        }
    }
}

// Get all users
$query = "SELECT u.*, creator.full_name as creator_name FROM users u LEFT JOIN users creator ON u.created_by = creator.id ORDER BY u.created_at DESC";
$users = $conn->query($query)->fetchAll();

// Get user for editing
$edit_user = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_user = $stmt->fetch();
}

$conn = null;
?>

<div class="container-fluid">
    <!-- Glass Page Header -->
    <div class="page-header-block"
        style="background: var(--glass-bg); backdrop-filter: var(--glass-blur); border: 1px solid var(--glass-border); border-radius: 20px; padding: 24px 28px; margin-bottom: 24px; box-shadow: var(--glass-shadow); display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h2 style="font-size: 20px; font-weight: 700; color: var(--primary-dark); margin-bottom: 4px;">
                <i class="bi bi-people me-2"></i> User Management
            </h2>
            <div style="font-size: 13px; color: var(--text-light); font-weight: 500;">Administrate system users and
                permission roles</div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
                <i class="bi bi-person-plus me-2"></i> Add New User
            </button>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">All Users</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($users && count($users) > 0): ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span
                                            class="badge badge-role badge-<?php echo str_replace('_', '-', $user['role']); ?>">
                                            <?php echo ucwords(str_replace('_', ' ', $user['role'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span
                                            class="badge bg-<?php echo $user['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['creator_name'] ?? 'System'); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <a href="?edit=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" style="display: inline;"
                                                onsubmit="return confirm('Are you sure you want to delete this user?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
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
                                <td colspan="9" class="text-center">No users found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="full_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select class="form-select" name="role" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                            <?php if ($_SESSION['user_role'] == 'super_admin'): ?>
                                <option value="super_admin">Super Admin</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<?php if ($edit_user): ?>
    <div class="modal fade show" id="editUserModal" tabindex="-1" style="display: block;">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <a href="users.php" class="btn-close"></a>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control"
                                value="<?php echo htmlspecialchars($edit_user['username']); ?>" disabled>
                            <small class="text-muted">Username cannot be changed</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email"
                                value="<?php echo htmlspecialchars($edit_user['email']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="full_name"
                                value="<?php echo htmlspecialchars($edit_user['full_name']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" required>
                                <option value="user" <?php echo $edit_user['role'] == 'user' ? 'selected' : ''; ?>>User
                                </option>
                                <option value="admin" <?php echo $edit_user['role'] == 'admin' ? 'selected' : ''; ?>>Admin
                                </option>
                                <?php if ($_SESSION['user_role'] == 'super_admin'): ?>
                                    <option value="super_admin" <?php echo $edit_user['role'] == 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" required>
                                <option value="active" <?php echo $edit_user['status'] == 'active' ? 'selected' : ''; ?>>
                                    Active</option>
                                <option value="inactive" <?php echo $edit_user['status'] == 'inactive' ? 'selected' : ''; ?>>
                                    Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="users.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
