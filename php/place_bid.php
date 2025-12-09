<?php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$auction_id = intval($_POST['auction_id'] ?? 0);
$product_id = intval($_POST['product_id'] ?? 0);
$bid_amount = floatval($_POST['bid_amount'] ?? 0);

// Lấy thông tin sản phẩm trong phiên đấu giá
$stmt = $conn->prepare("SELECT a.Status, p.CurrentBid, p.StartingPrice, p.BidIncrement 
    FROM auctions a 
    JOIN auctionsdetails ad ON a.AuctionsID = ad.AuctionsID 
    JOIN products p ON ad.ProductsID = p.ProductsID 
    WHERE a.AuctionsID = ? AND p.ProductsID = ?");
$stmt->bind_param('ii', $auction_id, $product_id);
$stmt->execute();
$stmt->bind_result($auction_status, $current_bid, $starting_price, $bid_increment);
if (!$stmt->fetch()) {
    $stmt->close();
    die('Invalid auction or product.');
}
$stmt->close();

if ($auction_status !== 'Live') {
    die('Auction is not live.');
}

$min_bid = ($current_bid !== null ? $current_bid : $starting_price) + $bid_increment;
if ($bid_amount < $min_bid) {
    die('Bid too low.');
}

// Lưu bid mới
$stmt = $conn->prepare("INSERT INTO bids (AuctionsID, ProductsID, UsersID, BidAmount, BidTime) VALUES (?, ?, ?, ?, NOW())");
$stmt->bind_param('iiid', $auction_id, $product_id, $_SESSION['user_id'], $bid_amount);
$stmt->execute();
$stmt->close();

// Cập nhật giá hiện tại
$stmt = $conn->prepare("UPDATE products SET CurrentBid = ? WHERE ProductsID = ?");
$stmt->bind_param('di', $bid_amount, $product_id);
$stmt->execute();
$stmt->close();

header("Location: auction_room.php?auction_id=$auction_id");
exit;
?>