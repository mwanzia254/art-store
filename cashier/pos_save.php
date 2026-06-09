<?php
session_start();
require_once "../config/database.php";

header("Content-Type: application/json");

/* =========================
   CHECK LOGIN
========================= */
if(!isset($_SESSION['user_id'])){
    echo json_encode([
        "success" => false,
        "message" => "Not logged in"
    ]);
    exit;
}

/* =========================
   GET JSON INPUT
========================= */
$data = json_decode(file_get_contents("php://input"), true);

if(!isset($data['cart']) || empty($data['cart'])){
    echo json_encode([
        "success" => false,
        "message" => "Cart is empty"
    ]);
    exit;
}

$cart = $data['cart'];

/* =========================
   START TRANSACTION
========================= */
$conn->begin_transaction();

try {
    $cashier_id = $_SESSION['user_id'];
    $sale_date = date("Y-m-d H:i:s");

    foreach($cart as $item){

        if(!isset($item['id'], $item['qty'], $item['price'])){
            throw new Exception("Invalid cart data");
        }

        $product_id = intval($item['id']);
        $qty = intval($item['qty']);
        $price = floatval($item['price']);
        $total_price = $qty * $price;

        // Check stock
        $stmtStockCheck = $conn->prepare("SELECT quantity FROM products WHERE id = ?");
        $stmtStockCheck->bind_param("i", $product_id);
        $stmtStockCheck->execute();
        $result = $stmtStockCheck->get_result();
        $product = $result->fetch_assoc();

        if(!$product){
            throw new Exception("Product not found: ID $product_id");
        }

        if($product['quantity'] < $qty){
            throw new Exception("Not enough stock for product ID $product_id");
        }

        // Insert into sales
        $stmtSale = $conn->prepare("
            INSERT INTO sales (product_id, quantity, total_price, cashier_id, sale_date, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmtSale->bind_param("iidis", $product_id, $qty, $total_price, $cashier_id, $sale_date);
        $stmtSale->execute();

        // Update stock
        $stmtUpdateStock = $conn->prepare("
            UPDATE products
            SET quantity = quantity - ?
            WHERE id = ?
        ");
        $stmtUpdateStock->bind_param("ii", $qty, $product_id);
        $stmtUpdateStock->execute();

        if($stmtUpdateStock->affected_rows === 0){
            throw new Exception("Failed to update stock for product ID $product_id");
        }
    }

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Sale completed successfully"
    ]);

} catch(Exception $e){

    $conn->rollback();

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
?>