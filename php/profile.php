<?php
session_start();
require_once 'connect.php';

if (isset($_GET['user_id']) && $_GET['user_id'] != $_SESSION['user_id']) {
    // If trying to access someone else's profile, redirect to user_profile.php
    header('Location: user_profile.php?user_id=' . intval($_GET['user_id']));
    exit;
}

if (isset($_GET['user_id'])) {
    // View another user's profile
    $profile_id = intval($_GET['user_id']);
} elseif (isset($_SESSION['user_id'])) {
    // View own profile
    $profile_id = $_SESSION['user_id'];
} else {
    // Not logged in, redirect to login
    header('Location: login.php');
    exit;
}

$stmt = $conn->prepare("SELECT UsersName, ProfilePicture, Email, PhoneNumber, Address, LastName, MiddleName, FirstName, IsSeller, KYCStatus FROM Users WHERE UsersID = ?");
$stmt->bind_param('i', $profile_id);
$stmt->execute();
$stmt->bind_result($name, $avatar, $Email, $PhoneNumber, $Address, $LastName, $MiddleName, $FirstName, $IsSeller, $KYCStatus);
$stmt->fetch();

$user = [
    'name' => trim($LastName . ' ' . ($MiddleName ? $MiddleName . ' ' : '') . $FirstName),
    'email' => $Email,
    'phone' => $PhoneNumber,
    'address' => $Address,
    'avatar' => $avatar && file_exists($avatar) ? $avatar : './img/logo.jpg',
    'is_seller' => $IsSeller,
    'kyc_status' => $KYCStatus
];

$stmt->close();

// Fetch my products (if seller)
$my_products = [];
if ($user['is_seller'] == 1) {
    // Fetch products posted by this user (via Sellers table)
    $sql = "SELECT p.ProductsID, p.ProductsName, p.ApprovalStatus, p.Description, p.Quantity, p.CategoryID FROM Products p INNER JOIN Sellers s ON p.ProductsID = s.ProductsID WHERE s.UsersID = ? ORDER BY p.ProductsID DESC";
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

// Fetch transactions (bought/sold via Orders + OrderDetails + Products)
$transactions = [];
$sql = "SELECT p.ProductsName, o.OrderDate, od.UnitPrice, o.OrderID FROM Orders o
    JOIN OrderDetails od ON o.OrderID = od.OrderID
    JOIN Products p ON od.ProductsID = p.ProductsID
    WHERE o.UsersID = ? ORDER BY o.OrderDate DESC LIMIT 10";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $profile_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $transactions[] = [
        'product' => $row['ProductsName'],
        'date' => date('m/d/Y', strtotime($row['OrderDate'])),
        'price' => $row['UnitPrice'] ? ('$' . $row['UnitPrice']) : '-',
        'status' => 'Completed', // Can fetch actual status if column exists
    ];
}
$stmt->close();

// Fetch favorite products (Follows + Products)
$favorites = [];
$sql = "SELECT p.ProductsName, p.ProductsID FROM Follows f JOIN Products p ON f.ProductsID = p.ProductsID WHERE f.UsersID = ? AND f.TargetType = 'Product' LIMIT 6";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $profile_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $favorites[] = [
        'img' => './img/logo.jpg', // Can fetch actual image if column exists
        'name' => $row['ProductsName'],
    ];
}
$stmt->close();

// Handle avatar upload
$upload_error = '';
// Handle seller registration
$seller_msg = '';
if (isset($_POST['register_seller'])) {
    // Allow only if not a seller and no pending/approved KYC (includes NoKYC, null, empty, Rejected)
    if (
        $user['is_seller'] == 0 && 
        (
            $user['kyc_status'] === null || 
            $user['kyc_status'] === '' || 
            $user['kyc_status'] === 'Rejected' || 
            $user['kyc_status'] === 'NoKYC'
        )
    ) {
        $stmt = $conn->prepare('UPDATE Users SET KYCStatus = "Pending" WHERE UsersID = ?');
        if (!$stmt) {
            $seller_msg = 'Prepare error: ' . $conn->error;
        } else {
            $stmt->bind_param('i', $profile_id);
            if ($stmt->execute()) {
                $stmt->close();
                header('Location: profile.php');
                exit();
            } else {
                $seller_msg = 'Execute error: ' . $stmt->error;
                $stmt->close();
            }
        }
    }
}
if (isset($_POST['upload_avatar']) && isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $target_dir = 'Uploads/';
    $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif'];
    if (in_array($ext, $allowed)) {
        $new_name = 'avatar_user_' . $profile_id . '_' . time() . '.' . $ext;
        $target_file = $target_dir . $new_name;
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target_file)) {
            $stmt = $conn->prepare('UPDATE Users SET ProfilePicture = ? WHERE UsersID = ?');
            $stmt->bind_param('si', $target_file, $profile_id);
            $stmt->execute();
            $stmt->close();
            header('Location: profile.php');
            exit();
        } else {
            $upload_error = 'Failed to upload file.';
        }
    } else {
        $upload_error = 'Only jpg, jpeg, png, gif files are allowed!';
    }
}

// Fetch user's favorite products
$fav_products = [];
if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $sql = "SELECT p.ProductsID, p.ProductsName, p.Description, i.ImageURL
            FROM Products p
            LEFT JOIN (
                SELECT ProductsID, MIN(ImageID) as min_img_id
                FROM Images
                GROUP BY ProductsID
            ) img_min ON p.ProductsID = img_min.ProductsID
            LEFT JOIN Images i ON i.ProductsID = p.ProductsID AND i.ImageID = img_min.min_img_id
            INNER JOIN product_likes pl ON pl.ProductsID = p.ProductsID
            WHERE pl.UsersID = $uid";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $fav_products[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - BidSpirit</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/profile.css">
