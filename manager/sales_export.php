<?php
require_once "../config/database.php";
require_once "../includes/manager_auth.php";

// Fetch all sales (only using columns that exist)
$sql = "SELECT s.id, p.product_name, s.quantity, s.total_price
        FROM sales s
        LEFT JOIN products p ON s.product_id = p.id
        ORDER BY s.id DESC";

$result = $conn->query($sql);

if(!$result){
    die("Database error: " . $conn->error);
}

// File name with current date
$filename = "sales_export_" . date('Ymd_His') . ".csv";

// Set headers to download file
header("Content-Type: text/csv");
header("Content-Disposition: attachment; filename=\"$filename\"");

// Open output stream
$output = fopen("php://output", "w");

// Column headers
fputcsv($output, ['ID', 'Product', 'Quantity', 'Total Price']);

// Fetch rows
while($row = $result->fetch_assoc()){
    fputcsv($output, [
        $row['id'],
        $row['product_name'],
        $row['quantity'],
        $row['total_price']
    ]);
}

// Close output stream
fclose($output);
exit();
