<?php
// Determine current page
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar">
    <div class="sidebar-header">
        <h2>Arts Store</h2>
        <p>Cashier Panel</p>
    </div>
    <ul class="sidebar-menu">
        <li class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <a href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        

        <li class="<?= $currentPage == 'products.php' ? 'active' : '' ?>">
            <a href="products.php">
                <i class="fas fa-chart-line"></i>
                <span>Products</span>
            </a>
        </li>
<li class="<?= $currentPage == 'pos.php' ? 'active' : '' ?>">
            <a href="pos.php">
                <i class="fas fa-chart-line"></i>
                <span>POS</span>
            </a>
        </li>
        


        <li class="<?= $currentPage == 'sales_report.php' ? 'active' : '' ?>">
            <a href="sales_report.php">
                <i class="fas fa-chart-line"></i>
                <span>Sales Report</span>
            </a>
        </li>

        <li class="<?= $currentPage == 'index.php' ? 'active' : '' ?>">
            <a href="index.php">
                <i class="fas fa-chart-line"></i>
                <span>M-pesa payment</span>
            </a>
        </li>
        

        <li class="<?= $currentPage == 'Notification.php' ? 'active' : '' ?>">
            <a href="Notification.php">
                <i class="fas fa-chart-line"></i>
                <span>Notification</span>
            </a>
        </li>

        <li class="<?= $currentPage == 'profile.php' ? 'active' : '' ?>">
            <a href="profile.php">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </li>

        <li class="<?= $currentPage == 'indexchat.php' ? 'active' : '' ?>">
            <a href="indexchat.php">
                <i class="fas fa-user"></i>
                <span>chatbot</span>
            </a>
        </li>

        <li>
            <a href="../logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</aside>

<style>
/* Sidebar styles */
.sidebar{
    position: fixed;
    left: 0;
    top: 0;
    width: 250px;
    height: 100%;
    background: #1e293b;
    color: white;
    display: flex;
    flex-direction: column;
    padding-top: 20px;
}

.sidebar-header{
    text-align: center;
    padding: 10px 0;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar-header h2{
    margin: 0;
    font-size: 20px;
    color: #facc15;
}

.sidebar-header p{
    margin: 0;
    font-size: 14px;
    color: #94a3b8;
}

.sidebar-menu{
    list-style: none;
    padding: 0;
    margin: 0;
    flex-grow: 1;
}

.sidebar-menu li{
    margin: 10px 0;
}

.sidebar-menu li a{
    display: flex;
    align-items: center;
    padding: 12px 20px;
    color: white;
    text-decoration: none;
    border-left: 4px solid transparent;
    transition: 0.3s;
}

.sidebar-menu li a i{
    margin-right: 10px;
}

.sidebar-menu li.active a,
.sidebar-menu li a:hover{
    background: #2563eb;
    border-left: 4px solid #facc15;
}

.sidebar-menu li a span{
    font-size: 16px;
}
</style>
