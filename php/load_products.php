<?php
require_once 'connect.php';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$sql = "SELECT p.ProductsID, p.ProductsName, p.Description, p.FinalPrice, p.LikeProduct,
        (SELECT ImagePath FROM images WHERE ProductsID = p.ProductsID LIMIT 1) AS ImagePath
        FROM products p
        WHERE p.ApprovalStatus = 'Approved'
        ORDER BY p.ProductsID DESC
        LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    $img = $row['ImagePath'] ? $row['ImagePath'] : 'img/default.png';
    echo '<div class="product-item">';
    echo '<img src="' . htmlspecialchars($img) . '" alt="Product Image" class="product-img">';
    echo '<h3 class="product-name">' . htmlspecialchars($row['ProductsName']) . '</h3>';
    echo '<p class="product-desc">' . htmlspecialchars($row['Description']) . '</p>';
    echo '<div class="product-actions">';
    echo '<a href="product.php?id=' . $row['ProductsID'] . '" class="btn btn-detail">View Details</a>';
    echo '<span class="like-count"><i class="fa-regular fa-heart"></i> ' . $row['LikeProduct'] . '</span>';
    echo '</div></div>';
}
?>