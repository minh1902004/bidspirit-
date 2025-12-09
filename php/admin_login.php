<?php
session_start();
require_once 'connect.php';
$error = '';
if (isset($_SESSION['admin']) && $_SESSION['admin'] === true) {
    header('Location: admin.php');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (strtolower($username) !== 'admin') {
        $error = 'Only admin accounts can log in to the admin panel!';
    } else {
        $stmt = $conn->prepare('SELECT UsersName, Password FROM Users WHERE UsersName = ? AND LOWER(Role) = "admin" AND Status = "Active" LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->bind_result($uname, $hash);
        if ($stmt->fetch() && password_verify($password, $hash)) {
            $_SESSION['admin'] = true;
            $_SESSION['username'] = $uname;
            header('Location: admin.php');
            exit();
        } else {
            $error = 'Incorrect admin login information or account not activated!';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - BidSpirit</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="login-container">
        <h2>Admin Login</h2>
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required placeholder="admin">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required placeholder="Enter password">
            <button type="submit">Log In</button>
        </form>
        <a class="register-link" href="index.php">Back to Home</a>
    </div>
</body>
</html>
<?php if (isset($conn)) $conn->close(); ?>