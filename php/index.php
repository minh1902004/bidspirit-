<?php
session_start();
require_once 'connect.php';

// Fetch 8 featured products (most liked, approved, not yet auctioned)
$sql = "SELECT p.ProductsID, p.ProductsName, p.Description, p.LikeProduct, i.ImageURL
        FROM Products p
        LEFT JOIN (
            SELECT ProductsID, MIN(ImageID) as min_img_id
            FROM Images
            GROUP BY ProductsID
        ) img_min ON p.ProductsID = img_min.ProductsID
        LEFT JOIN Images i ON i.ProductsID = p.ProductsID AND i.ImageID = img_min.min_img_id
        WHERE p.ApprovalStatus = 'Approved'
        ORDER BY p.LikeProduct DESC, p.ProductsID DESC LIMIT 8";
$result = $conn->query($sql);

// Paginate approved products
$per_page = 8;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

// Count total approved products
$total_sql = "SELECT COUNT(*) as total FROM Products WHERE ApprovalStatus = 'Approved'";
$total_result = $conn->query($total_sql);
$total_row = $total_result->fetch_assoc();
$total_products = $total_row['total'];
$total_pages = ceil($total_products / $per_page);

// Fetch approved products for the current page (include LikeProduct)
$all_products = [];
$sql_all = "SELECT p.ProductsID, p.ProductsName, p.Description, p.LikeProduct, i.ImageURL
            FROM Products p
            LEFT JOIN (
                SELECT ProductsID, MIN(ImageID) as min_img_id
                FROM Images
                GROUP BY ProductsID
            ) img_min ON p.ProductsID = img_min.ProductsID
            LEFT JOIN Images i ON i.ProductsID = p.ProductsID AND i.ImageID = img_min.min_img_id
            WHERE p.ApprovalStatus = 'Approved'
            ORDER BY p.ProductsID DESC
            LIMIT $per_page OFFSET $offset";
$result_all = $conn->query($sql_all);
if ($result_all && $result_all->num_rows > 0) {
    while ($row = $result_all->fetch_assoc()) {
        $all_products[] = $row;
    }
}

// Fetch upcoming products (assuming Condition = 'Upcoming')
$upcoming_products = [];
$sql_upcoming = "SELECT ProductsID, ProductsName, Description FROM Products WHERE `Condition` = 'Upcoming' ORDER BY ProductsID DESC LIMIT 8";
$result_upcoming = $conn->query($sql_upcoming);
if ($result_upcoming && $result_upcoming->num_rows > 0) {
    while ($row = $result_upcoming->fetch_assoc()) {
        $upcoming_products[] = $row;
    }
}

// Fetch scheduled auctions (Status = 'Scheduled')
$scheduled_auctions = [];
$sql_scheduled = "SELECT AuctionsID, AuctionsName, StartTime, EndTime FROM Auctions WHERE Status = 'Scheduled' ORDER BY StartTime ASC LIMIT 5";
$result_scheduled = $conn->query($sql_scheduled);
if ($result_scheduled && $result_scheduled->num_rows > 0) {
    while ($row = $result_scheduled->fetch_assoc()) {
        $scheduled_auctions[] = $row;
    }
}

$user = null;
if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $stmt = $conn->prepare('SELECT UsersName, ProfilePicture FROM Users WHERE UsersID = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $stmt->bind_result($uname, $avatar);
    if ($stmt->fetch()) {
        $user = [
            'name' => $uname,
            'avatar' => $avatar && file_exists($avatar) ? $avatar : './img/logo.jpg',
        ];
    }
    $stmt->close();
}

// Fetch products liked by the user (if logged in)
$user_liked_products = [];
if ($user) {
    $uid = $_SESSION['user_id'];
    $liked_sql = "SELECT ProductsID FROM product_likes WHERE UsersID = $uid";
    $liked_result = $conn->query($liked_sql);
    if ($liked_result && $liked_result->num_rows > 0) {
        while ($row = $liked_result->fetch_assoc()) {
            $user_liked_products[] = $row['ProductsID'];
        }
    }
}

// Auto-update auction status based on time
$conn->query("UPDATE Auctions SET Status='Live' WHERE Status='Scheduled' AND NOW() >= StartTime AND NOW() < EndTime");
$conn->query("UPDATE Auctions SET Status='Ended' WHERE Status='Live' AND NOW() >= EndTime");

