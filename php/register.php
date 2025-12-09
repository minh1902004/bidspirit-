<?php
require_once 'connect.php';
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $lastName = trim($_POST['lastName'] ?? '');
    $middleName = trim($_POST['middleName'] ?? '');
    $firstName = trim($_POST['firstName'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $avatar_path = '';
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $target_dir = 'Uploads/';
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (in_array($ext, $allowed)) {
            $new_name = 'avatar_user_' . time() . '_' . rand(1000,9999) . '.' . $ext;
            $target_file = $target_dir . $new_name;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target_file)) {
                $avatar_path = $target_file;
            }
        }
    }

    if ($username === '' || $email === '' || $password === '' || $confirmPassword === '' || $lastName === '' || $firstName === '' || $phone === '' || $address === '') {
        $error = 'Please fill in all required fields!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format!';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match!';
    } elseif (!preg_match('/^[0-9]{8,15}$/', $phone)) {
        $error = 'Invalid phone number!';
    } else {
        // Check for duplicate username/email/phone
        $stmt = $conn->prepare('SELECT UsersID FROM Users WHERE UsersName = ? OR Email = ? OR PhoneNumber = ?');
        $stmt->bind_param('sss', $username, $email, $phone);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'Username, email, or phone number already exists!';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'User';
            $stmt = $conn->prepare('INSERT INTO Users (UsersName, Password, Email, LastName, MiddleName, FirstName, DateOfBirth, PhoneNumber, Address, ProfilePicture, Role) VALUES (?, ?, ?, ?, ?, ?, "2000-01-01", ?, ?, ?, ?)');
            $stmt->bind_param('ssssssssss', $username, $hash, $email, $lastName, $middleName, $firstName, $phone, $address, $avatar_path, $role);
            if ($stmt->execute()) {
                $success = 'Registration successful! You can now log in.';
            } else {
                $error = 'Registration failed. Please try again!';
            }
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
    <title>Sign Up - BidSpirit</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="login-container">
        <h2>Sign Up</h2>
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php elseif ($success): ?>
            <div class="error-message" style="color:#27ae60;"><?php echo $success; ?></div>
        <?php endif; ?>
        <form id="registerForm" method="post" autocomplete="off" enctype="multipart/form-data">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required placeholder="Enter username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required placeholder="Enter email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            <label for="lastName">Last Name <span style="color:#ff6b6b">*</span></label>
            <input type="text" id="lastName" name="lastName" required placeholder="Enter last name" value="<?php echo htmlspecialchars($_POST['lastName'] ?? ''); ?>">
            <label for="middleName">Middle Name</label>
            <input type="text" id="middleName" name="middleName" placeholder="Enter middle name" value="<?php echo htmlspecialchars($_POST['middleName'] ?? ''); ?>">
            <label for="firstName">First Name <span style="color:#ff6b6b">*</span></label>
            <input type="text" id="firstName" name="firstName" required placeholder="Enter first name" value="<?php echo htmlspecialchars($_POST['firstName'] ?? ''); ?>">
            <label for="phone">Phone Number <span style="color:#ff6b6b">*</span></label>
            <input type="text" id="phone" name="phone" required placeholder="Enter phone number" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
            <label for="address">Address <span style="color:#ff6b6b">*</span></label>
            <input type="text" id="address" name="address" required placeholder="Enter address" value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required placeholder="Enter password">
            <label for="confirmPassword">Confirm Password</label>
            <input type="password" id="confirmPassword" name="confirmPassword" required placeholder="Confirm password">
            <label for="avatar">Profile Picture (optional)</label>
            <input type="file" id="avatar" name="avatar" accept="image/*">
            <button type="submit">Sign Up</button>
        </form>
        <a class="register-link" href="login.php">Already have an account? Log in</a>
        <a class="register-link" href="index.php">Back to Home</a>
    </div>
</body>
</html>
<?php if (isset($conn)) $conn->close(); ?>