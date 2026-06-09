<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

// ------------------
// SESSION CHECK
// ------------------
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'cashier') {
    die("Error: Cashier not logged in properly.");
}
$cashierId = $_SESSION['id'];
$cashierName = $_SESSION['name'];

// ------------------
// HANDLE NEW SALE
// ------------------
$message = "";
if (isset($_POST['save_sale'])) {
    $productId = $_POST['product_id'] ?? 0;
    $quantity = (int)($_POST['quantity'] ?? 0);

    if ($productId && $quantity > 0) {
        // Get product price
        $product = $conn->query("SELECT price FROM products WHERE id='$productId'")->fetch_assoc();
        if ($product) {
            $totalPrice = $product['price'] * $quantity;
            $saleDate = date('Y-m-d H:i:s');

            $stmt = $conn->prepare("INSERT INTO sales (product_id, cashier_id, quantity, total_price, sale_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiids", $productId, $cashierId, $quantity, $totalPrice, $saleDate);
            if ($stmt->execute()) {
                $message = "<p style='color:green;'>Sale saved successfully!</p>";
            } else {
                $message = "<p style='color:red;'>Error saving sale: ".$stmt->error."</p>";
            }
            $stmt->close();
        } else {
            $message = "<p style='color:red;'>Invalid product selected.</p>";
        }
    } else {
        $message = "<p style='color:red;'>Please select product and quantity.</p>";
    }
}

// ------------------
// FETCH SALES WITH FILTERS
// ------------------
$fromDate = $_GET['from_date'] ?? "";
$toDate = $_GET['to_date'] ?? "";
$search = $_GET['search'] ?? "";

$sql = "SELECT s.*, p.product_name, p.price as product_price, u.full_name as cashier_name
        FROM sales s
        LEFT JOIN products p ON s.product_id = p.id
        LEFT JOIN users u ON s.cashier_id = u.id";

$where = [];
if ($fromDate) $where[] = "s.sale_date >= '$fromDate'";
if ($toDate) $where[] = "s.sale_date <= '$toDate'";
if ($search) $where[] = "p.product_name LIKE '%".$conn->real_escape_string($search)."%'";

if ($where) $sql .= " WHERE ".implode(" AND ", $where);
$sql .= " ORDER BY s.sale_date DESC";

$sales = $conn->query($sql);
if (!$sales) die("Database Error: ".$conn->error);

// Calculate total sales
$totalSales = 0;
if ($sales->num_rows > 0) {
    while ($row = $sales->fetch_assoc()) $totalSales += $row['total_price'];
    $sales->data_seek(0);
}

include "../includes/sidebar_cashier.php";
?>

<div class="main-content">
    <h1>Sales Report</h1>
    <p>Welcome <strong><?= htmlspecialchars($cashierName) ?></strong></p>

    <!-- Display message -->
    <?= $message ?>

    <!-- NEW SALE FORM -->
    <div class="save-sale-form card card-blue">
        <h2>New Sale</h2>
        <form method="POST">
            <select name="product_id" required>
                <option value="">Select Product</option>
                <?php
                $products = $conn->query("SELECT id, product_name, price FROM products");
                while ($p = $products->fetch_assoc()) {
                    echo "<option value='{$p['id']}'>{$p['product_name']} - Ksh ".number_format($p['price'],2)."</option>";
                }
                ?>
            </select>
            <input type="number" name="quantity" min="1" placeholder="Quantity" required>
            <button type="submit" name="save_sale" class="btn btn-green">Save Sale</button>
        </form>
    </div>

    <!-- FILTERS -->
    <form method="GET" class="search-box">
        <input type="text" name="search" placeholder="Product Name" value="<?= htmlspecialchars($search) ?>">
        <input type="date" name="from_date" value="<?= htmlspecialchars($fromDate) ?>">
        <input type="date" name="to_date" value="<?= htmlspecialchars($toDate) ?>">
        <button type="submit">Filter</button>
    </form>

    <!-- DASHBOARD CARDS -->
    <div class="dashboard-cards">
        <div class="card card-blue">
            <h3>Total Sales</h3>
            <p>Ksh <?= number_format($totalSales,2) ?></p>
        </div>
        <div class="card card-green">
            <h3>Total Transactions</h3>
            <p><?= $sales->num_rows ?></p>
        </div>
    </div>

    <!-- SALES TABLE -->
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

<?php include "../includes/footer.php"; ?>

<style>
.main-content{padding:20px; margin-left:250px;}
.dashboard-cards{display:flex; flex-wrap:wrap; gap:20px; margin-top:20px;}
.card{flex:1; min-width:220px; padding:25px; border-radius:12px; color:white; text-align:center; box-shadow:0 10px 20px rgba(0,0,0,0.1);}
.card-blue{background:linear-gradient(135deg,#2563eb,#3b82f6);}
.card-green{background:linear-gradient(135deg,#16a34a,#4ade80);}
.btn{padding:10px 18px; border:none; border-radius:6px; color:white; cursor:pointer;}
.btn-green{background:#16a34a;}
.btn-green:hover{background:#15803d;}
.table-container{overflow-x:auto; margin-top:20px;}
.styled-table{width:100%; border-collapse:collapse; background:white;}
.styled-table th, .styled-table td{padding:12px; border-bottom:1px solid #eee; text-align:center;}
.styled-table th{background:#f1f5f9;}
.save-sale-form{max-width:500px; margin:20px 0; padding:25px; border-radius:12px; color:white; box-shadow:0 10px 20px rgba(0,0,0,0.1);}
.save-sale-form h2{margin-bottom:15px;}
.save-sale-form select, .save-sale-form input{width:calc(50% - 10px); margin:5px; padding:10px; border-radius:6px; border:none;}
</style>