// Fetch wallet balance
$balance = 0;
if ($user) {
    $uid = $_SESSION['user_id'];
    $bal_rs = $conn->query("SELECT Balance FROM wallets WHERE UsersID = $uid");
    if ($bal_rs && $bal_rs->num_rows > 0) {
        $balance = $bal_rs->fetch_assoc()['Balance'];
    }
}

// Fetch notifications (always get 10 latest, including read)
$notifications = [];
$unread_count = 0;
if ($user) {
    $uid = $_SESSION['user_id'];
    $noti_sql = "SELECT Message, CreatedAt, IsRead FROM notifications WHERE UsersID = $uid ORDER BY CreatedAt DESC LIMIT 10";
    $noti_result = $conn->query($noti_sql);
    if ($noti_result && $noti_result->num_rows > 0) {
        while ($row = $noti_result->fetch_assoc()) {
            $notifications[] = [
                'msg' => $row['Message'],
                'time' => date('m/d/Y h:i A', strtotime($row['CreatedAt'])),
                'is_read' => $row['IsRead']
            ];
            if (!$row['IsRead']) $unread_count++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BidSpirit</title>
    <link rel="stylesheet" href="./css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <?php include 'header.php'; ?>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="banner">
            <h1 class="category-title">ANTIQUES & FINE ARTS</h1>
            <p>Welcome to BidSpirit Auction Platform!</p>
        </div>
        <input type="text" class="search-bar" placeholder="Search for products, auctions...">
        <div id="search-result-section" style="display:none;margin-bottom:24px;">
            <h2>Search Results</h2>
            <div id="search-result-list"></div>
        </div>
        <div id="product-section" class="products">
            <h2>Featured Products</h2>
            <div class="product-grid" id="product-grid">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while($row_featured = $result->fetch_assoc()): ?>
                        <?php
                            $is_liked = $user && in_array($row_featured['ProductsID'], $user_liked_products);
                            $icon_class = $is_liked ? 'fa-solid' : 'fa-regular';
                        ?>
                        <div class="product-item">
                            <img src="<?php echo ($row_featured['ImageURL'] && file_exists($row_featured['ImageURL'])) ? $row_featured['ImageURL'] : './img/logo.jpg'; ?>" alt="Product Image">
                            <h3><?php echo htmlspecialchars($row_featured['ProductsName']); ?></h3>
                            <p><?php echo htmlspecialchars(mb_strimwidth($row_featured['Description'], 0, 60, '...')); ?></p>
                            <div class="product-actions">
                                <button class="btn-like-index" data-product-id="<?php echo $row_featured['ProductsID']; ?>">
                                    <i class="<?php echo $icon_class; ?> fa-heart"></i>
                                    <span class="like-count-index"><?php echo $row_featured['LikeProduct']; ?></span>
                                </button>
                                <a href="./product.php?id=<?php echo $row_featured['ProductsID']; ?>" class="btn--product">View Details ✦</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-products">No featured products available!</div>
                <?php endif; ?>
            </div>
        </div>
        <div id="all-products-section" class="products">
            <h2>All Products</h2>
            <div class="product-grid" id="all-product-grid">
                <?php if (count($all_products) > 0): ?>
                    <?php foreach($all_products as $row_all): ?>
                        <?php
                            $is_liked = $user && in_array($row_all['ProductsID'], $user_liked_products);
                            $icon_class = $is_liked ? 'fa-solid' : 'fa-regular';
                        ?>
                        <div class="product-item">
                            <img src="<?php echo ($row_all['ImageURL'] && file_exists($row_all['ImageURL'])) ? $row_all['ImageURL'] : './img/logo.jpg'; ?>" alt="Product Image">
                            <h3><?php echo htmlspecialchars($row_all['ProductsName']); ?></h3>
                            <p><?php echo htmlspecialchars(mb_strimwidth($row_all['Description'], 0, 60, '...')); ?></p>
                            <div class="product-actions">
                                <button class="btn-like-index" data-product-id="<?php echo $row_all['ProductsID']; ?>">
                                    <i class="<?php echo $icon_class; ?> fa-heart"></i>
                                    <span class="like-count-index"><?php echo $row_all['LikeProduct']; ?></span>
                                </button>
                                <a href="./product.php?id=<?php echo $row_all['ProductsID']; ?>" class="btn--product">View Details ✦</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-products">No products available!</div>
                <?php endif; ?>
            </div>
            <div class="pagination">
                <?php if ($total_pages > 1): ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="#" class="pagination-btn" data-page="<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
        $auctions = [];
        $sql_auctions = "SELECT AuctionsID, AuctionsName, StartTime, EndTime, Status FROM Auctions WHERE Status = 'Live' ORDER BY StartTime DESC LIMIT 5";
        $result_auctions = $conn->query($sql_auctions);
        if ($result_auctions && $result_auctions->num_rows > 0) {
            while ($row = $result_auctions->fetch_assoc()) {
                $auctions[] = $row;
            }
        }
        ?>
        <div id="auction-section">
            <h2>Ongoing Auctions</h2>
            <div id="auction-list">
                <?php if (count($auctions) > 0): ?>
                    <?php foreach ($auctions as $auction): ?>
                        <div class="auction-item">
                            <div>
                                <strong><?php echo htmlspecialchars($auction['AuctionsName']); ?></strong>
                                (<?php echo date('m/d/Y', strtotime($auction['StartTime'])); ?> - <?php echo date('m/d/Y', strtotime($auction['EndTime'])); ?>)
                                - 
                                <?php if ($auction['Status'] === 'Live'): ?>
                                    <span class="status-live">Ongoing</span>
                                <?php endif; ?>
                                <span class="auction-timer" 
                                      data-end="<?php echo date('Y-m-d H:i:s', strtotime($auction['EndTime'])); ?>"></span>
                            </div>
                            <?php if ($user): ?>
                                <button><a href="./auction.php?id=<?php echo $auction['AuctionsID']; ?>">Join</a></button>
                            <?php else: ?>
                                <a href="login.php" class="btn-scheduled-auction">Join</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-auctions">No ongoing auctions at the moment!</div>
                <?php endif; ?>
            </div>
        </div>
        <div id="scheduled-auction-section">
            <h2>Upcoming Auctions</h2>
            <div class="scheduled-auction-list">
                <?php if (count($scheduled_auctions) > 0): ?>
                    <?php foreach ($scheduled_auctions as $auction): ?>
                        <div class="scheduled-auction-item">
                            <div>
                                <strong><?php echo htmlspecialchars($auction['AuctionsName']); ?></strong>
                                (<?php echo date('m/d/Y', strtotime($auction['StartTime'])); ?> - <?php echo date('m/d/Y', strtotime($auction['EndTime'])); ?>)
                                <span class="scheduled-status">Upcoming</span>
                                <span class="auction-timer" 
                                      data-end="<?php echo date('Y-m-d H:i:s', strtotime($auction['StartTime'])); ?>"></span>
                            </div>
                            <?php if ($user): ?>
                                <a href="./auction.php?id=<?php echo $auction['AuctionsID']; ?>" class="btn-scheduled-auction">View Details</a>
                            <?php else: ?>
                                <a href="login.php" class="btn-scheduled-auction">View Details</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-auctions">No upcoming auctions at the moment!</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php include 'footer.php'; ?>
    <script>
function bindLikeEvents() {
    document.querySelectorAll('.btn-like-index').forEach(function(btn) {
        let clickTimeout = null;
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            clearTimeout(clickTimeout);
            clickTimeout = setTimeout(() => {
                const productId = btn.getAttribute('data-product-id');
                const likeIcon = btn.querySelector('i');
                const likeCountSpan = btn.querySelector('.like-count-index');
                if (likeIcon.classList.contains('fa-solid')) return;
                fetch('like_product.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'ProductsID=' + encodeURIComponent(productId)
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        likeCountSpan.textContent = data.like_count;
                        likeIcon.classList.remove('fa-regular');
                        likeIcon.classList.add('fa-solid');
                    } else {
                        alert(data.message || 'An error occurred while liking the product');
                    }
                })
                .catch(() => alert('Server connection error'));
            }, 250);
        });
        btn.addEventListener('dblclick', function(e) {
            e.preventDefault();
            clearTimeout(clickTimeout);
            const productId = btn.getAttribute('data-product-id');
            const likeIcon = btn.querySelector('i');
            const likeCountSpan = btn.querySelector('.like-count-index');
            if (likeIcon.classList.contains('fa-regular')) return;
            fetch('unlike_product.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'product_id=' + encodeURIComponent(productId)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    likeCountSpan.textContent = data.like_count;
                    likeIcon.classList.remove('fa-solid');
                    likeIcon.classList.add('fa-regular');
                } else {
                    alert(data.message || 'An error occurred while unliking the product');
                }
            })
            .catch(() => alert('Server connection error'));
        });
    });
}

