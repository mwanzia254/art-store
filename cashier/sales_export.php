<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

// Only cashier can export
if ($_SESSION['role'] != 'cashier') {
    header("Location: ../index.php");
    exit();
}

if (isset($_POST['export_csv'])) {

    $where = [];
    $sql = "
        SELECT s.*, p.product_name, p.price as product_price, u.full_name as cashier_name
        FROM sales s
        LEFT JOIN products p ON s.product_id = p.id
        LEFT JOIN users u ON s.cashier_id = u.id
    ";

    // Apply filters from GET (optional)
    if (isset($_GET['from_date']) && !empty($_GET['from_date'])) {
        $fromDate = $_GET['from_date'];
        $where[] = "s.sale_date >= '$fromDate'";
    }

    if (isset($_GET['to_date']) && !empty($_GET['to_date'])) {
        $toDate = $_GET['to_date'];
        $where[] = "s.sale_date <= '$toDate'";
    }

    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $search = $conn->real_escape_string($_GET['search']);
        $where[] = "p.product_name LIKE '%$search%'";
    }

    if (count($where) > 0) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }

    $sql .= " ORDER BY s.sale_date DESC";

    $result = $conn->query($sql);
    if (!$result) die("Database Error: " . $conn->error);

    // Set headers to download CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=sales_export.csv');

    $output = fopen('php://output', 'w');

    // CSV Column headers
    fputcsv($output, ['ID','Product','Cashier','Quantity','Unit Price','Total','Date']);

    // Output data
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['id'],
                $row['product_name'] ?? 'N/A',
                $row['cashier_name'] ?? 'N/A',
                $row['quantity'],
                number_format($row['product_price'], 2),
                number_format($row['total_price'], 2),
                $row['sale_date']
            ]);
        }
    }

    fclose($output);
    exit();
}
?>
