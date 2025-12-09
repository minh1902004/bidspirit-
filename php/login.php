<?php
require_once 'connect.php';
$error = '';
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Please fill in all fields!';
    } else {
        $stmt = $conn->prepare('SELECT UsersID, UsersName, Email, Password, Role, Status FROM Users WHERE UsersName = ? OR Email = ? LIMIT 1');
        $stmt->bind_param('ss', $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $row = $result->fetch_assoc()) {
            if (!password_verify($password, $row['Password'])) {
                $error = 'Incorrect password!';
            } elseif ($row['Status'] !== 'Active') {
                $error = 'Your account is not active!';
            } else {
                // Login successful
                $_SESSION['user_id'] = $row['UsersID'];
                $_SESSION['username'] = $row['UsersName'];
                $_SESSION['role'] = $row['Role'];
                header('Location: index.php');
                exit;
            }
        } else {
            $error = 'Account does not exist!';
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
    <title>Log In - BidSpirit</title>
    <link rel="stylesheet" href="./css/style.css">
</head>
<body>
    <div class="login-container">
        <h2>Log In</h2>
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        <form id="loginForm" method="post" autocomplete="off">
            <label for="username">Username or Email</label>
            <input type="text" id="username" name="username" required placeholder="Enter username or email" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required placeholder="Enter password">
            <button type="submit">Log In</button>
        </form>
        <a class="register-link" href="register.php">Don't have an account? Sign up now</a>
        <a class="register-link" href="index.php">Back to Home</a>
    </div>
</body>
</html>
<?php if (isset($conn)) $conn->close(); ?>