function bindPaginationEvents() {
    document.querySelectorAll('.pagination-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const page = this.dataset.page;
            fetch('index.php?page=' + page)
                .then(res => res.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newGrid = doc.getElementById('all-product-grid');
                    if (newGrid) {
                        document.getElementById('all-product-grid').innerHTML = newGrid.innerHTML;
                        const newPagination = doc.querySelector('.pagination');
                        if (newPagination) {
                            document.querySelector('.pagination').innerHTML = newPagination.innerHTML;
                            bindPaginationEvents();
                        }
                        bindLikeEvents();
                    }
                });
        });
    });
}

bindLikeEvents();
bindPaginationEvents();
</script>
<script>
function updateAuctionTimers() {
    document.querySelectorAll('.auction-timer').forEach(function(timer) {
        var endTime = timer.getAttribute('data-end');
        var end = new Date(endTime.replace(/-/g, '/')).getTime();
        var now = new Date().getTime();
        var distance = end - now;
        var isScheduled = timer.closest('.scheduled-auction-item') !== null;
        if (distance > 0) {
            var hours = Math.floor(distance / (1000 * 60 * 60));
            var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            var seconds = Math.floor((distance % (1000 * 60)) / 1000);
            if (isScheduled) {
                timer.textContent = `Starts in: ${hours}h ${minutes}m ${seconds}s`;
            } else {
                timer.textContent = `Time remaining: ${hours}h ${minutes}m ${seconds}s`;
            }
        } else {
            if (isScheduled) {
                timer.textContent = "Started";
            } else {
                timer.textContent = "Ended";
            }
        }
    });
}
setInterval(updateAuctionTimers, 1000);
updateAuctionTimers();
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const bell = document.getElementById('btn-bell');
    const badge = document.getElementById('noti-badge');
    const notiDropdown = document.getElementById('noti-dropdown');
    if (bell && notiDropdown) {
        bell.addEventListener('click', function(e) {
            e.stopPropagation();
            notiDropdown.style.display = notiDropdown.style.display === 'block' ? 'none' : 'block';
            if (badge && badge.style.display !== 'none') {
                fetch('mark_notifications_read.php')
                    .then(() => {
                        badge.style.display = 'none';
                    });
            }
        });
        document.addEventListener('click', function() {
            notiDropdown.style.display = 'none';
        });
        notiDropdown.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }

    const avatarBtn = document.getElementById('btn-avatar');
    const avatarDropdown = document.getElementById('avatar-dropdown');
    if (avatarBtn && avatarDropdown) {
        avatarBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            avatarDropdown.style.display = avatarDropdown.style.display === 'block' ? 'none' : 'block';
        });
        document.addEventListener('click', function() {
            avatarDropdown.style.display = 'none';
        });
        avatarDropdown.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
});
</script>
<script>
document.querySelector('.search-bar').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        const keyword = this.value.trim();
        if (!keyword) return;
        fetch('search_products.php?q=' + encodeURIComponent(keyword))
            .then(res => res.text())
            .then(html => {
                document.getElementById('search-result-section').style.display = 'block';
                document.getElementById('search-result-list').innerHTML = html;
                bindLikeEvents();
            });
    }
});

document.querySelector('.search-bar').addEventListener('input', function(e) {
    if (!this.value.trim()) {
        document.getElementById('search-result-section').style.display = 'none';
        document.getElementById('search-result-list').innerHTML = '';
    }
});
</script>
<script>
setInterval(function() {
    fetch('ajax_update_auction_status.php');
}, 30000); // 30 giây/lần, hoặc 60000 cho 1 phút/lần
</script>
</body>
<?php
if (isset($conn)) $conn->close();
?>
</html>