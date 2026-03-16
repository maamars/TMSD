<?php
require_once 'config/config.php';
requireRole(['super_admin']);

$pageTitle = 'Activity Logs';
require_once 'includes/header.php';

$conn = getDBConnection();

// Get activity logs
$query = "SELECT al.*, u.username, u.full_name 
          FROM activity_logs al 
          LEFT JOIN users u ON al.user_id = u.id 
          ORDER BY al.created_at DESC 
          LIMIT 500";
$logs = $conn->query($query)->fetchAll();

$conn = null;
?>

<div class="container-fluid">
    <h2 class="mb-4"><i class="bi bi-clock-history"></i> Activity Logs</h2>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">System Activity Logs</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Table</th>
                            <th>Record ID</th>
                            <th>Details</th>
                            <th>IP Address</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($logs && count($logs) > 0): ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><?php echo $log['id']; ?></td>
                                    <td>
                                        <?php if ($log['username']): ?>
                                            <?php echo htmlspecialchars($log['full_name'] . ' (' . $log['username'] . ')'); ?>
                                        <?php else: ?>
                                            <span class="text-muted">System</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php
                                        echo $log['action'] == 'create' ? 'success' :
                                            ($log['action'] == 'update' ? 'warning' :
                                                ($log['action'] == 'delete' ? 'danger' : 'info'));
                                        ?>">
                                            <?php echo ucfirst($log['action']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['table_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo $log['record_id'] ?? 'N/A'; ?></td>
                                    <td><?php echo htmlspecialchars($log['details'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($log['ip_address'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($log['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center">No activity logs found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
