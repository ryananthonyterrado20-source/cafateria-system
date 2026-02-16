<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->connect();

// Summary Query
$summary_query = "SELECT 
    COUNT(id) as total_orders, 
    IFNULL(SUM(total_amount), 0) as total_revenue,
    (SELECT COUNT(id) FROM orders WHERE status = 'pending') as pending_orders
    FROM orders WHERE DATE(created_at) = CURDATE() AND status != 'voided'";
$stmt = $db->query($summary_query);
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

// Top Items
$popular_query = "SELECT p.name, SUM(oi.quantity) as total_sold FROM order_items oi JOIN products p ON oi.product_id = p.id JOIN orders o ON oi.order_id = o.id WHERE o.status != 'voided' GROUP BY oi.product_id ORDER BY total_sold DESC LIMIT 5";
$popular_items = $db->query($popular_query)->fetchAll(PDO::FETCH_ASSOC);

// History
$history = $db->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin - Reports</title>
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
            <a href="reports.php" class="nav-link active"><i class="bi bi-graph-up"></i> Reports</a>
            <a href="users.php" class="nav-link"><i class="bi bi-people"></i> Users</a>
            <a href="login.php" class="nav-link logout-link"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
        
        <!-- MAIN CONTENT -->
        <div class="main-panel">
            <div class="action-bar">
                <div>
                    <div class="header-title">Sales Analytics</div>
                    <small class="text-muted">Overview of today's performance</small>
                </div>
                <button onclick="window.print()" class="btn btn-light border rounded-pill px-4"><i class="bi bi-printer"></i> Print</button>
            </div>

            <!-- STATS CARDS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-title"><i class="bi bi-cart-check text-primary me-2"></i> Orders Today</div>
                    <div class="stat-value"><?= $summary['total_orders'] ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-title"><i class="bi bi-currency-dollar text-success me-2"></i> Revenue</div>
                    <div class="stat-value">₱<?= number_format($summary['total_revenue'], 2) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-title"><i class="bi bi-hourglass-split text-warning me-2"></i> Pending</div>
                    <div class="stat-value"><?= $summary['pending_orders'] ?></div>
                </div>
            </div>

            <div class="row">
                <!-- HISTORY TABLE -->
                <div class="col-lg-8">
                    <h5 class="fw-bold mb-3 text-dark">Recent Transactions</h5>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($history as $row): ?>
                            <tr>
                                <td class="fw-bold text-primary"><?= $row['order_number'] ?></td>
                                <td class="fw-bold">₱<?= number_format($row['total_amount'], 2) ?></td>
                                <td>
                                    <?php 
                                        $cls = 'secondary';
                                        if($row['status'] == 'completed') $cls = 'success';
                                        if($row['status'] == 'voided') $cls = 'danger';
                                        if($row['status'] == 'pending') $cls = 'warning';
                                    ?>
                                    <span class="badge bg-<?= $cls ?> bg-opacity-10 text-<?= $cls ?> px-3 rounded-pill">
                                        <?= strtoupper($row['status']) ?>
                                    </span>
                                </td>
                                <td class="text-muted small"><?= date('h:i A', strtotime($row['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- TOP ITEMS -->
                <div class="col-lg-4">
                    <h5 class="fw-bold mb-3 text-dark">Top Selling Items</h5>
                    <div class="stat-card p-0 overflow-hidden">
                        <ul class="list-group list-group-flush">
                            <?php foreach($popular_items as $item): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center p-3 border-light">
                                <span class="fw-bold text-dark"><?= $item['name'] ?></span>
                                <span class="badge bg-primary rounded-pill"><?= $item['total_sold'] ?> sold</span>
                            </li>
                            <?php endforeach; ?>
                            <?php if(empty($popular_items)): ?>
                                <li class="list-group-item text-center text-muted p-4">No sales yet</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- WebSocket Reloader -->
    <script>
        const wsProtocol = window.location.protocol === 'https:' ? 'wss://' : 'ws://';
        const wsHost = window.location.hostname;
        try {
            const conn = new WebSocket(wsProtocol + wsHost + ':8080');
            conn.onmessage = function(e) {
                const data = JSON.parse(e.data);
                if (data.type === 'NEW_ORDER' || data.type === 'STATUS_UPDATE') {
                    location.reload();
                }
            };
        } catch(e){}
    </script>
</body>
</html>