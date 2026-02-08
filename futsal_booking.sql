-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 08, 2026 at 09:31 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `futsal_booking`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `cancel_booking` (IN `p_booking_id` INT, IN `p_user_id` INT, IN `p_reason` TEXT)   BEGIN
    DECLARE v_hours_until INT;
    DECLARE v_booking_datetime DATETIME;
    
    -- Get booking datetime
    SELECT CONCAT(booking_date, ' ', start_time) INTO v_booking_datetime
    FROM bookings
    WHERE id = p_booking_id AND user_id = p_user_id AND status = 'active';
    
    -- Calculate hours until booking
    SET v_hours_until = TIMESTAMPDIFF(HOUR, NOW(), v_booking_datetime);
    
    -- Check if cancellation is allowed (24 hours in advance)
    IF v_hours_until >= 24 THEN
        UPDATE bookings
        SET status = 'cancelled',
            cancellation_reason = p_reason,
            cancelled_at = NOW()
        WHERE id = p_booking_id AND user_id = p_user_id;
        
        SELECT 'SUCCESS' as result, 'Booking cancelled successfully' as message;
    ELSE
        SELECT 'ERROR' as result, 'Cancellations must be made at least 24 hours in advance' as message;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `get_available_slots` (IN `p_court_id` INT, IN `p_booking_date` DATE)   BEGIN
    SELECT 
        ts.time_slot,
        CASE 
            WHEN b.id IS NULL THEN 'available'
            ELSE 'booked'
        END as status
    FROM (
        SELECT '06:00:00' as time_slot UNION
        SELECT '07:00:00' UNION SELECT '08:00:00' UNION SELECT '09:00:00' UNION
        SELECT '10:00:00' UNION SELECT '11:00:00' UNION SELECT '12:00:00' UNION
        SELECT '13:00:00' UNION SELECT '14:00:00' UNION SELECT '15:00:00' UNION
        SELECT '16:00:00' UNION SELECT '17:00:00' UNION SELECT '18:00:00' UNION
        SELECT '19:00:00' UNION SELECT '20:00:00' UNION SELECT '21:00:00'
    ) ts
    LEFT JOIN bookings b ON b.court_id = p_court_id 
        AND b.booking_date = p_booking_date 
        AND b.start_time = ts.time_slot
        AND b.status != 'cancelled'
    ORDER BY ts.time_slot;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_logs`
--

INSERT INTO `admin_logs` (`id`, `admin_id`, `action`, `description`, `created_at`) VALUES
(1, 1, 'court_added', 'Added new court: Court A - Indoor Premium', '2026-01-20 12:35:01'),
(2, 1, 'court_added', 'Added new court: Court B - Outdoor Standard', '2026-01-20 12:35:01'),
(3, 1, 'booking_confirmed', 'Confirmed payment for booking #1', '2026-01-20 12:35:01'),
(4, 1, 'price_updated', 'Updated pricing for Court A', '2026-01-20 12:35:01');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `court_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `duration` int(11) DEFAULT 1,
  `total_price` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','qr_code','esewa') NOT NULL,
  `payment_status` enum('pending','confirmed') DEFAULT 'pending',
  `payment_completed_at` timestamp NULL DEFAULT NULL,
  `esewa_ref_id` varchar(100) DEFAULT NULL,
  `status` enum('active','cancelled','completed') DEFAULT 'active',
  `cancellation_reason` text DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `court_id`, `booking_date`, `start_time`, `end_time`, `duration`, `total_price`, `payment_method`, `payment_status`, `payment_completed_at`, `esewa_ref_id`, `status`, `cancellation_reason`, `cancelled_at`, `created_at`, `updated_at`) VALUES
