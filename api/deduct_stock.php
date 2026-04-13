<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Expected: { "items": [{"product_id": 1, "qty": 2}, ...] }
if (!isset($input['items']) || !is_array($input['items'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payload']);
    exit;
}

$errors = [];
$conn->begin_transaction();

try {
    foreach ($input['items'] as $item) {
        $id  = (int) $item['product_id'];
        $qty = (int) $item['qty'];

        // Check stock first
        $check = $conn->query("SELECT quantity FROM product WHERE id = $id FOR UPDATE");
        $row   = $check->fetch_assoc();

        if (!$row) {
            throw new Exception("Product ID $id not found");
        }
        if ($row['quantity'] < $qty) {
            throw new Exception("Insufficient stock for product ID $id");
        }

        // Deduct
        $conn->query("UPDATE product SET quantity = quantity - $qty WHERE id = $id");
    }

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Stock updated']);

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(409);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

$conn->close();
?>