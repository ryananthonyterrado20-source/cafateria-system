<?php
// 1. PINAKA-IMPORTANTE: Pigilan ang PHP na mag-print ng HTML errors sa screen
// Dahil kapag may HTML na sumalo, masisira ang JSON response ng cashier.
error_reporting(E_ALL);
ini_set('display_errors', 0); 
ini_set('log_errors', 1);

session_start();
header('Content-Type: application/json'); // Siguraduhin na JSON ang output
require_once '../db.php';

try {
    // 2. Validations
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid Request Method");
    }

    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception("No data received or invalid JSON.");
    }

    if (empty($data['cart'])) {
        throw new Exception("Cart is empty.");
    }

    $database = new Database();
    $db = $database->connect();

    // Start Transaction (Safety Net)
    $db->beginTransaction();

    // 3. Prepare Data
    $order_number = 'ORD-' . time() . '-' . rand(100, 999);
    $total_amount = $data['total'];
    // Default to 'Dine In' if walang napili (Safety fallback)
    $order_type = isset($data['order_type']) && !empty($data['order_type']) ? $data['order_type'] : 'Dine In';

    // 4. Check Stocks Loop
    foreach ($data['cart'] as $item) {
        // Lock the row for update to prevent race conditions
        $stmt = $db->prepare("SELECT stock, name FROM products WHERE id = :id FOR UPDATE");
        $stmt->bindParam(':id', $item['id']);
        $stmt->execute();
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception("Product ID {$item['id']} not found.");
        }

        if ($product['stock'] < $item['qty']) {
            throw new Exception("Insufficient stock for: " . $product['name']);
        }
    }

    // 5. Insert Order Header
    $query = "INSERT INTO orders (order_number, total_amount, status, order_type) 
              VALUES (:order_number, :total_amount, 'pending', :order_type)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':order_number', $order_number);
    $stmt->bindParam(':total_amount', $total_amount);
    $stmt->bindParam(':order_type', $order_type);
    
    if (!$stmt->execute()) {
        throw new Exception("Database Error: Failed to save order.");
    }
    
    $order_id = $db->lastInsertId();

    // 6. Insert Items & Deduct Stock
    foreach ($data['cart'] as $item) {
        // Insert Item
        $item_query = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                       VALUES (:order_id, :product_id, :quantity, :price)";
        $item_stmt = $db->prepare($item_query);
        $item_stmt->execute([
            ':order_id' => $order_id, 
            ':product_id' => $item['id'], 
            ':quantity' => $item['qty'], 
            ':price' => $item['price']
        ]);

        // Deduct Stock
        $stock_query = "UPDATE products SET stock = stock - :qty WHERE id = :id";
        $stock_stmt = $db->prepare($stock_query);
        $stock_stmt->execute([
            ':qty' => $item['qty'], 
            ':id' => $item['id']
        ]);
    }

    // 7. Success! Commit changes.
    $db->commit();
    echo json_encode([
        'success' => true, 
        'order_id' => $order_id, 
        'order_number' => $order_number
    ]);

} catch (Exception $e) {
    // Kapag may error, ibalik (Rollback) ang database sa dati
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    // Ipadala ang specific error message sa Cashier (JS)
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}
?>