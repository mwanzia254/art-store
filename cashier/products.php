<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

/* =========================
   SUMMARY CARDS
========================= */

$totalProductsQuery = $conn->query("SELECT COUNT(*) AS total FROM products");
$totalProducts = $totalProductsQuery->fetch_assoc()['total'];

$lowStockQuery = $conn->query("SELECT COUNT(*) AS total FROM products WHERE quantity <= 5");
$lowStock = $lowStockQuery->fetch_assoc()['total'];


/* =========================
   SEARCH + FETCH PRODUCTS
========================= */

$search = "";

$sql = "
SELECT 
    p.id,
    p.product_name,
    p.price,
    p.quantity,
    p.image,
    c.category_name,
    s.supplier_name
FROM products p
LEFT JOIN categories c ON p.category_id = c.id
LEFT JOIN suppliers s ON p.supplier_id = s.id
";

$params = [];
$types = "";

if(isset($_GET['search']) && !empty(trim($_GET['search']))){

    $search = trim($_GET['search']);

    $sql .= " WHERE p.product_name LIKE ? ";

    $params[] = "%".$search."%";
    $types .= "s";
}

$sql .= " ORDER BY p.product_name ASC";

$stmt = $conn->prepare($sql);

if(!empty($params)){
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$products = $stmt->get_result();


include "../includes/sidebar_cashier.php";
?>

<!DOCTYPE html>
<html>
<head>

<title>Products</title>

<style>

/* Layout fix for sidebar overlap */

.dashboard-container{
    background:#f4f6f9;
    min-height:100vh;
}

/* IMPORTANT: match sidebar width */
.main-content{

    margin-left:250px;   /* same as sidebar width */

    padding:20px;

    min-height:100vh;

    transition:0.3s;
}

.page-title{
    font-size:24px;
    font-weight:600;
    margin-bottom:15px;
}


/* Cards */

.dashboard-cards{
    display:flex;
    gap:20px;
    margin-bottom:20px;
}

.card{
    flex:1;
    background:white;
    padding:20px;
    border-radius:10px;
    box-shadow:0 3px 10px rgba(0,0,0,0.05);
    text-align:center;
}

.card h3{
    margin:0;
    color:#64748b;
}

.card p{
    font-size:26px;
    font-weight:bold;
    color:#2563eb;
}


/* Search */

.search-box{
    margin-bottom:15px;
    display:flex;
    gap:10px;
}

.search-box input{
    flex:1;
    padding:10px;
    border:1px solid #ccc;
    border-radius:6px;
}

.search-box button{
    padding:10px 15px;
    border:none;
    background:#2563eb;
    color:white;
    border-radius:6px;
    cursor:pointer;
}


/* Table */

.table-box{
    background:white;
    border-radius:10px;
    box-shadow:0 3px 10px rgba(0,0,0,0.05);
    overflow:hidden;
}

table{
    width:100%;
    border-collapse:collapse;
}

th{
    background:#2563eb;
    color:white;
    padding:12px;
}

td{
    padding:12px;
    border-bottom:1px solid #eee;
}

.product-img{
    width:45px;
    height:45px;
    object-fit:cover;
    border-radius:6px;
}

.no-image{
    color:#999;
}

.stock{
    padding:4px 10px;
    border-radius:20px;
    color:white;
    font-size:12px;
}

.instock{
    background:#16a34a;
}

.lowstock{
    background:#f59e0b;
}

.outstock{
    background:#dc2626;
}

.price{
    font-weight:bold;
    color:#2563eb;
}

</style>

</head>

<body>

<div class="dashboard-container">

<div class="main-content">

<div class="page-title">Products</div>


<!-- Cards -->

<div class="dashboard-cards">

<div class="card">
<h3>Total Products</h3>
<p><?= $totalProducts ?></p>
</div>

<div class="card">
<h3>Low Stock</h3>
<p><?= $lowStock ?></p>
</div>

</div>



<!-- Search -->

<form method="GET" class="search-box">

<input
type="text"
name="search"
placeholder="Search product..."
value="<?= htmlspecialchars($search) ?>"
>

<button>Search</button>

</form>



<!-- Table -->

<div class="table-box">

<table>

<thead>

<tr>

<th>Image</th>
<th>Product</th>
<th>Category</th>
<th>Supplier</th>
<th>Price</th>
<th>Stock</th>
<th>Status</th>

</tr>

</thead>

<tbody>

<?php if($products->num_rows > 0): ?>

<?php while($row = $products->fetch_assoc()): ?>

<tr>

<td>

<?php if(!empty($row['image'])): ?>

<img src="../uploads/<?= htmlspecialchars($row['image']) ?>" class="product-img">

<?php else: ?>

<span class="no-image">N/A</span>

<?php endif; ?>

</td>

<td><?= htmlspecialchars($row['product_name']) ?></td>

<td><?= htmlspecialchars($row['category_name'] ?? 'N/A') ?></td>

<td><?= htmlspecialchars($row['supplier_name'] ?? 'N/A') ?></td>

<td class="price">Ksh <?= number_format($row['price'],2) ?></td>

<td><?= $row['quantity'] ?></td>

<td>

<?php

if($row['quantity'] == 0){
    echo '<span class="stock outstock">Out of Stock</span>';
}
elseif($row['quantity'] <= 5){
    echo '<span class="stock lowstock">Low Stock</span>';
}
else{
    echo '<span class="stock instock">In Stock</span>';
}

?>

</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
<td colspan="7">No products found</td>
</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

</div>

</body>
</html>