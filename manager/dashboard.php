<?php
require_once "../config/database.php";
require_once "../includes/manager_auth.php";

// Only manager can access
if($_SESSION['role'] != 'manager'){
    header("Location: ../index.php");
    exit();
}

// Filters / Search
$fromDate = $toDate = $search = "";
$where = [];

$sql = "
    SELECT s.*, p.product_name, p.price as product_price, u.full_name as cashier_name
    FROM sales s
    LEFT JOIN products p ON s.product_id = p.id
    LEFT JOIN users u ON s.cashier_id = u.id
";

// Apply filters
if(isset($_GET['from_date']) && !empty($_GET['from_date'])){
    $fromDate = $_GET['from_date'];
    $where[] = "s.sale_date >= '$fromDate'";
}
if(isset($_GET['to_date']) && !empty($_GET['to_date'])){
    $toDate = $_GET['to_date'];
    $where[] = "s.sale_date <= '$toDate'";
}
if(isset($_GET['search']) && !empty($_GET['search'])){
    $search = $conn->real_escape_string($_GET['search']);
    $where[] = "p.product_name LIKE '%$search%'";
}

if(count($where) > 0){
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY s.sale_date DESC";

$sales = $conn->query($sql);
if(!$sales) die("Database Error: " . $conn->error);

// Calculate total sales
$totalSales = 0;
if($sales->num_rows > 0){
    while($row = $sales->fetch_assoc()){
        $totalSales += $row['total_price'];
    }
    $sales->data_seek(0);
}

include "../includes/sidebar_manager.php"; // manager sidebar
?>

<div class="main-content">
    <h1>Manager Sales Dashboard</h1>
    <p>Welcome <strong><?= htmlspecialchars($_SESSION['name']) ?></strong></p>

    <!-- Filters -->
    <form method="GET" class="search-box">
        <input type="text" name="search" placeholder="Product Name" value="<?= htmlspecialchars($search) ?>">
        <input type="date" name="from_date" value="<?= htmlspecialchars($fromDate) ?>">
        <input type="date" name="to_date" value="<?= htmlspecialchars($toDate) ?>">
        <button type="submit">Filter</button>
    </form>

    <!-- Dashboard Cards -->
    <div class="dashboard-cards">
        <div class="card">
            <h3>Total Sales</h3>
            <p>Ksh <?= number_format($totalSales,2) ?></p>
        </div>
        <div class="card">
            <h3>Total Transactions</h3>
            <p><?= $sales->num_rows ?></p>
        </div>
    </div>

    <!-- Export CSV -->
    <form method="POST" action="sales_export.php">
        <button type="submit" name="export_csv" class="btn-primary">Export CSV</button>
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
            <?php if($sales->num_rows > 0): ?>
                <?php while($row = $sales->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['product_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['cashier_name'] ?? 'N/A') ?></td>
                        <td><?= $row['quantity'] ?></td>
                        <td>Ksh <?= number_format($row['product_price'],2) ?></td>
                        <td>Ksh <?= number_format($row['total_price'],2) ?></td>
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

<style>
/* Layout */
.main-content{padding:20px; margin-left:250px;} /* leave space for sidebar */
.dashboard-cards{display:flex;gap:20px;margin-top:20px;flex-wrap:wrap;}
.card{background:white;padding:25px;border-radius:12px;flex:1;min-width:220px;box-shadow:0 10px 20px rgba(0,0,0,0.05);text-align:center;}
.card h3{color:#64748b;margin-bottom:10px;font-size:15px;}
.card p{font-size:26px;font-weight:600;color:#2563eb;}

/* Search */
.search-box{margin:15px 0; display:flex; flex-wrap:wrap; gap:5px;}
.search-box input{padding:8px;border:1px solid #ccc;border-radius:5px;}
.search-box button{padding:8px 12px;background:#2563eb;color:white;border:none;border-radius:5px; cursor:pointer;}

/* Table */
.styled-table{width:100%;border-collapse:collapse;background:white;box-shadow:0 5px 15px rgba(0,0,0,0.05);}
.styled-table th,.styled-table td{padding:12px;border-bottom:1px solid #eee;text-align:center;}
.styled-table th{background:#f1f5f9;}
.btn-primary{background:#2563eb;color:white;padding:6px 10px;border:none;border-radius:6px;cursor:pointer;margin-bottom:10px;}
.table-container{overflow-x:auto;}
</style>
