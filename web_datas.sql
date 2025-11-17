-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Nov 17, 2025 at 12:48 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `web_datas`
--

-- --------------------------------------------------------

--
-- Table structure for table `booking_history`
--

CREATE TABLE `booking_history` (
  `b_history_id` int(11) NOT NULL,
  `userId` int(11) NOT NULL,
  `bookingId` int(11) NOT NULL,
  `paymentId` int(11) NOT NULL,
  `User_Name` varchar(25) NOT NULL,
  `Phone_No` varchar(15) NOT NULL,
  `Vehicle_No` varchar(15) NOT NULL,
  `StartTime` datetime NOT NULL,
  `EndTime` datetime NOT NULL,
  `SlotName` varchar(25) NOT NULL,
  `Payment_Method` varchar(30) NOT NULL,
  `Payment_Amount` decimal(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_history`
--

INSERT INTO `booking_history` (`b_history_id`, `userId`, `bookingId`, `paymentId`, `User_Name`, `Phone_No`, `Vehicle_No`, `StartTime`, `EndTime`, `SlotName`, `Payment_Method`, `Payment_Amount`) VALUES
(8, 1, 28, 26, 'saadsema', '2147483647', 'GJ14AS3241', '2025-08-20 12:59:00', '2025-08-23 23:38:00', 'S3', 'Pay via UPI', 4065.00),
(9, 1, 28, 26, 'saadsema', '2147483647', 'GJ14AS3241', '2025-08-20 12:59:00', '2025-08-23 23:38:00', 'S3', 'Pay via UPI', 4065.00),
(10, 1, 28, 26, 'saadsema', '2147483647', 'GJ14AS3241', '2025-08-20 12:59:00', '2025-08-23 23:38:00', 'S3', 'Pay via UPI', 4065.00),
(11, 1, 28, 26, 'saadsema', '2147483647', 'GJ14AS3241', '2025-08-20 12:59:00', '2025-08-23 23:38:00', 'S3', 'Pay via UPI', 4065.00),
(12, 1, 28, 26, 'saadsema', '2147483647', 'GJ14AS3241', '2025-08-20 12:59:00', '2025-08-23 23:38:00', 'S3', 'Pay via UPI', 4065.00),
(13, 1, 28, 26, 'saadsema', '2147483647', 'GJ14AS3241', '2025-08-20 12:59:00', '2025-08-23 23:38:00', 'S3', 'Pay via UPI', 4065.00),
(14, 1, 28, 26, 'saadsema', '2147483647', 'GJ14AS3241', '2025-08-20 12:59:00', '2025-08-23 23:38:00', 'S3', 'Pay via UPI', 4065.00),
(15, 1, 28, 26, 'saadsema', '2147483647', 'GJ14AS3241', '2025-08-20 12:59:00', '2025-08-23 23:38:00', 'S3', 'Pay via UPI', 4065.00),
(17, 6, 47, 45, 'Khushi Memon', '+918174539048', 'GJ150786', '2025-09-25 14:52:00', '2025-09-17 00:11:00', 'S1', 'Pay via UPI', 60.00);

-- --------------------------------------------------------

--
-- Table structure for table `booking_table`
--

CREATE TABLE `booking_table` (
  `BookingID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `SlotID` int(11) NOT NULL,
  `VehicleNo` varchar(15) DEFAULT NULL,
  `StartTime` datetime NOT NULL,
  `EndTime` datetime NOT NULL,
  `P_Status` enum('Pending','Confirmed','Cancelled','Completed') DEFAULT 'Pending',
  `CreatedAt` datetime DEFAULT NULL,
  `PaymentId` int(11) DEFAULT NULL,
  `UserName` varchar(25) DEFAULT NULL,
  `SlotName` varchar(25) DEFAULT NULL,
  `OTP` int(6) DEFAULT NULL,
  `PhoneNo` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_table`
--

INSERT INTO `booking_table` (`BookingID`, `UserID`, `SlotID`, `VehicleNo`, `StartTime`, `EndTime`, `P_Status`, `CreatedAt`, `PaymentId`, `UserName`, `SlotName`, `OTP`, `PhoneNo`) VALUES
(46, 6, 5, 'GJ157863', '2025-09-17 11:57:00', '2025-09-17 14:03:00', 'Confirmed', '2025-09-16 11:22:01', 44, 'Khushi Memon', 'S5', 375928, '+918106178608'),
(47, 6, 17, 'GJ150786', '2025-09-25 14:52:00', '2025-09-17 00:11:00', 'Completed', '2025-09-16 14:52:29', 45, 'Khushi Memon', 'S1', 640605, '+918174539048'),
(49, 5, 5, 'jgq526562', '2025-09-17 15:39:00', '2025-09-17 18:39:00', 'Pending', NULL, NULL, 'saad sema', 'S5', NULL, '960133558'),
(50, 5, 18, 'GJ15AH27276', '2025-09-17 15:46:00', '2025-09-17 16:46:00', 'Pending', NULL, NULL, 'saad sema', 'S2', NULL, '9601235045'),
(51, 5, 18, 'GDR322', '2025-09-17 19:48:00', '2025-09-18 14:49:00', 'Pending', NULL, NULL, 'saad sema', 'S2', NULL, '3699947'),
(52, 5, 17, 'ah23ew124', '2025-09-17 16:05:00', '2025-09-17 19:05:00', 'Confirmed', '2025-09-17 15:05:54', 52, 'saad sema', 'S1', NULL, '8535888874'),
(53, 5, 20, 'GJ15AJ3527', '2025-09-17 18:00:00', '2025-09-19 16:59:00', 'Pending', '2025-09-17 16:04:06', 56, 'saad sema', 'Block A S4', 739585, '+919601253045'),
(54, 5, 20, 'GJ15AG3656', '2025-09-17 18:00:00', '2025-09-27 02:01:00', 'Pending', '2025-09-17 16:09:38', 57, 'saad sema', 'Block A S4', 855642, '+919601235045'),
(55, 10, 17, 'GJ157860', '2025-11-05 22:23:00', '2025-11-06 22:23:00', 'Pending', '2025-11-03 22:24:52', 58, 'Aziz Memon', '0', 169002, '+918140617860'),
(56, 11, 24, 'GJ157860', '2025-11-06 16:30:00', '2025-11-06 20:30:00', 'Pending', '2025-11-05 16:47:08', 59, 'zeenat shaikh', 'S10', 890925, '+912359874565'),
(57, 11, 18, 'GJ153456', '2025-11-08 12:00:00', '2025-11-09 11:00:00', 'Pending', '2025-11-05 16:56:15', 60, 'zeenat shaikh', 'S2', 594715, '+915317923945');

-- --------------------------------------------------------

--
-- Table structure for table `parking_slot`
--

CREATE TABLE `parking_slot` (
  `SlotID` int(11) NOT NULL,
  `Location` varchar(100) NOT NULL,
  `SlotNumber` varchar(20) NOT NULL,
  `RatePerHour` decimal(6,2) NOT NULL,
  `ExtraCharge` int(15) DEFAULT 50
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parking_slot`
--

INSERT INTO `parking_slot` (`SlotID`, `Location`, `SlotNumber`, `RatePerHour`, `ExtraCharge`) VALUES
(5, 'Block B', 'S5', 50.00, 60),
(8, 'Block C', 'S8', 50.00, 60),
(17, 'Block A', 'S1', 50.00, 60),
(18, 'Block A', 'S2', 50.00, 60),
(19, 'Block A', 'S3', 50.00, 80),
(20, 'Block A', 'S4', 50.00, 100),
(21, 'Block B', 'S6', 50.00, 70),
(22, 'Block B', 'S7', 50.00, 80),
(23, 'Block C', 'S9', 50.00, 70),
(24, 'Block C', 'S10', 50.00, 80),
(25, 'Block D', 'S11', 50.00, 60),
(26, 'Block D', 'S12', 50.00, 90),
(27, 'Block D', 'S13', 50.00, 100),
(28, 'Block E', 'S14', 50.00, 60),
(29, 'Block E', 'S15', 50.00, 70),
(30, 'Block E', 'S16', 50.00, 80),
(31, 'Block F', 'S17', 50.00, 100),
(32, 'Block F', 'S18', 50.00, 110),
(33, 'Block F', 'S19', 50.00, 120),
(34, 'Block G', 'S20', 50.00, 60),
(35, 'Block G', 'S21', 50.00, 70),
(36, 'Block G', 'S22', 50.00, 90),
(37, 'Block H', 'S23', 50.00, 100),
(38, 'Block H', 'S24', 50.00, 110),
(39, 'Block H', 'S25', 50.00, 120),
(40, 'Block I', 'S26', 50.00, 60),
(41, 'Block I', 'S27', 50.00, 80),
(42, 'Block I', 'S28', 50.00, 90),
(43, 'Block J', 'S29', 50.00, 100),
(44, 'Block J', 'S30', 50.00, 110);

-- --------------------------------------------------------

--
-- Table structure for table `payment_table`
--

CREATE TABLE `payment_table` (
  `PaymentID` int(11) NOT NULL,
  `BookingID` int(11) DEFAULT NULL,
  `UserID` int(11) NOT NULL,
  `Amount` decimal(8,2) NOT NULL,
  `PaymentTime` datetime DEFAULT NULL,
  `PaymentMethod` varchar(30) DEFAULT NULL,
  `Status` enum('Success','Failed','Pending') DEFAULT 'Success',
  `ExtraCharge` int(8) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_table`
--

INSERT INTO `payment_table` (`PaymentID`, `BookingID`, `UserID`, `Amount`, `PaymentTime`, `PaymentMethod`, `Status`, `ExtraCharge`) VALUES
(17, 19, 1, 25.00, '2025-08-13 13:07:05', 'Pay via UPI', 'Success', 0),
(18, 20, 1, 20.00, '2025-08-13 13:53:15', 'Pay via UPI', 'Success', 0),
(19, 21, 1, 25.00, '2025-08-13 14:49:26', 'Pay via UPI', 'Success', 0),
(20, 22, 1, 20.00, '2025-08-13 15:29:44', 'Pay via UPI', 'Success', 0),
(21, 23, 1, 60.00, '2025-08-13 15:33:48', 'Pay via UPI', 'Success', 0),
(22, 24, 1, 15.00, '2025-08-16 10:54:04', 'Pay via UPI', 'Success', 0),
(23, 25, 1, 15.00, '2025-08-16 11:48:30', 'Pay via UPI', 'Success', 0),
(24, 26, 1, 15.00, '2025-08-16 12:23:41', 'Pay via UPI', 'Success', NULL),
(25, 27, 1, 10375.00, '2025-08-16 12:39:25', 'Pay via UPI', 'Success', 450),
(26, 28, 1, 4065.00, '2025-08-19 15:37:54', 'Pay via UPI', 'Pending', 100),
(27, 29, 1, 25.00, '2025-08-23 21:37:18', 'Pay via UPI', 'Success', 0),
(28, 30, 1, 30.00, '2025-08-28 11:37:39', 'Pay via UPI', 'Success', NULL),
(29, 31, 1, 30.00, '2025-08-30 11:39:57', 'Pay via UPI', 'Success', NULL),
(30, 32, 1, 30.00, '2025-08-30 13:12:34', 'Pay via UPI', 'Success', NULL),
(31, 33, 5, 90.00, '2025-09-03 12:59:30', 'Pay via UPI', 'Pending', NULL),
(32, 34, 5, 30.00, '2025-09-14 10:59:39', 'Pay via UPI', 'Pending', 60),
(33, 35, 5, 90.00, '2025-09-15 21:58:12', 'Pay via UPI', 'Success', NULL),
(34, 36, 5, 90.00, '2025-09-15 21:58:12', 'Pay via UPI', 'Success', NULL),
(35, 38, 5, 90.00, '2025-09-15 21:58:12', 'Pay via UPI', 'Success', NULL),
(36, 37, 5, 90.00, '2025-09-15 21:58:12', 'Pay via UPI', 'Success', NULL),
(37, 39, 5, 90.00, '2025-09-15 21:58:13', 'Pay via UPI', 'Success', NULL),
(38, 40, 5, 90.00, '2025-09-15 21:58:13', 'Pay via UPI', 'Success', NULL),
(39, 41, 5, 90.00, '2025-09-15 21:58:13', 'Pay via UPI', 'Success', NULL),
(40, 42, 5, 90.00, '2025-09-15 21:58:13', 'Pay via UPI', 'Success', NULL),
(43, 45, 5, 30.00, '2025-09-15 21:59:20', 'Pay via UPI', 'Success', NULL),
(44, 46, 6, 210.00, '2025-09-16 11:22:01', 'Pay via UPI', 'Pending', 240),
(45, 47, 6, 60.00, '2025-09-16 14:52:29', 'Pay via UPI', 'Success', NULL),
(46, 46, 6, 60.00, '2025-09-16 23:30:18', 'UPI', 'Pending', 60),
(47, 46, 6, 60.00, '2025-09-16 23:31:12', 'UPI', 'Pending', 60),
(48, 46, 6, 60.00, '2025-09-16 23:37:14', 'UPI', 'Pending', 60),
(49, 46, 6, 60.00, '2025-09-16 23:44:18', 'UPI', 'Pending', 60),
(50, 51, 5, 0.00, '2025-09-17 14:49:26', 'UPI', 'Success', 0),
(51, NULL, 5, 160.00, '2025-09-17 15:02:56', 'UPI', '', 60),
(52, NULL, 5, 210.00, '2025-09-17 15:05:54', 'UPI', '', 60),
(53, NULL, 5, 200.00, '2025-09-17 15:30:10', 'UPI', '', 100),
(54, NULL, 5, 1260.00, '2025-09-17 15:45:02', 'UPI', '', 60),
(55, NULL, 5, 250.00, '2025-09-17 16:01:55', 'UPI', 'Success', 100),
(56, 53, 5, 5050.00, '2025-09-17 16:04:06', 'UPI', 'Success', NULL),
(57, 54, 5, 23230.00, '2025-09-17 16:09:38', 'UPI', 'Success', NULL),
(58, 55, 10, 1200.00, '2025-11-03 22:24:52', 'UPI', 'Success', 0),
(59, 56, 11, 200.00, '2025-11-05 16:47:08', 'UPI', 'Success', 0),
(60, 57, 11, 1150.00, '2025-11-05 16:56:15', 'UPI', 'Success', 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_table`
--

CREATE TABLE `user_table` (
  `UserID` int(11) NOT NULL,
  `Role` enum('User','Manager') NOT NULL DEFAULT 'User',
  `Name` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Password` varchar(30) NOT NULL,
  `Phone` varchar(20) DEFAULT NULL,
  `Status` enum('Active','Blocked') DEFAULT 'Active',
  `RegistrationDate` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_table`
--

INSERT INTO `user_table` (`UserID`, `Role`, `Name`, `Email`, `Password`, `Phone`, `Status`, `RegistrationDate`) VALUES
(1, 'User', 'John Doe', 'john@example.com', '', '1234567890', 'Blocked', '2025-08-04 15:34:47'),
(2, 'Manager', 'manager01', 'manager01@gmail.com', '1245268', '9601234045', 'Active', '0000-00-00 00:00:00'),
(4, 'Manager', 'manager02', 'emailManager02@gmail.com', '6582155', '9601235045', 'Active', '2025-09-01 12:22:40'),
(5, 'User', 'saad sema', 'saad@gmail.com', 'Saad1', '9601235045', 'Active', '2025-09-03 12:04:32'),
(6, 'User', 'Khushi Memon', 'khushi@gmail.com', 'khushi', '8140617860', 'Active', '2025-09-16 11:18:49'),
(9, 'User', 'Muskaan Memon', 'muskaan@gmail.com', 'muskaan', '7630278902', 'Active', '2025-09-18 23:36:56'),
(10, 'User', 'Aziz Memon', 'aziz@gmail.com', 'aziz', '9825161786', 'Active', '2025-11-05 16:41:26'),
(11, 'User', 'zeenat shaikh', 'zeenat@gmail.com', 'zeenat', '2369759456', 'Active', '2025-11-05 16:40:47');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `booking_history`
--
ALTER TABLE `booking_history`
  ADD PRIMARY KEY (`b_history_id`);

--
-- Indexes for table `booking_table`
--
ALTER TABLE `booking_table`
  ADD PRIMARY KEY (`BookingID`),
  ADD KEY `UserID` (`UserID`),
  ADD KEY `SlotID` (`SlotID`),
  ADD KEY `booking_table_ibfk_3` (`PaymentId`);

--
-- Indexes for table `parking_slot`
--
ALTER TABLE `parking_slot`
  ADD PRIMARY KEY (`SlotID`);

--
-- Indexes for table `payment_table`
--
ALTER TABLE `payment_table`
  ADD PRIMARY KEY (`PaymentID`),
  ADD KEY `BookingID` (`BookingID`),
  ADD KEY `UserID` (`UserID`);

--
-- Indexes for table `user_table`
--
ALTER TABLE `user_table`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `booking_history`
--
ALTER TABLE `booking_history`
  MODIFY `b_history_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `booking_table`
--
ALTER TABLE `booking_table`
  MODIFY `BookingID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT for table `parking_slot`
--
ALTER TABLE `parking_slot`
  MODIFY `SlotID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `payment_table`
--
ALTER TABLE `payment_table`
  MODIFY `PaymentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `user_table`
--
ALTER TABLE `user_table`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `booking_table`
--
ALTER TABLE `booking_table`
  ADD CONSTRAINT `booking_table_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `user_table` (`UserID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `booking_table_ibfk_2` FOREIGN KEY (`UserID`) REFERENCES `user_table` (`UserID`),
  ADD CONSTRAINT `booking_table_ibfk_3` FOREIGN KEY (`PaymentId`) REFERENCES `payment_table` (`PaymentID`),
  ADD CONSTRAINT `booking_table_ibfk_4` FOREIGN KEY (`SlotID`) REFERENCES `parking_slot` (`SlotID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
