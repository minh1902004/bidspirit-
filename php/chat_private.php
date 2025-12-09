<?php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user_id'];

// Fetch list of users who have sent or received messages (only show existing conversations)
$users = [];
$sql = "
    SELECT u.UsersID, u.UsersName, u.ProfilePicture
    FROM users u
    WHERE u.UsersID != ?
      AND (
        EXISTS (
            SELECT 1 FROM chatmessagesdetail d
            WHERE (d.FromUserID = ? AND d.ToUserID = u.UsersID)
               OR (d.FromUserID = u.UsersID AND d.ToUserID = ?)
        )
      )
    ORDER BY u.UsersName
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('iii', $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$stmt->close();

// If starting a chat via user_id link, add the user to the list if not already present
$to_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$to_user = null;
if ($to_user_id) {
    $found = false;
    foreach ($users as $u) {
        if ($u['UsersID'] == $to_user_id) {
            $found = true;
            break;
        }
    }
    if (!$found) {
        $stmt = $conn->prepare("SELECT UsersName, ProfilePicture FROM users WHERE UsersID = ?");
        $stmt->bind_param('i', $to_user_id);
        $stmt->execute();
        $stmt->bind_result($to_name, $to_avatar);
        if ($stmt->fetch()) {
            $users[] = [
                'UsersID' => $to_user_id,
                'UsersName' => $to_name,
                'ProfilePicture' => $to_avatar && file_exists($to_avatar) ? $to_avatar : './img/logo.jpg'
            ];
        }
        $stmt->close();
    }
    // Fetch info of the user being chatted with
    $to_user = null;
    foreach ($users as $u) {
        if ($u['UsersID'] == $to_user_id) {
            $to_user = [
                'id' => $u['UsersID'],
                'name' => $u['UsersName'],
                'avatar' => $u['ProfilePicture'] && file_exists($u['ProfilePicture']) ? $u['ProfilePicture'] : './img/logo.jpg'
            ];
            break;
        }
    }
}

// Send message
if ($to_user && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $msg = trim($_POST['message']);
    if ($msg !== '') {
        // Create chatmessages entry
        $stmt = $conn->prepare("INSERT INTO chatmessages (UsersID, SentAt) VALUES (?, NOW())");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $chat_id = $conn->insert_id;
        $stmt->close();

        // Create chatmessagesdetail entry
        $stmt2 = $conn->prepare("INSERT INTO chatmessagesdetail (ChatID, UsersID, ProductsID, AuctionsID, TargetType, FromUserID, ToUserID, Message)
                                 VALUES (?, ?, NULL, NULL, 'Account', ?, ?, ?)");
        $stmt2->bind_param('iiiss', $chat_id, $user_id, $user_id, $to_user_id, $msg);
        $stmt2->execute();
        $stmt2->close();
    }
    header('Location: chat_private.php?user_id=' . $to_user_id);
    exit;
}

// Fetch chat history between the two users
$messages = [];
if ($to_user) {
    $sql = "SELECT d.*, u.UsersName, u.ProfilePicture, m.SentAt
            FROM chatmessagesdetail d
            JOIN users u ON d.FromUserID = u.UsersID
            JOIN chatmessages m ON d.ChatID = m.ChatID
            WHERE (d.FromUserID = ? AND d.ToUserID = ?)
               OR (d.FromUserID = ? AND d.ToUserID = ?)
            ORDER BY d.ChatDetailID ASC
            LIMIT 100";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iiii', $user_id, $to_user_id, $to_user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Private Chat - BidSpirit</title>
    <link rel="stylesheet" href="./css/chat.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <a href="index.php" class="logo">
                <img src="./img/logo.jpg" alt="BidSpirit Logo">
            </a>
            <nav class="nav">
                <a href="index.php">Home</a>
                <a href="chat_private.php" class="active">Messages</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="profile.php">Profile</a>
                    <a href="logout.php" class="btn btn-secondary">Log Out</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-secondary">Log In</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <div class="private-chat-wrapper">
        <!-- User List -->
        <div class="user-list">
            <div class="user-list-header">
                <i class="fa-solid fa-envelope" style="margin-right:8px;"></i> Messages
            </div>
            <div class="user-list-scroll">
                <?php foreach ($users as $u): ?>
                    <form method="get" action="chat_private.php" style="margin:0;">
                        <input type="hidden" name="user_id" value="<?php echo $u['UsersID']; ?>">
                        <button type="submit" class="user-item<?php echo ($to_user && $u['UsersID'] == $to_user['id']) ? ' active' : ''; ?>">
                            <img class="avatar" src="<?php echo htmlspecialchars($u['ProfilePicture'] && file_exists($u['ProfilePicture']) ? $u['ProfilePicture'] : './img/logo.jpg'); ?>" alt="avatar">
                            <span class="user-name"><?php echo htmlspecialchars($u['UsersName']); ?></span>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
        <!-- Chat Area -->
        <div class="chat-area">
            <?php if ($to_user): ?>
                <div class="chat-header">
                    <img class="avatar" src="<?php echo htmlspecialchars($to_user['avatar']); ?>" alt="avatar">
                    <span class="user-name"><?php echo htmlspecialchars($to_user['name']); ?></span>
                </div>
                <div class="chat-messages" id="chat-messages">
                    <?php foreach ($messages as $msg): ?>
                        <div class="chat-message-row<?php echo $msg['FromUserID'] == $user_id ? ' me' : ''; ?>">
                            <img class="avatar" src="<?php echo htmlspecialchars($msg['ProfilePicture'] && file_exists($msg['ProfilePicture']) ? $msg['ProfilePicture'] : './img/logo.jpg'); ?>" alt="avatar" style="width:32px;height:32px;">
                            <div>
                                <div class="chat-message-bubble">
                                    <?php echo nl2br(htmlspecialchars($msg['Message'])); ?>
                                </div>
                                <div class="chat-message-meta">
                                    <?php echo htmlspecialchars($msg['UsersName']); ?> • <?php echo date('h:i A m/d', strtotime($msg['SentAt'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <form class="chat-form" method="post" autocomplete="off">
                    <input type="text" name="message" placeholder="Enter message..." required maxlength="500" autofocus>
                    <button type="submit"><i class="fa-solid fa-paper-plane"></i> Send</button>
                </form>
            <?php else: ?>
                <div class="no-chat-selected">
                    <i class="fa-solid fa-comments" style="font-size:32px;margin-right:12px;color:#f0c14b;"></i>
                    Select a user to start a private conversation!
                </div>
            <?php endif; ?>
        </div>
    </div>
    <!-- Footer -->
    <footer class="footer" style="margin-top:40px;">
        <div class="container">
            <p>&copy; 2025 BidSpirit. All rights reserved.</p>
            <div class="footer-links">
                <a href="about.php">About Us</a>
                <a href="contact.php">Contact</a>
                <a href="terms.php">Terms</a>
            </div>
        </div>
    </footer>
    <script>
    // Auto-scroll to the bottom when the page loads or a message is sent
    window.onload = function() {
        var chatBox = document.getElementById('chat-messages');
        if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
    };
    </script>
</body>
</html>