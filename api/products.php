<?php
require_once 'db.php';

// GET /api/products.php  → returns all products with stock
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $result = $conn->query("
        SELECT id, name, selling_price AS price, quantity AS stock
        FROM product
        WHERE quantity > 0
    ");

    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }

    echo json_encode(['status' => 'success', 'data' => $products]);
}

$conn->close();
?>