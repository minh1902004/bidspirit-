<?php
session_start();
require_once 'connect.php';

// Tự động cập nhật trạng thái phiên đấu giá khi truy cập trang này
$conn->query("UPDATE Auctions SET Status='Live' WHERE Status='Scheduled' AND NOW() >= StartTime AND NOW() < EndTime");
$conn->query("UPDATE Auctions SET Status='Ended' WHERE Status='Live' AND NOW() >= EndTime");

if (!isset($_GET['auction_id']) || !is_numeric($_GET['auction_id'])) {
    header('Location: index.php');
    exit;
}
$auction_id = intval($_GET['auction_id']);

// Fetch auction details
$stmt = $conn->prepare("SELECT AuctionsName, StartTime, EndTime, Status FROM auctions WHERE AuctionsID = ?");
$stmt->bind_param('i', $auction_id);
$stmt->execute();
$stmt->bind_result($name, $start, $end, $status);
if (!$stmt->fetch()) {
    echo "<p class='error-message'>Auction not found!</p>";
    exit;
}
$stmt->close();

// Fetch list of products in the auction from products and auctionsdetails
$products = [];
$stmt = $conn->prepare("
    SELECT 
        p.ProductsID, p.ProductsName, p.Description, p.ImageURL, p.CurrentBid, p.StartingPrice, p.BidIncrement, ad.LotOrder,
        (
            SELECT u.UsersName
            FROM bids b
            JOIN users u ON b.UsersID = u.UsersID
            WHERE b.ProductsID = p.ProductsID AND b.AuctionsID = ?
            ORDER BY b.BidAmount DESC, b.BidTime DESC
            LIMIT 1
        ) AS HighestBidder
    FROM auctionsdetails ad
    JOIN products p ON ad.ProductsID = p.ProductsID
    WHERE ad.AuctionsID = ?
    GROUP BY p.ProductsID
    ORDER BY ad.LotOrder
");
$stmt->bind_param('ii', $auction_id, $auction_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
$stmt->close();

// Fetch chat messages
$chat_messages = [];
$stmt = $conn->prepare("SELECT cmd.Message, cm.SentAt AS Timestamp, u.UsersName 
                       FROM chatmessagesdetail cmd 
                       JOIN chatmessages cm ON cmd.ChatID = cm.ChatID 
                       JOIN users u ON cmd.FromUserID = u.UsersID 
                       WHERE cmd.AuctionsID = ? AND cmd.TargetType = 'Auction' 
                       ORDER BY cm.SentAt DESC LIMIT 50");
$stmt->bind_param('i', $auction_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $chat_messages[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auction Room - <?php echo htmlspecialchars($name); ?> - BidSpirit</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/auction.css">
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
                <a href="auctions.php">Auctions</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="profile.php">Account</a>
                    <a href="logout.php" class="btn btn-secondary">Log Out</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-secondary">Log In</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="auction-room-wrapper">
        <div class="auction-room-header">
            <h1><?php echo htmlspecialchars($name); ?></h1>
            <div class="auction-room-timer" id="auction-room-timer"
                 data-start="<?php echo date('Y-m-d H:i:s', strtotime($start)); ?>"
                 data-end="<?php echo date('Y-m-d H:i:s', strtotime($end)); ?>"></div>
        </div>

        <div class="auction-main-layout">
            <!-- Đổi thứ tự: Product List -> Current Product -> Chat -->
            <div class="left-panel panel">
                <!-- Product List -->
                <section class="auction-products-list">
                    <h2 class="section-title">Product List</h2>
                    <div class="products-grid">
                        <?php if (empty($products)): ?>
                            <p>No products in this auction.</p>
                        <?php else: ?>
                            <?php foreach ($products as $index => $prod): ?>
                                <div class="auction-product-item" data-product-id="<?php echo $prod['ProductsID']; ?>" data-index="<?php echo $index; ?>">
                                    <img src="<?php echo htmlspecialchars($prod['ImageURL'] ?: './img/logo.jpg'); ?>" alt="<?php echo htmlspecialchars($prod['ProductsName']); ?>">
                                    <h3><?php echo htmlspecialchars($prod['ProductsName']); ?></h3>
                                    <p><?php echo htmlspecialchars(mb_strimwidth($prod['Description'], 0, 60, '...')); ?></p>
                                    <div class="product-status">Waiting</div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <div class="middle-panel panel">
                <!-- Current Product -->
                <section class="current-product">
                    <h2 class="section-title">Current Product</h2>
                    <div id="current-product" class="product-details"></div>
                </section>

                <!-- Bidding Area -->
                <section class="bidding-area" style="display: none;">
                    <h2 class="section-title">Place Your Bid</h2>
                    <form id="bid-form" method="post" action="place_bid.php">
                        <input type="hidden" name="auction_id" value="<?php echo $auction_id; ?>">
                        <input type="hidden" name="product_id" id="bid-product-id">
                        <div class="bid-info">
                            <p>Starting Price: <span id="start-price">0</span> USD</p>
                            <p>Current Bid: <span id="current-bid">No bids yet</span> USD</p>
                            <p>Bid Increment: <span id="bid-increment">0</span> USD</p>
                        </div>
                        <div class="bid-input">
                            <input type="number" name="bid_amount" id="bid-amount" placeholder="Enter bid amount" required min="0" step="1000">
                            <button type="submit" class="btn btn-primary">Place Bid</button>
                        </div>
                    </form>
                </section>
            </div>

            <div class="right-panel panel">
                <!-- Chat Area -->
                <section class="auction-room-chat">
                    <h2 class="section-title">Auction Chat</h2>
                    <div class="chat-messages" id="chat-messages">
                        <?php if (empty($chat_messages)): ?>
                            <p>No messages yet.</p>
                        <?php else: ?>
                            <?php foreach ($chat_messages as $msg): ?>
                                <div class="chat-message">
                                    <span class="chat-user"><?php echo htmlspecialchars($msg['UsersName']); ?>:</span>
                                    <span class="chat-text"><?php echo htmlspecialchars($msg['Message']); ?></span>
                                    <span class="chat-time"><?php echo date('H:i', strtotime($msg['Timestamp'])); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form id="chat-form" method="post" action="send_chat.php">
                            <input type="hidden" name="auction_id" value="<?php echo $auction_id; ?>">
                            <div class="chat-input">
                                <input type="text" name="message" id="chat-message" placeholder="Enter message..." required>
                                <button type="submit" class="btn btn-primary">Send</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <p class="chat-login">Please <a href="login.php">log in</a> to join the chat.</p>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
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
        const products = <?php echo json_encode($products); ?>;
        const auctionStart = new Date('<?php echo date('Y-m-d H:i:s', strtotime($start)); ?>').getTime();
        let currentProductIndex = 0;

        function updateProductTimer() {
            const now = new Date().getTime();
            const productStart = auctionStart + currentProductIndex * 45 * 60 * 1000;
            const productEnd = productStart + 45 * 60 * 1000;

            const currentProductDiv = document.getElementById('current-product');
            const biddingArea = document.querySelector('.bidding-area');
            const productItems = document.querySelectorAll('.auction-product-item');

            if (currentProductIndex >= products.length) {
                currentProductDiv.innerHTML = '<p class="no-products">The auction has ended.</p>';
                biddingArea.style.display = 'none';
                return;
            }

            const product = products[currentProductIndex];
            const startPrice = parseFloat(product.StartingPrice);
            const bidIncrement = parseFloat(product.BidIncrement);
            const currentBid = product.CurrentBid !== null ? parseFloat(product.CurrentBid) : null;
            const displayBid = currentBid !== null ? currentBid.toLocaleString('en-US') : 'No bids yet';
            const minBid = currentBid !== null ? currentBid + bidIncrement : startPrice + bidIncrement;

            if (now < productStart) {
                const distance = productStart - now;
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                currentProductDiv.innerHTML = `
                    <h3>${product.ProductsName}</h3>
                    <img src="${product.ImageURL || './img/logo.jpg'}" alt="${product.ProductsName}">
                    <p>${product.Description}</p>
                    <p>Starting Price: ${startPrice.toLocaleString('en-US')} USD</p>
                    <p>Current Bid: ${displayBid}</p>
                    <p>Highest Bidder: <span id="highest-bidder">${product.HighestBidder ? product.HighestBidder : 'No bids yet'}</span></p>
                    <p>${now < productEnd ? (now < productStart ? `Starts in: ${minutes}m ${seconds}s` : `Time Remaining: ${minutes}m ${seconds}s`) : ''}</p>
                `;
                biddingArea.style.display = 'none';
                productItems[currentProductIndex].querySelector('.product-status').textContent = 'Upcoming';
            } else if (now >= productStart && now < productEnd) {
                const distance = productEnd - now;
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                currentProductDiv.innerHTML = `
                    <h3>${product.ProductsName}</h3>
                    <img src="${product.ImageURL || './img/logo.jpg'}" alt="${product.ProductsName}">
                    <p>${product.Description}</p>
                    <p>Starting Price: ${startPrice.toLocaleString('en-US')} USD</p>
                    <p>Current Bid: ${displayBid}</p>
                    <p>Highest Bidder: <span id="highest-bidder">${product.HighestBidder ? product.HighestBidder : 'No bids yet'}</span></p>
                    <p>${now < productEnd ? (now < productStart ? `Starts in: ${minutes}m ${seconds}s` : `Time Remaining: ${minutes}m ${seconds}s`) : ''}</p>
                `;
                biddingArea.style.display = 'block';
                document.getElementById('bid-product-id').value = product.ProductsID;
                document.getElementById('start-price').textContent = startPrice.toLocaleString('en-US');
                document.getElementById('current-bid').textContent = displayBid;
                document.getElementById('bid-increment').textContent = bidIncrement.toLocaleString('en-US');
                document.getElementById('bid-amount').setAttribute('min', minBid.toString());
                document.getElementById('bid-amount').setAttribute('placeholder', `Enter bid amount (minimum ${minBid.toLocaleString('en-US')} USD)`);
                productItems[currentProductIndex].querySelector('.product-status').textContent = 'Live';
                productItems[currentProductIndex].classList.add('live-product');
            } else {
                productItems[currentProductIndex].querySelector('.product-status').textContent = 'Ended';
                productItems[currentProductIndex].classList.remove('live-product');
                currentProductIndex++;
                updateProductTimer();
            }
        }

        function autoBid() {
            const product = products[currentProductIndex];
            const currentBid = product.CurrentBid !== null ? parseFloat(product.CurrentBid) : parseFloat(product.StartingPrice);
            const bidIncrement = parseFloat(product.BidIncrement);
            const newBid = currentBid + bidIncrement;
            document.getElementById('bid-amount').value = newBid;
            document.getElementById('bid-form').submit();
        }

        function updateAuctionTimer() {
            const timer = document.getElementById('auction-room-timer');
            if (!timer) return;
            const startTime = timer.getAttribute('data-start');
            const endTime = timer.getAttribute('data-end');
            const now = new Date().getTime();
            const start = new Date(startTime.replace(/-/g, '/')).getTime();
            const end = new Date(endTime.replace(/-/g, '/')).getTime();

            if (now < start) {
                const distance = start - now;
                const hours = Math.floor(distance / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                timer.textContent = `Starts in: ${hours}h ${minutes}m ${seconds}s`;
            } else if (now >= start && now < end) {
                const distance = end - now;
                const hours = Math.floor(distance / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                timer.textContent = `Time Remaining: ${hours}h ${minutes}m ${seconds}s`;
            } else {
                timer.textContent = 'Ended';
            }
        }

        // Update bids and chat via AJAX
        function updateBidsAndChat() {
            fetch(`get_updates.php?auction_id=<?php echo $auction_id; ?>`)
                .then(response => response.json())
                .then(data => {
                    if (data.products) {
                        products.forEach((product, index) => {
                            if (data.products[product.ProductsID]) {
                                product.CurrentBid = data.products[product.ProductsID].CurrentBid !== null 
                                    ? parseFloat(data.products[product.ProductsID].CurrentBid) 
                                    : null;
                                product.HighestBidder = data.products[product.ProductsID].HighestBidder;
                            }
                        });
                        updateProductTimer();
                    }
                    if (data.chat) {
                        const chatMessages = document.getElementById('chat-messages');
                        chatMessages.innerHTML = data.chat.length === 0 ? '<p>No messages yet.</p>' : data.chat.map(msg => `
                            <div class="chat-message message-fade-in">
                                <span class="chat-user">${msg.UsersName}:</span>
                                <span class="chat-text">${msg.Message}</span>
                                <span class="chat-time">${new Date(msg.Timestamp).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })}</span>
                            </div>
                        `).join('');
                    }
                })
                .catch(error => console.error('Error updating bids and chat:', error));
        }

        // Client-side bid validation
        document.getElementById('bid-form').addEventListener('submit', function(e) {
            const product = products[currentProductIndex];
            const currentBid = product.CurrentBid !== null ? parseFloat(product.CurrentBid) : parseFloat(product.StartingPrice);
            const bidIncrement = parseFloat(product.BidIncrement);
            const bidAmount = parseFloat(document.getElementById('bid-amount').value);
            const minBid = currentBid + bidIncrement;

            if (bidAmount < minBid) {
                e.preventDefault();
                alert(`Bid must be at least ${minBid.toLocaleString('en-US')} USD (current bid + increment).`);
            }
        });

        document.getElementById('chat-form')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);

            fetch(form.action, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('chat-message').value = '';
                    updateBidsAndChat();
                    setTimeout(() => {
                        const chatBox = document.getElementById('chat-messages');
                        chatBox.scrollTop = chatBox.scrollHeight;
                    }, 100);
                } else {
                    alert(data.error || 'Send failed!');
                }
            })
            .catch(() => alert('Send failed!'));
        });

        window.onload = function() {
            const chatBox = document.getElementById('chat-messages');
            chatBox.scrollTop = chatBox.scrollHeight;
        };

        setInterval(updateProductTimer, 1000);
        setInterval(updateAuctionTimer, 1000);
        setInterval(updateBidsAndChat, 5000);
        updateProductTimer();
        updateAuctionTimer();
    </script>
    <script>
        setInterval(function() {
        fetch('ajax_update_auction_status.php');
        }, 30000); // 30 giây/lần, hoặc 60000 cho 1 phút/lần
    </script>
</body>
</html>