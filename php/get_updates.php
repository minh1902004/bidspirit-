<?php
require_once 'connect.php';

$auction_id = intval($_GET['auction_id'] ?? 0);

// Lấy giá mới nhất và người đặt giá cao nhất của tất cả sản phẩm trong phiên
$products = [];
$res = $conn->query("SELECT p.ProductsID, p.CurrentBid,
    (
        SELECT u.UsersName
        FROM bids b
        JOIN users u ON b.UsersID = u.UsersID
        WHERE b.ProductsID = p.ProductsID AND b.AuctionsID = $auction_id
        ORDER BY b.BidAmount DESC, b.BidTime DESC
        LIMIT 1
    ) AS HighestBidder
    FROM auctionsdetails ad
    JOIN products p ON ad.ProductsID = p.ProductsID
    WHERE ad.AuctionsID = $auction_id
");
while ($row = $res->fetch_assoc()) {
    $products[$row['ProductsID']] = [
        'CurrentBid' => $row['CurrentBid'],
        'HighestBidder' => $row['HighestBidder']
    ];
}

// Lấy 50 tin nhắn chat mới nhất
$chat = [];
$res = $conn->query("SELECT cmd.Message, cm.SentAt AS Timestamp, u.UsersName 
    FROM chatmessagesdetail cmd 
    JOIN chatmessages cm ON cmd.ChatID = cm.ChatID 
    JOIN users u ON cmd.FromUserID = u.UsersID 
    WHERE cmd.AuctionsID = $auction_id AND cmd.TargetType = 'Auction' 
    ORDER BY cm.SentAt DESC LIMIT 50");
while ($row = $res->fetch_assoc()) {
    $chat[] = $row;
}

echo json_encode([
    'products' => $products,
    'chat' => $chat
]);
?>