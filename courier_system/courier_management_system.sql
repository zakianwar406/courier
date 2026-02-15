-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 12, 2026 at 03:54 PM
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
-- Database: `courier_management_system`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `generate_consignment_number` (OUT `new_consignment` VARCHAR(50))   BEGIN
    DECLARE next_id INT;
    SELECT COALESCE(MAX(shipment_id), 0) + 1 INTO next_id FROM shipments;
    SET new_consignment = CONCAT('CN', DATE_FORMAT(NOW(), '%Y%m%d'), LPAD(next_id, 6, '0'));
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `update_shipment_status` (IN `p_shipment_id` INT, IN `p_status` VARCHAR(50), IN `p_location` VARCHAR(100), IN `p_remarks` TEXT, IN `p_updated_by_type` VARCHAR(20), IN `p_updated_by_id` INT)   BEGIN
    -- Update main shipment table
    UPDATE shipments 
    SET current_status = p_status,
        current_location = p_location
    WHERE shipment_id = p_shipment_id;
    
    -- Insert tracking record
    INSERT INTO shipment_tracking (
        shipment_id, 
        consignment_number, 
        status, 
        location, 
        remarks, 
        updated_by_type, 
        updated_by_id
    )
    SELECT 
        shipment_id,
        consignment_number,
        p_status,
        p_location,
        p_remarks,
        p_updated_by_type,
        p_updated_by_id
    FROM shipments
    WHERE shipment_id = p_shipment_id;
    
    -- Update delivery date if delivered
    IF p_status = 'Delivered' THEN
        UPDATE shipments 
        SET actual_delivery_date = NOW()
        WHERE shipment_id = p_shipment_id;
    END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `activity_log`
--

CREATE TABLE `activity_log` (
  `log_id` int(11) NOT NULL,
  `user_type` enum('Admin','Agent','Customer') NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `username`, `password`, `full_name`, `email`, `phone`, `created_at`, `last_login`, `is_active`) VALUES
