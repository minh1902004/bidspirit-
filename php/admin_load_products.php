<?php
require_once 'connect.php';
$sql = "SELECT ProductsID, ProductsName, Description FROM Products
        WHERE ApprovalStatus = 'Approved'
        AND ProductsID NOT IN (SELECT ProductsID FROM AuctionsDetails)";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo '<label style="display:block;margin-bottom:10px;">';
        echo '<input type="checkbox" name="product_ids[]" value="'.$row['ProductsID'].'"> ';
        echo '<strong>'.htmlspecialchars($row['ProductsName']).'</strong> - ';
        echo htmlspecialchars(mb_strimwidth($row['Description'], 0, 40, '...'));
        echo '</label>';
    }
} else {
    echo '<div style="color:#fff;">No suitable products found!</div>';
}
?>