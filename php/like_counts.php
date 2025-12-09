<?php
require_once 'connect.php';
header('Content-Type: application/json');
$ids = isset($_POST['ids']) ? $_POST['ids'] : '';
if (!$ids) {
    echo json_encode([]);
    exit;
}
$idArr = array_filter(array_map('intval', explode(',', $ids)));
if (empty($idArr)) {
    echo json_encode([]);
    exit;
}
$idStr = implode(',', $idArr);
$sql = "SELECT ProductsID, LikeProduct FROM products WHERE ProductsID IN ($idStr)";
$result = $conn->query($sql);
$data = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $data[$row['ProductsID']] = $row['LikeProduct'];
    }
}
echo json_encode($data);
$conn->close();
