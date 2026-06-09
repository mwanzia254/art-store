<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

/* =========================
   SECURITY CHECK
========================= */
if ($_SESSION['role'] != 'cashier') {
    header("Location: ../index.php");
    exit();
}

/* =========================
   SUMMARY CARDS
========================= */
// Total pushes
$totalPushQuery = $conn->query("SELECT COUNT(*) AS total FROM stk_push");
$totalPushes = $totalPushQuery->fetch_assoc()['total'];

// Pending pushes
$pendingPushQuery = $conn->query("SELECT COUNT(*) AS total FROM stk_push WHERE status='Pending'");
$pendingPushes = $pendingPushQuery->fetch_assoc()['total'];


/* =========================
   SEARCH + FETCH STK PUSHES
========================= */
$search = "";
$sql = "SELECT * FROM stk_push";

$params = [];
$types = "";

if(isset($_GET['search']) && !empty(trim($_GET['search']))){
    $search = trim($_GET['search']);
    $sql .= " WHERE phonenumber LIKE ?";
    $params[] = "%".$search."%";
    $types .= "s";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if(!empty($params)){
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$pushes = $stmt->get_result();

include "../includes/sidebar_cashier.php";
?>

<!DOCTYPE html>
<html>
<head>
<title>Cashier STK Push</title>
<style>
/* Layout fix for sidebar overlap */
.main-content{
    margin-left:250px;
    padding:20px;
    min-height:100vh;
    background:#f4f6f9;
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

.stock{
    padding:4px 10px;
    border-radius:20px;
    color:white;
    font-size:12px;
}

.pending{
    background:#f59e0b;
}

.success{
    background:#16a34a;
}

.failed{
    background:#dc2626;
}

/* STK Push Form */
.stk-form{
    background:white;
    padding:20px;
    border-radius:10px;
    box-shadow:0 3px 10px rgba(0,0,0,0.05);
    margin-bottom:20px;
}

.stk-form input{
    width:100%;
    padding:10px;
    margin:8px 0;
    border-radius:6px;
    border:1px solid #ccc;
}

.stk-form button{
    background:#2563eb;
    color:white;
    border:none;
    padding:10px;
    border-radius:6px;
    cursor:pointer;
    font-weight:500;
    transition:0.3s;
    width:100%;
}

.stk-form button:hover{
    background:#1d4ed8;
}
</style>
</head>
<body>

<div class="main-content">
<div class="page-title">Cashier STK Push</div>

<!-- Summary Cards -->
<div class="dashboard-cards">
<div class="card">
<h3>Total Pushes</h3>
<p><?= $totalPushes ?></p>
</div>
<div class="card">
<h3>Pending Pushes</h3>
<p><?= $pendingPushes ?></p>
</div>
</div>

<!-- STK Push Form -->
<div class="stk-form">
<form method="POST" action="stk_push.php">
<label>Mpesa Number</label>
<input type="text" name="phonenumber" placeholder="254703519593" required>
<label>Amount (Ksh)</label>
<input type="number" name="amount" placeholder="1" required>
<button type="submit" name="submit">Send STK Push</button>
</form>
</div>

<!-- Search -->
<form method="GET" class="search-box">
<input type="text" name="search" placeholder="Search by number..." value="<?= htmlspecialchars($search) ?>">
<button>Search</button>
</form>

<!-- Table -->
<div class="table-box">
<table>
<thead>
<tr>
<th>Number</th>
<th>Amount</th>
<th>Status</th>
<th>Date</th>
</tr>
</thead>
<tbody>
<?php if($pushes->num_rows > 0): ?>
<?php while($row = $pushes->fetch_assoc()): ?>
<tr>
<td><?= htmlspecialchars($row['phonenumber']) ?></td>
<td>Ksh <?= number_format($row['amount'],2) ?></td>
<td>
<?php 
if($row['status']=='Pending') echo '<span class="stock pending">Pending</span>';
elseif($row['status']=='Success') echo '<span class="stock success">Success</span>';
else echo '<span class="stock failed">Failed</span>';
?>
</td>
<td><?= $row['created_at'] ?></td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="4">No pushes found</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

</div>
</body>
</html>