<?php
session_start();
require_once 'connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You are not logged in']);
    exit;
}
if (!isset($_POST['ProductsID'])) {
    echo json_encode(['success' => false, 'message' => 'Missing ProductsID']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$product_id = intval($_POST['ProductsID']);

// Check if already liked
$check = $conn->prepare("SELECT 1 FROM product_likes WHERE UsersID = ? AND ProductsID = ?");
$check->bind_param('ii', $user_id, $product_id);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    $check->close();
    $stmt = $conn->prepare("SELECT LikeProduct FROM Products WHERE ProductsID = ?");
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $stmt->bind_result($like_count);
    $stmt->fetch();
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'You have already liked this product', 'like_count' => $like_count]);
    exit;
}
$check->close();

// Add like
$stmt = $conn->prepare("INSERT INTO product_likes (UsersID, ProductsID) VALUES (?, ?)");
$stmt->bind_param('ii', $user_id, $product_id);
$stmt->execute();
$stmt->close();

// Increment like count
$stmt = $conn->prepare("UPDATE Products SET LikeProduct = LikeProduct + 1 WHERE ProductsID = ?");
$stmt->bind_param('i', $product_id);
$stmt->execute();
$stmt->close();

// Fetch updated like count
$stmt = $conn->prepare("SELECT LikeProduct FROM Products WHERE ProductsID = ?");
$stmt->bind_param('i', $product_id);
$stmt->execute();
$stmt->bind_result($like_count);
$stmt->fetch();
$stmt->close();

echo json_encode(['success' => true, 'like_count' => $like_count]);

$conn->close();
?>