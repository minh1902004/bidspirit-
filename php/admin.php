<?php
session_start();
require_once 'connect.php';

if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: admin_login.php');
    exit();
}

// Ban/Unban users
if (isset($_POST['ban_user']) && isset($_POST['user_id'])) {
    $uid = intval($_POST['user_id']);
    $conn->query("UPDATE Users SET Status='Inactive' WHERE UsersID=$uid");
}
if (isset($_POST['unban_user']) && isset($_POST['user_id'])) {
    $uid = intval($_POST['user_id']);
    $conn->query("UPDATE Users SET Status='Active' WHERE UsersID=$uid");
}

// Approve/Reject seller
if (isset($_POST['approve_seller']) && isset($_POST['seller_id'])) {
    $sid = intval($_POST['seller_id']);
    $conn->query("UPDATE Users SET KYCStatus='Verified', IsSeller=1 WHERE UsersID=$sid");
}
if (isset($_POST['reject_seller']) && isset($_POST['seller_id'])) {
    $sid = intval($_POST['seller_id']);
    $conn->query("UPDATE Users SET KYCStatus='Rejected', IsSeller=0 WHERE UsersID=$sid");
}

// Handle auction deletion
if (isset($_POST['delete_auction']) && isset($_POST['auction_id'])) {
    $aid = intval($_POST['auction_id']);
    $conn->query("DELETE FROM AuctionsDetails WHERE AuctionsID = $aid");
    $conn->query("DELETE FROM Auctions WHERE AuctionsID = $aid");
}

// Handle product deletion
if (isset($_POST['delete_product']) && isset($_POST['product_id'])) {
    $pid = intval($_POST['product_id']);
    $conn->query("DELETE FROM Images WHERE ProductsID = $pid");
    $conn->query("DELETE FROM AuctionsDetails WHERE ProductsID = $pid");
    $conn->query("DELETE FROM product_likes WHERE ProductsID = $pid");
    $conn->query("DELETE FROM Sellers WHERE ProductsID = $pid");
    $conn->query("DELETE FROM Products WHERE ProductsID = $pid");
}

// Handle auction creation
$auction_msg = '';
if (isset($_POST['create_auction'])) {
    $name = trim($_POST['auction_name'] ?? '');
    $type = $_POST['auction_type'] ?? 'Public';
    $start = $_POST['start_time'] ?? '';
    $end = $_POST['end_time'] ?? '';
    $status = 'Scheduled';

    if ($name === '' || $start === '' || $end === '') {
        $auction_msg = '<div class="warning">Please fill in all required information!</div>';
    } elseif (strtotime($start) >= strtotime($end)) {
        $auction_msg = '<div class="warning">End time must be after start time!</div>';
    } else {
        $created_by = $_SESSION['user_id'] ?? 1;
        $stmt = $conn->prepare("INSERT INTO Auctions (AuctionsName, AuctionsType, StartTime, EndTime, Status, CreatedDate, UpdatedDate, CreatedBy) VALUES (?, ?, ?, ?, ?, NOW(), NOW(), ?)");
        $stmt->bind_param('sssssi', $name, $type, $start, $end, $status, $created_by);
        if ($stmt->execute()) {
            header('Location: admin.php');
            exit();
        } else {
            $auction_msg = '<div class="warning">Error adding auction: ' . htmlspecialchars($conn->error) . '</div>';
        }
        $stmt->close();
    }
}

