-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 04, 2025 at 07:08 PM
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
-- Database: `mulika_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `buyer_id`, `total_price`, `created_at`) VALUES
(1, 8, 4000.00, '2025-10-02 15:49:37');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `stock_id` int(11) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `stock_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 5, 2.00, 2000.00, 4000.00);

-- --------------------------------------------------------

--
-- Table structure for table `stock`
--

CREATE TABLE `stock` (
  `id` int(11) NOT NULL,
  `farmer_id` int(11) NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit` varchar(20) NOT NULL,
  `price_per_unit` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock`
--

INSERT INTO `stock` (`id`, `farmer_id`, `product_name`, `quantity`, `unit`, `price_per_unit`, `created_at`) VALUES
(1, 2, 'Maize', 1000.00, 'kg', 50.00, '2025-10-02 15:40:25'),
(2, 2, 'Beans', 500.00, 'kg', 120.00, '2025-10-02 15:40:25'),
(3, 3, 'Tomatoes', 200.00, 'kg', 80.00, '2025-10-02 15:40:25'),
(4, 3, 'Milk', 300.00, 'liters', 60.00, '2025-10-02 15:40:25'),
(5, 7, 'rice', 18.00, 'kg', 2000.00, '2025-10-02 15:45:40');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Farmer','Buyer','Admin') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `phone_number`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Admin User', '0700000000', 'admin@mulika.com', '$2y$10$8X0GK9Y9y9K2K9X9K9X9OO9K9X9K9X9K9X9K9X9K9X9K9X9K9X9K9', 'Admin', '2025-10-02 15:40:25'),
(2, 'John Farmer', '0711111111', 'john@farmer.com', '$2y$10$8X0GK9Y9y9K2K9X9K9X9OO9K9X9K9X9K9X9K9X9K9X9K9X9K9X9K9', 'Farmer', '2025-10-02 15:40:25'),
(3, 'Mary Farmer', '0722222222', 'mary@farmer.com', '$2y$10$8X0GK9Y9y9K2K9X9K9X9OO9K9X9K9X9K9X9K9X9K9X9K9X9K9X9K9', 'Farmer', '2025-10-02 15:40:25'),
(5, 'Peter Buyer', '0733333333', 'peter@buyer.com', '$2y$10$8X0GK9Y9y9K2K9X9K9X9OO9K9X9K9X9K9X9K9X9K9X9K9X9K9X9K9', 'Buyer', '2025-10-02 15:40:25'),
(6, 'Sarah Buyer', '0744444444', 'sarah@buyer.com', '$2y$10$8X0GK9Y9y9K2K9X9K9X9OO9K9X9K9X9K9X9K9X9K9X9K9X9K9X9K9', 'Buyer', '2025-10-02 15:40:25'),
(7, 'UWITUZE Nadine', '0790899801', 'unadine02@gmail.com', '$2y$10$HWbMBlzHEFOfuVd75svDD.RrJPdhbT3MyNU8cd4tZh00JOwquGsOu', 'Farmer', '2025-10-02 15:44:42'),
(8, 'UWITUZE Nadine', '0790899802', 'unadine02@gmail.com', '$2y$10$UQVA4XpS7./PR1t3zhP.Fu/Hu1ecipY4bQCF/YkiCMUrA3I7JO43.', 'Buyer', '2025-10-02 15:48:30'),
(9, 'UWITUZE Nadine', '0790899803', 'unadine02@gmail.com', '$2y$10$0e5NVfMkgYzEsP8PF185ru4HuLKKiGhbDnswrMFJaJVtiGqEJcVhO', 'Admin', '2025-10-02 17:35:24');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `buyer_id` (`buyer_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `stock_id` (`stock_id`);

--
-- Indexes for table `stock`
--
ALTER TABLE `stock`
  ADD PRIMARY KEY (`id`),
  ADD KEY `farmer_id` (`farmer_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `phone_number` (`phone_number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `stock`
--
ALTER TABLE `stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`stock_id`) REFERENCES `stock` (`id`);

--
-- Constraints for table `stock`
--
ALTER TABLE `stock`
  ADD CONSTRAINT `stock_ibfk_1` FOREIGN KEY (`farmer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
