<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<header style="width:100%;background:#23272f;display:flex;align-items:center;justify-content:space-between;padding:16px 32px;box-sizing:border-box;position:fixed;top:0;left:0;z-index:1000;box-shadow:0 2px 8px rgba(0,0,0,0.18);">
    <div style="display:flex;align-items:center;">
        <img src="./img/logo.jpg" alt="Logo" style="width:48px;height:48px;border-radius:50%;margin-right:14px;">
        <span style="font-size:22px;font-weight:bold;color:#f0c14b;letter-spacing:1px;">BidSpirits Admin</span>
    </div>
    <div style="font-size:17px;color:#f0c14b;font-weight:600;">
        Hello Admin!
    </div>
</header>
<div style="height:80px"></div>