<?php
session_start();
require_once 'connect.php';
$product = null;
$images = [];
$error = '';
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']);
    $sql = "SELECT p.ProductsID, p.CategoryID, p.ProductsName, p.Description, p.Origin, p.`Condition`, p.Quantity, p.LikeProduct, c.CategoryName FROM Products p LEFT JOIN Categories c ON p.CategoryID = c.CategoryID WHERE p.ProductsID = $id";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $product = $result->fetch_assoc();
        // Fetch all product images
        $img_res = $conn->query("SELECT ImageURL FROM Images WHERE ProductsID = $id ORDER BY ImageID ASC");
        if ($img_res) {
            while ($img_row = $img_res->fetch_assoc()) {
                $images[] = $img_row['ImageURL'];
            }
        }
        if (empty($images)) {
            $images[] = './img/logo.jpg';
        }
    } else {
        $error = 'Product not found!';
    }
} else {
    $error = 'Missing product ID!';
}

// Fetch auction details for this product (if any)
$auction_info = null;
if (isset($id)) {
    $sql_auction = "SELECT a.AuctionsID, a.AuctionsName, a.StartTime, a.EndTime, a.Status
        FROM Auctions a
        INNER JOIN AuctionsDetails ad ON ad.AuctionsID = a.AuctionsID
        WHERE ad.ProductsID = ?";
    $stmt = $conn->prepare($sql_auction);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result_auction = $stmt->get_result();
    if ($result_auction && $result_auction->num_rows > 0) {
        $auction_info = $result_auction->fetch_assoc();
    }
    $stmt->close();
}

// Check if user has liked the product
$is_liked = false;
if (isset($_SESSION['user_id']) && isset($product['ProductsID'])) {
    $uid = intval($_SESSION['user_id']);
    $pid = intval($product['ProductsID']);
    $like_check = $conn->query("SELECT 1 FROM product_likes WHERE UsersID = $uid AND ProductsID = $pid");
    if ($like_check && $like_check->num_rows > 0) {
        $is_liked = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Details - BidSpirit</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/product.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        #like-icon-product.fa-solid { color: #e74c3c !important; }
    </style>
</head>
<body>
    <div class="product-detail-container">
        <div class="product-detail-card">
            <?php if ($error): ?>
                <p style="color: #ff6b6b; text-align:center; font-size:18px; padding:40px 0; width:100%;"> <?php echo $error; ?> </p>
            <?php else: ?>
            <div class="product-images">
                <div style="position:relative;">
                    <img id="mainProductImg" src="<?php echo htmlspecialchars($images[0]); ?>" alt="Product">
                </div>
                <?php if (count($images) > 1): ?>
                <div class="product-thumbnails">
                    <?php foreach ($images as $idx => $img): ?>
                        <img src="<?php echo htmlspecialchars($img); ?>" alt="Thumbnail" onclick="document.getElementById('mainProductImg').src=this.src;">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="product-info">
                <h2><?php echo htmlspecialchars($product['ProductsName']); ?></h2>
                <table>
                    <tr><td><strong>Product ID:</strong></td><td><?php echo $product['ProductsID']; ?></td></tr>
                    <tr><td><strong>Category:</strong></td><td><?php echo htmlspecialchars($product['CategoryName'] ?? ''); ?></td></tr>
                    <tr><td><strong>Origin:</strong></td><td><?php echo htmlspecialchars($product['Origin']); ?></td></tr>
                    <tr><td><strong>Condition:</strong></td><td><?php echo htmlspecialchars($product['Condition']); ?></td></tr>
                    <tr><td><strong>Quantity:</strong></td><td><?php echo $product['Quantity']; ?></td></tr>
                </table>
                <div class="desc"><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($product['Description'])); ?></div>
                <div class="product-actions">
                    <button class="btn-like-product" data-product-id="<?php echo $product['ProductsID']; ?>" style="border: 1px solid #e0e0e0;min-width: 44px;padding: 7px 14px;display: flex;align-items: center;gap: 6px;height: 38px;border-radius: 8px;background: cornsilk;font-size: 16px;">
                        <i id="like-icon-product" class="<?php echo $is_liked ? 'fa-solid' : 'fa-regular'; ?> fa-heart"></i>
                        <span id="like-count-product"><?php echo $product['LikeProduct']; ?></span>
                    </button>
                    <?php if ($auction_info): ?>
                        <a href="auction.php?id=<?php echo $auction_info['AuctionsID']; ?>" class="btn-auction">Bid Now</a>
                    <?php else: ?>
                        <button class="btn-auction" disabled style="opacity:0.6;cursor:not-allowed;">No Auction</button>
                    <?php endif; ?>
                    <a href="index.php" class="btn-back">Back</a>
                </div>
            </div>
            <div class="auction-info" style="margin:18px 0 0 0;padding:14px 18px;background:#23272f;border-radius:8px;">
                <?php if ($auction_info): ?>
                    <h3 style="color:#f0c14b;margin-bottom:8px;">Auction for This Product</h3>
                    <div><strong><?php echo htmlspecialchars($auction_info['AuctionsName']); ?></strong></div>
                    <div>Time: <?php echo date('m/d/Y h:i A', strtotime($auction_info['StartTime'])) . ' - ' . date('m/d/Y h:i A', strtotime($auction_info['EndTime'])); ?></div>
                    <div>Status: <span style="color:#4caf50;"><?php echo htmlspecialchars($auction_info['Status']); ?></span></div>
                    <a href="auction.php?id=<?php echo $auction_info['AuctionsID']; ?>" class="btn--product" style="margin-top:10px;">View Auction</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
<script>
function bindLikeProductEvents() {
    var btn = document.querySelector('.btn-like-product');
    if (!btn) return;
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        var productId = btn.getAttribute('data-product-id');
        var likeCountSpan = document.getElementById('like-count-product');
        var likeIcon = document.getElementById('like-icon-product');

        if (likeIcon.classList.contains('fa-solid')) {
            // Already liked, click to unlike
            fetch('unlike_product.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + productId
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    likeIcon.classList.remove('fa-solid');
                    likeIcon.classList.add('fa-regular');
                    likeIcon.removeAttribute('style');
                    if (typeof data.like_count !== 'undefined') {
                        likeCountSpan.textContent = data.like_count;
                    }
                }
            });
        } else {
            // Not liked, click to like
            fetch('like_product.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'ProductsID=' + productId
            })
            .then(response => response.json())
            .then(data => {
                if (typeof data.like_count !== 'undefined') {
                    likeCountSpan.textContent = data.like_count;
                }
                if (data.success) {
                    likeIcon.classList.remove('fa-regular');
                    likeIcon.classList.add('fa-solid');
                    likeIcon.style.color = "#e74c3c";
                }
            });
        }
    });
}
bindLikeProductEvents();
</script>
</html>
<?php if (isset($conn)) $conn->close(); ?>