-- DATABASE SETUP
CREATE DATABASE IF NOT EXISTS `MLG_HRS_final1`;
USE `MLG_HRS_final1`;

-- Disable foreign key checks for clean reset
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `room_status_logs`; 
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `room_images`;      
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `notifications`;   
DROP TABLE IF EXISTS `messages`;        
SET FOREIGN_KEY_CHECKS = 1;

-- 1. USERS TABLE (Modified to include phone/profile updates)
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100), -- Added for notifications
  `phone` varchar(20),  -- Added for contact
  `role` enum('guest','receptionist','admin') NOT NULL DEFAULT 'guest',
  `profile_image` varchar(255) DEFAULT 'default_profile.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. ROOMS TABLE (Expanded for management)
CREATE TABLE `rooms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_number` varchar(20) NOT NULL, -- Unique room identifier (e.g., "101")
  `type` varchar(50) NOT NULL,        -- e.g., "Deluxe Suite"
  `description` text,
  `price` decimal(10,2) NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 2,
  `current_status` enum('available','occupied','cleaning','maintenance') NOT NULL DEFAULT 'available',
  PRIMARY KEY (`id`),
  UNIQUE KEY `room_number` (`room_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO rooms (room_number, type, description, price, capacity, current_status) VALUES
('101', 'Single', 'A cozy single room perfect for solo travelers, offering a peaceful environment and essential amenities for a comfortable stay.', 1200.00, 1, 'available'),
('102', 'Single', 'A well-furnished single room with soft bedding and a relaxing ambiance ideal for students, workers, and backpackers.', 1250.00, 1, 'available'),
('103', 'Single', 'A compact yet modern single room designed for guests who prefer privacy and simplicity while traveling.', 1180.00, 1, 'available'),
('104', 'Single', 'A budget-friendly single room currently under maintenance, known for its quiet atmosphere and functional layout.', 1100.00, 1, 'available'),
('105', 'Single', 'A refreshing and neatly arranged single room offering comfort, convenience, and a peaceful stay.', 1300.00, 1, 'available'),

('201', 'Double', 'A bright and comfortable double room ideal for couples or two guests, equipped with two soft beds and essential amenities.', 1850.00, 2, 'available'),
('202', 'Double', 'A spacious and stylish double room that provides a warm and home-like atmosphere for travelers.', 1900.00, 2, 'available'),
('203', 'Double', 'A clean double room currently undergoing housekeeping to ensure guests enjoy a fresh and pleasant stay.', 1880.00, 2, 'available'),
('204', 'Double', 'A well-designed double room furnished with modern décor and practical features for a comfortable stay.', 1950.00, 2, 'available'),
('205', 'Double', 'A cozy double room with simple yet inviting interiors, perfect for guests looking for comfort at an affordable price.', 1820.00, 2, 'available'),

('301', 'Deluxe', 'A spacious deluxe room offering elegant décor, premium bedding, and enhanced amenities for a more luxurious stay.', 2500.00, 3, 'available'),
('302', 'Deluxe', 'A tastefully decorated deluxe room that provides comfort and sophistication for guests seeking more than the basics.', 2600.00, 3, 'available'),
('303', 'Deluxe', 'A premium deluxe room undergoing cleaning to maintain high-quality standards in comfort and style.', 2550.00, 3, 'available'),
('304', 'Deluxe', 'A modern deluxe room perfect for small families or groups, offering added space and improved comfort.', 2700.00, 3, 'available'),
('305', 'Deluxe', 'A beautifully arranged deluxe accommodation featuring contemporary designs and a relaxing ambiance.', 2800.00, 3, 'available'),

('401', 'Suite', 'A luxurious suite with a separate lounge area, premium furniture, and a serene atmosphere ideal for long-term stays.', 3500.00, 4, 'available'),
('402', 'Suite', 'A high-end suite designed for guests wanting exceptional comfort and privacy, complete with upgraded facilities.', 3600.00, 4, 'available'),
('403', 'Suite', 'A spacious and refined suite offering excellent amenities and an elegant living space.', 3700.00, 4, 'available'),
('404', 'Suite', 'A premium suite currently under maintenance to ensure it remains in pristine and fully functional condition.', 3550.00, 4, 'available'),
('405', 'Suite', 'A classy suite with warm lighting, plush furnishings, and a relaxing environment suitable for business or leisure.', 3450.00, 4, 'available'),

('501', 'Family', 'A large and comfortable family room designed for groups, offering generous space and a home-like atmosphere.', 3000.00, 5, 'available'),
('502', 'Family', 'A spacious family room ideal for group travelers, featuring multiple beds and ample room for movement.', 3100.00, 5, 'available'),
('503', 'Family', 'A welcoming family room currently being cleaned to ensure freshness and comfort for incoming guests.', 3050.00, 5, 'available'),
('504', 'Family', 'A versatile family room offering great value with modern amenities and plenty of sleeping space.', 3200.00, 5, 'available'),
('505', 'Family', 'A bright and accommodating family room designed for comfort and convenience during family trips.', 3300.00, 5, 'available'),

('601', 'Premium', 'An exclusive premium suite offering top-tier luxury, refined interiors, and exceptional comfort for VIP guests.', 5000.00, 6, 'available'),
('602', 'Premium', 'A high-class premium suite for guests seeking grand living space and sophisticated hotel accommodation.', 5200.00, 6, 'available'),
('603', 'Premium', 'A magnificent premium suite currently undergoing cleaning to maintain its luxurious standard.', 5100.00, 6, 'available'),
('604', 'Premium', 'A modern premium suite combining elegance and spacious interiors to provide maximum comfort.', 5300.00, 6, 'available'),
('605', 'Premium', 'A top-level premium suite crafted with attention to detail, ensuring a prestigious and relaxing stay.', 5400.00, 6, 'available');


-- 3. ROOM IMAGES (To support multiple images per room)
CREATE TABLE `room_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. RESERVATIONS TABLE
CREATE TABLE `reservations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11), -- Nullable for walk-in guests/deleted users
  `room_id` int(11) NOT NULL,
  `check_in_date` date NOT NULL,
  `check_out_date` date NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','checked-in','checked-out','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `room_id` (`room_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. ROOM STATUS LOGS (For tracking housekeeping/maintenance history)
CREATE TABLE `room_status_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_id` int(11) NOT NULL,
  `old_status` varchar(50),
  `new_status` varchar(50) NOT NULL,
  `changed_by` int(11) NOT NULL, -- User ID of staff
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. PAYMENTS (Placeholder for Stripe/Cash)
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reservation_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL, -- e.g., 'Credit Card', 'Cash'
  `transaction_ref` varchar(100),        -- Stripe ID or Receipt No.
  `status` varchar(20) NOT NULL DEFAULT 'completed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `payments` 
ADD COLUMN `refund_status` ENUM('none', 'requested', 'completed') NOT NULL DEFAULT 'none' 
AFTER `status`;


CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `type` enum('info','warning','alert','success') NOT NULL DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reservation_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL,
  `comment` text,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reservation_id` (`reservation_id`),
  FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read') NOT NULL DEFAULT 'unread',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `sender_id` (`sender_id`),
  KEY `receiver_id` (`receiver_id`),
  CONSTRAINT `messages_sender_fk` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_receiver_fk` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

