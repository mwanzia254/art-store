<?php
require_once "../config/database.php";
require_once "../includes/auth_check.php";

// Only admin and manager
if(!in_array($_SESSION['role'], ['admin','manager'])){
    header("Location: ../index.php");
    exit();
}

$message = "";

// Filter by date
$filter_date = "";
if(isset($_GET['filter_date']) && !empty($_GET['filter_date'])){
    $filter_date = $_GET['filter_date'];
}

// Fetch sales items
$sql = "
    SELECT s.*, p.product_name, u.full_name AS cashier
    FROM sales s
    LEFT JOIN products p ON s.product_id = p.id
    LEFT JOIN users u ON s.cashier_id = u.id
";

if($filter_date){
    $sql .= " WHERE DATE(s.sale_date) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $filter_date);
    $stmt->execute();
    $sales = $stmt->get_result();
} else {
    $sales = $conn->query($sql);
}

if(!$sales){
    die("Database Error: " . $conn->error);
}

include "../includes/sidebar.php";
?>

<div class="main-content">
<h2>Sales Items</h2>

<!-- Filter by Date -->
<form method="GET" class="filter-form">
    <input type="date" name="filter_date" value="<?= htmlspecialchars($filter_date) ?>">
    <button type="submit">Filter</button>
    <a href="salesItems.php" class="btn-reset">Reset</a>
</form>

<table class="styled-table">
<tr>
    <th>Product</th>
    <th>Quantity</th>
    <th>Total Price</th>
    <th>Cashier</th>
    <th>Date</th>
</tr>

<?php if($sales->num_rows > 0): ?>
    <?php while($row = $sales->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($row['product_name']) ?></td>
        <td><?= $row['quantity'] ?></td>
        <td>Ksh <?= number_format($row['total_price'],2) ?></td>
        <td><?= htmlspecialchars($row['cashier'] ?? 'N/A') ?></td>
        <td><?= $row['sale_date'] ?></td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="5">No sales found.</td></tr>
<?php endif; ?>
</table>
</div>

<?php include "../includes/footer.php"; ?>

<style>
.filter-form{margin-bottom:20px; display:flex; gap:10px;}
.filter-form input{padding:8px;border:1px solid #ccc;border-radius:5px;}
.filter-form button, .btn-reset{padding:8px 12px; background:#2563eb;color:white;border:none;border-radius:5px; text-decoration:none;}
.btn-reset{background:#6b7280;}
.styled-table{width:100%;border-collapse:collapse;background:white;box-shadow:0 5px 15px rgba(0,0,0,0.05);}
.styled-table th, .styled-table td{padding:12px;border-bottom:1px solid #eee;}
.styled-table th{background:#f1f5f9;text-align:left;}
</style>