(1, 'admin', '0192023a7bbd73250516f069df18b500', 'System Administrator', 'admin@courier.com', '9876543210', '2026-02-12 14:32:07', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `agents`
--

CREATE TABLE `agents` (
  `agent_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `branch_location` varchar(100) NOT NULL,
  `city` varchar(50) NOT NULL,
  `state` varchar(50) DEFAULT NULL,
  `postal_code` varchar(10) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `branch_statistics`
--

CREATE TABLE `branch_statistics` (
  `stat_id` int(11) NOT NULL,
  `branch_location` varchar(100) NOT NULL,
  `city` varchar(50) NOT NULL,
  `date` date NOT NULL,
  `total_shipments` int(11) DEFAULT 0,
  `booked_count` int(11) DEFAULT 0,
  `in_transit_count` int(11) DEFAULT 0,
  `delivered_count` int(11) DEFAULT 0,
  `cancelled_count` int(11) DEFAULT 0,
  `total_revenue` decimal(12,2) DEFAULT 0.00,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `courier_companies`
--

CREATE TABLE `courier_companies` (
  `company_id` int(11) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `company_code` varchar(20) NOT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `website` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courier_companies`
--

INSERT INTO `courier_companies` (`company_id`, `company_name`, `company_code`, `contact_number`, `email`, `website`, `is_active`) VALUES
(1, 'Blue Dart', 'BD', '1800-233-1234', 'support@bluedart.com', NULL, 1),
(2, 'DTDC', 'DTDC', '1860-208-3333', 'support@dtdc.com', NULL, 1),
(3, 'FedEx', 'FEDEX', '1800-123-456', 'support@fedex.com', NULL, 1),
(4, 'DHL', 'DHL', '1800-111-345', 'support@dhl.com', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `courier_types`
--

CREATE TABLE `courier_types` (
  `type_id` int(11) NOT NULL,
  `type_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `base_price` decimal(10,2) DEFAULT NULL,
  `price_per_kg` decimal(10,2) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courier_types`
--

INSERT INTO `courier_types` (`type_id`, `type_name`, `description`, `base_price`, `price_per_kg`, `is_active`) VALUES
(1, 'Standard', 'Regular delivery in 5-7 days', 50.00, 20.00, 1),
(2, 'Express', 'Fast delivery in 2-3 days', 100.00, 35.00, 1),
(3, 'Overnight', 'Next day delivery', 200.00, 50.00, 1),
(4, 'International', 'International shipping', 500.00, 100.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `postal_code` varchar(10) DEFAULT NULL,
  `country` varchar(50) DEFAULT 'India',
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shipments`
--

CREATE TABLE `shipments` (
  `shipment_id` int(11) NOT NULL,
  `consignment_number` varchar(50) NOT NULL,
  `sender_name` varchar(100) NOT NULL,
  `sender_phone` varchar(15) NOT NULL,
  `sender_email` varchar(100) DEFAULT NULL,
  `sender_address` text NOT NULL,
  `sender_city` varchar(50) NOT NULL,
  `sender_state` varchar(50) DEFAULT NULL,
  `sender_postal_code` varchar(10) NOT NULL,
  `receiver_name` varchar(100) NOT NULL,
  `receiver_phone` varchar(15) NOT NULL,
  `receiver_email` varchar(100) DEFAULT NULL,
  `receiver_address` text NOT NULL,
  `receiver_city` varchar(50) NOT NULL,
  `receiver_state` varchar(50) DEFAULT NULL,
  `receiver_postal_code` varchar(10) NOT NULL,
  `package_description` text DEFAULT NULL,
  `package_weight` decimal(10,2) NOT NULL,
  `package_dimensions` varchar(50) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `courier_type_id` int(11) DEFAULT NULL,
  `courier_company_id` int(11) DEFAULT NULL,
  `declared_value` decimal(10,2) DEFAULT NULL,
  `freight_charges` decimal(10,2) NOT NULL,
  `packing_charges` decimal(10,2) DEFAULT 0.00,
  `insurance_charges` decimal(10,2) DEFAULT 0.00,
  `tax_amount` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `booking_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `expected_delivery_date` date DEFAULT NULL,
  `actual_delivery_date` datetime DEFAULT NULL,
  `current_status` enum('Booked','In Transit','Out for Delivery','Delivered','Cancelled','Returned') DEFAULT 'Booked',
  `origin_branch` varchar(100) DEFAULT NULL,
  `destination_branch` varchar(100) DEFAULT NULL,
  `current_location` varchar(100) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `created_by_admin` int(11) DEFAULT NULL,
  `created_by_agent` int(11) DEFAULT NULL,
  `payment_status` enum('Pending','Paid','COD') DEFAULT 'Pending',
  `payment_mode` enum('Cash','Card','Online','COD') DEFAULT 'Cash',
  `remarks` text DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `shipments`
--
DELIMITER $$
CREATE TRIGGER `after_shipment_insert` AFTER INSERT ON `shipments` FOR EACH ROW BEGIN
    INSERT INTO shipment_tracking (
        shipment_id,
        consignment_number,
        status,
        location,
        remarks,
        updated_by_type
    ) VALUES (
        NEW.shipment_id,
        NEW.consignment_number,
        NEW.current_status,
        NEW.origin_branch,
        'Shipment Booked',
        CASE 
            WHEN NEW.created_by_admin IS NOT NULL THEN 'Admin'
            WHEN NEW.created_by_agent IS NOT NULL THEN 'Agent'
            ELSE 'System'
        END
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `shipment_tracking`
--

CREATE TABLE `shipment_tracking` (
  `tracking_id` int(11) NOT NULL,
  `shipment_id` int(11) NOT NULL,
  `consignment_number` varchar(50) NOT NULL,
  `status` enum('Booked','Picked Up','In Transit','Reached Hub','Out for Delivery','Delivered','Failed Delivery','Cancelled','Returned') NOT NULL,
  `location` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `updated_by_type` enum('Admin','Agent','System') DEFAULT 'System',
  `updated_by_id` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sms_log`
--

CREATE TABLE `sms_log` (
  `sms_id` int(11) NOT NULL,
  `shipment_id` int(11) DEFAULT NULL,
  `consignment_number` varchar(50) DEFAULT NULL,
  `recipient_phone` varchar(15) NOT NULL,
  `recipient_type` enum('Sender','Receiver') NOT NULL,
  `message_type` enum('Booking Confirmation','In Transit','Out for Delivery','Delivered','Custom') NOT NULL,
  `message_content` text NOT NULL,
  `sent_by_type` enum('Admin','Agent') NOT NULL,
  `sent_by_id` int(11) DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Sent','Failed','Pending') DEFAULT 'Sent'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_id`, `setting_key`, `setting_value`, `description`, `updated_at`) VALUES
(1, 'company_name', 'Swift Courier Services', 'Company Name', '2026-02-12 14:32:07'),
(2, 'company_email', 'info@swiftcourier.com', 'Company Email', '2026-02-12 14:32:07'),
(3, 'company_phone', '1800-COURIER', 'Company Contact Number', '2026-02-12 14:32:07'),
(4, 'tax_percentage', '18', 'GST Tax Percentage', '2026-02-12 14:32:07'),
(5, 'default_currency', 'INR', 'Default Currency', '2026-02-12 14:32:07');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_daily_statistics`
-- (See below for the actual view)
--
CREATE TABLE `v_daily_statistics` (
`date` date
,`total_shipments` bigint(21)
,`booked` decimal(22,0)
,`in_transit` decimal(22,0)
,`delivered` decimal(22,0)
,`cancelled` decimal(22,0)
,`total_revenue` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_shipment_summary`
-- (See below for the actual view)
--
CREATE TABLE `v_shipment_summary` (
`shipment_id` int(11)
,`consignment_number` varchar(50)
,`sender_name` varchar(100)
,`sender_city` varchar(50)
,`receiver_name` varchar(100)
,`receiver_city` varchar(50)
,`package_weight` decimal(10,2)
,`total_amount` decimal(10,2)
,`current_status` enum('Booked','In Transit','Out for Delivery','Delivered','Cancelled','Returned')
,`booking_date` timestamp
,`expected_delivery_date` date
,`actual_delivery_date` datetime
,`courier_type` varchar(50)
,`courier_company` varchar(100)
,`created_by` varchar(107)
);

-- --------------------------------------------------------

--
-- Structure for view `v_daily_statistics`
--
DROP TABLE IF EXISTS `v_daily_statistics`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_daily_statistics`  AS SELECT cast(`shipments`.`booking_date` as date) AS `date`, count(0) AS `total_shipments`, sum(case when `shipments`.`current_status` = 'Booked' then 1 else 0 end) AS `booked`, sum(case when `shipments`.`current_status` = 'In Transit' then 1 else 0 end) AS `in_transit`, sum(case when `shipments`.`current_status` = 'Delivered' then 1 else 0 end) AS `delivered`, sum(case when `shipments`.`current_status` = 'Cancelled' then 1 else 0 end) AS `cancelled`, sum(`shipments`.`total_amount`) AS `total_revenue` FROM `shipments` WHERE `shipments`.`is_deleted` = 0 GROUP BY cast(`shipments`.`booking_date` as date) ;

-- --------------------------------------------------------

--
-- Structure for view `v_shipment_summary`
--
DROP TABLE IF EXISTS `v_shipment_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_shipment_summary`  AS SELECT `s`.`shipment_id` AS `shipment_id`, `s`.`consignment_number` AS `consignment_number`, `s`.`sender_name` AS `sender_name`, `s`.`sender_city` AS `sender_city`, `s`.`receiver_name` AS `receiver_name`, `s`.`receiver_city` AS `receiver_city`, `s`.`package_weight` AS `package_weight`, `s`.`total_amount` AS `total_amount`, `s`.`current_status` AS `current_status`, `s`.`booking_date` AS `booking_date`, `s`.`expected_delivery_date` AS `expected_delivery_date`, `s`.`actual_delivery_date` AS `actual_delivery_date`, `ct`.`type_name` AS `courier_type`, `cc`.`company_name` AS `courier_company`, CASE WHEN `s`.`created_by_admin` is not null THEN concat('Admin: ',`a`.`full_name`) WHEN `s`.`created_by_agent` is not null THEN concat('Agent: ',`ag`.`full_name`) ELSE 'System' END AS `created_by` FROM ((((`shipments` `s` left join `courier_types` `ct` on(`s`.`courier_type_id` = `ct`.`type_id`)) left join `courier_companies` `cc` on(`s`.`courier_company_id` = `cc`.`company_id`)) left join `admin` `a` on(`s`.`created_by_admin` = `a`.`admin_id`)) left join `agents` `ag` on(`s`.`created_by_agent` = `ag`.`agent_id`)) WHERE `s`.`is_deleted` = 0 ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_log`
--
ALTER TABLE `activity_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_user` (`user_type`,`user_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `agents`
--
ALTER TABLE `agents`
  ADD PRIMARY KEY (`agent_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `branch_statistics`
--
ALTER TABLE `branch_statistics`
  ADD PRIMARY KEY (`stat_id`),
  ADD UNIQUE KEY `unique_branch_date` (`branch_location`,`date`),
  ADD KEY `idx_date` (`date`),
  ADD KEY `idx_city` (`city`);

--
-- Indexes for table `courier_companies`
--
ALTER TABLE `courier_companies`
  ADD PRIMARY KEY (`company_id`),
  ADD UNIQUE KEY `company_code` (`company_code`);

--
-- Indexes for table `courier_types`
--
ALTER TABLE `courier_types`
  ADD PRIMARY KEY (`type_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `shipments`
--
ALTER TABLE `shipments`
  ADD PRIMARY KEY (`shipment_id`),
  ADD UNIQUE KEY `consignment_number` (`consignment_number`),
  ADD KEY `courier_type_id` (`courier_type_id`),
  ADD KEY `courier_company_id` (`courier_company_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `created_by_admin` (`created_by_admin`),
  ADD KEY `created_by_agent` (`created_by_agent`),
  ADD KEY `idx_consignment` (`consignment_number`),
  ADD KEY `idx_status` (`current_status`),
  ADD KEY `idx_booking_date` (`booking_date`),
  ADD KEY `idx_sender_city` (`sender_city`),
  ADD KEY `idx_receiver_city` (`receiver_city`);

--
-- Indexes for table `shipment_tracking`
--
ALTER TABLE `shipment_tracking`
  ADD PRIMARY KEY (`tracking_id`),
  ADD KEY `idx_shipment` (`shipment_id`),
  ADD KEY `idx_consignment` (`consignment_number`);

--
-- Indexes for table `sms_log`
--
ALTER TABLE `sms_log`
  ADD PRIMARY KEY (`sms_id`),
  ADD KEY `idx_shipment` (`shipment_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_log`
--
ALTER TABLE `activity_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `agents`
--
ALTER TABLE `agents`
  MODIFY `agent_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `branch_statistics`
--
ALTER TABLE `branch_statistics`
  MODIFY `stat_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `courier_companies`
--
ALTER TABLE `courier_companies`
  MODIFY `company_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `courier_types`
--
ALTER TABLE `courier_types`
  MODIFY `type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shipments`
--
ALTER TABLE `shipments`
  MODIFY `shipment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shipment_tracking`
--
ALTER TABLE `shipment_tracking`
  MODIFY `tracking_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sms_log`
--
ALTER TABLE `sms_log`
  MODIFY `sms_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `setting_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `agents`
--
ALTER TABLE `agents`
  ADD CONSTRAINT `agents_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `admin` (`admin_id`) ON DELETE SET NULL;

--
-- Constraints for table `shipments`
--
ALTER TABLE `shipments`
  ADD CONSTRAINT `shipments_ibfk_1` FOREIGN KEY (`courier_type_id`) REFERENCES `courier_types` (`type_id`),
  ADD CONSTRAINT `shipments_ibfk_2` FOREIGN KEY (`courier_company_id`) REFERENCES `courier_companies` (`company_id`),
  ADD CONSTRAINT `shipments_ibfk_3` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `shipments_ibfk_4` FOREIGN KEY (`created_by_admin`) REFERENCES `admin` (`admin_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `shipments_ibfk_5` FOREIGN KEY (`created_by_agent`) REFERENCES `agents` (`agent_id`) ON DELETE SET NULL;

--
-- Constraints for table `shipment_tracking`
--
ALTER TABLE `shipment_tracking`
  ADD CONSTRAINT `shipment_tracking_ibfk_1` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`shipment_id`) ON DELETE CASCADE;

--
-- Constraints for table `sms_log`
--
ALTER TABLE `sms_log`
  ADD CONSTRAINT `sms_log_ibfk_1` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`shipment_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