// Approve/Reject product
if (isset($_POST['approve_product']) && isset($_POST['product_id'])) {
    $pid = intval($_POST['product_id']);
    $update_stmt = $conn->prepare("UPDATE Products SET ApprovalStatus='Approved' WHERE ProductsID = ?");
    $update_stmt->bind_param('i', $pid);
    $update_stmt->execute();
    $update_stmt->close();

    // Send notification to seller
    $stmt = $conn->prepare("SELECT UsersID, ProductsName FROM Products WHERE ProductsID = ?");
    $stmt->bind_param('i', $pid);
    $stmt->execute();
    $stmt->bind_result($seller_id, $product_name);
    if ($stmt->fetch()) {
        $stmt->close(); // Close statement before new query
        // Check for valid UsersID
        $check_stmt = $conn->prepare("SELECT 1 FROM Users WHERE UsersID = ?");
        $check_stmt->bind_param('i', $seller_id);
        $check_stmt->execute();
        $check_stmt->store_result();
        if ($check_stmt->num_rows > 0 && $seller_id > 0) {
            $msg = "Your product '$product_name' has been approved!";
            $stmt2 = $conn->prepare("INSERT INTO notifications (UsersID, Message, CreatedAt) VALUES (?, ?, NOW())");
            $stmt2->bind_param('is', $seller_id, $msg);
            if (!$stmt2->execute()) {
                error_log("Error sending notification for product $pid: " . $stmt2->error);
            }
            $stmt2->close();
        } else {
            error_log("Invalid UsersID: $seller_id for product $pid");
        }
        $check_stmt->free_result();
        $check_stmt->close();
    } else {
        $stmt->close();
    }
}
if (isset($_POST['reject_product']) && isset($_POST['product_id'])) {
    $pid = intval($_POST['product_id']);
    $update_stmt = $conn->prepare("UPDATE Products SET ApprovalStatus='Rejected' WHERE ProductsID = ?");
    $update_stmt->bind_param('i', $pid);
    $update_stmt->execute();
    $update_stmt->close();
}

// Assign products to auction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['auction_id']) && !empty($_POST['product_ids'])) {
    $aid = intval($_POST['auction_id']);
    // Fetch auction name
    $stmt = $conn->prepare("SELECT AuctionsName FROM Auctions WHERE AuctionsID = ?");
    $stmt->bind_param('i', $aid);
    $stmt->execute();
    $stmt->bind_result($auction_name);
    $stmt->fetch();
    $stmt->close();

    foreach ($_POST['product_ids'] as $pid) {
        $pid = intval($pid);
        $insert_stmt = $conn->prepare("INSERT INTO AuctionsDetails (AuctionsID, ProductsID, LotOrder, StartingPrice, ReservePrice, BidIncrement, Status) VALUES (?, ?, 1, 0.00, 0.00, 0.00, 'Pending')");
        $insert_stmt->bind_param('ii', $aid, $pid);
        $insert_stmt->execute();
        $insert_stmt->close();

        // Send notification to seller
        $stmt = $conn->prepare("SELECT UsersID, ProductsName FROM Products WHERE ProductsID = ?");
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $stmt->bind_result($seller_id, $product_name);
        if ($stmt->fetch()) {
            $stmt->close();
            // Check for valid UsersID
            $check_stmt = $conn->prepare("SELECT 1 FROM Users WHERE UsersID = ?");
            $check_stmt->bind_param('i', $seller_id);
            $check_stmt->execute();
            $check_stmt->store_result();
            if ($check_stmt->num_rows > 0 && $seller_id > 0) {
                $msg = "Your product '$product_name' has been added to the auction '$auction_name'.";
                $stmt2 = $conn->prepare("INSERT INTO notifications (UsersID, Message, CreatedAt) VALUES (?, ?, NOW())");
                $stmt2->bind_param('is', $seller_id, $msg);
                if (!$stmt2->execute()) {
                    error_log("Error sending notification for product $pid in auction $aid: " . $stmt2->error);
                }
                $stmt2->close();
            }
            $check_stmt->free_result();
            $check_stmt->close();
        } else {
            $stmt->close();
        }
    }
}

// Automatically update auction status
$conn->query("UPDATE Auctions SET Status='Live' WHERE Status='Scheduled' AND NOW() >= StartTime AND NOW() < EndTime");
$conn->query("UPDATE Auctions SET Status='Ended' WHERE Status='Live' AND NOW() >= EndTime");

// Fetch data
$auctions = [];
$sql = "SELECT AuctionsID, AuctionsName, StartTime, EndTime, Status, AuctionsType FROM Auctions ORDER BY AuctionsID DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $auctions[] = $row;
    }
    $result->free();
}

$users = [];
$sql = "SELECT UsersID, UsersName, Email, Role, Status, IsSeller, KYCStatus FROM Users ORDER BY UsersID DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $result->free();
}

$sellers_pending = [];
$sql = "SELECT UsersID, UsersName, Email, KYCStatus FROM Users WHERE KYCStatus='Pending' ORDER BY UsersID DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $sellers_pending[] = $row;
    }
    $result->free();
}

