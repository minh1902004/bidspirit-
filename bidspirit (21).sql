-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th9 14, 2025 lúc 03:10 PM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `bidspirit`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `approvals`
--

CREATE TABLE `approvals` (
  `ApprovalID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `RequestedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `ReviewedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `approvalsdetail`
--

CREATE TABLE `approvalsdetail` (
  `ApprovalDetailID` int(10) UNSIGNED NOT NULL,
  `ApprovalID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED NOT NULL,
  `AuctionsID` int(10) UNSIGNED NOT NULL,
  `SupportID` int(10) UNSIGNED NOT NULL,
  `TargetType` enum('Product','Auction','Support') NOT NULL,
  `RequestedBy` int(10) UNSIGNED NOT NULL,
  `ApprovedBy` int(10) UNSIGNED NOT NULL,
  `Status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `RequestedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `ReviewedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `Note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `auctions`
--

CREATE TABLE `auctions` (
  `AuctionsID` int(10) UNSIGNED NOT NULL,
  `AuctionsName` varchar(255) NOT NULL,
  `StartTime` datetime NOT NULL,
  `EndTime` datetime NOT NULL,
  `Status` enum('Scheduled','Live','Ended','Cancelled') DEFAULT NULL,
  `CreatedDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedDate` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `CreatedBy` int(10) UNSIGNED NOT NULL,
  `AuctionsType` enum('Public','Private') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `auctions`
--

INSERT INTO `auctions` (`AuctionsID`, `AuctionsName`, `StartTime`, `EndTime`, `Status`, `CreatedDate`, `UpdatedDate`, `CreatedBy`, `AuctionsType`) VALUES
(17, 'Đấu giá iPhone 14 Pro', '2025-08-20 09:00:00', '2025-08-22 18:00:00', 'Ended', '2025-08-19 15:39:45', '2025-09-04 10:31:08', 1, 'Public'),
(18, 'Đấu giá Laptop Dell XPS 13', '2025-08-19 10:00:00', '2025-08-20 22:00:00', 'Ended', '2025-08-19 15:39:45', '2025-09-04 10:31:08', 2, 'Public'),
(19, 'Đấu giá Áo khoác da nam', '2025-08-15 08:00:00', '2025-08-17 20:00:00', 'Ended', '2025-08-19 15:39:45', '2025-08-19 15:39:45', 3, 'Private'),
(20, 'Đấu giá Giày Nike Air Max', '2025-08-21 14:00:00', '2025-08-23 14:00:00', 'Ended', '2025-08-19 15:39:45', '2025-09-04 10:31:08', 4, 'Public'),
(21, 'Đấu giá Máy pha cà phê DeLonghi', '2025-08-18 09:00:00', '2025-08-19 21:00:00', 'Ended', '2025-08-19 15:39:45', '2025-08-19 15:39:45', 5, 'Public'),
(22, 'Đấu giá Bộ sofa gỗ', '2025-08-22 10:00:00', '2025-08-24 18:00:00', 'Ended', '2025-08-19 15:39:45', '2025-09-04 10:31:08', 6, 'Private'),
(25, 'alo', '2025-08-24 11:24:00', '2025-08-27 22:24:00', 'Ended', '2025-08-23 15:24:12', '2025-09-04 10:31:08', 1, 'Public'),
(29, 'phiên đấu giá 1', '2025-09-11 17:54:00', '2025-09-20 17:54:00', '', '2025-09-04 10:54:53', '2025-09-07 14:28:12', 1, 'Public'),
(36, 'phiên đấu giá 3', '2025-09-04 19:50:00', '2025-09-06 19:49:00', 'Ended', '2025-09-04 12:49:14', '2025-09-06 12:58:23', 1, 'Public'),
(37, 'phiên đấu giá 4', '2025-09-07 21:17:00', '2025-09-07 21:19:00', 'Ended', '2025-09-07 14:15:07', '2025-09-07 14:20:30', 1, 'Public'),
(38, 'phiên đấu giá 5', '2025-09-07 21:25:00', '2025-09-08 21:20:00', 'Ended', '2025-09-07 14:21:05', '2025-09-08 14:20:17', 1, 'Public'),
(39, 'phiên đấu giá 6', '2025-09-08 16:58:00', '2025-09-10 15:58:00', 'Ended', '2025-09-08 08:58:22', '2025-09-11 10:54:09', 10, 'Public'),
(40, 'phiên đấu giá 7', '2025-09-08 20:11:00', '2025-09-09 20:09:00', 'Ended', '2025-09-08 13:09:08', '2025-09-09 13:10:52', 10, 'Public'),
(41, 'phiên đấu giá 8', '2025-09-08 20:31:00', '2025-09-08 21:28:00', 'Ended', '2025-09-08 13:28:32', '2025-09-09 11:47:51', 10, 'Public'),
(42, 'phiên đấu giá 9', '2025-09-10 21:03:00', '2025-09-12 21:03:00', '', '2025-09-08 14:04:03', '2025-09-09 11:52:39', 10, 'Public'),
(43, 'phiên đấu giá 10', '2025-09-08 21:23:00', '2025-09-09 21:21:00', 'Ended', '2025-09-08 14:21:59', '2025-09-11 11:01:18', 10, 'Public'),
(44, 'phiên đấu giá 11', '2025-09-09 20:29:00', '2025-09-09 21:26:00', 'Ended', '2025-09-09 13:27:08', '2025-09-09 14:33:36', 10, 'Public'),
(45, 'phiên đấu giá 12', '2025-09-11 19:02:00', '2025-09-12 18:59:00', 'Ended', '2025-09-11 11:59:16', '2025-09-14 07:36:22', 10, 'Public');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `auctionsdetails`
--

CREATE TABLE `auctionsdetails` (
  `AuctionsDetailsID` int(10) UNSIGNED NOT NULL,
  `AuctionsID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED NOT NULL,
  `LotOrder` int(11) DEFAULT 1,
  `StartingPrice` decimal(15,2) NOT NULL,
  `ReservePrice` decimal(15,2) NOT NULL,
  `BidIncrement` decimal(15,2) NOT NULL,
  `BuyNowPrice` decimal(15,2) DEFAULT NULL,
  `Status` enum('Pending','Ongoing','Ended') DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `auctionsdetails`
--

INSERT INTO `auctionsdetails` (`AuctionsDetailsID`, `AuctionsID`, `ProductsID`, `LotOrder`, `StartingPrice`, `ReservePrice`, `BidIncrement`, `BuyNowPrice`, `Status`) VALUES
(18, 39, 20, 1, 0.00, 0.00, 0.00, NULL, 'Pending'),
(20, 40, 21, 1, 0.00, 0.00, 0.00, NULL, 'Pending'),
(23, 41, 22, 1, 0.00, 0.00, 0.00, NULL, 'Pending'),
(26, 42, 23, 1, 0.00, 0.00, 0.00, NULL, 'Pending'),
(28, 43, 24, 1, 0.00, 0.00, 0.00, NULL, 'Pending'),
(30, 43, 24, 1, 0.00, 0.00, 0.00, NULL, 'Pending'),
(31, 44, 25, 1, 0.00, 0.00, 0.00, NULL, 'Pending'),
(32, 44, 25, 1, 0.00, 0.00, 0.00, NULL, 'Pending'),
(33, 45, 26, 1, 0.00, 0.00, 0.00, NULL, 'Pending');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bids`
--

CREATE TABLE `bids` (
  `BidID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `AuctionsID` int(10) UNSIGNED NOT NULL,
  `BidAmount` decimal(15,2) NOT NULL,
  `BidType` enum('Direct','Proxy') DEFAULT NULL,
  `BidTime` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `IsWinning` tinyint(1) DEFAULT 0,
  `ProductsID` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

CREATE TABLE `categories` (
  `CategoryID` int(10) UNSIGNED NOT NULL,
  `CategoryName` varchar(100) NOT NULL,
  `Description` text DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`CategoryID`, `CategoryName`, `Description`, `CreatedAt`, `UpdatedAt`) VALUES
(1, 'Electronics', 'Thiết bị điện tử như điện thoại, máy tính, v.v.', '2025-08-19 14:11:20', '2025-08-19 14:11:20'),
(2, 'Fashion', 'Quần áo, giày dép và phụ kiện thời trang', '2025-08-19 14:11:20', '2025-08-19 14:11:20'),
(3, 'Home & Garden', 'Đồ gia dụng và nội thất', '2025-08-19 14:11:20', '2025-08-19 14:11:20'),
(4, 'Collectibles', 'Các mặt hàng sưu tầm như tiền xu, tem, v.v.', '2025-08-19 14:11:20', '2025-08-19 14:11:20');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chatmessages`
--

CREATE TABLE `chatmessages` (
  `ChatID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `SentAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `IsRead` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `chatmessages`
--

INSERT INTO `chatmessages` (`ChatID`, `UsersID`, `SentAt`, `IsRead`) VALUES
(1, 10, '2025-09-06 14:02:53', 0),
(2, 10, '2025-09-06 14:04:36', 0),
(3, 10, '2025-09-06 14:04:39', 0),
(4, 10, '2025-09-06 14:10:56', 0),
(5, 10, '2025-09-06 14:13:17', 0),
(6, 10, '2025-09-06 14:13:34', 0),
(7, 10, '2025-09-07 08:06:15', 0),
(8, 10, '2025-09-09 13:09:49', 0),
(9, 10, '2025-09-09 13:10:12', 0),
(10, 1, '2025-09-09 13:11:12', 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chatmessagesdetail`
--

CREATE TABLE `chatmessagesdetail` (
  `ChatDetailID` int(10) UNSIGNED NOT NULL,
  `ChatID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED DEFAULT NULL,
  `AuctionsID` int(10) UNSIGNED DEFAULT NULL,
  `TargetType` enum('Account','Product','Auction') DEFAULT 'Account',
  `FromUserID` int(10) UNSIGNED NOT NULL,
  `ToUserID` int(10) UNSIGNED NOT NULL,
  `Message` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `chatmessagesdetail`
--

INSERT INTO `chatmessagesdetail` (`ChatDetailID`, `ChatID`, `UsersID`, `ProductsID`, `AuctionsID`, `TargetType`, `FromUserID`, `ToUserID`, `Message`) VALUES
(2, 5, 10, NULL, NULL, 'Account', 10, 2, 'alo'),
(3, 6, 10, NULL, NULL, 'Account', 10, 2, 'blo'),
(4, 7, 10, NULL, NULL, 'Account', 10, 1, 'alo'),
(5, 8, 10, NULL, NULL, 'Account', 10, 1, 'blo'),
(6, 9, 10, NULL, NULL, 'Account', 10, 1, 'bblo'),
(7, 10, 1, NULL, NULL, 'Account', 1, 10, 'xin chào');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `escrows`
--

CREATE TABLE `escrows` (
  `EscrowID` int(10) UNSIGNED NOT NULL,
  `AuctionsID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `Amount` decimal(15,2) NOT NULL,
  `BuyerPremium` decimal(15,2) NOT NULL,
  `SellerFee` decimal(15,2) NOT NULL,
  `Status` enum('Pending','Released','Refunded') DEFAULT 'Pending',
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `ReleasedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `feedbacks`
--

CREATE TABLE `feedbacks` (
  `FeedbacksID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED NOT NULL,
  `Rating` tinyint(3) UNSIGNED DEFAULT NULL,
  `Comment` text DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `SellerResponse` text DEFAULT NULL,
  `ResponseAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `IsHidden` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `follows`
--

CREATE TABLE `follows` (
  `FollowsID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `AuctionsID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED DEFAULT NULL,
  `TargetType` enum('Product','Auction','Account') NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `FollowedUserID` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `follows`
--

INSERT INTO `follows` (`FollowsID`, `UsersID`, `AuctionsID`, `ProductsID`, `TargetType`, `CreatedAt`, `FollowedUserID`) VALUES
(15, 10, 43, NULL, 'Auction', '2025-09-08 14:22:30', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `images`
--

CREATE TABLE `images` (
  `ImageID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED NOT NULL,
  `ImageURL` varchar(255) DEFAULT NULL,
  `ImageType` enum('Main','Angle','Zoom','360','Lifestyle','SizeReference') DEFAULT NULL,
  `SortOrder` smallint(5) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `images`
--

INSERT INTO `images` (`ImageID`, `ProductsID`, `ImageURL`, `ImageType`, `SortOrder`) VALUES
(20, 20, 'uploads/product_20_1757321326_0.jpg', 'Main', NULL),
(21, 20, 'uploads/product_20_1757321326_1.jpg', 'Main', NULL),
(22, 20, 'uploads/product_20_1757321326_2.jpg', 'Main', NULL),
(23, 21, 'uploads/product_21_1757337011_0.jpg', 'Main', NULL),
(24, 21, 'uploads/product_21_1757337011_1.jpg', 'Main', NULL),
(25, 21, 'uploads/product_21_1757337011_2.jpg', 'Main', NULL),
(26, 22, 'uploads/product_22_1757338078_0.jpg', 'Main', NULL),
(27, 22, 'uploads/product_22_1757338078_1.jpg', 'Main', NULL),
(28, 22, 'uploads/product_22_1757338078_2.jpg', 'Main', NULL),
(29, 23, 'uploads/product_23_1757340172_0.jpg', 'Main', NULL),
(30, 23, 'uploads/product_23_1757340172_1.jpg', 'Main', NULL),
(31, 23, 'uploads/product_23_1757340172_2.jpg', 'Main', NULL),
(32, 23, 'uploads/product_23_1757340172_3.jpg', 'Main', NULL),
(33, 24, 'uploads/product_24_1757341213_0.jpg', 'Main', NULL),
(34, 24, 'uploads/product_24_1757341213_1.jpg', 'Main', NULL),
(35, 24, 'uploads/product_24_1757341213_2.jpg', 'Main', NULL),
(36, 24, 'uploads/product_24_1757341213_3.jpg', 'Main', NULL),
(37, 24, 'uploads/product_24_1757341213_4.jpg', 'Main', NULL),
(38, 24, 'uploads/product_24_1757341213_5.jpg', 'Main', NULL),
(39, 25, 'uploads/product_25_1757424472_0.jpg', 'Main', NULL),
(40, 25, 'uploads/product_25_1757424472_1.jpg', 'Main', NULL),
(41, 25, 'uploads/product_25_1757424472_2.jpg', 'Main', NULL),
(42, 26, 'uploads/product_26_1757591995_0.jpg', 'Main', NULL),
(43, 26, 'uploads/product_26_1757591995_1.jpg', 'Main', NULL),
(44, 26, 'uploads/product_26_1757591995_2.jpg', 'Main', NULL),
(45, 26, 'uploads/product_26_1757591995_3.jpg', 'Main', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `notifications`
--

CREATE TABLE `notifications` (
  `NotificationID` int(11) NOT NULL,
  `UsersID` int(11) NOT NULL,
  `Message` varchar(255) NOT NULL,
  `IsRead` tinyint(1) DEFAULT 0,
  `CreatedAt` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `notifications`
--

INSERT INTO `notifications` (`NotificationID`, `UsersID`, `Message`, `IsRead`, `CreatedAt`) VALUES
(2, 10, 'Sản phẩm \'sản phẩm b\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 6\'.', 1, '2025-09-08 16:09:49'),
(3, 10, 'Sản phẩm \'sản phẩm 1\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 7\'.', 1, '2025-09-08 20:10:33'),
(4, 10, 'Sản phẩm \'sản phẩm 1\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 7\'.', 1, '2025-09-08 20:19:48'),
(5, 10, 'Sản phẩm \'sản phẩm 1\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 7\'.', 1, '2025-09-08 20:24:59'),
(6, 10, 'Sản phẩm \'sản phẩm 2\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 8\'.', 1, '2025-09-08 20:28:36'),
(7, 10, 'Sản phẩm \'sản phẩm 2\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 8\'.', 1, '2025-09-08 20:44:11'),
(8, 10, 'Sản phẩm \'sản phẩm 2\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 8\'.', 1, '2025-09-08 21:03:01'),
(9, 10, 'Sản phẩm \'sản phẩm 3\' của bạn đã được duyệt!', 1, '2025-09-08 21:03:08'),
(10, 10, 'Sản phẩm \'sản phẩm 3\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 9\'.', 1, '2025-09-08 21:04:06'),
(11, 10, 'Sản phẩm \'sản phẩm 3\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 9\'.', 1, '2025-09-08 21:19:26'),
(12, 12, 'Sản phẩm \'sản phẩm 10\' của bạn đã được duyệt!', 1, '2025-09-08 21:21:10'),
(13, 12, 'Sản phẩm \'sản phẩm 10\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 10\'.', 0, '2025-09-08 21:22:03'),
(14, 12, 'Sản phẩm \'sản phẩm 10\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 10\'.', 0, '2025-09-08 21:23:07'),
(15, 12, 'Sản phẩm \'sản phẩm 10\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 10\'.', 0, '2025-09-09 18:53:03'),
(16, 10, 'Sản phẩm \'sản phẩm vip 1\' của bạn đã được duyệt!', 1, '2025-09-09 20:28:04'),
(17, 10, 'Sản phẩm \'sản phẩm vip 1\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 11\'.', 1, '2025-09-09 20:28:16'),
(18, 10, 'Sản phẩm \'sản phẩm vip 1\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 11\'.', 1, '2025-09-11 18:13:48'),
(19, 10, 'Sản phẩm \'sản phẩm vip 2\' của bạn đã được duyệt!', 1, '2025-09-11 19:02:06'),
(20, 10, 'Sản phẩm \'sản phẩm vip 2\' của bạn đã được đưa vào phiên đấu giá \'phiên đấu giá 12\'.', 1, '2025-09-11 19:02:14');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orderdetails`
--

CREATE TABLE `orderdetails` (
  `OrderDetailsID` int(10) UNSIGNED NOT NULL,
  `OrderID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED NOT NULL,
  `ProductNameSnapshot` varchar(255) NOT NULL,
  `SKU_Snapshot` varchar(100) NOT NULL,
  `UnitPrice` decimal(15,2) DEFAULT NULL,
  `Currency` char(3) DEFAULT 'USD',
  `Quantity` smallint(5) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

CREATE TABLE `orders` (
  `OrderID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `OrderDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `RequiredDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `ShippedDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `ShipVia` int(10) UNSIGNED NOT NULL,
  `Freight` decimal(15,2) DEFAULT NULL,
  `ShipName` varchar(255) DEFAULT NULL,
  `ShipAddress` text DEFAULT NULL,
  `ShipCity` varchar(100) DEFAULT NULL,
  `ShipRegion` varchar(100) DEFAULT NULL,
  `ShipPostalCode` varchar(20) DEFAULT NULL,
  `ShipCountry` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `payment`
--

CREATE TABLE `payment` (
  `PaymentID` int(10) UNSIGNED NOT NULL,
  `EscrowID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `Amount` decimal(15,2) NOT NULL,
  `PaymentMethod` enum('PayPal','Stripe','Momo','Bank') NOT NULL,
  `Status` enum('Pending','Completed','Failed') DEFAULT 'Pending',
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

CREATE TABLE `products` (
  `ProductsID` int(10) UNSIGNED NOT NULL,
  `CategoryID` int(10) UNSIGNED NOT NULL,
  `ProductsName` varchar(255) NOT NULL,
  `Description` text NOT NULL,
  `Origin` varchar(100) NOT NULL,
  `Condition` enum('New','Used','Refurbished') DEFAULT NULL,
  `Quantity` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `ApprovalStatus` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `UsersID` int(10) UNSIGNED NOT NULL,
  `FinalPrice` decimal(15,2) DEFAULT NULL,
  `BuyNow` tinyint(1) DEFAULT 0,
  `LikeProduct` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `CurrentBid` decimal(15,2) DEFAULT NULL,
  `ImageURL` varchar(255) DEFAULT NULL,
  `StartingPrice` decimal(15,2) NOT NULL DEFAULT 0.00,
  `BidIncrement` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`ProductsID`, `CategoryID`, `ProductsName`, `Description`, `Origin`, `Condition`, `Quantity`, `ApprovalStatus`, `UsersID`, `FinalPrice`, `BuyNow`, `LikeProduct`, `CurrentBid`, `ImageURL`, `StartingPrice`, `BidIncrement`) VALUES
(20, 2, 'sản phẩm b', 'sản phẩm b', 'usa', 'New', 1, 'Approved', 10, NULL, 0, 3, NULL, NULL, 10000.00, 5000.00),
(21, 1, 'sản phẩm 1', 'sản phẩm 1', 'usa', 'New', 1, 'Approved', 10, NULL, 0, 0, NULL, NULL, 100000.00, 1000.00),
(22, 1, 'sản phẩm 2', 'sab', 'usa', 'New', 1, 'Approved', 10, NULL, 0, 0, NULL, NULL, 200000.00, 1000.00),
(23, 1, 'sản phẩm 3', 'sản phẩm 3', 'usa', 'New', 1, 'Approved', 10, NULL, 0, 0, NULL, NULL, 200000.00, 10000.00),
(24, 2, 'sản phẩm 10', 'sản phẩm 10', 'vietnam', 'New', 1, 'Approved', 12, NULL, 0, 1, NULL, NULL, 10000.00, 1000.00),
(25, 1, 'sản phẩm vip 1', 'sản phẩm vip 1', 'usa', 'New', 1, 'Approved', 10, NULL, 0, 0, NULL, NULL, 130000.00, 1000.00),
(26, 1, 'sản phẩm vip 2', 'sản phẩm vip 2', 'usa', 'New', 1, 'Approved', 10, NULL, 0, 0, NULL, NULL, 350000.00, 1000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_likes`
--

CREATE TABLE `product_likes` (
  `LikeID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED NOT NULL,
  `LikedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `product_likes`
--

INSERT INTO `product_likes` (`LikeID`, `UsersID`, `ProductsID`, `LikedAt`) VALUES
(63, 10, 20, '2025-09-08 09:18:37'),
(64, 1, 20, '2025-09-08 09:19:28'),
(73, 12, 20, '2025-09-08 12:23:44'),
(74, 10, 24, '2025-09-09 13:03:59');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `searches`
--

CREATE TABLE `searches` (
  `SearchID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED NOT NULL,
  `Keyword` varchar(255) NOT NULL,
  `SearchTime` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `sellers`
--

CREATE TABLE `sellers` (
  `SellersID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED NOT NULL,
  `AuctionsID` int(10) UNSIGNED DEFAULT NULL,
  `KYCStatus` enum('Pending','Verified','Rejected') DEFAULT 'Pending',
  `KYCSubmittedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `ApprovedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `RejectedReason` text DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `sellers`
--

INSERT INTO `sellers` (`SellersID`, `UsersID`, `ProductsID`, `AuctionsID`, `KYCStatus`, `KYCSubmittedAt`, `ApprovedAt`, `RejectedReason`, `CreatedAt`, `UpdatedAt`) VALUES
(4, 10, 20, NULL, 'Verified', '2025-09-08 08:48:46', '2025-09-08 08:48:46', NULL, '2025-09-08 08:48:46', '2025-09-08 08:48:46'),
(5, 10, 21, NULL, 'Verified', '2025-09-08 13:10:11', '2025-09-08 13:10:11', NULL, '2025-09-08 13:10:11', '2025-09-08 13:10:11'),
(6, 10, 22, NULL, 'Verified', '2025-09-08 13:27:58', '2025-09-08 13:27:58', NULL, '2025-09-08 13:27:58', '2025-09-08 13:27:58'),
(7, 10, 23, NULL, 'Verified', '2025-09-08 14:02:52', '2025-09-08 14:02:52', NULL, '2025-09-08 14:02:52', '2025-09-08 14:02:52'),
(8, 12, 24, NULL, 'Verified', '2025-09-08 14:20:13', '2025-09-08 14:20:13', NULL, '2025-09-08 14:20:13', '2025-09-08 14:20:13'),
(9, 10, 25, NULL, 'Verified', '2025-09-09 13:27:52', '2025-09-09 13:27:52', NULL, '2025-09-09 13:27:52', '2025-09-09 13:27:52'),
(10, 10, 26, NULL, 'Verified', '2025-09-11 11:59:55', '2025-09-11 11:59:55', NULL, '2025-09-11 11:59:55', '2025-09-11 11:59:55');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `shippers`
--

CREATE TABLE `shippers` (
  `ShipperID` int(10) UNSIGNED NOT NULL,
  `CompanyName` varchar(255) DEFAULT NULL,
  `PhoneNumber` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `supports`
--

CREATE TABLE `supports` (
  `SupportID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED DEFAULT NULL,
  `AuctionsID` int(10) UNSIGNED DEFAULT NULL,
  `EscrowID` int(10) UNSIGNED DEFAULT NULL,
  `Subject` varchar(255) NOT NULL,
  `Description` text DEFAULT NULL,
  `Status` enum('Open','InProgress','Resolved','Closed') DEFAULT NULL,
  `Priority` enum('Low','Medium','High') DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `AssignedTo` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `UsersID` int(10) UNSIGNED NOT NULL,
  `UsersName` varchar(100) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `Status` enum('Active','Inactive','Banned') DEFAULT 'Active',
  `CreationDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `ModifiedDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `ProfilePicture` varchar(255) DEFAULT NULL,
  `LastName` varchar(100) NOT NULL,
  `MiddleName` varchar(100) DEFAULT NULL,
  `FirstName` varchar(100) NOT NULL,
  `DateOfBirth` date NOT NULL,
  `PhoneNumber` varchar(20) NOT NULL,
  `Address` text NOT NULL,
  `Email` varchar(255) NOT NULL,
  `KYCStatus` enum('Pending','Verified','Rejected','NoKYC') DEFAULT 'NoKYC',
  `WalletBalance` decimal(15,2) DEFAULT 0.00,
  `Role` enum('Guest','User','Seller','Admin') DEFAULT 'Guest',
  `IsSeller` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`UsersID`, `UsersName`, `Password`, `Status`, `CreationDate`, `ModifiedDate`, `ProfilePicture`, `LastName`, `MiddleName`, `FirstName`, `DateOfBirth`, `PhoneNumber`, `Address`, `Email`, `KYCStatus`, `WalletBalance`, `Role`, `IsSeller`) VALUES
(1, 'nguyencong', '$2y$10$LmaOWqS39joFlIrR.xxRxua7Xa84SeSO1gEAsOunaxyt00Dy0.GbG', 'Active', '2025-08-19 14:47:42', '2025-08-19 14:47:42', NULL, 'nguyễn', 'tự', 'công', '2000-01-01', '0000000000', '', 'cong@gmail.com', 'NoKYC', 0.00, 'Guest', 0),
(2, 'nguyenvanA', 'hashed_password_123', 'Active', '2025-08-19 15:27:23', '2025-08-19 15:27:23', 'https://example.com/images/user1.jpg', 'Nguyen', 'Van', 'An', '1990-05-15', '0901234567', '123 Đường Láng, Hà Nội', 'nguyenvana@example.com', 'Verified', 5000.00, 'User', 0),
(3, 'tranb', 'hashed_password_456', 'Active', '2025-08-19 15:27:23', '2025-08-19 15:27:23', NULL, 'Tran', NULL, 'Binh', '1985-10-20', '0912345678', '456 Lê Lợi, TP.HCM', 'tranbinh@example.com', 'Pending', 1000.00, 'Seller', 0),
(4, 'lethic', 'hashed_password_789', 'Inactive', '2025-08-19 15:27:23', '2025-08-19 15:27:23', 'https://example.com/images/user3.jpg', 'Le', 'Thi', 'Cuc', '1995-03-22', '0923456789', '789 Nguyễn Huệ, Đà Nẵng', 'lethicuc@example.com', 'NoKYC', 0.00, 'Guest', 0),
(5, 'phamduyd', 'hashed_password_101', 'Active', '2025-08-19 15:27:23', '2025-08-19 15:27:23', NULL, 'Pham', 'Duy', 'Dung', '1988-07-30', '0934567890', '101 Trần Phú, Nha Trang', 'phamduydung@example.com', 'Rejected', 200.50, 'User', 0),
(6, 'hoangminhe', 'hashed_password_202', 'Active', '2025-08-19 15:27:23', '2025-08-19 15:27:23', 'https://example.com/images/user5.jpg', 'Hoang', NULL, 'Minh', '1992-12-10', '0945678901', '202 Hai Bà Trưng, Huế', 'hoangminh@example.com', 'NoKYC', 0.00, 'User', 0),
(7, 'dangthif', 'hashed_password_303', 'Active', '2025-08-19 15:27:23', '2025-08-19 15:27:23', NULL, 'Dang', 'Thi', 'Hoa', '1993-01-25', '0956789012', '303 Phạm Văn Đồng, Hà Nội', 'dangthihoa@example.com', 'Verified', 7500.75, 'Seller', 0),
(8, 'vuvang', 'hashed_password_404', 'Active', '2025-08-19 15:27:23', '2025-08-19 15:27:23', 'https://example.com/images/user7.jpg', 'Vu', 'Van', 'Giang', '1980-09-05', '0967890123', '404 Lý Thường Kiệt, TP.HCM', 'vuvangiang@example.com', 'Pending', 3000.00, 'Admin', 0),
(9, 'ngothih', 'hashed_password_505', 'Active', '2025-08-19 15:27:23', '2025-08-19 15:27:23', NULL, 'Ngo', 'Thi', 'Huong', '1997-11-11', '0978901234', '505 Nguyễn Trãi, Thanh Hóa', 'ngothihuong@example.com', 'Verified', 1200.25, 'User', 0),
(10, 'buinam', '$2y$10$LU77E6751bfNXWlPDI5UkeC2d8Z24cVqwjX.5jUEK6RJ.p7/RDJEe', 'Active', '2025-08-23 10:59:01', '2025-08-23 10:59:01', 'uploads/avatar_user_10_1756378850.jpg', 'bui', 'van', 'nam', '2000-01-01', '09876544121', 'phuc tho', 'nam@gmail.com', 'Verified', 0.00, 'Guest', 1),
(11, 'admin', '$2y$10$VI7plm3g2cB.7Y0d.n9kuewPEhqks3DsfVb0dbzdlKUoJc2O7xqLK', 'Active', '2025-08-23 11:30:44', '2025-08-23 11:30:44', '', 'admin', 'admin', 'admin', '2000-01-01', '0987654321', 'phuc tho', 'admin@gmail.com', 'NoKYC', 0.00, 'Admin', 0),
(12, 'nguyenkhang', '$2y$10$6WGs4Ek2xQbJ0LXiLb4hB.uboy1IzTV1ugRbZy6O8VBrTBWQc1AUS', 'Active', '2025-09-03 14:25:35', '2025-09-03 14:25:35', 'uploads/avatar_user_1756909535_4234.jpg', 'nguyen', 'khang', 'khang', '2000-01-01', '0782365079', 'Đông Hòa', 'nguyenkhang@gmail.com', 'Verified', 0.00, 'User', 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `views`
--

CREATE TABLE `views` (
  `ViewsID` int(10) UNSIGNED NOT NULL,
  `UsersID` int(10) UNSIGNED NOT NULL,
  `AuctionsID` int(10) UNSIGNED NOT NULL,
  `ProductsID` int(10) UNSIGNED NOT NULL,
  `TargetType` enum('Product','Auction','Account') NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `wallets`
--

CREATE TABLE `wallets` (
  `UsersID` int(11) NOT NULL,
  `Balance` decimal(18,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `approvals`
--
ALTER TABLE `approvals`
  ADD PRIMARY KEY (`ApprovalID`),
  ADD KEY `UsersID` (`UsersID`);

--
-- Chỉ mục cho bảng `approvalsdetail`
--
ALTER TABLE `approvalsdetail`
  ADD PRIMARY KEY (`ApprovalDetailID`),
  ADD KEY `ApprovalID` (`ApprovalID`),
  ADD KEY `ProductsID` (`ProductsID`),
  ADD KEY `AuctionsID` (`AuctionsID`),
  ADD KEY `SupportID` (`SupportID`),
  ADD KEY `RequestedBy` (`RequestedBy`),
  ADD KEY `ApprovedBy` (`ApprovedBy`);

--
-- Chỉ mục cho bảng `auctions`
--
ALTER TABLE `auctions`
  ADD PRIMARY KEY (`AuctionsID`),
  ADD KEY `CreatedBy` (`CreatedBy`);

--
-- Chỉ mục cho bảng `auctionsdetails`
--
ALTER TABLE `auctionsdetails`
  ADD PRIMARY KEY (`AuctionsDetailsID`),
  ADD KEY `AuctionsID` (`AuctionsID`),
  ADD KEY `ProductsID` (`ProductsID`);

--
-- Chỉ mục cho bảng `bids`
--
ALTER TABLE `bids`
  ADD PRIMARY KEY (`BidID`),
  ADD KEY `UsersID` (`UsersID`),
  ADD KEY `AuctionsID` (`AuctionsID`),
  ADD KEY `bids_ibfk_3` (`ProductsID`);

--
-- Chỉ mục cho bảng `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`CategoryID`);

--
-- Chỉ mục cho bảng `chatmessages`
--
ALTER TABLE `chatmessages`
  ADD PRIMARY KEY (`ChatID`),
  ADD KEY `UsersID` (`UsersID`);

--
-- Chỉ mục cho bảng `chatmessagesdetail`
--
ALTER TABLE `chatmessagesdetail`
  ADD PRIMARY KEY (`ChatDetailID`),
  ADD KEY `ChatID` (`ChatID`),
  ADD KEY `UsersID` (`UsersID`),
  ADD KEY `FromUserID` (`FromUserID`),
  ADD KEY `ToUserID` (`ToUserID`),
  ADD KEY `chatmessagesdetail_ibfk_3` (`ProductsID`),
  ADD KEY `chatmessagesdetail_ibfk_4` (`AuctionsID`);

--
-- Chỉ mục cho bảng `escrows`
--
ALTER TABLE `escrows`
  ADD PRIMARY KEY (`EscrowID`),
  ADD KEY `AuctionsID` (`AuctionsID`),
  ADD KEY `UsersID` (`UsersID`);

--
-- Chỉ mục cho bảng `feedbacks`
--
ALTER TABLE `feedbacks`
  ADD PRIMARY KEY (`FeedbacksID`),
  ADD KEY `UsersID` (`UsersID`),
  ADD KEY `ProductsID` (`ProductsID`);

--
-- Chỉ mục cho bảng `follows`
--
ALTER TABLE `follows`
  ADD PRIMARY KEY (`FollowsID`),
  ADD KEY `UsersID` (`UsersID`),
  ADD KEY `AuctionsID` (`AuctionsID`),
  ADD KEY `ProductsID` (`ProductsID`);

--
-- Chỉ mục cho bảng `images`
--
ALTER TABLE `images`
  ADD PRIMARY KEY (`ImageID`),
  ADD KEY `ProductsID` (`ProductsID`);

--
-- Chỉ mục cho bảng `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`NotificationID`);

--
-- Chỉ mục cho bảng `orderdetails`
--
ALTER TABLE `orderdetails`
  ADD PRIMARY KEY (`OrderDetailsID`),
  ADD KEY `OrderID` (`OrderID`),
  ADD KEY `ProductsID` (`ProductsID`);

--
-- Chỉ mục cho bảng `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`OrderID`),
  ADD KEY `UsersID` (`UsersID`),
  ADD KEY `ShipVia` (`ShipVia`);

--
-- Chỉ mục cho bảng `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`PaymentID`),
  ADD KEY `EscrowID` (`EscrowID`),
  ADD KEY `UsersID` (`UsersID`);

--
-- Chỉ mục cho bảng `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`ProductsID`),
  ADD KEY `CategoryID` (`CategoryID`);

--
-- Chỉ mục cho bảng `product_likes`
--
ALTER TABLE `product_likes`
  ADD PRIMARY KEY (`LikeID`),
  ADD UNIQUE KEY `unique_like` (`UsersID`,`ProductsID`),
  ADD KEY `product_likes_ibfk_2` (`ProductsID`);

--
-- Chỉ mục cho bảng `searches`
--
ALTER TABLE `searches`
  ADD PRIMARY KEY (`SearchID`),
  ADD KEY `UsersID` (`UsersID`),
  ADD KEY `ProductsID` (`ProductsID`);

--
-- Chỉ mục cho bảng `sellers`
--
ALTER TABLE `sellers`
  ADD PRIMARY KEY (`SellersID`),
  ADD KEY `UsersID` (`UsersID`),
  ADD KEY `ProductsID` (`ProductsID`),
  ADD KEY `AuctionsID` (`AuctionsID`);

--
-- Chỉ mục cho bảng `shippers`
--
ALTER TABLE `shippers`
  ADD PRIMARY KEY (`ShipperID`);

--
-- Chỉ mục cho bảng `supports`
--
ALTER TABLE `supports`
  ADD PRIMARY KEY (`SupportID`),
  ADD KEY `ProductsID` (`ProductsID`),
  ADD KEY `AuctionsID` (`AuctionsID`),
  ADD KEY `EscrowID` (`EscrowID`),
  ADD KEY `AssignedTo` (`AssignedTo`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UsersID`),
  ADD UNIQUE KEY `UsersName` (`UsersName`),
  ADD UNIQUE KEY `PhoneNumber` (`PhoneNumber`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- Chỉ mục cho bảng `views`
--
ALTER TABLE `views`
  ADD PRIMARY KEY (`ViewsID`),
  ADD KEY `UsersID` (`UsersID`),
  ADD KEY `AuctionsID` (`AuctionsID`),
  ADD KEY `ProductsID` (`ProductsID`);

--
-- Chỉ mục cho bảng `wallets`
--
ALTER TABLE `wallets`
  ADD PRIMARY KEY (`UsersID`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `approvals`
--
ALTER TABLE `approvals`
  MODIFY `ApprovalID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `approvalsdetail`
--
ALTER TABLE `approvalsdetail`
  MODIFY `ApprovalDetailID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `auctions`
--
ALTER TABLE `auctions`
  MODIFY `AuctionsID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT cho bảng `auctionsdetails`
--
ALTER TABLE `auctionsdetails`
  MODIFY `AuctionsDetailsID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT cho bảng `bids`
--
ALTER TABLE `bids`
  MODIFY `BidID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `categories`
--
ALTER TABLE `categories`
  MODIFY `CategoryID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `chatmessages`
--
ALTER TABLE `chatmessages`
  MODIFY `ChatID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `chatmessagesdetail`
--
ALTER TABLE `chatmessagesdetail`
  MODIFY `ChatDetailID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `escrows`
--
ALTER TABLE `escrows`
  MODIFY `EscrowID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `feedbacks`
--
ALTER TABLE `feedbacks`
  MODIFY `FeedbacksID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `follows`
--
ALTER TABLE `follows`
  MODIFY `FollowsID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT cho bảng `images`
--
ALTER TABLE `images`
  MODIFY `ImageID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT cho bảng `notifications`
--
ALTER TABLE `notifications`
  MODIFY `NotificationID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT cho bảng `orderdetails`
--
ALTER TABLE `orderdetails`
  MODIFY `OrderDetailsID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `orders`
--
ALTER TABLE `orders`
  MODIFY `OrderID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `payment`
--
ALTER TABLE `payment`
  MODIFY `PaymentID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `products`
--
ALTER TABLE `products`
  MODIFY `ProductsID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT cho bảng `product_likes`
--
ALTER TABLE `product_likes`
  MODIFY `LikeID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT cho bảng `searches`
--
ALTER TABLE `searches`
  MODIFY `SearchID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `sellers`
--
ALTER TABLE `sellers`
  MODIFY `SellersID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `shippers`
--
ALTER TABLE `shippers`
  MODIFY `ShipperID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `supports`
--
ALTER TABLE `supports`
  MODIFY `SupportID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `UsersID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT cho bảng `views`
--
ALTER TABLE `views`
  MODIFY `ViewsID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `approvals`
--
ALTER TABLE `approvals`
  ADD CONSTRAINT `approvals_ibfk_1` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`);

--
-- Các ràng buộc cho bảng `approvalsdetail`
--
ALTER TABLE `approvalsdetail`
  ADD CONSTRAINT `approvalsdetail_ibfk_1` FOREIGN KEY (`ApprovalID`) REFERENCES `approvals` (`ApprovalID`),
  ADD CONSTRAINT `approvalsdetail_ibfk_2` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`),
  ADD CONSTRAINT `approvalsdetail_ibfk_3` FOREIGN KEY (`AuctionsID`) REFERENCES `auctions` (`AuctionsID`),
  ADD CONSTRAINT `approvalsdetail_ibfk_4` FOREIGN KEY (`SupportID`) REFERENCES `supports` (`SupportID`),
  ADD CONSTRAINT `approvalsdetail_ibfk_5` FOREIGN KEY (`RequestedBy`) REFERENCES `users` (`UsersID`),
  ADD CONSTRAINT `approvalsdetail_ibfk_6` FOREIGN KEY (`ApprovedBy`) REFERENCES `users` (`UsersID`);

--
-- Các ràng buộc cho bảng `auctions`
--
ALTER TABLE `auctions`
  ADD CONSTRAINT `auctions_ibfk_1` FOREIGN KEY (`CreatedBy`) REFERENCES `users` (`UsersID`);

--
-- Các ràng buộc cho bảng `auctionsdetails`
--
ALTER TABLE `auctionsdetails`
  ADD CONSTRAINT `auctionsdetails_ibfk_1` FOREIGN KEY (`AuctionsID`) REFERENCES `auctions` (`AuctionsID`),
  ADD CONSTRAINT `auctionsdetails_ibfk_2` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`);

--
-- Các ràng buộc cho bảng `bids`
--
ALTER TABLE `bids`
  ADD CONSTRAINT `bids_ibfk_1` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`),
  ADD CONSTRAINT `bids_ibfk_2` FOREIGN KEY (`AuctionsID`) REFERENCES `auctions` (`AuctionsID`),
  ADD CONSTRAINT `bids_ibfk_3` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`);

--
-- Các ràng buộc cho bảng `chatmessages`
--
ALTER TABLE `chatmessages`
  ADD CONSTRAINT `chatmessages_ibfk_1` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`);

--
-- Các ràng buộc cho bảng `chatmessagesdetail`
--
ALTER TABLE `chatmessagesdetail`
  ADD CONSTRAINT `chatmessagesdetail_ibfk_1` FOREIGN KEY (`ChatID`) REFERENCES `chatmessages` (`ChatID`),
  ADD CONSTRAINT `chatmessagesdetail_ibfk_2` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`),
  ADD CONSTRAINT `chatmessagesdetail_ibfk_3` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`),
  ADD CONSTRAINT `chatmessagesdetail_ibfk_4` FOREIGN KEY (`AuctionsID`) REFERENCES `auctions` (`AuctionsID`),
  ADD CONSTRAINT `chatmessagesdetail_ibfk_5` FOREIGN KEY (`FromUserID`) REFERENCES `users` (`UsersID`),
  ADD CONSTRAINT `chatmessagesdetail_ibfk_6` FOREIGN KEY (`ToUserID`) REFERENCES `users` (`UsersID`);

--
-- Các ràng buộc cho bảng `escrows`
--
ALTER TABLE `escrows`
  ADD CONSTRAINT `escrows_ibfk_1` FOREIGN KEY (`AuctionsID`) REFERENCES `auctions` (`AuctionsID`),
  ADD CONSTRAINT `escrows_ibfk_2` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`);

--
-- Các ràng buộc cho bảng `feedbacks`
--
ALTER TABLE `feedbacks`
  ADD CONSTRAINT `feedbacks_ibfk_1` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`),
  ADD CONSTRAINT `feedbacks_ibfk_2` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`);

--
-- Các ràng buộc cho bảng `follows`
--
ALTER TABLE `follows`
  ADD CONSTRAINT `follows_ibfk_1` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`),
  ADD CONSTRAINT `follows_ibfk_2` FOREIGN KEY (`AuctionsID`) REFERENCES `auctions` (`AuctionsID`),
  ADD CONSTRAINT `follows_ibfk_3` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`);

--
-- Các ràng buộc cho bảng `images`
--
ALTER TABLE `images`
  ADD CONSTRAINT `images_ibfk_1` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`);

--
-- Các ràng buộc cho bảng `orderdetails`
--
ALTER TABLE `orderdetails`
  ADD CONSTRAINT `orderdetails_ibfk_1` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`),
  ADD CONSTRAINT `orderdetails_ibfk_2` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`);

--
-- Các ràng buộc cho bảng `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`ShipVia`) REFERENCES `shippers` (`ShipperID`);

--
-- Các ràng buộc cho bảng `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`EscrowID`) REFERENCES `escrows` (`EscrowID`),
  ADD CONSTRAINT `payment_ibfk_2` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`);

--
-- Các ràng buộc cho bảng `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`CategoryID`) REFERENCES `categories` (`CategoryID`);

--
-- Các ràng buộc cho bảng `product_likes`
--
ALTER TABLE `product_likes`
  ADD CONSTRAINT `product_likes_ibfk_1` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`),
  ADD CONSTRAINT `product_likes_ibfk_2` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `searches`
--
ALTER TABLE `searches`
  ADD CONSTRAINT `searches_ibfk_1` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`),
  ADD CONSTRAINT `searches_ibfk_2` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`);

--
-- Các ràng buộc cho bảng `sellers`
--
ALTER TABLE `sellers`
  ADD CONSTRAINT `sellers_ibfk_1` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`),
  ADD CONSTRAINT `sellers_ibfk_2` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`),
  ADD CONSTRAINT `sellers_ibfk_3` FOREIGN KEY (`AuctionsID`) REFERENCES `auctions` (`AuctionsID`);

--
-- Các ràng buộc cho bảng `supports`
--
ALTER TABLE `supports`
  ADD CONSTRAINT `supports_ibfk_1` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`),
  ADD CONSTRAINT `supports_ibfk_2` FOREIGN KEY (`AuctionsID`) REFERENCES `auctions` (`AuctionsID`),
  ADD CONSTRAINT `supports_ibfk_3` FOREIGN KEY (`EscrowID`) REFERENCES `escrows` (`EscrowID`),
  ADD CONSTRAINT `supports_ibfk_4` FOREIGN KEY (`AssignedTo`) REFERENCES `users` (`UsersID`);

--
-- Các ràng buộc cho bảng `views`
--
ALTER TABLE `views`
  ADD CONSTRAINT `views_ibfk_1` FOREIGN KEY (`UsersID`) REFERENCES `users` (`UsersID`),
  ADD CONSTRAINT `views_ibfk_2` FOREIGN KEY (`AuctionsID`) REFERENCES `auctions` (`AuctionsID`),
  ADD CONSTRAINT `views_ibfk_3` FOREIGN KEY (`ProductsID`) REFERENCES `products` (`ProductsID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
