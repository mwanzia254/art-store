<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

// Only cashier can access
if ($_SESSION['role'] != 'cashier') {
    header("Location: ../index.php");
    exit();
}

// Dashboard Data
$totalSalesToday = $conn->query("SELECT SUM(total_price) as total FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc()['total'] ?? 0;
$totalTransactionsToday = $conn->query("SELECT COUNT(*) as total FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc()['total'] ?? 0;
$totalProducts = $conn->query("SELECT COUNT(*) as total FROM products")->fetch_assoc()['total'] ?? 0;
$lowStock = $conn->query("SELECT COUNT(*) as total FROM products WHERE quantity <= 5")->fetch_assoc()['total'] ?? 0;

include "../includes/sidebar_cashier.php"; // include sidebar
?>

<div class="main-content">
    <h1>Cashier Dashboard</h1>
    <p>Welcome <strong><?= htmlspecialchars($_SESSION['name']); ?></strong></p>

    <!-- Dashboard Cards -->
    <div class="dashboard-cards">
        <div class="card card-blue">
            <h3>Total Sales Today</h3>
            <p>Ksh <?= number_format($totalSalesToday, 2); ?></p>
        </div>
        <div class="card card-green">
            <h3>Transactions Today</h3>
            <p><?= $totalTransactionsToday; ?></p>
        </div>
        <div class="card card-yellow">
            <h3>Total Products</h3>
            <p><?= $totalProducts; ?></p>
        </div>
        <div class="card card-red">
            <h3>Low Stock Items</h3>
            <p><?= $lowStock; ?></p>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="pos.php" class="btn btn-purple">
            <i class="fas fa-cash-register"></i> POS
        </a>
        <a href="sales_report.php" class="btn btn-orange">
            <i class="fas fa-chart-line"></i> Sales Report
        </a>
        <a href="profile.php" class="btn btn-teal">
            <i class="fas fa-user"></i> Profile
        </a>
    </div>
</div>

<?php include "../includes/footer.php"; ?>

<style>
.main-content {
    padding: 20px;
    margin-left: 250px; /* sidebar space */
}

.dashboard-cards {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-top: 20px;
}

.card {
    flex: 1;
    min-width: 220px;
    padding: 25px;
    border-radius: 12px;
    color: white;
    text-align: center;
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    transition: 0.3s;
}
.card:hover {
    transform: translateY(-5px);
}

.card h3 { font-size: 16px; margin-bottom: 10px; }
.card p { font-size: 28px; font-weight: 600; }

/* Card Colors */
.card-blue { background: linear-gradient(135deg, #2563eb, #3b82f6); }
.card-green { background: linear-gradient(135deg, #16a34a, #4ade80); }
.card-yellow { background: linear-gradient(135deg, #ca8a04, #facc15); color: #333; }
.card-red { background: linear-gradient(135deg, #dc2626, #f87171); }

.quick-actions {
    margin-top: 30px;
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 500;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    transition: 0.3s;
}
.btn i { font-size: 18px; }

/* Button Colors */
.btn-purple { background: #8b5cf6; }
.btn-purple:hover { background: #7c3aed; }

.btn-orange { background: #f97316; }
.btn-orange:hover { background: #ea580c; }

.btn-teal { background: #14b8a6; }
.btn-teal:hover { background: #0d9488; }
</style>
