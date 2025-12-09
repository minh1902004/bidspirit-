<?php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$auction_id = intval($_POST['auction_id']);
$product_id = intval($_POST['product_id']);
$starting_price = floatval($_POST['starting_price']);
$bid_increment = floatval($_POST['bid_increment']);
$user_id = $_SESSION['user_id'];

// Insert into approvalsdetail for admin approval
$stmt = $conn->prepare("INSERT INTO approvalsdetail (ApprovalID, ProductsID, AuctionsID, TargetType, RequestedBy, Status, Note) VALUES (NULL, ?, ?, 'Auction', ?, 'Pending', CONCAT('Starting Price: ', ?, ', Bid Increment: ', ?))");
$stmt->bind_param('iiidd', $product_id, $auction_id, $user_id, $starting_price, $bid_increment);
$stmt->execute();
$stmt->close();

header('Location: profile.php?msg=Request submitted, awaiting admin approval!');
exit;
?>