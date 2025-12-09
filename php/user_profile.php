<?php
session_start();
require_once 'connect.php';

if (!isset($_GET['user_id'])) {
    header('Location: index.php');
    exit;
}
$profile_id = intval($_GET['user_id']);

// Fetch user information
$stmt = $conn->prepare("SELECT UsersName, ProfilePicture, Email, PhoneNumber, Address, LastName, MiddleName, FirstName, IsSeller FROM Users WHERE UsersID = ?");
$stmt->bind_param('i', $profile_id);
$stmt->execute();
$stmt->bind_result($name, $avatar, $Email, $PhoneNumber, $Address, $LastName, $MiddleName, $FirstName, $IsSeller);
$stmt->fetch();
$stmt->close();

if (!$name && !$LastName && !$FirstName) {
    echo "User does not exist!";
    exit;
}

$user = [
    'name' => trim($LastName . ' ' . ($MiddleName ? $MiddleName . ' ' : '') . $FirstName),
    'email' => $Email,
    'phone' => $PhoneNumber,
    'address' => $Address,
    'avatar' => $avatar && file_exists($avatar) ? $avatar : './img/logo.jpg',
    'is_seller' => $IsSeller
];

// Fetch products being sold (if seller)
$my_products = [];
if ($user['is_seller'] == 1) {
    $sql = "SELECT p.ProductsID, p.ProductsName, p.ApprovalStatus, p.Description, p.Quantity FROM Products p INNER JOIN Sellers s ON p.ProductsID = s.ProductsID WHERE s.UsersID = ? ORDER BY p.ProductsID DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $profile_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        // Fetch first image
        $img = './img/logo.jpg';
        $imgq = $conn->prepare('SELECT ImageURL FROM Images WHERE ProductsID = ? ORDER BY ImageID ASC LIMIT 1');
        $imgq->bind_param('i', $row['ProductsID']);
        $imgq->execute();
        $imgqres = $imgq->get_result();
        if ($imgqres && $imgqres->num_rows > 0) {
            $imgrow = $imgqres->fetch_assoc();
            $img = $imgrow['ImageURL'];
        }
        $imgq->close();
        $my_products[] = [
            'id' => $row['ProductsID'],
            'name' => $row['ProductsName'],
            'status' => $row['ApprovalStatus'],
            'desc' => $row['Description'],
            'qty' => $row['Quantity'],
            'img' => $img
        ];
    }
    $stmt->close();
}

// Fetch user's favorite products
$fav_products = [];
$sql = "SELECT p.ProductsID, p.ProductsName, p.Description, i.ImageURL
        FROM Products p
        LEFT JOIN (
            SELECT ProductsID, MIN(ImageID) as min_img_id
            FROM Images
            GROUP BY ProductsID
        ) img_min ON p.ProductsID = img_min.ProductsID
        LEFT JOIN Images i ON i.ProductsID = p.ProductsID AND i.ImageID = img_min.min_img_id
        INNER JOIN product_likes pl ON pl.ProductsID = p.ProductsID
        WHERE pl.UsersID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $profile_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $fav_products[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - BidSpirit</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/user_profile.css">
</head>
<body>
    <div class="profile">
        <div class="profile-card">
            <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar" class="profile-img">
            <h3><?php echo htmlspecialchars($user['name']); ?></h3>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><strong>Phone Number:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
            <p><strong>Address:</strong> <?php echo htmlspecialchars($user['address']); ?></p>
            <?php if ($user['is_seller'] == 1): ?>
                <div style="color:#27ae60;font-weight:600;">Seller</div>
            <?php endif; ?>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $profile_id): ?>
                <form method="get" action="chat_private.php" style="margin-top:16px;">
                    <input type="hidden" name="user_id" value="<?php echo $profile_id; ?>">
                    <button type="submit" class="btn" style="background:#f0c14b;color:#23272f;">Message</button>
                </form>
            <?php endif; ?>
            <a href="index.php" style="display:inline-block;margin-top:18px;">Home</a>
            <h4>Favorite Products</h4>
            <div class="favorite-products">
                <?php if (count($fav_products) > 0): ?>
                    <div class="product-grid">
                        <?php foreach ($fav_products as $prod): ?>
                        <div class="product-item">
                            <img src="<?php echo ($prod['ImageURL'] && file_exists($prod['ImageURL']) ? $prod['ImageURL'] : './img/logo.jpg'); ?>" alt="Product Image">
                            <h3><?php echo htmlspecialchars($prod['ProductsName']); ?></h3>
                            <p><?php echo htmlspecialchars(mb_strimwidth($prod['Description'], 0, 60, '...')); ?></p>
                            <a href="product.php?id=<?php echo $prod['ProductsID']; ?>" class="btn--product">View Details</a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color:#bbb; text-align:center; width:100%;">No favorite products</div>
                <?php endif; ?>
            </div>
            <?php if ($user['is_seller'] == 1): ?>
                <h4 style="margin-top:30px;">Products for Sale</h4>
                <div class="my-products-list" style="margin-bottom:30px;">
                <?php if (count($my_products) > 0): ?>
                    <table style="width:100%;background:#232323;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px #111a;margin-bottom:0;">
                        <thead>
                            <tr style="background:#181818;color:#fff;">
                                <th>Image</th>
                                <th>Product Name</th>
                                <th>Status</th>
                                <th>Quantity</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($my_products as $prod): ?>
                            <tr>
                                <td><img src="<?php echo htmlspecialchars($prod['img']); ?>" alt="Image" style="width:60px;height:60px;object-fit:cover;border-radius:6px;"></td>
                                <td><a href="product.php?id=<?php echo $prod['id']; ?>" style="color:#27ae60;font-weight:600;"> <?php echo htmlspecialchars($prod['name']); ?> </a></td>
                                <td style="color:<?php echo $prod['status']=='Approved'?'#27ae60':($prod['status']=='Pending'?'#f39c12':'#e74c3c'); ?>;font-weight:600;"> <?php echo $prod['status']; ?> </td>
                                <td><?php echo $prod['qty']; ?></td>
                                <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars($prod['desc']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="color:#bbb;text-align:center;">No products posted yet.</div>
                <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>