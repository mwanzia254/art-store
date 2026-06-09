<?php
require_once "../config/database.php";
require_once "../includes/auth_check.php";

if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Dashboard Data
$totalUsers = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];
$totalProducts = $conn->query("SELECT COUNT(*) as total FROM products")->fetch_assoc()['total'];
$totalSuppliers = $conn->query("SELECT COUNT(*) as total FROM suppliers")->fetch_assoc()['total'];
$totalSales = $conn->query("SELECT SUM(total_price) as total FROM sales")->fetch_assoc()['total'] ?? 0;
$lowStock = $conn->query("SELECT COUNT(*) as total FROM products WHERE quantity <= 5")->fetch_assoc()['total'];

include "../includes/sidebar.php";
?>

<div class="main-content">

    <h1>Admin Dashboard</h1>
    <p>Welcome <strong><?= $_SESSION['name']; ?></strong></p>

    <div class="dashboard-cards">

        <div class="card">
            <h3>Total Sales</h3>
            <p>Ksh <?= number_format($totalSales,2); ?></p>
        </div>

        <div class="card">
            <h3>Total Products</h3>
            <p><?= $totalProducts; ?></p>
        </div>

        <div class="card">
            <h3>Total Suppliers</h3>
            <p><?= $totalSuppliers; ?></p>
        </div>

        <div class="card">
            <h3>Total Users</h3>
            <p><?= $totalUsers; ?></p>
        </div>

        <div class="card warning">
            <h3>Low Stock Items</h3>
            <p><?= $lowStock; ?></p>
        </div>

    </div>

    <div class="quick-links">
        <a href="users.php" class="btn">Manage Users</a>
        <a href="products.php" class="btn">Manage Products</a>
        <a href="reports.php" class="btn">View Reports</a>
    </div>

</div>

<?php include "../includes/footer.php"; ?>

<style>
.dashboard-cards{
    display:flex;
    gap:20px;
    margin-top:20px;
    flex-wrap:wrap;
}

.card{
    background:white;
    padding:25px;
    border-radius:12px;
    flex:1;
    min-width:220px;
    box-shadow:0 10px 20px rgba(0,0,0,0.05);
    transition:0.3s;
    text-align:center;
}

.card:hover{
    transform:translateY(-6px);
}

.card h3{
    color:#64748b;
    margin-bottom:10px;
    font-size:15px;
}

.card p{
    font-size:26px;
    font-weight:600;
    color:#2563eb;
}

.warning p{
    color:#ef4444;
}

.quick-links{
    margin-top:30px;
}

.btn{
    display:inline-block;
    padding:10px 18px;
    margin-right:10px;
    background:#2563eb;
    color:white;
    text-decoration:none;
    border-radius:6px;
    transition:0.3s;
}

.btn:hover{
    background:#1d4ed8;
}
</style>
