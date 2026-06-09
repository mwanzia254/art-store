<footer class="footer">
    <div class="footer-left">
        &copy; <?= date('Y') ?> Arts Supply Store Management System
    </div>

    <div class="footer-right">
       All Rights reserved 
    </div>
</footer>

<style>
.footer{
    position:fixed;
    bottom:0;
    left:250px;
    right:0;
    background:white;
    padding:12px 20px;
    display:flex;
    justify-content:space-between;
    box-shadow:0 -2px 10px rgba(0,0,0,0.05);
    font-size:14px;
    transition:0.3s;
}

.sidebar.collapsed ~ .footer{
    left:70px;
}

.footer-left{
    color:#64748b;
}

.footer-right{
    color:#2563eb;
    font-weight:500;
}
</style>
