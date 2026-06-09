<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

// Only cashier can access
if ($_SESSION['role'] != 'cashier') {
    header("Location: ../index.php");
    exit();
}

// Filters
$fromDate = $toDate = $search = "";
$where = [];

$sql = "
    SELECT s.*, p.product_name, p.price as product_price, u.full_name as cashier_name
    FROM sales s
    LEFT JOIN products p ON s.product_id = p.id
    LEFT JOIN users u ON s.cashier_id = u.id
";

// Apply filters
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

$sales = $conn->query($sql);
if (!$sales) die("Database Error: " . $conn->error);

// Calculate total sales
$totalSales = 0;
if ($sales->num_rows > 0) {
    while ($row = $sales->fetch_assoc()) {
        $totalSales += $row['total_price'];
    }
    $sales->data_seek(0); // Reset pointer for table
}

include "../includes/sidebar_cashier.php";
?>

<div class="main-content">
    <h1>Sales Report</h1>
    <p>Welcome <strong><?= htmlspecialchars($_SESSION['name']); ?></strong></p>

    <!-- Filters -->
    <form method="GET" class="search-box">
        <input type="text" name="search" placeholder="Product Name" value="<?= htmlspecialchars($search) ?>">
        <input type="date" name="from_date" value="<?= htmlspecialchars($fromDate) ?>">
        <input type="date" name="to_date" value="<?= htmlspecialchars($toDate) ?>">
        <button type="submit">Filter</button>
    </form>

    <!-- Total Sales -->
    <div class="dashboard-cards">
        <div class="card card-blue">
            <h3>Total Sales</h3>
            <p>Ksh <?= number_format($totalSales, 2); ?></p>
        </div>
        <div class="card card-green">
            <h3>Total Transactions</h3>
            <p><?= $sales->num_rows ?></p>
        </div>
    </div>

    <!-- Export CSV -->
    <form method="POST" action="sales_export.php">
        <button type="submit" name="export_csv" class="btn btn-orange">Export CSV</button>
    </form>

    <!-- Sales Table -->
    <div class="table-container">
        <table class="styled-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product</th>
                    <th>Cashier</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($sales->num_rows > 0): ?>
                <?php while ($row = $sales->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['product_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['cashier_name'] ?? 'N/A') ?></td>
                        <td><?= $row['quantity'] ?></td>
                        <td>Ksh <?= number_format($row['product_price'], 2) ?></td>
                        <td>Ksh <?= number_format($row['total_price'], 2) ?></td>
                        <td><?= $row['sale_date'] ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align:center;">No sales found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>

<style>
.main-content{padding:20px; margin-left:250px;}

/* Dashboard Cards */
.dashboard-cards{display:flex; flex-wrap:wrap; gap:20px; margin-top:20px;}
.card{flex:1; min-width:220px; padding:25px; border-radius:12px; color:white; text-align:center; box-shadow:0 10px 20px rgba(0,0,0,0.1); transition:0.3s;}
.card:hover{transform:translateY(-5px);}
.card h3{font-size:16px; margin-bottom:10px;}
.card p{font-size:28px; font-weight:600;}
.card-blue{background:linear-gradient(135deg,#2563eb,#3b82f6);}
.card-green{background:linear-gradient(135deg,#16a34a,#4ade80);}

/* Buttons */
.btn{display:inline-block; padding:10px 18px; margin-bottom:10px; color:white; text-decoration:none; border-radius:6px; transition:0.3s; border:none; cursor:pointer;}
.btn-orange{background:#f97316;}
.btn-orange:hover{background:#ea580c;}

/* Table */
.table-container{overflow-x:auto; margin-top:20px;}
.styled-table{width:100%; border-collapse:collapse; background:white; box-shadow:0 5px 15px rgba(0,0,0,0.05);}
.styled-table th,.styled-table td{padding:12px; border-bottom:1px solid #eee; text-align:center;}
.styled-table th{background:#f1f5f9; text-align:center;}
</style>
