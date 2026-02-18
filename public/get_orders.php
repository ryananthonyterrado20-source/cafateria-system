<?php
require_once '../db.php';

$database = new Database();
$db = $database->connect();

// Kunin ang Active Orders
$query = "SELECT o.*, GROUP_CONCAT(CONCAT(oi.quantity, 'x ', p.name) SEPARATOR '<br>') as item_details 
          FROM orders o 
          JOIN order_items oi ON o.id = oi.order_id 
          JOIN products p ON oi.product_id = p.id 
          WHERE o.status IN ('pending', 'preparing', 'ready') 
          GROUP BY o.id 
          ORDER BY o.created_at ASC";
$stmt = $db->prepare($query);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($orders)) {
    echo '<div class="text-center w-100 text-muted mt-5">No active orders</div>';
    exit;
}

foreach ($orders as $order): ?>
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