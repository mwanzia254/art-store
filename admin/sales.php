<?php
require_once "../config/database.php";
require_once "../includes/auth_check.php";

// Only admin and manager can access
if(!in_array($_SESSION['role'], ['admin','manager'])){
    header("Location: ../index.php");
    exit();
}

$message = "";

/* =========================
   ADD SALE
========================= */
if(isset($_POST['add_sale'])){

    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    $date = date("Y-m-d H:i:s");

    // Fetch product price and stock
    $stmt = $conn->prepare("SELECT product_name, price, quantity FROM products WHERE id=?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();

    if(!$product){
        $message = "Product not found!";
    } elseif($quantity > $product['quantity']){
        $message = "Insufficient stock!";
    } else {
        $total_price = $product['price'] * $quantity;
        $cashier_id = $_SESSION['user_id'];

        // Insert sale
        $stmt = $conn->prepare("INSERT INTO sales (product_id, quantity, total_price, cashier_id, sale_date) VALUES (?,?,?,?,?)");
        $stmt->bind_param("iidis", $product_id, $quantity, $total_price, $cashier_id, $date);

        if($stmt->execute()){
            // Reduce stock
            $newQty = $product['quantity'] - $quantity;
            $stmt2 = $conn->prepare("UPDATE products SET quantity=? WHERE id=?");
            $stmt2->bind_param("ii", $newQty, $product_id);
            $stmt2->execute();

            $message = "Sale recorded successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }
    }
}

/* =========================
   FETCH DATA
========================= */
$products = $conn->query("SELECT * FROM products WHERE quantity > 0 ORDER BY product_name ASC");
$sales = $conn->query("
    SELECT s.*, p.product_name, u.full_name AS cashier
    FROM sales s
    LEFT JOIN products p ON s.product_id = p.id
    LEFT JOIN users u ON s.cashier_id = u.id
    ORDER BY s.sale_date DESC
");

include "../includes/sidebar.php";
?>

<div class="main-content">
<h2>Sales Management</h2>

<?php if($message): ?>
    <div class="alert"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<!-- ADD SALE FORM -->
<div class="card-form">
<h3>Record New Sale</h3>
<form method="POST">
    <select name="product_id" required>
        <option value="">Select Product</option>
        <?php while($p = $products->fetch_assoc()): ?>
            <option value="<?= $p['id'] ?>">
                <?= htmlspecialchars($p['product_name']) ?> - Stock: <?= $p['quantity'] ?>
            </option>
        <?php endwhile; ?>
    </select>

    <input type="number" name="quantity" placeholder="Quantity" min="1" required>

    <button type="submit" name="add_sale" class="btn-primary">Add Sale</button>
</form>
</div>

<hr>

<!-- SALES TABLE -->
<h3>All Sales</h3>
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
    <tr><td colspan="5">No sales recorded yet.</td></tr>
<?php endif; ?>
</table>
</div>

<?php include "../includes/footer.php"; ?>

<style>
.alert{background:#d1fae5;padding:12px;border-radius:6px;margin-bottom:15px;}
.card-form{background:white;padding:20px;border-radius:10px;box-shadow:0 5px 15px rgba(0,0,0,0.05);margin-bottom:20px;}
.card-form form{display:flex;flex-wrap:wrap;gap:10px;}
.card-form input,.card-form select{padding:10px;border:1px solid #ccc;border-radius:6px;flex:1;min-width:200px;}
.btn-primary{background:#2563eb;color:white;padding:10px 15px;border:none;border-radius:6px;cursor:pointer;}
.styled-table{width:100%;border-collapse:collapse;background:white;box-shadow:0 5px 15px rgba(0,0,0,0.05);}
.styled-table th,.styled-table td{padding:12px;border-bottom:1px solid #eee;}
.styled-table th{background:#f1f5f9;text-align:left;}
</style>
