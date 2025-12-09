<?php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$auction_id = isset($_POST['auction_id']) ? intval($_POST['auction_id']) : 0;

if ($auction_id <= 0) {
    die('Error: Invalid Auction ID.');
}

try {
    if (isset($_POST['follow'])) {
        $stmt = $conn->prepare("INSERT IGNORE INTO follows (UsersID, AuctionsID, TargetType, CreatedAt) VALUES (?, ?, 'Auction', NOW())");
        $stmt->bind_param('ii', $user_id, $auction_id);
        if (!$stmt->execute()) {
            die('Error adding follow: ' . $stmt->error);
        }
        $stmt->close();
    } elseif (isset($_POST['unfollow'])) {
        $stmt = $conn->prepare("DELETE FROM follows WHERE UsersID = ? AND AuctionsID = ? AND TargetType = 'Auction'");
        $stmt->bind_param('ii', $user_id, $auction_id);
        if (!$stmt->execute()) {
            die('Error removing follow: ' . $stmt->error);
        }
        $stmt->close();
    }
} catch (Exception $e) {
    die('Database error: ' . $e->getMessage());
}

$conn->close();
header('Location: auction.php?id=' . $auction_id);
exit;
?>