(2, 2, 2, '2026-01-23', '10:00:00', '11:00:00', 1, 1000.00, 'qr_code', 'confirmed', NULL, NULL, 'active', NULL, NULL, '2026-01-20 12:35:01', '2026-01-20 12:35:01'),
(4, 3, 3, '2026-01-25', '16:00:00', '17:00:00', 1, 1800.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 12:35:01', '2026-01-20 12:35:01'),
(6, 2, 4, '2026-01-20', '07:00:00', '08:00:00', 1, 800.00, 'qr_code', 'confirmed', NULL, NULL, 'completed', NULL, NULL, '2026-01-20 12:35:01', '2026-01-20 12:35:01'),
(7, 3, 1, '2026-01-19', '19:00:00', '20:00:00', 1, 1700.00, 'esewa', 'confirmed', NULL, 'ESW789123456', 'completed', NULL, NULL, '2026-01-20 12:35:01', '2026-01-20 12:35:01'),
(8, 4, 3, '2026-01-21', '15:00:00', '16:00:00', 1, 1200.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 12:35:01', '2026-01-20 12:35:01'),
(9, 5, 2, '2026-01-20', '07:00:00', '08:00:00', 1, 1000.00, 'esewa', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 12:43:48', '2026-01-20 12:43:48'),
(11, 5, 2, '2026-01-20', '12:00:00', '13:00:00', 1, 1000.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 12:45:12', '2026-01-20 12:45:12'),
(12, 5, 2, '2026-01-20', '09:00:00', '10:00:00', 1, 1000.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 12:45:34', '2026-01-20 12:45:34'),
(13, 5, 2, '2026-01-26', '16:00:00', '17:00:00', 1, 1000.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 12:57:56', '2026-01-20 12:57:56'),
(14, 5, 2, '2026-01-26', '21:00:00', '22:00:00', 1, 1000.00, 'esewa', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 12:58:15', '2026-01-20 12:58:15'),
(15, 5, 2, '2026-01-26', '17:00:00', '18:00:00', 1, 1000.00, 'qr_code', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 12:59:54', '2026-01-20 12:59:54'),
(16, 5, 2, '2026-01-26', '20:00:00', '21:00:00', 1, 1000.00, 'qr_code', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 13:00:09', '2026-01-20 13:00:09'),
(17, 5, 2, '2026-01-26', '19:00:00', '20:00:00', 1, 1000.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 13:06:43', '2026-01-20 13:06:43'),
(18, 5, 2, '2026-01-26', '07:00:00', '08:00:00', 1, 1000.00, 'esewa', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 13:14:12', '2026-01-20 13:14:12'),
(19, 5, 2, '2026-01-26', '12:00:00', '13:00:00', 1, 1000.00, 'qr_code', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 13:14:34', '2026-01-20 13:14:34'),
(20, 5, 2, '2026-01-26', '15:00:00', '16:00:00', 1, 1000.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 13:14:50', '2026-01-20 13:14:50'),
(21, 5, 2, '2026-01-23', '21:00:00', '22:00:00', 1, 1200.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 13:17:40', '2026-01-20 13:17:40'),
(22, 5, 2, '2026-01-25', '19:00:00', '20:00:00', 1, 1200.00, 'esewa', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 13:28:38', '2026-01-20 13:28:38'),
(23, 5, 2, '2026-01-25', '21:00:00', '22:00:00', 1, 1200.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 13:29:43', '2026-01-20 13:29:43'),
(24, 5, 2, '2026-01-25', '10:00:00', '11:00:00', 1, 1200.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-01-20 13:34:36', '2026-01-20 13:34:36'),
(25, 6, 2, '2026-02-09', '10:00:00', '11:00:00', 1, 1000.00, 'esewa', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-02-07 03:24:16', '2026-02-07 03:24:16'),
(26, 6, 2, '2026-02-13', '19:00:00', '20:00:00', 1, 1200.00, 'esewa', 'pending', NULL, NULL, 'cancelled', NULL, '2026-02-07 07:35:25', '2026-02-07 03:28:08', '2026-02-07 07:35:25'),
(27, 6, 2, '2026-02-13', '16:00:00', '17:00:00', 1, 1200.00, 'esewa', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-02-07 04:35:16', '2026-02-07 04:35:16'),
(28, 6, 2, '2026-02-07', '20:00:00', '21:00:00', 1, 1500.00, 'qr_code', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-02-07 04:43:30', '2026-02-07 04:43:30'),
(29, 6, 2, '2026-02-09', '06:00:00', '07:00:00', 1, 1000.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-02-07 05:00:30', '2026-02-07 05:00:30'),
(30, 6, 2, '2026-02-09', '19:00:00', '20:00:00', 1, 1000.00, 'esewa', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-02-07 06:00:13', '2026-02-07 06:00:13'),
(31, 6, 4, '2026-02-28', '07:00:00', '08:00:00', 1, 1200.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-02-07 07:35:51', '2026-02-07 07:35:51'),
(32, 6, 1, '2026-02-25', '21:00:00', '22:00:00', 1, 1500.00, 'cash', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-02-07 08:13:17', '2026-02-07 08:13:17'),
(33, 6, 1, '2026-02-25', '08:00:00', '09:00:00', 1, 1500.00, 'qr_code', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-02-07 08:15:49', '2026-02-07 08:15:49'),
(34, 6, 1, '2026-02-25', '19:00:00', '20:00:00', 1, 1500.00, 'esewa', 'pending', NULL, NULL, 'active', NULL, NULL, '2026-02-07 08:16:27', '2026-02-07 08:16:27');

--
-- Triggers `bookings`
--
DELIMITER $$
CREATE TRIGGER `after_booking_cancelled` AFTER UPDATE ON `bookings` FOR EACH ROW BEGIN
    IF NEW.status = 'cancelled' AND OLD.status = 'active' THEN
        INSERT INTO notifications (user_id, title, message)
        VALUES (
            NEW.user_id,
            'Booking Cancelled',
            CONCAT('Your booking (#', NEW.id, ') has been cancelled. Reason: ', 
                   IFNULL(NEW.cancellation_reason, 'No reason provided'))
        );
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_booking_confirmed` AFTER UPDATE ON `bookings` FOR EACH ROW BEGIN
    IF NEW.payment_status = 'confirmed' AND OLD.payment_status = 'pending' THEN
        INSERT INTO notifications (user_id, title, message)
        VALUES (
            NEW.user_id,
            'Payment Confirmed',
            CONCAT('Your booking (#', NEW.id, ') payment has been confirmed.')
        );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `courts`
--

CREATE TABLE `courts` (
  `id` int(11) NOT NULL,
  `court_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `weekday_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `saturday_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sunday_price` decimal(10,2) DEFAULT NULL,
  `monday_price` decimal(10,2) DEFAULT NULL,
  `tuesday_price` decimal(10,2) DEFAULT NULL,
  `wednesday_price` decimal(10,2) DEFAULT NULL,
  `thursday_price` decimal(10,2) DEFAULT NULL,
  `friday_price` decimal(10,2) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courts`
--

INSERT INTO `courts` (`id`, `court_name`, `description`, `weekday_price`, `saturday_price`, `sunday_price`, `monday_price`, `tuesday_price`, `wednesday_price`, `thursday_price`, `friday_price`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Court A - Indoor Premium', 'Premium indoor court with synthetic turf and professional lighting. Perfect for competitive matches.', 1500.00, 2000.00, 1800.00, 1500.00, 1500.00, 1500.00, 1500.00, 1700.00, 1, '2026-01-20 12:35:01', '2026-01-20 12:35:01'),
(2, 'Court B - Outdoor Standard', 'Standard outdoor court with natural grass. Great for casual games and practice sessions.', 1000.00, 1500.00, 1200.00, 1000.00, 1000.00, 1000.00, 1000.00, 1200.00, 1, '2026-01-20 12:35:01', '2026-01-20 12:35:01'),
(3, 'Court C - Indoor Standard', 'Indoor court with good facilities. Suitable for all weather conditions.', 1200.00, 1800.00, 1500.00, 1200.00, 1200.00, 1200.00, 1200.00, 1400.00, 1, '2026-01-20 12:35:01', '2026-01-20 12:35:01'),
(4, 'Court D - Mini Court', 'Smaller court perfect for training and small-sided games. Great for skill development.', 800.00, 1200.00, 1000.00, 800.00, 800.00, 800.00, 800.00, 900.00, 1, '2026-01-20 12:35:01', '2026-01-20 12:35:01');

-- --------------------------------------------------------

--
-- Table structure for table `esewa_transactions`
--

CREATE TABLE `esewa_transactions` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `group_id` varchar(100) DEFAULT NULL,
  `transaction_uuid` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `esewa_ref_id` varchar(255) DEFAULT NULL,
  `status` enum('PENDING','COMPLETE','FAILED','CANCELLED') DEFAULT 'PENDING',
  `product_code` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 2, 'Booking Confirmed', 'Your booking for Court A on 2026-01-22 at 08:00 has been confirmed.', 1, '2026-01-20 12:35:01'),
(2, 2, 'Payment Confirmed', 'Your payment of Rs. 1500.00 has been confirmed via eSewa. Reference ID: ESW123456789', 1, '2026-01-20 12:35:01'),
(3, 3, 'Booking Confirmed', 'Your booking for Court A on 2026-01-24 at 14:00 has been confirmed.', 0, '2026-01-20 12:35:01'),
(4, 3, 'Payment Confirmed', 'Your payment of Rs. 2000.00 has been confirmed via eSewa. Reference ID: ESW987654321', 0, '2026-01-20 12:35:01'),
(5, 4, 'Booking Confirmed', 'Your booking for Court B on 2026-01-26 at 18:00 has been confirmed.', 0, '2026-01-20 12:35:01'),
(6, 4, 'Payment Confirmed', 'Your payment of Rs. 1500.00 has been confirmed via eSewa. Reference ID: ESW456789123', 0, '2026-01-20 12:35:01'),
(7, 6, 'Booking Cancelled', 'Your booking (#26) has been cancelled. Reason: No reason provided', 0, '2026-02-07 07:35:25');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `transaction_uuid` varchar(255) DEFAULT NULL,
  `esewa_transaction_code` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','esewa','khalti','qr_code') DEFAULT 'cash',
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `revenue_statistics`
-- (See below for the actual view)
--
CREATE TABLE `revenue_statistics` (
`month` varchar(7)
,`total_bookings` bigint(21)
,`esewa_bookings` decimal(22,0)
,`qr_bookings` decimal(22,0)
,`cash_bookings` decimal(22,0)
,`confirmed_revenue` decimal(32,2)
,`pending_revenue` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `upcoming_bookings_view`
-- (See below for the actual view)
--
CREATE TABLE `upcoming_bookings_view` (
`booking_id` int(11)
,`booking_date` date
,`start_time` time
,`end_time` time
,`total_price` decimal(10,2)
,`payment_method` enum('cash','qr_code','esewa')
,`payment_status` enum('pending','confirmed')
,`esewa_ref_id` varchar(100)
,`status` enum('active','cancelled','completed')
,`customer_name` varchar(100)
,`customer_email` varchar(100)
,`customer_phone` varchar(20)
,`court_name` varchar(100)
,`court_description` text
);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password`, `role`, `created_at`, `updated_at`) VALUES
(1, 'Admin User', 'admin@futsal.com', '9841234567', 'admin@123', 'admin', '2026-01-20 12:35:01', '2026-01-20 12:38:23'),
(2, 'John Doe', 'john@example.com', '9841111111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '2026-01-20 12:35:01', '2026-01-20 12:35:01'),
(3, 'Jane Smith', 'jane@example.com', '9842222222', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '2026-01-20 12:35:01', '2026-01-20 12:35:01'),
(4, 'Mike Johnson', 'mike@example.com', '9843333333', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '2026-01-20 12:35:01', '2026-01-20 12:35:01'),
(5, 'nabin', 'siddhartha7382@gmail.com', '9876543213', '$2y$10$xiP/D1uSPe1eAQu6G1/L9.h5vCt35AP.pBqbxVwjtjutVQ4l945U.', 'user', '2026-01-20 12:36:04', '2026-01-20 12:36:04'),
(6, 'Nabin', 'sarkar@gmail.com', '9876543213', '$2y$10$MRmQcsoUtDhXrupDaQL7NOTly1eHaLzfjworXZeTQh9EUfPUzVnra', 'user', '2026-02-07 03:23:46', '2026-02-07 03:23:46');

-- --------------------------------------------------------

--
-- Structure for view `revenue_statistics`
--
DROP TABLE IF EXISTS `revenue_statistics`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `revenue_statistics`  AS SELECT date_format(`b`.`booking_date`,'%Y-%m') AS `month`, count(0) AS `total_bookings`, sum(case when `b`.`payment_method` = 'esewa' then 1 else 0 end) AS `esewa_bookings`, sum(case when `b`.`payment_method` = 'qr_code' then 1 else 0 end) AS `qr_bookings`, sum(case when `b`.`payment_method` = 'cash' then 1 else 0 end) AS `cash_bookings`, sum(case when `b`.`payment_status` = 'confirmed' then `b`.`total_price` else 0 end) AS `confirmed_revenue`, sum(case when `b`.`payment_status` = 'pending' then `b`.`total_price` else 0 end) AS `pending_revenue` FROM `bookings` AS `b` WHERE `b`.`status` <> 'cancelled' GROUP BY date_format(`b`.`booking_date`,'%Y-%m') ORDER BY date_format(`b`.`booking_date`,'%Y-%m') DESC ;

-- --------------------------------------------------------

--
-- Structure for view `upcoming_bookings_view`
--
DROP TABLE IF EXISTS `upcoming_bookings_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `upcoming_bookings_view`  AS SELECT `b`.`id` AS `booking_id`, `b`.`booking_date` AS `booking_date`, `b`.`start_time` AS `start_time`, `b`.`end_time` AS `end_time`, `b`.`total_price` AS `total_price`, `b`.`payment_method` AS `payment_method`, `b`.`payment_status` AS `payment_status`, `b`.`esewa_ref_id` AS `esewa_ref_id`, `b`.`status` AS `status`, `u`.`full_name` AS `customer_name`, `u`.`email` AS `customer_email`, `u`.`phone` AS `customer_phone`, `c`.`court_name` AS `court_name`, `c`.`description` AS `court_description` FROM ((`bookings` `b` join `users` `u` on(`b`.`user_id` = `u`.`id`)) join `courts` `c` on(`b`.`court_id` = `c`.`id`)) WHERE `b`.`booking_date` >= curdate() AND `b`.`status` = 'active' ORDER BY `b`.`booking_date` ASC, `b`.`start_time` ASC ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin` (`admin_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_booking` (`court_id`,`booking_date`,`start_time`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_court` (`court_id`),
  ADD KEY `idx_booking_date` (`booking_date`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_payment_status` (`payment_status`),
  ADD KEY `idx_esewa_ref` (`esewa_ref_id`),
  ADD KEY `idx_user_date` (`user_id`,`booking_date`),
  ADD KEY `idx_court_date` (`court_id`,`booking_date`),
  ADD KEY `idx_date_status` (`booking_date`,`status`);

--
-- Indexes for table `courts`
--
ALTER TABLE `courts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `esewa_transactions`
--
ALTER TABLE `esewa_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_uuid` (`transaction_uuid`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `group_id` (`group_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_user_created` (`user_id`,`created_at`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `transaction_uuid` (`transaction_uuid`),
  ADD KEY `status` (`status`),
  ADD KEY `idx_esewa_transaction_code` (`esewa_transaction_code`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `courts`
--
ALTER TABLE `courts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `esewa_transactions`
--
ALTER TABLE `esewa_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD CONSTRAINT `admin_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
