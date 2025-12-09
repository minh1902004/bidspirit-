<?php
session_start();
header('Content-Type: application/json');
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'You must be logged in to chat.']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$auction_id = intval($_POST['auction_id'] ?? 0);
$message = trim($_POST['message'] ?? '');

error_log('Received POST data: ' . print_r($_POST, true));
error_log('Session user_id: ' . $user_id);

if ($auction_id <= 0 || $message === '') {
    echo json_encode(['success' => false, 'error' => 'Invalid auction ID or empty message.']);
    exit;
}

try {
    // Kiểm tra user_id hợp lệ
    $stmt = $conn->prepare("SELECT UsersID FROM users WHERE UsersID = ?");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    if (!$stmt->fetch()) {
        $stmt->close();
        throw new Exception('Invalid user ID.');
    }
    $stmt->close();

    // Kiểm tra auction_id hợp lệ
    $stmt = $conn->prepare("SELECT AuctionsID FROM auctions WHERE AuctionsID = ?");
    $stmt->bind_param('i', $auction_id);
    $stmt->execute();
    if (!$stmt->fetch()) {
        $stmt->close();
        throw new Exception('Invalid auction ID.');
    }
    $stmt->close();

    // Lấy ChatID hoặc tạo mới
    $stmt = $conn->prepare("SELECT ChatID FROM chatmessages WHERE TargetType = 'Auction' AND UsersID = ? LIMIT 1");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $stmt->bind_result($chat_id);
    if (!$stmt->fetch()) {
        $stmt->close();
        // Tạo mới chatmessages
        $stmt = $conn->prepare("INSERT INTO chatmessages (UsersID, TargetType, SentAt) VALUES (?, ?, NOW())");
        $target_type = 'Auction';
        $stmt->bind_param('is', $user_id, $target_type);
        if (!$stmt->execute()) {
            throw new Exception('Failed to create chat: ' . $stmt->error);
        }
        $chat_id = $conn->insert_id;
        $stmt->close();
    } else {
        $stmt->close();
    }

    // Chuẩn bị biến cho INSERT vào chatmessagesdetail
    $null_int = null;
    $target_type = 'Auction';

    // INSERT vào chatmessagesdetail
    $stmt = $conn->prepare("INSERT INTO chatmessagesdetail (ChatID, UsersID, ProductsID, AuctionsID, TargetType, FromUserID, ToUserID, Message) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('iisisiss', $chat_id, $user_id, $null_int, $auction_id, $target_type, $user_id, $null_int, $message);
    if (!$stmt->execute()) {
        throw new Exception('Failed to insert chat message: ' . $stmt->error);
    }
    $stmt->close();

    echo json_encode(['success' => true]);
} catch (mysqli_sql_exception $e) {
    error_log('Database error in send_chat.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log('Error in send_chat.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>