-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 29, 2026 at 09:30 AM
-- Server version: 8.4.3
-- PHP Version: 8.5.5

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `paw_space`
--

-- --------------------------------------------------------

--
-- Table structure for table `add_ons`
--

CREATE TABLE `add_ons` (
  `id` int NOT NULL,
  `type` enum('grooming','hotel') NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `add_ons`
--

INSERT INTO `add_ons` (`id`, `type`, `name`, `price`, `created_at`) VALUES
(1, 'grooming', 'Premium vegan dog bath bubble', 70000.00, '2026-11-28 14:01:59'),
(2, 'grooming', 'Aromatic bath salt', 40000.00, '2026-11-28 14:01:59'),
(3, 'grooming', 'Tropical facial spa (passionfruit fa...', 100000.00, '2026-11-28 14:01:59'),
(4, 'grooming', 'Blooming soak ( milk & flower bath )', 130000.00, '2026-11-28 14:01:59'),
(5, 'hotel', 'Cat nip & climbing lounge', 60000.00, '2026-11-28 14:01:59'),
(6, 'hotel', 'Calming smart-bed pad', 90000.00, '2026-11-28 14:01:59'),
(7, 'hotel', 'Private pool', 50000.00, '2026-11-28 14:01:59');

-- --------------------------------------------------------

--
-- Table structure for table `booking_add_ons`
--

CREATE TABLE `booking_add_ons` (
  `id` int NOT NULL,
  `booking_type` enum('grooming','hotel') NOT NULL,
  `booking_id` int NOT NULL,
  `add_on_id` int NOT NULL,
  `price` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `booking_add_ons`
--

INSERT INTO `booking_add_ons` (`id`, `booking_type`, `booking_id`, `add_on_id`, `price`) VALUES
(1, 'grooming', 3, 1, 70000.00),
(2, 'grooming', 3, 2, 40000.00),
(3, 'grooming', 3, 3, 100000.00),
(4, 'grooming', 3, 4, 130000.00),
(5, 'hotel', 3, 5, 60000.00),
(6, 'hotel', 3, 6, 90000.00),
(7, 'hotel', 3, 7, 50000.00);

-- --------------------------------------------------------

--
-- Table structure for table `calendar_reminders`
--

CREATE TABLE `calendar_reminders` (
  `reminder_id` int NOT NULL,
  `user_id` int NOT NULL,
  `reference_type` enum('appointment','booking') NOT NULL,
  `reference_id` int NOT NULL COMMENT 'Merujuk ke appointment_id atau booking_id',
  `reminder_datetime` datetime NOT NULL,
  `is_active` tinyint(1) DEFAULT '1' COMMENT '1 = active, 0 = disabled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `calendar_reminders`
--

INSERT INTO `calendar_reminders` (`reminder_id`, `user_id`, `reference_type`, `reference_id`, `reminder_datetime`, `is_active`) VALUES
(1, 1, 'appointment', 1, '2026-01-02 11:00:00', 1),
(2, 1, 'booking', 1, '2026-01-14 17:00:00', 1),
(3, 1, 'appointment', 2, '2026-04-03 14:00:00', 1),
(4, 1, 'appointment', 3, '2026-11-11 09:00:00', 1),
(5, 1, 'booking', 3, '2026-12-02 09:00:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `grooming_bookings`
--

CREATE TABLE `grooming_bookings` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `pet_id` int DEFAULT NULL,
  `stylist_id` int DEFAULT NULL,
  `package_id` int NOT NULL,
  `addons_count` int NOT NULL DEFAULT '0',
  `pet_type` enum('dog','cat') NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `status` enum('scheduled','completed','cancelled') DEFAULT 'scheduled',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `grooming_bookings`
--

INSERT INTO `grooming_bookings` (`id`, `user_id`, `pet_id`, `stylist_id`, `package_id`, `addons_count`, `pet_type`, `appointment_date`, `appointment_time`, `end_time`, `total_amount`, `payment_method`, `status`, `created_at`) VALUES
(1, 1, 1, NULL, 1, 0, 'cat', '2026-01-02', '13:00:00', '14:00:00', 60000.00, 'Qris', 'scheduled', '2026-11-28 13:44:58'),
(2, 1, 1, NULL, 1, 0, 'cat', '2026-04-03', '16:00:00', '17:00:00', 60000.00, 'Qris', 'scheduled', '2026-11-28 13:44:58'),
(3, 1, 1, 3, 1, 4, 'cat', '2026-11-12', '09:00:00', '09:45:00', 428000.00, 'Qris', 'scheduled', '2026-11-28 14:05:03');

-- --------------------------------------------------------

--
-- Table structure for table `grooming_packages`
--

CREATE TABLE `grooming_packages` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text,
  `pet_type` enum('dog','cat','both') NOT NULL DEFAULT 'both',
  `duration_minutes` int NOT NULL DEFAULT '60',
  `price` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `items` json DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `grooming_packages`
--

INSERT INTO `grooming_packages` (`id`, `name`, `description`, `pet_type`, `duration_minutes`, `price`, `created_at`, `items`) VALUES
(1, 'Gentle Feline Bath & Brush', 'A stress-free, quiet bath ideal for short-haired cats needing coat refreshment and shed control.', 'cat', 45, 60000.00, '2026-11-28 13:44:58', '[\"Cat-safe hypoallergenic shampoo bath\", \"Quiet blow-dry & soft coat brushing\", \"Claw clipping & soft paw wipe\", \"Gentle ear canal & eye cleaning\"]'),
(2, 'Essential Bath & Brush', 'Ideal for short coats needing deep coat cleansing, nail maintenance, and fresh scent.', 'dog', 60, 55000.00, '2026-11-28 14:01:59', '[\"Organic hypoallergenic shampoo bath\", \"Gentle blow-dry & thorough coat brushing\", \"Nail clipping & ear canal cleaning\", \"Signature blueberry scent spritz\"]'),
(3, 'Full Style & Breed Trim', 'Ideal for medium to long coats requiring complete styling, precision haircut, and total coat makeover.', 'dog', 90, 135000.00, '2026-11-28 14:01:59', '[\"Hydro-massage bath & deep conditioning\", \"Gentle blow-dry & dematting / brush-out\", \"Nail trimming & paw pad shaving\", \"Full-body haircut or breed-standard trim\"]'),
(4, 'Sanitary & Express Pamper', 'A quick, waterless, low-stress maintenance session tailored for sensitive or bath-averse felines.', 'cat', 30, 45000.00, '2026-11-28 14:01:59', '[\"No-rinse waterless foam cleansing bath\", \"Sanitary area & paw pad hair trim\", \"Gentle claw trimming\", \"Soft coat comb-through & shed removal\"]');

-- --------------------------------------------------------

--
-- Table structure for table `hotel_bookings`
--

CREATE TABLE `hotel_bookings` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `pet_id` int DEFAULT NULL,
  `room_id` int NOT NULL,
  `addons_count` int NOT NULL DEFAULT '0',
  `pet_type` enum('dog','cat') NOT NULL,
  `check_in_date` date NOT NULL,
  `check_out_date` date NOT NULL,
  `accommodation_fee` decimal(12,2) NOT NULL,
  `service_fee` decimal(12,2) NOT NULL DEFAULT '20000.00',
  `taxes` decimal(12,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `status` enum('active','completed','cancelled') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `duration_nights` int GENERATED ALWAYS AS ((to_days(`check_out_date`) - to_days(`check_in_date`))) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `hotel_bookings`
--

INSERT INTO `hotel_bookings` (`id`, `user_id`, `pet_id`, `room_id`, `addons_count`, `pet_type`, `check_in_date`, `check_out_date`, `accommodation_fee`, `service_fee`, `taxes`, `total_amount`, `payment_method`, `status`, `created_at`) VALUES
(1, 1, 1, 1, 0, 'cat', '2026-01-14', '2026-01-18', 800000.00, 20000.00, 80000.00, 900000.00, 'Qris', 'active', '2026-11-28 13:44:58'),
(2, 1, 1, 1, 0, 'cat', '2026-10-02', '2026-10-06', 800000.00, 20000.00, 80000.00, 900000.00, 'Qris', 'active', '2026-11-28 13:44:58'),
(3, 1, 1, 3, 3, 'dog', '2026-12-03', '2026-12-06', 600000.00, 20000.00, 8000.00, 828000.00, 'Qris', 'active', '2026-11-28 14:10:57');

-- --------------------------------------------------------

--
-- Table structure for table `hotel_rooms`
--

CREATE TABLE `hotel_rooms` (
  `id` int NOT NULL,
  `type` enum('grooming','hotel') NOT NULL,
  `name` varchar(150) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `capacity` int DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `hotel_rooms`
--

INSERT INTO `hotel_rooms` (`id`, `type`, `name`, `price`, `capacity`, `created_at`) VALUES
(1, 'hotel', 'Deluxe Room', 200000.00, 1, '2026-11-28 13:44:58'),
(2, 'hotel', 'Executive Room', 300000.00, 1, '2026-11-28 14:01:59'),
(3, 'hotel', 'Suite Room', 200000.00, 1, '2026-11-28 14:01:59');

-- --------------------------------------------------------

--
-- Table structure for table `pets`
--

CREATE TABLE `pets` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `birth_date` date DEFAULT NULL,
  `pet_type` enum('cat','dog') NOT NULL,
  `size_category` varchar(50) DEFAULT NULL,
  `allergies` json DEFAULT NULL,
  `photo_url` varchar(255) DEFAULT 'default_pet.png',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pets`
--

INSERT INTO `pets` (`id`, `user_id`, `name`, `birth_date`, `pet_type`, `size_category`, `allergies`, `photo_url`, `created_at`) VALUES
(1, 1, 'Winny', '2023-02-10', 'cat', 'Small (< 5kg)', '[\"Nuts\", \"Alcohol wipes\"]', 'profile-pet.jpg', '2026-11-28 13:44:58');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(50) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `stock` int NOT NULL DEFAULT '0',
  `image_url` varchar(255) DEFAULT NULL,
  `create_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `featured` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `category`, `price`, `stock`, `image_url`, `create_at`, `updated_at`, `featured`) VALUES
(1, 'Grain & Green Pea Pate Recipe 3 oz', 'Cat Wet Recipe', 70000.00, 50, 'purchase-1.jpg', '2026-11-28 13:44:58', '2026-11-28 13:44:58', 0),
(2, 'Grain Free Chicken & Green Pea Formula', 'Cat Dry Recipe', 150000.00, 50, 'purchase-2.jpg', '2026-11-28 13:44:58', '2026-11-28 13:44:58', 0),
(3, 'Grain Free Green Pea & Duck Cat Food', 'Cat Dry Recipe', 154000.00, 50, 'purchase-3.jpg', '2026-11-28 13:44:58', '2026-11-28 13:44:58', 0),
(4, 'Lamb & Brown Rice Puppy Recipe', 'Dry dog food', 150000.00, 49, 'product-1.jpg', '2026-11-29 00:24:13', '2026-11-29 00:27:40', 1),
(5, 'Cat Pate Variety Pack', 'Wet cat food', 200000.00, 50, 'product-2.jpg', '2026-11-29 00:24:13', '2026-11-29 00:24:13', 1),
(6, 'Yo-Gut Bites with Oats', 'Dog treats', 85000.00, 50, 'product-3.jpg', '2026-11-29 00:24:13', '2026-11-29 00:24:13', 1),
(7, 'Grain Free Salmon Cat Food', 'Dry cat food', 180000.00, 50, 'product-4.jpg', '2026-11-29 00:24:13', '2026-11-29 00:24:13', 1),
(8, 'Chicken & Green Pea Pate', 'Wet cat food', 92000.00, 49, 'cart-2.jpg', '2026-11-29 00:24:13', '2026-11-29 00:27:40', 0),
(9, 'Sweet Potato & Salmon Small Breed Cup Recipe', 'Wet dog food', 65000.00, 49, 'cart-3.jpg', '2026-11-29 00:24:13', '2026-11-29 00:27:40', 0),
(10, 'Beef & Brown Rice Recipe', 'Dry dog food', 170000.00, 49, 'cart-4.jpg', '2026-11-29 00:24:13', '2026-11-29 00:27:40', 0);

-- --------------------------------------------------------

--
-- Table structure for table `product_orders`
--

CREATE TABLE `product_orders` (
  `id` int NOT NULL,
  `order_code` varchar(30) NOT NULL,
  `user_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `subtotal` decimal(12,2) NOT NULL,
  `tax` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `status` enum('pending','shipped','completed') DEFAULT 'pending',
  `order_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `product_orders`
--

INSERT INTO `product_orders` (`id`, `order_code`, `user_id`, `product_id`, `quantity`, `subtotal`, `tax`, `total_amount`, `payment_method`, `status`, `order_date`, `created_at`) VALUES
(1, '#198-APC', 1, 1, 1, 70000.00, 0.00, 70000.00, 'Qris', 'shipped', '2026-04-07', '2026-11-28 13:44:58'),
(2, '#222-APC', 1, 2, 1, 150000.00, 0.00, 150000.00, 'Qris', 'completed', '2026-02-28', '2026-11-28 13:44:58'),
(3, '#025-APC', 1, 3, 1, 154000.00, 0.00, 154000.00, 'Qris', 'completed', '2026-01-01', '2026-11-28 13:44:58'),
(4, '#304-APC', 1, 4, 1, 150000.00, 0.00, 150000.00, 'Qris', 'pending', '2026-11-29', '2026-11-29 00:27:40'),
(5, '#716-APC', 1, 8, 1, 92000.00, 0.00, 92000.00, 'Qris', 'pending', '2026-11-29', '2026-11-29 00:27:40'),
(6, '#587-APC', 1, 9, 1, 65000.00, 0.00, 65000.00, 'Qris', 'pending', '2026-11-29', '2026-11-29 00:27:40'),
(7, '#130-APC', 1, 10, 1, 170000.00, 0.00, 170000.00, 'Qris', 'pending', '2026-11-29', '2026-11-29 00:27:40');

-- --------------------------------------------------------

--
-- Table structure for table `product_order_items`
--

CREATE TABLE `product_order_items` (
  `id` int NOT NULL,
  `order_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `product_order_items`
--

INSERT INTO `product_order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(1, 4, 4, 1, 150000.00),
(2, 5, 8, 1, 92000.00),
(3, 6, 9, 1, 65000.00),
(4, 7, 10, 1, 170000.00);

-- --------------------------------------------------------

--
-- Table structure for table `stylists`
--

CREATE TABLE `stylists` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `specialty` varchar(100) DEFAULT NULL,
  `rating` decimal(2,1) DEFAULT '0.0',
  `reviews_count` int DEFAULT '0',
  `photo_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `stylists`
--

INSERT INTO `stylists` (`id`, `name`, `specialty`, `rating`, `reviews_count`, `photo_url`, `created_at`) VALUES
(1, 'Ellie Rhodes', 'Dog & Cat Specialist', 4.9, 100, 'stylist-1', '2026-11-28 14:01:59'),
(2, 'Cody Wilson', 'Senior Breed Stylist', 5.0, 207, 'stylist-2', '2026-11-28 14:01:59'),
(3, 'Samantha Lynn', 'De-shedding Expert', 4.8, 0, 'stylist-3', '2026-11-28 14:01:59'),
(4, 'Sofia Reyes', 'Cat Grooming Specialist', 4.8, 0, 'stylist-4', '2026-11-28 14:01:59'),
(5, 'Mateo Gomez', 'Exotics & Show Prep', 4.9, 0, 'stylist-5', '2026-11-28 14:01:59'),
(6, 'Lucas Tan', 'Creative Styling', 4.7, 0, 'stylist-6', '2026-11-28 14:01:59');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `home_address` text,
  `avatar_url` varchar(255) DEFAULT 'default_user.png',
  `role` enum('admin','client') NOT NULL DEFAULT 'client',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `phone_number`, `home_address`, `avatar_url`, `role`, `created_at`, `updated_at`) VALUES
(1, 'Jimmy', 'jimmy@gmail.com', '$2y$12$AMnWqnWTzkgtNL/HDMzAjesomCVulPcpDXymKSMPe0JH.WVsO4vrG', '0877-3456-0011', 'Jl.Redroad Komp.Dior No.8B', 'profile-user.jpg', 'admin', '2026-11-28 13:44:58', '2026-11-29 00:39:16'),
(2, 'Adyanto', 'adyanto@gmail.com', '$2y$12$CZp8qmKXUbhamKiVvjb9lOgcT67xmmWVEBiKDdvYoOlqa5LrRDXdu', '08123456789', 'Sutoyo', 'default_user.png', 'client', '2026-11-29 00:47:47', '2026-11-29 00:48:56');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `add_ons`
--
ALTER TABLE `add_ons`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `booking_add_ons`
--
ALTER TABLE `booking_add_ons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `add_on_id` (`add_on_id`);

--
-- Indexes for table `calendar_reminders`
--
ALTER TABLE `calendar_reminders`
  ADD PRIMARY KEY (`reminder_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `grooming_bookings`
--
ALTER TABLE `grooming_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `stylist_id` (`stylist_id`),
  ADD KEY `package_id` (`package_id`),
  ADD KEY `fk_grooming_pet` (`pet_id`);

--
-- Indexes for table `grooming_packages`
--
ALTER TABLE `grooming_packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hotel_bookings`
--
ALTER TABLE `hotel_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `fk_hotel_pet` (`pet_id`);

--
-- Indexes for table `hotel_rooms`
--
ALTER TABLE `hotel_rooms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pets`
--
ALTER TABLE `pets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_orders`
--
ALTER TABLE `product_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_orders_product` (`product_id`);

--
-- Indexes for table `product_order_items`
--
ALTER TABLE `product_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `stylists`
--
ALTER TABLE `stylists`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `add_ons`
--
ALTER TABLE `add_ons`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `booking_add_ons`
--
ALTER TABLE `booking_add_ons`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `calendar_reminders`
--
ALTER TABLE `calendar_reminders`
  MODIFY `reminder_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `grooming_bookings`
--
ALTER TABLE `grooming_bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `grooming_packages`
--
ALTER TABLE `grooming_packages`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `hotel_bookings`
--
ALTER TABLE `hotel_bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `hotel_rooms`
--
ALTER TABLE `hotel_rooms`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pets`
--
ALTER TABLE `pets`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `product_orders`
--
ALTER TABLE `product_orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `product_order_items`
--
ALTER TABLE `product_order_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `stylists`
--
ALTER TABLE `stylists`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `booking_add_ons`
--
ALTER TABLE `booking_add_ons`
  ADD CONSTRAINT `booking_add_ons_ibfk_1` FOREIGN KEY (`add_on_id`) REFERENCES `add_ons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `calendar_reminders`
--
ALTER TABLE `calendar_reminders`
  ADD CONSTRAINT `calendar_reminders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `carts_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `grooming_bookings`
--
ALTER TABLE `grooming_bookings`
  ADD CONSTRAINT `fk_grooming_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `grooming_bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grooming_bookings_ibfk_2` FOREIGN KEY (`stylist_id`) REFERENCES `stylists` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `grooming_bookings_ibfk_3` FOREIGN KEY (`package_id`) REFERENCES `grooming_packages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `hotel_bookings`
--
ALTER TABLE `hotel_bookings`
  ADD CONSTRAINT `fk_hotel_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `hotel_bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `hotel_bookings_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `hotel_rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pets`
--
ALTER TABLE `pets`
  ADD CONSTRAINT `pets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_orders`
--
ALTER TABLE `product_orders`
  ADD CONSTRAINT `fk_orders_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `product_orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_order_items`
--
ALTER TABLE `product_order_items`
  ADD CONSTRAINT `product_order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `product_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
