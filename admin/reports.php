<?php
require_once "../config/database.php";
require_once "../includes/auth_check.php";

// Only admin
if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Filter inputs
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

// Fetch sales summary
$sales_query = "
    SELECT p.product_name, SUM(s.quantity) AS total_qty, SUM(s.quantity*p.price) AS total_sales
    FROM sales s
    INNER JOIN products p ON s.product_id = p.id
    $where
    GROUP BY s.product_id
    ORDER BY total_sales DESC
";

$sales = $conn->query($sales_query);
if(!$sales) die("Database Error: " . $conn->error);

// Fetch suppliers for filter dropdown
$suppliers_result = $conn->query("SELECT * FROM suppliers");

// Fetch low stock products (<=5)
$low_stock_result = $conn->query("SELECT * FROM products WHERE quantity <= 5 ORDER BY quantity ASC");

include "../includes/sidebar.php";
?>

<div class="main-content">

<h2>Sales Reports</h2>

<!-- FILTER FORM -->
<form method="GET" class="filter-form">
    <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
    <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
    <select name="supplier_id">
        <option value="">All Suppliers</option>
        <?php while($sup = $suppliers_result->fetch_assoc()): ?>
            <option value="<?= $sup['id'] ?>" <?= $supplier_id==$sup['id']?'selected':'' ?>>
                <?= htmlspecialchars($sup['supplier_name']) ?>
            </option>
        <?php endwhile; ?>
    </select>
    <button type="submit">Filter</button>
    <a href="reports_export.php?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&supplier_id=<?= $supplier_id ?>" class="btn-primary">Export CSV</a>
</form>

<hr>

<!-- SALES TABLE -->
<table class="styled-table">
<tr>
    <th>Product</th>
    <th>Total Quantity Sold</th>
    <th>Total Sales (Ksh)</th>
</tr>

<?php if($sales->num_rows > 0): ?>
    <?php while($row = $sales->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['product_name']) ?></td>
            <td><?= $row['total_qty'] ?></td>
            <td><?= number_format($row['total_sales'], 2) ?></td>
        </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="3">No sales found for the selected filter.</td></tr>
<?php endif; ?>
</table>

<hr>

<!-- LOW STOCK ALERTS -->
<h3>Low Stock Products (<=5)</h3>
<ul>
<?php if($low_stock_result && $low_stock_result->num_rows > 0): ?>
    <?php while($row = $low_stock_result->fetch_assoc()): ?>
        <li><?= htmlspecialchars($row['product_name']) ?> - Qty: <?= $row['quantity'] ?></li>
    <?php endwhile; ?>
<?php else: ?>
    <li>No low stock products.</li>
<?php endif; ?>
</ul>

<!-- SALES CHART -->
<canvas id="salesChart" style="max-width:700px;margin-top:30px;"></canvas>

</div>

<?php include "../includes/footer.php"; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Prepare chart data safely using json_encode
<?php
$sales->data_seek(0);
$chart_labels = [];
$chart_data = [];
while($row = $sales->fetch_assoc()){
    $chart_labels[] = $row['product_name'];
    $chart_data[] = (float)$row['total_sales'];
}
?>

const labels = <?= json_encode($chart_labels) ?>;
const data = <?= json_encode($chart_data) ?>;

const ctx = document.getElementById('salesChart').getContext('2d');
const salesChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Total Sales (Ksh)',
            data: data,
            backgroundColor: 'rgba(37, 99, 235, 0.7)'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            title: { display: true, text: 'Sales by Product' }
        },
        scales: { y: { beginAtZero: true } }
    }
});
</script>

<style>
.filter-form{display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;}
.filter-form input, .filter-form select{padding:8px;border:1px solid #ccc;border-radius:6px;}
.filter-form button, .filter-form .btn-primary{padding:8px 12px;background:#2563eb;color:white;border:none;border-radius:6px;cursor:pointer;text-decoration:none;}
.styled-table{width:100%;border-collapse:collapse;background:white;box-shadow:0 5px 15px rgba(0,0,0,0.05);}
.styled-table th,.styled-table td{padding:12px;border-bottom:1px solid #eee;}
.styled-table th{background:#f1f5f9;text-align:left;}
</style>
