<?php
session_start();
$user = isset($_SESSION['username']) ? $_SESSION['username'] : 'Guest';
if (!isset($_SESSION['chat_history'])) {
    $_SESSION['chat_history'] = [
        [ 'sender' => $user, 'msg' => 'Hello!' ],
        [ 'sender' => 'Support', 'msg' => 'Hi, how can I assist you?' ]
    ];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['chatInput'])) {
    $msg = trim($_POST['chatInput']);
    if ($msg !== '') {
        $_SESSION['chat_history'][] = [ 'sender' => $user, 'msg' => htmlspecialchars($msg) ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - BidSpirit</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="body-chat">
    <div class="support">
        <div class="support-form">
            <h3>Chat with Support</h3>
            <div class="chat-box" id="chatBox">
                <?php foreach ($_SESSION['chat_history'] as $item): ?>
                    <div><b><?php echo $item['sender']; ?>:</b> <?php echo $item['msg']; ?></div>
                <?php endforeach; ?>
            </div>
            <form method="post" autocomplete="off">
                <input type="text" name="chatInput" id="chatInput" placeholder="Enter message...">
                <button type="submit" class="btn">Send</button>
            </form>
        </div>
        <div style="text-align:center; margin-top:16px;">
            <a href="index.php" class="back-btn">Back to Home</a>
        </div>
    </div>
</body>
</html>