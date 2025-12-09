<?php
session_start();
require_once 'connect.php';

// Tự động cập nhật trạng thái phiên đấu giá khi truy cập trang này
$conn->query("UPDATE Auctions SET Status='Live' WHERE Status='Scheduled' AND NOW() >= StartTime AND NOW() < EndTime");
$conn->query("UPDATE Auctions SET Status='Ended' WHERE Status='Live' AND NOW() >= EndTime");

date_default_timezone_set('Asia/Ho_Chi_Minh'); // Set Vietnam timezone

$auction = null;
$error = '';

// Fetch auction ID from URL
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']);
    $sql = "SELECT AuctionsName, StartTime, EndTime, Status FROM Auctions WHERE AuctionsID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->bind_result($name, $start, $end, $status);
    if ($stmt->fetch()) {
        $auction = [
            'name' => $name,
            'start' => date('m/d/Y', strtotime($start)),
            'end' => date('m/d/Y', strtotime($end)),
            'status' => $status,
            'start_raw' => $start,
            'end_raw' => $end
        ];
    } else {
        $error = 'Auction not found!';
    }
    $stmt->close();
} else {
    $error = 'Missing auction ID!';
}

// Update auction status
if ($auction) {
    $now = time();
    $start_ts = strtotime($auction['start_raw']);
    $end_ts = strtotime($auction['end_raw']);
    $new_status = 'Upcoming';
    if ($now >= $start_ts && $now < $end_ts) {
        $new_status = 'Live';
    } elseif ($now >= $end_ts) {
        $new_status = 'Ended';
    }
    if ($new_status !== $auction['status']) {
        $stmt = $conn->prepare("UPDATE Auctions SET Status = ? WHERE AuctionsID = ?");
        $stmt->bind_param('si', $new_status, $id);
        $stmt->execute();
        $stmt->close();
        $auction['status'] = $new_status;
    }
}

// Check follow status
$is_following = false;
if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $stmtFollow = $conn->prepare("SELECT 1 FROM follows WHERE UsersID = ? AND AuctionsID = ? AND TargetType = 'Auction'");
    $stmtFollow->bind_param('ii', $uid, $id);
    $stmtFollow->execute();
    $stmtFollow->store_result();
    if ($stmtFollow->num_rows > 0) $is_following = true;
    $stmtFollow->close();
}

// Determine if auction is ongoing
$is_ongoing = ($auction && strtolower($auction['status']) === 'live');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auction Details - BidSpirit</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/auction.css">
</head>
<body>
    <div class="auctions">
        <div class="auction-card">
            <?php if ($error): ?>
                <p class="error-message"><?php echo $error; ?></p>
            <?php else: ?>
                <h3><?php echo htmlspecialchars($auction['name']); ?></h3>
                <p>Time: <?php echo $auction['start']; ?> - <?php echo $auction['end']; ?></p>
                <p>
                    Status: <?php echo htmlspecialchars($auction['status']); ?>
                    <span id="auction-timer"
                          data-start="<?php echo date('Y-m-d H:i:s', strtotime($auction['start_raw'])); ?>"
                          data-end="<?php echo date('Y-m-d H:i:s', strtotime($auction['end_raw'])); ?>">
                    </span>
                </p>
                <div class="action-buttons">
                    <?php if ($is_ongoing): ?>
                        <a href="auction_room.php?auction_id=<?php echo $id; ?>" class="btn btn-primary">Join Auction</a>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form method="post" action="follow_auction.php" enctype="application/x-www-form-urlencoded" style="display:inline;">
                            <input type="hidden" name="auction_id" value="<?php echo $id; ?>">
                            <?php if ($is_following): ?>
                                <button type="submit" name="unfollow" class="btn btn-lantern">Unfollow</button>
                            <?php else: ?>
                                <button type="submit" name="follow" class="btn btn-follow">Follow Auction</button>
                            <?php endif; ?>
                        </form>
                    <?php endif; ?>
                    <a href="index.php" class="btn btn-secondary">Back</a>
                </div>
                <hr>
                <h4>Products in This Auction</h4>
                <div class="product-grid">
                    <?php
                    $sql = "SELECT p.ProductsID, p.ProductsName, p.Description, p.ImageURL FROM auctionsdetails ad JOIN products p ON ad.ProductsID = p.ProductsID WHERE ad.AuctionsID = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    if ($result && $result->num_rows > 0) {
                        $rendered = [];
                        while($row = $result->fetch_assoc()) {
                            if (in_array($row['ProductsID'], $rendered)) continue;
                            $rendered[] = $row['ProductsID']; ?>
                            <div class="product-item">
                                <img src="<?php echo htmlspecialchars($row['ImageURL'] ?: './img/logo.jpg'); ?>" alt="<?php echo htmlspecialchars($row['ProductsName']); ?>">
                                <h3><?php echo htmlspecialchars($row['ProductsName']); ?></h3>
                                <p><?php echo htmlspecialchars(mb_strimwidth($row['Description'], 0, 60, '...')); ?></p>
                                <a href="product.php?id=<?php echo $row['ProductsID']; ?>" class="btn btn-primary">View Details ✦</a>
                            </div>
                    <?php }
                    } else {
                        echo '<div class="no-products">No products in this auction.</div>';
                    }
                    $stmt->close();
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        function updateAuctionTimer() {
            const timer = document.getElementById('auction-timer');
            if (!timer) return;
            const startTime = timer.getAttribute('data-start');
            const endTime = timer.getAttribute('data-end');
            const now = new Date().getTime();
            const start = new Date(startTime.replace(/-/g, '/')).getTime();
            const end = new Date(endTime.replace(/-/g, '/')).getTime();

            if (now < start) {
                const distance = start - now;
                const hours = Math.floor(distance / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                timer.textContent = `Starts in: ${hours}h ${minutes}m ${seconds}s`;
            } else if (now >= start && now < end) {
                const distance = end - now;
                const hours = Math.floor(distance / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                timer.textContent = `Time Remaining: ${hours}h ${minutes}m ${seconds}s`;
                timer.classList.add('warning');
                if (distance < 60000) timer.classList.add('blink');
            } else {
                timer.textContent = 'Ended';
            }
        }
        setInterval(updateAuctionTimer, 1000);
        updateAuctionTimer();

        setInterval(function() {
            fetch('ajax_update_auction_status.php');
        }, 30000); // 30 giây/lần, hoặc 60000 cho 1 phút/lần
    </script>
</body>
</html>
<?php if (isset($conn)) $conn->close(); ?>