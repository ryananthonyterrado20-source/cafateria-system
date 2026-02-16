<?php
session_start();
require_once '../db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || empty($data['cart'])) {
        echo json_encode(['success' => false, 'message' => 'Cart is empty']);
        exit();
    }

    $database = new Database();
    $db = $database->connect();

    try {
        $db->beginTransaction();

        $order_number = 'ORD-' . time();
        $total_amount = $data['total'];
        $order_type = $data['order_type'] ?? 'Dine In'; // Eto yung bago

        // Insert Order with order_type
        $query = "INSERT INTO orders (order_number, total_amount, status, order_type) 
                  VALUES (:order_number, :total_amount, 'pending', :order_type)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':order_number', $order_number);
        $stmt->bindParam(':total_amount', $total_amount);
        $stmt->bindParam(':order_type', $order_type);
        $stmt->execute();
        
        $order_id = $db->lastInsertId();

        foreach ($data['cart'] as $item) {
            $item_query = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (:order_id, :product_id, :quantity, :price)";
            $item_stmt = $db->prepare($item_query);
            $item_stmt->bindParam(':order_id', $order_id);
            $item_stmt->bindParam(':product_id', $item['id']);
            $item_stmt->bindParam(':quantity', $item['qty']);
            $item_stmt->bindParam(':price', $item['price']);
            $item_stmt->execute();

            $stock_query = "UPDATE products SET stock = stock - :qty WHERE id = :id";
            $stock_stmt = $db->prepare($stock_query);
            $stock_stmt->bindParam(':qty', $item['qty']);
            $stock_stmt->bindParam(':id', $item['id']);
            $stock_stmt->execute();
        }

        $db->commit();
        echo json_encode(['success' => true, 'order_id' => $order_id, 'order_number' => $order_number]);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}