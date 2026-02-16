<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->connect();

// Handle Add User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    $query = "INSERT INTO users (username, password, role) VALUES (:username, :password, :role)";
    $stmt = $db->prepare($query);
    $stmt->execute([':username' => $username, ':password' => $password, ':role' => $role]);
    header("Location: users.php");
    exit();
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $query = "DELETE FROM users WHERE id = :id AND username != 'admin'";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $id]);
    header('Location: users.php');
}

$query = "SELECT id, username, role, created_at FROM users";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin - Users</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/admin.css"> <!-- LINKED NEW CSS -->
</head>
<body>
    <div class="wrapper">
        <!-- SIDEBAR -->
        <div class="sidebar">
            <div class="brand"><i class="bi bi-shield-lock-fill"></i> Admin</div>
            <a href="admin.php" class="nav-link"><i class="bi bi-grid"></i> Products</a>
            <a href="reports.php" class="nav-link"><i class="bi bi-graph-up"></i> Reports</a>
            <a href="users.php" class="nav-link active"><i class="bi bi-people"></i> Users</a>
            <a href="login.php" class="nav-link logout-link"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
        
        <!-- MAIN CONTENT -->
        <div class="main-panel">
            <div class="action-bar">
                <div>
                    <div class="header-title">User Management</div>
                    <small class="text-muted">Manage system access and roles</small>
                </div>
                <button class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addUserModal">+ New User</button>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Created At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $user): ?>
                    <tr>
                        <td>
                            <div class="fw-bold"><?= $user['username'] ?></div>
                        </td>
                        <td>
                            <?php 
                                $badge = 'secondary';
                                if($user['role'] == 'admin') $badge = 'primary';
                                if($user['role'] == 'cashier') $badge = 'success';
                                if($user['role'] == 'kitchen') $badge = 'warning';
                            ?>
                            <span class="badge bg-<?= $badge ?> rounded-pill px-3"><?= strtoupper($user['role']) ?></span>
                        </td>
                        <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                        <td>
                            <?php if($user['username'] !== 'admin'): ?>
                                <a href="users.php?delete=<?= $user['id'] ?>" class="btn btn-light text-danger btn-sm rounded-pill border" onclick="return confirm('Delete user?')">
                                    <i class="bi bi-trash"></i> Delete
                                </a>
                            <?php else: ?>
                                <span class="text-muted small"><i class="bi bi-lock"></i> Protected</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Add New User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Role</label>
                            <select name="role" class="form-select">
                                <option value="cashier">Cashier</option>
                                <option value="kitchen">Kitchen</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <button type="submit" name="add_user" class="btn-primary-custom w-100 mt-3">Create Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>