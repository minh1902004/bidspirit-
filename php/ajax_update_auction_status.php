<?php
require_once 'connect.php';
// Chuyển Scheduled -> Live (bỏ điều kiện NOW() < EndTime để không bị "bỏ lỡ")
$conn->query("UPDATE Auctions SET Status='Live' WHERE Status='Scheduled' AND NOW() >= StartTime");
// Chuyển Live -> Ended
$conn->query("UPDATE Auctions SET Status='Ended' WHERE Status='Live' AND NOW() >= EndTime");
echo json_encode(['success' => true]);
?>