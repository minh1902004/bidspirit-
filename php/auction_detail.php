<?php
session_start();
require_once 'connect.php';
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: admin_login.php');
    exit();
}
$auction = null;
$products = [];
$error = '';
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $error = 'Missing auction ID!';
} else {
    $auction_id = intval($_GET['id']);
    // Fetch auction details
    $stmt = $conn->prepare('SELECT AuctionsID, AuctionsName, Status, StartTime, EndTime FROM Auctions WHERE AuctionsID = ?');
    $stmt->bind_param('i', $auction_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $auction = $result->fetch_assoc();
    } else {
        $error = 'Auction not found!';
    }
    $stmt->close();
    // Fetch products in this auction (join auctionsdetails and products)
    $sql = "SELECT p.ProductsID, p.ProductsName, p.Description, p.Origin, p.Condition, p.Quantity, p.ApprovalStatus, i.ImageURL
            FROM AuctionsDetails ad
            INNER JOIN Products p ON ad.ProductsID = p.ProductsID
            LEFT JOIN (
                SELECT ProductsID, MIN(ImageID) as min_img_id
                FROM Images
                GROUP BY ProductsID
            ) img_min ON p.ProductsID = img_min.ProductsID
            LEFT JOIN Images i ON i.ProductsID = p.ProductsID AND i.ImageID = img_min.min_img_id
            WHERE ad.AuctionsID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $auction_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    $stmt->close();
}
// Handle auction approval
if (isset($_POST['approve_auction']) && isset($auction)) {
    $aid = intval($auction['AuctionsID']);
    $conn->query("UPDATE Auctions SET ApprovalStatus = 'Approved' WHERE AuctionsID = $aid");
    header('Location: admin.php');
    exit();
}
// Handle auction rejection
if (isset($_POST['reject_auction']) && isset($auction)) {
    $aid = intval($auction['AuctionsID']);
    $conn->query("UPDATE Auctions SET ApprovalStatus = 'Rejected' WHERE AuctionsID = $aid");
    header('Location: admin.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auction Details</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .auction-detail {background:#23272f;padding:30px 20px;border-radius:10px;max-width:900px;margin:40px auto;box-shadow:0 4px 16px rgba(0,0,0,0.12);}
        .auction-detail h2 {color:#f0c14b;margin-bottom:18px;}
        .auction-table {width:100%;border-collapse:collapse;}
        .auction-table th, .auction-table td {padding:10px;border-bottom:1px solid #444;color:#e0e0e0;}
        .auction-table th {background:#333;}
        .auction-table td {background:#23272f;}
        .auction-table tr:last-child td {border-bottom:none;}
        .auction-table .status {font-weight:bold;}
        .btn-action {background:#4caf50;color:#fff;border:none;padding:8px 20px;border-radius:4px;cursor:pointer;transition:background 0.2s;font-size:16px;}
        .btn-action.reject {background:#ff6b6b;}
        .btn-action:hover {background:#388e3c;}
        .btn-action.reject:hover {background:#d32f2f;}
        .back-link {display:inline-block;margin-top:20px;color:#f0c14b;text-decoration:none;}
    </style>
</head>
<body style="background:#181818;min-height:100vh;">
    <div class="auction-detail">
        <?php if ($error): ?>
            <div style="color:#ff6b6b;text-align:center;font-size:18px;"> <?php echo $error; ?> </div>
        <?php else: ?>
            <h2>Auction Details: <?php echo htmlspecialchars($auction['AuctionsName']); ?></h2>
            <p><strong>Time:</strong> <?php echo date('m/d/Y H:i', strtotime($auction['StartTime'])); ?> - <?php echo date('m/d/Y H:i', strtotime($auction['EndTime'])); ?></p>
            <p><strong>Status:</strong> <?php echo htmlspecialchars($auction['Status']); ?></p>
            <?php if ($auction['Status'] === 'Pending'): ?>
            <form method="post" style="margin-top:30px;text-align:center;">
                <button type="submit" name="approve_auction" class="btn-action">Approve Auction</button>
                <button type="submit" name="reject_auction" class="btn-action reject" onclick="return confirm('Are you sure you want to reject this auction?');">Reject</button>
            </form>
            <?php endif; ?>
            <h3>Products in Auction</h3>
            <table class="auction-table">
                <tr><th>ID</th><th>Product Name</th><th>Description</th><th>Origin</th><th>Condition</th><th>Quantity</th></tr>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td><?php echo $p['ProductsID']; ?></td>
                    <td><?php echo htmlspecialchars($p['ProductsName']); ?></td>
                    <td><?php echo htmlspecialchars($p['Description']); ?></td>
                    <td><?php echo htmlspecialchars($p['Origin']); ?></td>
                    <td><?php echo htmlspecialchars($p['Condition']); ?></td>
                    <td><?php echo $p['Quantity']; ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($products)): ?><tr><td colspan="6" style="text-align:center;color:#bbb;">No products in this auction</td></tr><?php endif; ?>
            </table>
            <a href="admin.php" class="back-link">&larr; Back to Admin Dashboard</a>
        <?php endif; ?>
    </div>
</body>
</html>
<?php if (isset($conn)) $conn->close(); ?>