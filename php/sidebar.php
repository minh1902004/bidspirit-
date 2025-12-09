<?php
// sidebar.php
?>
<div class="sidebar">
    <ul>
        <li><a href="index.php"><i class="fa-solid fa-house"></i><span>Home</span></a></li>
        <li><a href="#product-section"><i class="fa-solid fa-layer-group"></i><span>Categories</span></a></li>
        <li><a href="#auction-list"><i class="fa-solid fa-hammer"></i><span>Auctions</span></a></li>
        <li><a href="profile.php"><i class="fa-solid fa-user"></i><span>Profile</span></a></li>
        <?php if ($user): ?>
            <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a></li>
        <?php endif; ?>
    </ul>
</div>