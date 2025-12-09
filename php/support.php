<?php
session_start();
require_once 'connect.php';
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'low';
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    if ($subject === '' || $description === '') {
        $error = 'Please fill in all required fields!';
    } elseif (!$user_id) {
        $error = 'You need to log in to submit a support request!';
    } else {
        $stmt = $conn->prepare('INSERT INTO Supports (Subject, Description, Priority, Status, CreatedAt, AssignedTo, UsersID) VALUES (?, ?, ?, "Open", NOW(), ?, ?)');
        // Default AssignedTo to admin with UsersID = 1
        $assignedTo = 1;
        $stmt->bind_param('sssii', $subject, $description, $priority, $assignedTo, $user_id);
        if ($stmt->execute()) {
            $success = 'Support request submitted successfully! Our team will contact you soon.';
        } else {
            $error = 'Failed to submit request. Please try again!';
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
    <title>Customer Support - BidSpirit</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="support">
        <form class="support-form" method="post" autocomplete="off">
            <h3>Submit a Support Request</h3>
            <?php if ($error): ?>
                <div class="error-message" style="margin-bottom:10px;"><?php echo $error; ?></div>
            <?php elseif ($success): ?>
                <div class="error-message" style="color:#27ae60; margin-bottom:10px;"><?php echo $success; ?></div>
            <?php endif; ?>
            <div class="form-group">
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" required value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label for="priority">Priority Level</label>
                <select id="priority" name="priority">
                    <option value="low" <?php if(($_POST['priority'] ?? '')=='low') echo 'selected'; ?>>Low</option>
                    <option value="medium" <?php if(($_POST['priority'] ?? '')=='medium') echo 'selected'; ?>>Medium</option>
                    <option value="high" <?php if(($_POST['priority'] ?? '')=='high') echo 'selected'; ?>>High</option>
                </select>
            </div>
            <button type="submit" class="btn">Submit Request</button>
        </form>
        <div style="text-align:center; margin-top:16px;">
            <a href="index.php" class="back-btn">Back to Home</a>
        </div>
    </div>
</body>
</html>
<?php if (isset($conn)) $conn->close(); ?>