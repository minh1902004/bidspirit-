<?php

session_start();
require_once 'connect.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user_id'];
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch list of categories
$categories = [];
$res = $conn->query('SELECT CategoryID, CategoryName FROM Categories');
while ($row = $res->fetch_assoc()) {
    $categories[] = $row;
}

$msg = '';
if (isset($_POST['submit_product'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $msg = 'Security error, please try again.';
    } else {
        $product_name = trim($_POST['product_name'] ?? '');
        $category_id = intval($_POST['category_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $origin = trim($_POST['origin'] ?? '');
        $condition = $_POST['condition'] ?? '';
        $quantity = intval($_POST['quantity'] ?? 1);
        $starting_price = floatval($_POST['starting_price'] ?? 0);
        $bid_increment = floatval($_POST['bid_increment'] ?? 0);
        $images = $_FILES['product_images'] ?? null;
        if ($product_name && $category_id && $description && $origin && $condition && $quantity > 0 && $starting_price > 0 && $bid_increment > 0) {
            // Save to Products table; if column doesn't exist, save to Note or pending approval table
            $stmt = $conn->prepare('INSERT INTO Products (CategoryID, ProductsName, Description, Origin, `Condition`, Quantity, ApprovalStatus, StartingPrice, BidIncrement, UsersID) VALUES (?, ?, ?, ?, ?, ?, "Pending", ?, ?, ?)');
            $stmt->bind_param('issssiddi', $category_id, $product_name, $description, $origin, $condition, $quantity, $starting_price, $bid_increment, $user_id);
            if ($stmt->execute()) {
                $product_id = $conn->insert_id;
                // If user is a seller, add to Sellers table
                $user_stmt = $conn->prepare('SELECT IsSeller FROM Users WHERE UsersID = ?');
                $user_stmt->bind_param('i', $user_id);
                $user_stmt->execute();
                $user_stmt->bind_result($is_seller);
                $user_stmt->fetch();
                $user_stmt->close();
                if ($is_seller == 1) {
                    $null = null;
                    $seller_stmt = $conn->prepare('INSERT INTO Sellers (UsersID, ProductsID, AuctionsID, KYCStatus) VALUES (?, ?, ?, "Verified")');
                    $seller_stmt->bind_param('iii', $user_id, $product_id, $null);
                    $seller_stmt->execute();
                    $seller_stmt->close();
                }
                // Handle multiple image uploads
                if ($images && isset($images['name']) && is_array($images['name'])) {
                    $target_dir = 'uploads/';
                    for ($i = 0; $i < count($images['name']); $i++) {
                        if ($images['error'][$i] === UPLOAD_ERR_OK) {
                            $ext = strtolower(pathinfo($images['name'][$i], PATHINFO_EXTENSION));
                            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                            if (in_array($ext, $allowed)) {
                                $new_name = 'product_' . $product_id . '_' . time() . '_' . $i . '.' . $ext;
                                $target_file = $target_dir . $new_name;
                                if (move_uploaded_file($images['tmp_name'][$i], $target_file)) {
                                    $img_stmt = $conn->prepare('INSERT INTO Images (ProductsID, ImageURL, ImageType) VALUES (?, ?, "Main")');
                                    $img_stmt->bind_param('is', $product_id, $target_file);
                                    $img_stmt->execute();
                                    $img_stmt->close();
                                }
                            }
                        }
                    }
                }
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: add_product.php?success=1');
                exit();
            } else {
                $msg = 'Error: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $msg = 'Please fill in all required information.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add New Product</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/profile.css">
</head>
<body>
    <div class="add-product-form">
        <h2>Add New Product</h2>
        <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
            <div class="msg">Product added successfully! The product will be reviewed before being displayed.</div>
        <?php elseif ($msg): ?>
            <div class="msg<?php echo strpos($msg, 'Error') !== false ? ' error' : ''; ?>"><?php echo htmlspecialchars($msg); ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="form-group">
                <label for="product_images">Product Images (multiple images can be selected)</label>
                <input type="file" id="product_images" name="product_images[]" accept="image/*" multiple required>
            </div>
            <div class="form-group">
                <label for="product_name">Product Name</label>
                <input type="text" id="product_name" name="product_name" required>
            </div>
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['CategoryID']; ?>"><?php echo htmlspecialchars($cat['CategoryName']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" required></textarea>
            </div>
            <div class="form-group">
                <label for="origin">Origin</label>
                <input type="text" id="origin" name="origin" required>
            </div>
            <div class="form-group">
                <label for="condition">Condition</label>
                <select id="condition" name="condition" required>
                    <option value="">-- Select Condition --</option>
                    <option value="New">New</option>
                    <option value="Used">Used</option>
                    <option value="Refurbished">Refurbished</option>
                </select>
            </div>
            <div class="form-group">
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" min="1" value="1" required>
            </div>
            <div class="form-group">
                <label for="starting_price">Starting Price (USD)</label>
                <input type="number" id="starting_price" name="starting_price" min="1000" step="1000" required>
            </div>
            <div class="form-group">
                <label for="bid_increment">Bid Increment (USD)</label>
                <input type="number" id="bid_increment" name="bid_increment" min="1000" step="1000" required>
            </div>
            <button type="submit" name="submit_product">Add Product</button>
            <a href="profile.php" style="display:inline-block;margin-left:15px;">Back to Profile</a>
        </form>
    </div>
</body>
</html>