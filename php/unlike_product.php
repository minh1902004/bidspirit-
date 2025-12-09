<?php
session_start();
require_once 'connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You are not logged in']);
    exit;
}
if (!isset($_POST['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing product_id']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$product_id = intval($_POST['product_id']);

// Check if like record exists
$check = $conn->prepare("SELECT 1 FROM product_likes WHERE UsersID = ? AND ProductsID = ?");
$check->bind_param('ii', $user_id, $product_id);
$check->execute();
$check->store_result();
if ($check->num_rows === 0) {
    $check->close();
    $stmt = $conn->prepare("SELECT LikeProduct FROM Products WHERE ProductsID = ?");
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $stmt->bind_result($like_count);
    $stmt->fetch();
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'You have not liked this product', 'like_count' => $like_count]);
    exit;
}
$check->close();

// Delete like
$stmt = $conn->prepare("DELETE FROM product_likes WHERE UsersID = ? AND ProductsID = ?");
$stmt->bind_param('ii', $user_id, $product_id);
$stmt->execute();
$stmt->close();

// Decrement like count (ensure non-negative)
$stmt = $conn->prepare("UPDATE Products SET LikeProduct = GREATEST(LikeProduct - 1, 0) WHERE ProductsID = ?");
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