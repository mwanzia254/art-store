<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar" id="sidebar">

    <div class="logo">
        🎨 Arts Supply
        <span class="role">Admin Panel</span>
    </div>

    <ul class="menu">
        <li class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <a href="dashboard.php">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="<?= $currentPage == 'products.php' ? 'active' : '' ?>">
            <a href="products.php">
                <i class="fas fa-paint-brush"></i>
                <span>Products</span>
            </a>
        </li>

        <li class="<?= $currentPage == 'users.php' ? 'active' : '' ?>">
    <a href="users.php">
        <i class="fas fa-users"></i>
        <span>Users</span>
    </a>
</li>

 <li class="<?= $currentPage == 'sales.php' ? 'active' : '' ?>">
    <a href="sales.php">
        <i class="fas fa-cash-register"></i>
        <span>Sales</span>
    </a>
</li>

<li class="<?= $currentPage == 'salesItems.php' ? 'active' : '' ?>">
    <a href="salesItems.php">
        <i class="fas fa-cash-register"></i>
        <span>Sales Report</span>
    </a>
</li>




        <li class="<?= $currentPage == 'categories.php' ? 'active' : '' ?>">
            <a href="categories.php">
                <i class="fas fa-layer-group"></i>
                <span>Categories</span>
            </a>
        </li>

        <li class="<?= $currentPage == 'suppliers.php' ? 'active' : '' ?>">
            <a href="suppliers.php">
                <i class="fas fa-truck"></i>
                <span>Suppliers</span>
            </a>
        </li>

        <li class="<?= $currentPage == 'reports.php' ? 'active' : '' ?>">
            <a href="reports.php">
                <i class="fas fa-file-alt"></i>
                <span>Reports</span>
            </a>
        </li>

        <li class="<?= $currentPage == 'profile.php' ? 'active' : '' ?>">
    <a href="profile.php">
        <i class="fas fa-user"></i>
        <span>Profile</span>
    </a>
</li>


        <li>
            <a href="../logout.php" class="logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>

</div>

<button id="toggleBtn">☰</button>

<style>
body{
    margin:0;
    font-family:'Segoe UI',sans-serif;
    background:#f4f6f9;
}

/* Sidebar */
.sidebar{
    position:fixed;
    width:250px;
    height:100vh;
    background:linear-gradient(180deg,#1e293b,#0f172a);
    color:white;
    padding-top:20px;
    transition:0.3s;
}

.sidebar.collapsed{
    width:70px;
}

.logo{
    text-align:center;
    font-size:20px;
    font-weight:600;
    margin-bottom:30px;
}

.logo .role{
    display:block;
    font-size:12px;
    color:#94a3b8;
}

.menu{
    list-style:none;
    padding:0;
}

.menu li{
    margin:5px 0;
}

.menu li a{
    display:flex;
    align-items:center;
    padding:12px 20px;
    text-decoration:none;
    color:white;
    transition:0.3s;
}

.menu li a i{
    margin-right:10px;
    width:20px;
    text-align:center;
}

.menu li a:hover{
    background:#2563eb;
    border-radius:5px;
}

.menu li.active a{
    background:#3b82f6;
    border-radius:5px;
}

.logout{
    color:#f87171 !important;
}

#toggleBtn{
    position:fixed;
    top:15px;
    left:260px;
    background:#2563eb;
    color:white;
    border:none;
    padding:8px 12px;
    cursor:pointer;
    border-radius:5px;
    transition:0.3s;
}

.sidebar.collapsed + #toggleBtn{
    left:80px;
}

.main-content{
    margin-left:250px;
    padding:30px;
    transition:0.3s;
}

.sidebar.collapsed ~ .main-content{
    margin-left:70px;
}
</style>

<script>
document.getElementById("toggleBtn").addEventListener("click",function(){
    document.getElementById("sidebar").classList.toggle("collapsed");
});
</script>

<!-- FontAwesome CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
