<?php
session_start();
header('Content-Type: application/json');
require_once '../db.php';

// 1. Security Check: Dapat Cashier o Admin lang
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['cashier', 'admin'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check Input
$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing Order ID']);
    exit();
}

$order_id = $data['order_id'];
$database = new Database();
$db = $database->connect();

try {
    // Start Transaction
    $db->beginTransaction();

    // 2. CHECK STATUS FIRST (Pinaka-importante!)
    // Ginagamitan natin ng FOR UPDATE para i-lock yung row. 
    // Walang ibang pwedeng gumalaw sa order na 'to habang prinoprocess natin.
    $check_query = "SELECT status FROM orders WHERE id = :id FOR UPDATE";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':id', $order_id);
    $check_stmt->execute();
    $order = $check_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new Exception("Order not found.");
    }

    // Kung voided na, wag na ituloy! Ito ang fix sa "Magic Stock"
    if ($order['status'] === 'voided') {
        throw new Exception("This order is already voided.");
    }

    // Kung completed/finalized na, bawal na rin i-void (optional rule)
    if ($order['status'] === 'completed') {
        throw new Exception("Cannot void a completed order.");
    }

    // 3. Get Items para ibalik sa stock
    $items_query = "SELECT product_id, quantity FROM order_items WHERE order_id = :order_id";
    $items_stmt = $db->prepare($items_query);
    $items_stmt->bindParam(':order_id', $order_id);
    $items_stmt->execute();
    $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Loop to Restore Stock
    foreach ($items as $item) {
        $update_stock = "UPDATE products SET stock = stock + :qty WHERE id = :id";
        $stock_stmt = $db->prepare($update_stock);
        $stock_stmt->bindParam(':qty', $item['quantity']);
        $stock_stmt->bindParam(':id', $item['product_id']);
        $stock_stmt->execute();
    }

    // 5. Update Order Status to 'voided'
    $void_query = "UPDATE orders SET status = 'voided' WHERE id = :order_id";
    $void_stmt = $db->prepare($void_query);
    $void_stmt->bindParam(':order_id', $order_id);
    $void_stmt->execute();

    // Commit changes
    $db->commit();
    
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>