</head>
<body>
    <div class="profile">
        <div class="profile-card">
            <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar" class="profile-img">
            <h3><?php echo htmlspecialchars($user['name']); ?></h3>
            <!-- Register as seller -->
            <?php if ($user['is_seller'] == 0): ?>
                <div class="btn-kyc" style="margin: 10px 0;">
                <?php if ($user['kyc_status'] == 'Pending'): ?>
                    <span style="color:#f39c12;">Seller registration request sent. Please wait for approval.</span>
                <?php elseif ($user['kyc_status'] == 'Rejected'): ?>
                    <span style="color:#e74c3c;">Request rejected. You can resubmit.</span>
                    <form method="post" style="display:inline;">
                        <button type="submit" name="register_seller" class="btn">Resubmit Seller Registration</button>
                    </form>
                <?php else: ?>
                    <form method="post" style="display:inline;">
                        <button type="submit" name="register_seller" class="btn">Register as Seller</button>
                    </form>
                <?php endif; ?>
                <?php if (!empty($seller_msg)): ?><div style="color:#27ae60; margin-top:5px;"> <?php echo $seller_msg; ?> </div><?php endif; ?>
                </div>
            <?php elseif ($user['is_seller'] == 1): ?>
                <div class="btn--seller" style="margin: 10px 0;">
                    <a href="add_product.php" class="btn" style="background:#27ae60;color:#fff;">Add Product</a>
                </div>
            <?php endif; ?>
            
            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><strong>Phone Number:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
            <p><strong>Address:</strong> <?php echo htmlspecialchars($user['address']); ?></p>
            <div class="profile-links">
                <a href="#" onclick="document.querySelector('.edit-modal').style.display='block'; return false;">Edit Profile</a>
                <a href="index.php">Home</a>
                <a href="logout.php" class="btn-logout">Log Out</a>
            </div>
            <?php if ($user['is_seller'] == 1): ?>
                <h4 style="margin-top:30px;">Manage Your Products</h4>
                <?php if (!empty($delete_msg)): ?><div class="msg" style="margin-bottom:10px;"> <?php echo $delete_msg; ?> </div><?php endif; ?>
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
                                <th>Delete</th>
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
                                <td>
                                    <form method="post" onsubmit="return confirm('Are you sure you want to delete this product?');" style="margin:0;">
                                        <input type="hidden" name="product_id" value="<?php echo $prod['id']; ?>">
                                        <button type="submit" name="delete_product" class="btn-remove" style="background:#e74c3c;color:#fff;padding:6px 14px;border-radius:4px;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="color:#bbb;text-align:center;">You haven't posted any products yet.</div>
                <?php endif; ?>
                </div>
            <?php endif; ?>
            <h4>Buy/Sell Transactions</h4>
            <table class="transaction-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Transaction Date</th>
                        <th>Price</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($transactions) > 0): ?>
                        <?php foreach ($transactions as $tr): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tr['product']); ?></td>
                            <td><?php echo htmlspecialchars($tr['date']); ?></td>
                            <td><?php echo htmlspecialchars($tr['price']); ?></td>
                            <td><?php echo htmlspecialchars($tr['status']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center; color:#bbb;">No transactions yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <h4>Favorite Products</h4>
            <div class="favorite-products">
                <?php if (count($favorites) > 0): ?>
                    <?php foreach ($favorites as $fav): ?>
                    <div class="favorite-item">
                        <img src="<?php echo $fav['img']; ?>" alt="Favorite Product">
                        <h5><?php echo htmlspecialchars($fav['name']); ?></h5>
                        <button class="btn-remove">Remove</button>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="color:#bbb; text-align:center; width:100%;">No favorite products</div>
                <?php endif; ?>
            </div>
            <!-- Display favorite products table -->
            <?php if (count($fav_products) > 0): ?>
                <h2>Favorite Products</h2>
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
                <h2>Favorite Products</h2><div style="color:#fff;">You have no favorite products yet!</div>
            <?php endif; ?>
        </div>
    </div>
    <div class="edit-modal">
        <div class="edit--modal__container">
            <div class="edit-content">
                <h3>Edit Profile Information</h3>
                <form method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="edit-avatar">New Profile Picture:</label>
                        <input type="file" id="edit-avatar" name="avatar" accept="image/*">
                    </div>
                    <div class="form-group">
                        <label for="edit-name">Name:</label>
                        <input type="text" id="edit-name" value="<?php echo htmlspecialchars($user['name']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="edit-email">Email:</label>
                        <input type="email" id="edit-email" value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="edit-phone">Phone Number:</label>
                        <input type="text" id="edit-phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="edit-address">Address:</label>
                        <input type="text" id="edit-address" value="<?php echo htmlspecialchars($user['address']); ?>">
                    </div>
                    <div class="btn-group">
                        <button class="btn-save" type="submit" name="upload_avatar">Update</button>
                        <button class="btn-cancel" type="button" onclick="document.querySelector('.edit-modal').style.display='none'; return false;">Cancel</button>
                    </div>
                    <?php if (!empty($upload_error)): ?><div class="error-message" style="color:#ff6b6b;margin-top:8px;"> <?php echo $upload_error; ?> </div><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</body>
</html>