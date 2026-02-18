<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'kitchen' && $_SESSION['role'] !== 'admin')) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->connect();

$active_query = "SELECT o.*, GROUP_CONCAT(CONCAT(oi.quantity, 'x ', p.name) SEPARATOR '<br>') as item_details 
                 FROM orders o 
                 JOIN order_items oi ON o.id = oi.order_id 
                 JOIN products p ON oi.product_id = p.id 
                 WHERE o.status IN ('pending', 'preparing', 'ready') 
                 GROUP BY o.id 
                 ORDER BY o.created_at ASC";
$active_stmt = $db->prepare($active_query);
$active_stmt->execute();
$active_orders = $active_stmt->fetchAll(PDO::FETCH_ASSOC);

$history_query = "SELECT o.*, GROUP_CONCAT(CONCAT(oi.quantity, 'x ', p.name) SEPARATOR '<br>') as item_details 
                  FROM orders o 
                  JOIN order_items oi ON o.id = oi.order_id 
                  JOIN products p ON oi.product_id = p.id 
                  WHERE o.status = 'completed' 
                  GROUP BY o.id 
                  ORDER BY o.created_at DESC LIMIT 20";
$history_stmt = $db->prepare($history_query);
$history_stmt->execute();
$history_orders = $history_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Kitchen Monitor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/kitchen.css">
    <style>
        .conn-status { position: fixed; bottom: 10px; right: 10px; font-size: 0.8rem; color: #aaa; }
        .dot { height: 10px; width: 10px; background-color: red; border-radius: 50%; display: inline-block; margin-right: 5px; }
        .online { background-color: #2ecc71; }
    </style>
</head>
<body>
    <div class="kitchen-header">
        <h3 class="fw-bold m-0">Kitchen Monitor</h3>
        <a href="login.php" class="btn btn-outline-danger rounded-pill px-4">Logout</a>
    </div>

    <!-- TABS -->
    <div class="nav-tabs-custom">
        <button class="tab-btn active" data-bs-toggle="pill" data-bs-target="#active-tab">Active Orders</button>
        <button class="tab-btn" data-bs-toggle="pill" data-bs-target="#history-tab">History</button>
    </div>

    <div class="tab-content">
        <!-- ACTIVE ORDERS -->
        <div class="tab-pane fade show active" id="active-tab">
            <div class="order-grid" id="order-container">
                <?php if(empty($active_orders)): ?>
                    <div class="text-center w-100 text-muted mt-5">No active orders</div>
                <?php endif; ?>

                <?php foreach($active_orders as $order): ?>
                <div class="kitchen-card status-<?= $order['status'] ?>" id="order-<?= $order['id'] ?>">
                    <div class="card-header">
                        <div><span class="order-num"><?= $order['order_number'] ?></span></div>
                        <span class="badge <?= ($order['order_type'] === 'Take Out') ? 'badge-takeout' : 'badge-dinein' ?>">
                            <?= strtoupper($order['order_type']) ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <small class="text-muted d-block mb-3">Time: <?= date('h:i A', strtotime($order['created_at'])) ?></small>
                        <div class="items-list"><?= $order['item_details'] ?></div>
                    </div>
                    <div class="card-footer">
                        <?php if($order['status'] == 'pending'): ?>
                            <button class="btn btn-warning w-100 rounded-pill fw-bold" onclick="updateStatus(<?= $order['id'] ?>, 'preparing')">Start Preparing</button>
                        <?php elseif($order['status'] == 'preparing'): ?>
                            <button class="btn btn-primary w-100 rounded-pill fw-bold" onclick="updateStatus(<?= $order['id'] ?>, 'ready')">Mark as Ready</button>
                        <?php elseif($order['status'] == 'ready'): ?>
                            <button class="btn btn-success w-100 rounded-pill fw-bold" onclick="updateStatus(<?= $order['id'] ?>, 'completed')">Complete Order</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- HISTORY -->
        <div class="tab-pane fade" id="history-tab">
            <div class="container">
                <div class="card border-0 shadow-sm p-3">
                    <table class="table table-hover">
                        <thead><tr><th>Order #</th><th>Type</th><th>Items</th><th>Total</th></tr></thead>
                        <tbody>
                            <?php foreach($history_orders as $h): ?>
                            <tr>
                                <td class="fw-bold"><?= $h['order_number'] ?></td>
                                <td><?= $h['order_type'] ?></td>
                                <td><?= $h['item_details'] ?></td>
                                <td>₱<?= number_format($h['total_amount'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="conn-status">
        <span id="ws-dot" class="dot"></span> <span id="ws-text">Disconnected</span>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let conn = null;

        function connectWebSocket() {
            const wsProtocol = window.location.protocol === 'https:' ? 'wss://' : 'ws://';
            const wsHost = window.location.hostname;
            conn = new WebSocket(wsProtocol + wsHost + ':8080');

            conn.onopen = function() {
                document.getElementById('ws-dot').classList.add('online');
                document.getElementById('ws-text').innerText = "Realtime Active";
            };

            conn.onmessage = function(e) {
                const data = JSON.parse(e.data);
                if (data.type === 'NEW_ORDER' || data.type === 'STATUS_UPDATE' || data.type === 'VOID_ORDER') {
                    location.reload();
                }
            };

            conn.onclose = function() {
                document.getElementById('ws-dot').classList.remove('online');
                document.getElementById('ws-text').innerText = "Disconnected (Retrying...)";
                setTimeout(connectWebSocket, 3000);
            };
        }

        connectWebSocket();

        function updateStatus(id, status) {
            fetch('update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ order_id: id, status: status })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (conn.readyState === WebSocket.OPEN) {
                        conn.send(JSON.stringify({ type: 'STATUS_UPDATE', order_id: id, status: status }));
                    }
                    location.reload();
                }
            });
        }
    </script>
</body>
</html>