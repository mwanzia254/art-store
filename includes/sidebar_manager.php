<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">
    <h2>Manager Panel</h2>
    <ul>
        <li class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        </li>
        <li class="<?= $currentPage == 'products.php' ? 'active' : '' ?>">
            <a href="products.php"><i class="fas fa-paint-brush"></i> Products</a>
        </li>
        <li class="<?= $currentPage == 'sales.php' ? 'active' : '' ?>">
            <a href="sales.php"><i class="fas fa-cash-register"></i> Sales</a>
        </li>
        <li class="<?= $currentPage == 'cashier.php' ? 'active' : '' ?>">
            <a href="cashier.php"><i class="fas fa-users"></i> Cashier</a>
        </li>
        <li class="<?= $currentPage == 'profile.php' ? 'active' : '' ?>">
            <a href="profile.php"><i class="fas fa-profile"></i> Profile</a>
        </li>
        <li>
            <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </li>
    </ul>
</div>

<style>
.sidebar{
    width:220px; background:#2563eb; min-height:100vh; padding:20px; color:white; float:left;
}
.sidebar h2{text-align:center; margin-bottom:30px;}
.sidebar ul{list-style:none; padding:0;}
.sidebar ul li{margin-bottom:15px;}
.sidebar ul li a{
    color:white; text-decoration:none; display:flex; align-items:center; gap:10px; padding:10px; border-radius:6px; transition:0.2s;
}
.sidebar ul li a:hover, .sidebar ul li.active a{background:#1e40af;}
.sidebar ul li a i{width:20px; text-align:center;}
</style>
