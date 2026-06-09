<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

// Only cashier can access
if($_SESSION['role'] != 'cashier'){
    header("Location: ../index.php");
    exit();
}

// Fetch notifications

// 1. Low Stock Products
$lowStockQuery = $conn->query("SELECT id, product_name, quantity FROM products WHERE quantity <= 5 ORDER BY quantity ASC");

// 2. Sales Milestones (optional: total sales today exceeding Ksh 10,000)
$salesToday = $conn->query("SELECT SUM(total_price) as total FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc()['total'] ?? 0;
$milestoneReached = $salesToday >= 10000 ? true : false;

include "../includes/sidebar_cashier.php";
?>

<div class="main-content">
    <h1>Notifications</h1>
    <p>Welcome <strong><?= htmlspecialchars($_SESSION['name']); ?></strong></p>

    <!-- Low Stock Notifications -->
    <div class="notifications">
        <h2>Low Stock Alerts</h2>
        <?php if($lowStockQuery->num_rows > 0): ?>
            <ul>
                <?php while($row = $lowStockQuery->fetch_assoc()): ?>
                    <li>
                        <strong><?= htmlspecialchars($row['product_name']); ?></strong> 
                        - Only <?= $row['quantity']; ?> left in stock!
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p>No low stock items. 👍</p>
        <?php endif; ?>
    </div>

    <!-- Sales Milestone -->
    <div class="notifications">
        <h2>Sales Milestones</h2>
        <?php if($milestoneReached): ?>
            <p class="milestone">🎉 Congrats! Today’s sales reached Ksh <?= number_format($salesToday,2); ?>!</p>
        <?php else: ?>
            <p>No milestones reached yet. Total sales today: Ksh <?= number_format($salesToday,2); ?></p>
        <?php endif; ?>
    </div>
</div>

<?php include "../includes/footer.php"; ?>

<style>
.main-content{
    padding:20px;
    margin-left:250px;
}

.notifications{
    background:#f1f5f9;
    padding:20px;
    border-radius:10px;
    margin-bottom:20px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.notifications h2{
    color:#2563eb;
    margin-bottom:10px;
}

.notifications ul{
    list-style-type: none;
    padding-left:0;
}

.notifications li{
    padding:10px 0;
    border-bottom:1px solid #e2e8f0;
    font-weight:500;
}

.milestone{
    color:#16a34a;
    font-weight:600;
    font-size:18px;
}

</style>
