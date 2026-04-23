-- phpMyAdmin SQL Dump
-- Database: `fortress`

CREATE DATABASE IF NOT EXISTS `fortress` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `fortress`;

-- Table structure for table `categories`
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `categories`
INSERT INTO `categories` (`id`, `name`, `description`, `image_url`) VALUES
(1, 'Electronics', 'Latest tech gadgets and devices.', 'https://images.unsplash.com/photo-1498049794561-7780e7231661?w=600&q=80'),
(2, 'Apparel', 'Stylish clothing for every occasion.', 'https://images.unsplash.com/photo-1445205170230-053b83016050?w=600&q=80'),
(3, 'Home & Garden', 'Furniture and decor for your living space.', 'https://images.unsplash.com/photo-1484101403633-562f891dc89a?w=600&q=80'),
(4, 'Sports & Outdoors', 'Gear up for your next adventure.', 'https://images.unsplash.com/photo-1517649763962-0c623066013b?w=600&q=80');

-- Table structure for table `products`
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `image_url` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `products`
INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `price`, `stock_quantity`, `image_url`, `is_featured`) VALUES
(1, 1, 'Quantum X Pro Smartphone', 'Experience next-level performance.', '899.99', 50, 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=600&q=80', 1),
(2, 1, 'Aura Noise-Canceling Headphones', 'Immerse yourself in crystal-clear audio.', '249.50', 120, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&q=80', 1),
(3, 2, 'Urban Explorer Jacket', 'Stay warm and stylish in any weather condition.', '129.00', 75, 'https://images.unsplash.com/photo-1551028719-0c1bd4141bd4?w=600&q=80', 1),
(4, 3, 'Minimalist Ceramic Vase', 'Add a touch of elegance to your home decor.', '45.00', 30, 'https://images.unsplash.com/photo-1578500494198-246f612d3b3d?w=600&q=80', 0),
(5, 4, 'Summit Trekking Backpack', 'Durable and spacious backpack for outdoor adventures.', '85.00', 60, 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=600&q=80', 1),
(6, 1, 'Nova Smartwatch Series 5', 'Track your fitness and stay connected on the go.', '199.99', 85, 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=600&q=80', 1),
(7, 2, 'Classic Leather Boots', 'Timeless design and premium comfort for everyday wear.', '150.00', 40, 'https://images.unsplash.com/photo-1520639888713-7851133b1ed0?w=600&q=80', 0),
(8, 3, 'Ergonomic Office Chair', 'Support your posture during long work hours.', '299.00', 25, 'https://images.unsplash.com/photo-1505843490538-5133c6c7d0e1?w=600&q=80', 1);

-- Table structure for table `users`
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `profile_pic` varchar(255) DEFAULT NULL,
  `role` enum('customer','admin') DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `users`
INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `password_hash`, `profile_pic`, `role`) VALUES
(1, 'Admin', 'User', 'admin@fortress.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 'admin');

-- Table structure for table `cart`
CREATE TABLE `cart` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `product_specifications`
CREATE TABLE IF NOT EXISTS `product_specifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `spec_name` varchar(100) NOT NULL,
  `spec_value` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `product_specifications`
INSERT INTO `product_specifications` (`product_id`, `spec_name`, `spec_value`) VALUES
(1, 'Display', '6.7" OLED, 120Hz'),
(1, 'Processor', 'Snapdragon 9 Gen 3'),
(1, 'Battery', '5000 mAh, 100W Fast Charge'),
(2, 'Battery Life', 'Up to 40 Hours'),
(2, 'Connectivity', 'Bluetooth 5.3'),
(3, 'Material', 'Water-resistant GORE-TEX'),
(8, 'Material', 'Breathable Mesh & Aluminum Frame'),
(8, 'Adjustability', '3D Armrests, Lumbar Support');

-- Table structure for table `newsletter`
CREATE TABLE IF NOT EXISTS `newsletter` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `subscribed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- UPDATES FOR VERSION 2.0 --

-- Auth & Security Extensions
ALTER TABLE `users` 
  ADD COLUMN `is_verified` TINYINT(1) DEFAULT 0,
  ADD COLUMN `verification_token` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `reset_token` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `reset_expires` DATETIME DEFAULT NULL;

-- Order Lifecycle & Payments Extensions
ALTER TABLE `orders` 
  MODIFY COLUMN `status` ENUM('pending', 'approved', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
  ADD COLUMN `payment_method` ENUM('cod', 'razorpay') DEFAULT 'cod',
  ADD COLUMN `payment_status` ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
  ADD COLUMN `transaction_id` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `approved_at` TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN `shipped_at` TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN `delivered_at` TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN `cancelled_at` TIMESTAMP NULL DEFAULT NULL;

-- Reviews System
CREATE TABLE IF NOT EXISTS `reviews` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) NOT NULL,
    `product_id` INT(11) NOT NULL,
    `rating` INT(1) NOT NULL,0
    `comment` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `product_images`
CREATE TABLE IF NOT EXISTS `product_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
