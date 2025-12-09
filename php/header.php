<?php
// header.php
?>
<header>
    <div class="logo">
        <img src="./img/logo.jpg" alt="Logo">
        <span>BidSpirit</span>
    </div>
    <div class="header-actions">
        <?php if ($user): ?>
            <!-- Wallet display showing balance -->
            <div class="wallet-display">
                <a href="deposit.php">
                    <i class="fa-solid fa-wallet"></i>
                </a>
                <span class="wallet-balance"><?php echo number_format($balance, 2) . ' USD'; ?></span>
            </div>
            <!-- Notification bell -->
            <div class="notification-bell">
                <button id="btn-bell">
                    <i class="fa-solid fa-bell"></i>
                    <?php if ($unread_count > 0): ?>
                        <span id="noti-badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </button>
                <div id="noti-dropdown">
                    <div class="noti-header">Notifications</div>
                    <div id="noti-list">
                        <?php if (count($notifications) > 0): ?>
                            <?php foreach($notifications as $noti): ?>
                                <div class="noti-item<?php echo $noti['is_read'] ? '' : ' unread'; ?>">
                                    <div><?php echo htmlspecialchars($noti['msg']); ?></div>
                                    <div class="noti-time"><?php echo htmlspecialchars($noti['time']); ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-noti">No notifications</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <!-- Private message icon -->
            <div class="private-message-icon">
                <button id="btn-message" onclick="window.location.href='chat_private.php'">
                    <i class="fa-solid fa-envelope"></i>
                </button>
            </div>
            <div class="user-avatar-dropdown">
                <button id="btn-avatar">
                    <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar">
                    <span><?php echo htmlspecialchars($user['name']); ?></span>
                    <i class="fa-solid fa-caret-down"></i>
                </button>
                <div id="avatar-dropdown">
                    <a href="profile.php">Profile</a>
                    <a href="deposit.php">Deposit</a>
                    <a href="logout.php">Log Out</a>
                </div>
            </div>
        <?php else: ?>
            <a href="login.php" class="btn-login">Log In</a>
            <a href="register.php" class="btn-register">Sign Up</a>
        <?php endif; ?>
    </div>
</header>