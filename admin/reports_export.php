<?php
require_once "../config/database.php";
require_once "../includes/auth_check.php";

// Only admin
if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Get filters
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$supplier_id = $_GET['supplier_id'] ?? '';

$where = "WHERE 1=1";

if($start_date && $end_date){
    $where .= " AND s.created_at BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'";
}

if($supplier_id){
    $where .= " AND p.supplier_id = $supplier_id";
}

// Fetch sales data
$sales_query = "
    SELECT p.product_name, SUM(s.quantity) AS total_qty, SUM(s.quantity*p.price) AS total_sales
    FROM sales s
    INNER JOIN products p ON s.product_id = p.id
    $where
    GROUP BY s.product_id
    ORDER BY total_sales DESC
";

$result = $conn->query($sales_query);
if(!$result) die("Database Error: " . $conn->error);

// Set CSV headers
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sales_report.csv"');

// Open output stream
$output = fopen('php://output', 'w');

// Column headers
fputcsv($output, ['Product Name', 'Total Quantity Sold', 'Total Sales (Ksh)']);

// Output data
if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){
        fputcsv($output, [
            $row['product_name'],
            $row['total_qty'],
            number_format($row['total_sales'], 2)
        ]);
    }
} else {
    fputcsv($output, ['No data found for selected filters']);
}

fclose($output);
exit();
