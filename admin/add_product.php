<?php
require_once "../config/database.php";

if (isset($_POST['add_product'])) {

    $name = $_POST['product_name'];
    $category = $_POST['category_id'];
    $supplier = $_POST['supplier_id'];
    $buy = $_POST['buying_price'];
    $sell = $_POST['selling_price'];
    $qty = $_POST['quantity'];

    $sql = "INSERT INTO products 
    (product_name, category_id, supplier_id, buying_price, selling_price, quantity)
    VALUES ('$name','$category','$supplier','$buy','$sell','$qty')";

    if ($conn->query($sql)) {
        echo "Product Added Successfully!";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