$products = [];
$sql = "SELECT p.ProductsID, p.ProductsName, p.Description, p.Origin, p.Condition, p.Quantity, p.ApprovalStatus, c.CategoryName,
        p.StartingPrice, p.BidIncrement,
        (SELECT a.AuctionsName FROM Auctions a
         JOIN AuctionsDetails ad ON ad.AuctionsID = a.AuctionsID
         WHERE ad.ProductsID = p.ProductsID LIMIT 1) AS AuctionName
        FROM Products p
        JOIN Categories c ON p.CategoryID = c.CategoryID
        ORDER BY p.ProductsID DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    $result->free();
}

$products_pending = [];
$sql = "SELECT p.ProductsID, p.ProductsName, p.Description, p.Origin, p.Condition, p.Quantity, p.StartingPrice, p.BidIncrement, c.CategoryName 
        FROM Products p JOIN Categories c ON p.CategoryID = c.CategoryID 
        WHERE p.ApprovalStatus='Pending' ORDER BY p.ProductsID DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products_pending[] = $row;
    }
    $result->free();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - BidSpirit</title>
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .admin-body { font-family: Arial, sans-serif; background: #1c2526; color: #fff; padding: 20px; }
        .admin-menu { display: flex; gap: 10px; margin-bottom: 20px; }
        .admin-tab-btn { padding: 10px 20px; background: #2c3e50; color: #fff; border: none; border-radius: 5px; cursor: pointer; }
        .admin-tab-btn.active { background: #f0c14b; }
        .admin-section { display: none; }
        .admin-section.active { display: block; }
        .admin-title { color: #f0c14b; margin-bottom: 20px; }
        .admin-table-wrapper { overflow-x: auto; }
        .admin-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; background: #2c3e50; }
        .admin-table th, .admin-table td { padding: 12px; text-align: left; border-bottom: 1px solid #444; }
        .admin-table th { background: #34495e; }
        .btn-login, .btn-assign, .btn-reject { padding: 8px 16px; border: none; border-radius: 5px; cursor: pointer; }
        .btn-login { background: #f0c14b; color: #111; }
        .btn-assign { background: #28a745; color: #fff; }
        .btn-reject { background: #dc3545; color: #fff; }
        .admin-input { padding: 8px; margin: 5px 0; width: 100%; max-width: 300px; border-radius: 5px; border: 1px solid #444; background: #34495e; color: #fff; }
        .admin-filter-group { margin-bottom: 20px; }
        .admin-filter-select { padding: 8px; border-radius: 5px; border: 1px solid #444; background: #34495e; color: #fff; }
        .warning { color: #dc3545; margin-bottom: 10px; }
        .no-data { text-align: center; padding: 20px; }
        .logout-section { margin-top: 20px; }
        .btn-logout { background: #dc3545; color: #fff; padding: 10px 20px; border-radius: 5px; text-decoration: none; }
    </style>
    <script>
        function showSection(id) {
            document.querySelectorAll('.admin-section').forEach(s => s.classList.remove('active'));
            document.getElementById(id).classList.add('active');
            document.querySelectorAll('.admin-menu button').forEach(b => b.classList.remove('active'));
            document.getElementById('btn-' + id).classList.add('active');
        }
        window.onload = function() { showSection('auctions'); }
        function filterTable(select, rowClass, colIdx) {
            var val = select.value.toLowerCase();
            document.querySelectorAll('.' + rowClass).forEach(function(row) {
                var cell = row.cells[colIdx];
                if (!val || (cell && cell.textContent.toLowerCase() === val)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
        function showAssignPopup(auctionId) {
            document.getElementById('assign-popup').style.display = 'flex';
            document.getElementById('assign-auction-id').value = auctionId;
            fetch('admin_load_products.php')
                .then(res => res.text())
                .then(html => {
                    document.getElementById('assign-product-list').innerHTML = html;
                })
                .catch(err => console.error('Error loading products:', err));
        }
        function closeAssignPopup() {
            document.getElementById('assign-popup').style.display = 'none';
        }
    </script>
</head>
<header>
    <?php include 'admin_header.php'; ?>
</header>
<body class="admin-body">
    <div class="admin-menu">
        <button id="btn-auctions" onclick="showSection('auctions')" class="admin-tab-btn">Manage Auctions</button>
        <button id="btn-users" onclick="showSection('users')" class="admin-tab-btn">Manage Users</button>
        <button id="btn-products" onclick="showSection('products')" class="admin-tab-btn">Manage Products</button>
    </div>
    <div id="auctions" class="admin-section">
        <h2 class="admin-title">Manage Auctions</h2>
        <form method="post" action="admin.php" class="admin-create-auction-form" style="margin-bottom:24px;">
            <h3>Add New Auction</h3>
            <?php if ($auction_msg) echo $auction_msg; ?>
            <div class="admin-create-auction-form--container">
                <input type="text" name="auction_name" class="admin-input" placeholder="Auction Name" required>
                <select name="auction_type" class="admin-input" style="margin-top:10px;">
                    <option value="Public">Public</option>
                    <option value="Private">Private</option>
                </select>
                <input type="datetime-local" name="start_time" class="admin-input" style="margin-top:10px;" required>
                <input type="datetime-local" name="end_time" class="admin-input" style="margin-top:10px;" required>
            </div>
            <button type="submit" name="create_auction" class="btn-login" style="margin-top:10px;">Add Auction</button>
        </form>
        <div class="admin-filter-group">
            <label>Filter by Status:
                <select onchange="filterTable(this, 'auction-row', 4)" class="admin-filter-select">
                    <option value="">All</option>
                    <option value="Scheduled">Scheduled</option>
                    <option value="Live">Live</option>
                    <option value="Ended">Ended</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
            </label>
        </div>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <tr>
                    <th>ID</th><th>Auction Name</th><th>Start Time</th><th>End Time</th><th>Status</th><th>Type</th><th>Details</th><th>Delete</th><th>Add Products</th>
                </tr>
                <?php foreach ($auctions as $a): ?>
                <tr class="auction-row">
                    <td><?php echo $a['AuctionsID']; ?></td>
                    <td><?php echo htmlspecialchars($a['AuctionsName']); ?></td>
                    <td><?php echo date('m/d/Y H:i', strtotime($a['StartTime'])); ?></td>
                    <td><?php echo date('m/d/Y H:i', strtotime($a['EndTime'])); ?></td>
                    <td><?php echo $a['Status']; ?></td>
                    <td><?php echo $a['AuctionsType']; ?></td>
                    <td>
                        <a href="auction_detail.php?id=<?php echo $a['AuctionsID']; ?>" class="btn-login" style="padding:6px 18px;font-size:15px;">View</a>
                    </td>
                    <td>
                        <form method="post" onsubmit="return confirm('Are you sure you want to delete this auction?');" style="display:inline;">
                            <input type="hidden" name="auction_id" value="<?php echo $a['AuctionsID']; ?>">
                            <button type="submit" name="delete_auction" class="btn-reject" style="padding:6px 18px;font-size:15px;">Delete</button>
                        </form>
                    </td>
                    <td>
                        <?php if ($a['Status'] === 'Scheduled'): ?>
                            <button class="btn-assign" onclick="showAssignPopup(<?php echo $a['AuctionsID']; ?>)">Add Products</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
    <div id="users" class="admin-section">
        <h2 class="admin-title">Manage Users</h2>
        <div class="admin-filter-group">
            <label>Filter by Role:
                <select onchange="filterTable(this, 'user-row', 3)" class="admin-filter-select">
                    <option value="">All</option>
                    <option value="Admin">Admin</option>
                    <option value="User">User</option>
                    <option value="Seller">Seller</option>
                    <option value="Guest">Guest</option>
                </select>
            </label>
            <label style="margin-left:20px;">Filter by Status:
                <select onchange="filterTable(this, 'user-row', 4)" class="admin-filter-select">
                    <option value="">All</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Banned">Banned</option>
                </select>
            </label>
        </div>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <tr>
                    <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Seller</th><th>KYC</th><th>Actions</th>
                </tr>
                <?php foreach ($users as $u): ?>
                <tr class="user-row">
                    <td><?php echo $u['UsersID']; ?></td>
                    <td><?php echo htmlspecialchars($u['UsersName']); ?></td>
                    <td><?php echo htmlspecialchars($u['Email']); ?></td>
                    <td><?php echo $u['Role']; ?></td>
                    <td><?php echo $u['Status']; ?></td>
                    <td><?php echo $u['IsSeller'] ? 'Yes' : 'No'; ?></td>
                    <td><?php echo $u['KYCStatus']; ?></td>
                    <td>
                        <?php if ($u['Status'] == 'Active'): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="user_id" value="<?php echo $u['UsersID']; ?>">
                                <button type="submit" name="ban_user" class="btn-reject" style="padding:6px 18px;font-size:15px;">Ban</button>
                            </form>
                        <?php else: ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="user_id" value="<?php echo $u['UsersID']; ?>">
                                <button type="submit" name="unban_user" class="btn-assign" style="padding:6px 18px;font-size:15px;">Unban</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <h3 style="margin-top:40px;color:#f0c14b;">Pending Seller Approvals</h3>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <tr>
                    <th>ID</th><th>Name</th><th>Email</th><th>KYC</th><th>Approve</th><th>Reject</th>
                </tr>
                <?php if (count($sellers_pending) == 0): ?>
                    <tr><td colspan="6" class="no-data">No sellers pending approval</td></tr>
                <?php else: ?>
                <?php foreach ($sellers_pending as $s): ?>
                <tr>
                    <td><?php echo $s['UsersID']; ?></td>
                    <td><?php echo htmlspecialchars($s['UsersName']); ?></td>
                    <td><?php echo htmlspecialchars($s['Email']); ?></td>
                    <td><?php echo $s['KYCStatus']; ?></td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="seller_id" value="<?php echo $s['UsersID']; ?>">
                            <button type="submit" name="approve_seller" class="btn-assign" style="padding:6px 18px;font-size:15px;">Approve</button>
                        </form>
                    </td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="seller_id" value="<?php echo $s['UsersID']; ?>">
                            <button type="submit" name="reject_seller" class="btn-reject" style="padding:6px 18px;font-size:15px;">Reject</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </table>
        </div>
    </div>
    <div id="products" class="admin-section">
        <h2 class="admin-title">Manage Products</h2>
        <h3 style="margin-bottom:18px;color:#f0c14b;">Pending Product Approvals</h3>
        <div class="admin-table-wrapper">
            <table class="admin-table" id="pending-products-table">
                <tr>
                    <th>ID</th><th>Product Name</th><th>Description</th><th>Origin</th><th>Condition</th><th>Quantity</th><th>Starting Price</th><th>Bid Increment</th><th>Category</th><th>Approve</th><th>Reject</th>
                </tr>
                <?php if (count($products_pending) == 0): ?>
                    <tr><td colspan="11" class="no-data">No products pending approval</td></tr>
                <?php else: ?>
                <?php foreach ($products_pending as $p): ?>
                <tr class="pending-product-row">
                    <td><?php echo $p['ProductsID']; ?></td>
                    <td><?php echo htmlspecialchars($p['ProductsName']); ?></td>
                    <td><?php echo htmlspecialchars($p['Description']); ?></td>
                    <td><?php echo htmlspecialchars($p['Origin']); ?></td>
                    <td><?php echo htmlspecialchars($p['Condition']); ?></td>
                    <td><?php echo $p['Quantity']; ?></td>
                    <td><?php echo number_format($p['StartingPrice']); ?> USD</td>
                    <td><?php echo number_format($p['BidIncrement']); ?> USD</td>
                    <td><?php echo $p['CategoryName']; ?></td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="product_id" value="<?php echo $p['ProductsID']; ?>">
                            <button type="submit" name="approve_product" class="btn-assign btn-approve-product" style="padding:6px 18px;font-size:15px;">Approve</button>
                        </form>
                    </td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="product_id" value="<?php echo $p['ProductsID']; ?>">
                            <button type="submit" name="reject_product" class="btn-reject btn-reject-product" style="padding:6px 18px;font-size:15px;">Reject</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </table>
        </div>
        <div class="admin-filter-group" style="margin-top:40px;">
            <label>Filter by Approval Status:
                <select onchange="filterTable(this, 'product-row', 6)" class="admin-filter-select">
                    <option value="">All</option>
                    <option value="Pending">Pending</option>
                    <option value="Approved">Approved</option>
                    <option value="Rejected">Rejected</option>
                </select>
            </label>
            <label style="margin-left:20px;">Filter by Category:
                <select onchange="filterTable(this, 'product-row', 8)" class="admin-filter-select">
                    <option value="">All</option>
                    <?php
                    $res = $conn->query('SELECT CategoryName FROM Categories');
                    while ($row = $res->fetch_assoc()) {
                        echo '<option value="' . htmlspecialchars($row['CategoryName']) . '">' . htmlspecialchars($row['CategoryName']) . '</option>';
                    }
                    $res->free();
                    ?>
                </select>
            </label>
        </div>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <tr>
                    <th>ID</th><th>Product Name</th><th>Description</th><th>Origin</th><th>Condition</th><th>Quantity</th><th>Approval Status</th><th>Starting Price</th><th>Bid Increment</th><th>Category</th><th>Auction</th><th>Delete</th>
                </tr>
                <?php foreach ($products as $p): ?>
                <tr class="product-row">
                    <td><?php echo $p['ProductsID']; ?></td>
                    <td><?php echo htmlspecialchars($p['ProductsName']); ?></td>
                    <td><?php echo htmlspecialchars($p['Description']); ?></td>
                    <td><?php echo htmlspecialchars($p['Origin']); ?></td>
                    <td><?php echo htmlspecialchars($p['Condition']); ?></td>
                    <td><?php echo $p['Quantity']; ?></td>
                    <td><?php echo $p['ApprovalStatus']; ?></td>
                    <td><?php echo number_format($p['StartingPrice']); ?> USD</td>
                    <td><?php echo number_format($p['BidIncrement']); ?> USD</td>
                    <td><?php echo $p['CategoryName']; ?></td>
                    <td><?php echo $p['AuctionName'] ? htmlspecialchars($p['AuctionName']) : ''; ?></td>
                    <td>
                        <form method="post" onsubmit="return confirm('Are you sure you want to delete this product?');" style="display:inline;">
                            <input type="hidden" name="product_id" value="<?php echo $p['ProductsID']; ?>">
                            <button type="submit" name="delete_product" class="btn-reject" style="padding:6px 18px;font-size:15px;">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
    <div class="logout-section">
        <a href="index.php" class="btn-logout">Log Out Admin</a>
    </div>
    <div id="assign-popup" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
        <div style="background:#23272f;padding:32px 28px;border-radius:12px;max-width:600px;width:90%;box-shadow:0 8px 32px #0008;">
            <h3 style="color:#f0c14b;margin-bottom:18px;">Select Products to Add to Auction</h3>
            <form id="assign-form" method="post" action="admin.php">
                <div id="assign-product-list" style="max-height:320px;overflow-y:auto;margin-bottom:18px;">
                    <!-- Products will be loaded via AJAX -->
                </div>
                <input type="hidden" name="auction_id" id="assign-auction-id" value="">
                <button type="submit" class="btn-assign">Add Products</button>
                <button type="button" onclick="closeAssignPopup()" class="btn-reject" style="margin-left:12px;">Close</button>
            </form>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Approve product
            document.querySelectorAll('.btn-approve-product').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    var form = btn.closest('form');
                    var productId = form.querySelector('input[name="product_id"]').value;
                    fetch('admin.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: 'approve_product=1&product_id=' + encodeURIComponent(productId)
                    })
                    .then(response => response.text())
                    .then(() => {
                        // Hide approved product row
                        form.closest('tr').remove();
                        // Check if table is empty
                        if (document.querySelectorAll('#pending-products-table .pending-product-row').length === 0) {
                            document.getElementById('pending-products-table').innerHTML = '<tr><td colspan="11" class="no-data">No products pending approval</td></tr>';
                        }
                    })
                    .catch(err => console.error('Error approving product:', err));
                });
            });

            // Reject product
            document.querySelectorAll('.btn-reject-product').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    var form = btn.closest('form');
                    var productId = form.querySelector('input[name="product_id"]').value;
                    fetch('admin.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: 'reject_product=1&product_id=' + encodeURIComponent(productId)
                    })
                    .then(response => response.text())
                    .then(() => {
                        // Hide rejected product row
                        form.closest('tr').remove();
                        // Check if table is empty
                        if (document.querySelectorAll('#pending-products-table .pending-product-row').length === 0) {
                            document.getElementById('pending-products-table').innerHTML = '<tr><td colspan="11" class="no-data">No products pending approval</td></tr>';
                        }
                    })
                    .catch(err => console.error('Error rejecting product:', err));
                });
            });
        });
    </script>
</body>
</html>
<?php if (isset($conn)) $conn->close(); ?>