<?php
session_start();
require_once 'connect.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if ($q === '') exit;

$like = "%$q%";
$found = false;

// 1. Search for matching products
$stmt = $conn->prepare("SELECT p.ProductsID, p.ProductsName, p.Description, p.LikeProduct, i.ImageURL
    FROM Products p
    LEFT JOIN (
        SELECT ProductsID, MIN(ImageID) as min_img_id
        FROM Images
        GROUP BY ProductsID
    ) img_min ON p.ProductsID = img_min.ProductsID
    LEFT JOIN Images i ON i.ProductsID = p.ProductsID AND i.ImageID = img_min.min_img_id
    WHERE p.ApprovalStatus = 'Approved' AND (p.ProductsName LIKE ? OR p.Description LIKE ?)
    ORDER BY p.ProductsID DESC");
$stmt->bind_param('ss', $like, $like);
$stmt->execute();
$res = $stmt->get_result();

while ($row = $res->fetch_assoc()) {
    $found = true;
    ?>
    <div class="product-item">
        <img src="<?php echo ($row['ImageURL'] && file_exists($row['ImageURL'])) ? $row['ImageURL'] : './img/logo.jpg'; ?>" alt="Product Image">
        <h3><?php echo htmlspecialchars($row['ProductsName']); ?></h3>
        <p><?php echo htmlspecialchars(mb_strimwidth($row['Description'], 0, 60, '...')); ?></p>
        <div style="display:flex;gap:8px;align-items:center;justify-content:center;margin-top: 10px;">
            <button class="btn-like-index" data-product-id="<?php echo $row['ProductsID']; ?>">
                <i class="fa-regular fa-heart"></i>
                <span class="like-count-index"><?php echo $row['LikeProduct']; ?></span>
            </button>
            <a style="background: #f0c14b;color: #222;border: none;border-radius: 4px;padding: 6px 14px;cursor: pointer;font-size: 15px;transition: background 0.2s;text-decoration: none;display: inline-block;" href="./product.php?id=<?php echo $row['ProductsID']; ?>" class="btn--product">View Details ✦</a>
        </div>
    </div>
    <?php
}
$stmt->close();

// 2. Search for matching auctions
$stmt2 = $conn->prepare("SELECT AuctionsID, AuctionsName, StartTime, EndTime FROM Auctions WHERE AuctionsName LIKE ? ORDER BY StartTime DESC");
$stmt2->bind_param('s', $like);
$stmt2->execute();
$res2 = $stmt2->get_result();
while ($row = $res2->fetch_assoc()) {
    $found = true;
    ?>
    <div class="auction-item" style="background:#23272f;padding:16px;border-radius:8px;margin-bottom:12px;">
        <strong><?php echo htmlspecialchars($row['AuctionsName']); ?></strong>
        <div style="font-size:14px;color:#aaa;">
            <?php echo date('m/d/Y', strtotime($row['StartTime'])); ?> - <?php echo date('m/d/Y', strtotime($row['EndTime'])); ?>
        </div>
        <a href="auction.php?id=<?php echo $row['AuctionsID']; ?>" style="display:inline-block;margin-top:8px;background:#f0c14b;color:#222;padding:6px 14px;border-radius:4px;text-decoration:none;">View Auction</a>
    </div>
    <?php
}
$stmt2->close();

// 3. Search for matching users by name
$stmt3 = $conn->prepare("SELECT UsersID, UsersName, ProfilePicture FROM users WHERE UsersName LIKE ? ORDER BY UsersName ASC");
$stmt3->bind_param('s', $like);
$stmt3->execute();
$res3 = $stmt3->get_result();
while ($row = $res3->fetch_assoc()) {
    $found = true;
    ?>
    <div class="user-search-item" style="background:#181a20;padding:14px 16px;border-radius:8px;margin-bottom:10px;display:flex;align-items:center;gap:14px;">
        <img src="<?php echo ($row['ProfilePicture'] && file_exists($row['ProfilePicture'])) ? $row['ProfilePicture'] : './img/logo.jpg'; ?>" alt="Avatar" style="width:38px;height:38px;border-radius:50%;object-fit:cover;border:2px solid #292d36;">
        <div style="flex:1;">
            <a href="profile.php?user_id=<?php echo $row['UsersID']; ?>" style="font-weight:600;color:#f0c14b;text-decoration:none;">
                <?php echo htmlspecialchars($row['UsersName']); ?>
            </a>
        </div>
        <form method="get" action="chat_private.php" style="margin:0;">
            <input type="hidden" name="user_id" value="<?php echo $row['UsersID']; ?>">
            <button type="submit" style="background:#f0c14b;color:#23272f;border:none;border-radius:6px;padding:7px 16px;font-weight:600;cursor:pointer;">Message</button>
        </form>
    </div>
    <?php
}
$stmt3->close();

if (!$found) {
    echo '<div style="color:#fff;">No matching products, auctions, or users found.</div>';
}
$conn->close();
?>