<?php
session_start();
require_once 'connect.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$uid = $_SESSION['user_id'];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount']);
    if ($amount > 0) {
        // Add funds to wallet
        $conn->query("INSERT INTO wallet_transactions (UsersID, Amount, Type, Description) VALUES ($uid, $amount, 'deposit', 'Deposit to wallet')");
        $conn->query("INSERT INTO wallets (UsersID, Balance) VALUES ($uid, $amount) ON DUPLICATE KEY UPDATE Balance = Balance + $amount");
        $success = true;
    }
}
$bal_rs = $conn->query("SELECT Balance FROM wallets WHERE UsersID = $uid");
$balance = $bal_rs && $bal_rs->num_rows > 0 ? $bal_rs->fetch_assoc()['Balance'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Deposit to Wallet</title>
    <link rel="stylesheet" href="css/deposit.css">
</head>
<body>
    <div class="deposit-container">
        <h2>Deposit to Wallet</h2>
        <p>Current Balance: <strong><?php echo number_format($balance, 2); ?> USD</strong></p>
        <div class="bank-info">
            <h4>Bank Information</h4>
            <p>Bank: <b>Vietcombank</b></p>
            <p>Account Number: <b>0123456789</b></p>
            <p>Account Holder: <b>BIDSPIRIT CO., LTD</b></p>
        </div>
        <form method="post" class="deposit-form">
            <label for="amount">Deposit Amount (USD):</label>
            <input type="number" id="amount" name="amount" min="10" required>
            <button type="submit">Confirm Transfer</button>
        </form>
        <?php if ($success): ?>
            <div class="success-message">Deposit successful! Balance updated.</div>
        <?php endif; ?>
        <div class="qr-section">
            <h4>Or scan QR code for quick deposit (simulated):</h4>
            <?php if (isset($_POST['amount']) && $_POST['amount'] > 0): ?>
                <img src="https://img.vietqr.io/image/VCB-0123456789-compact2.jpg?amount=<?php echo intval($_POST['amount']); ?>&addInfo=Deposit%20to%20BidSpirit%20user<?php echo $uid; ?>" alt="Deposit QR code">
                <p>Scan QR code with banking app, transfer note: <b>Deposit to BidSpirit user<?php echo $uid; ?></b></p>
            <?php else: ?>
                <img src="https://img.vietqr.io/image/VCB-0123456789-compact2.jpg" alt="Deposit QR code">
            <?php endif; ?>
        </div>
        <a href="index.php" class="back-btn">Back to Home</a>
    </div>
</body>
</html>