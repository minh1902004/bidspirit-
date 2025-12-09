<?php
require_once 'connect.php';

$per_page = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

$sql_all = "SELECT p.ProductsID, p.ProductsName, p.Description, p.LikeProduct, i.ImageURL
            FROM Products p
            LEFT JOIN (
                SELECT ProductsID, MIN(ImageID) as min_img_id
                FROM Images
                GROUP BY ProductsID
            ) img_min ON p.ProductsID = img_min.ProductsID
            LEFT JOIN Images i ON i.ProductsID = p.ProductsID AND i.ImageID = img_min.min_img_id
            WHERE p.ApprovalStatus = 'Approved'
            ORDER BY p.ProductsID DESC
            LIMIT $per_page OFFSET $offset";
$result_all = $conn->query($sql_all);

if ($result_all && $result_all->num_rows > 0) {
    while ($row = $result_all->fetch_assoc()) {
        ?>
        <div class="product-item">
            <img src="<?php echo ($row['ImageURL'] && file_exists($row['ImageURL'])) ? $row['ImageURL'] : './img/logo.jpg'; ?>" alt="Product Image">
            <h3><?php echo htmlspecialchars($row['ProductsName']); ?></h3>
            <p><?php echo htmlspecialchars(mb_strimwidth($row['Description'], 0, 60, '...')); ?></p>
            <div style="display:flex;gap:8px;align-items:center;justify-content:center;margin-top: 10px;">
                <button class="btn-like-index" data-product-id="<?php echo $row['ProductsID']; ?>">
                    <i id="like-icon-<?php echo $row['ProductsID']; ?>" class="fa-regular fa-heart"></i>
                    <span class="like-count-index" id="like-count-<?php echo $row['ProductsID']; ?>"><?php echo $row['LikeProduct']; ?></span>
                </button>
                <a style="background: #f0c14b;color: #222;border: none;border-radius: 4px;padding: 6px 14px;cursor: pointer;font-size: 15px;transition: background 0.2s;text-decoration: none;display: inline-block;" href="./product.php?id=<?php echo $row['ProductsID']; ?>" class="btn--product">View Details ✦</a>
            </div>
        </div>
        <?php
    }
} else {
    echo '<div style="color:#fff;">No products available!</div>';
}
$conn->close();
?>