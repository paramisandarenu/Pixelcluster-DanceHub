-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 30, 2026 at 08:21 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dancehub_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `username`, `password_hash`, `created_at`) VALUES
(1, 'admin', '$2y$10$LxlOK/zBOhz3caDte7LRZeTQyqj9iMZIfUkca7ADx3CWf0MWlVMTi', '2026-11-29 06:52:51');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `dance_style` varchar(100) NOT NULL,
  `teacher` varchar(100) NOT NULL,
  `preferred_date` date NOT NULL,
  `message` text DEFAULT NULL,
  `booking_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`booking_id`, `full_name`, `email`, `phone`, `dance_style`, `teacher`, `preferred_date`, `message`, `booking_date`, `status`) VALUES
(1, 'Sadhu Perera', 'sadhu@gmail.com', '0712346789', 'Bollywood Dance', 'Ms. Riya Fernando', '2026-11-27', 'I am interested in learning Bollywood dance.', '2026-11-17 05:00:08', 'Confirmed'),
(2, 'Mary Fernando', 'mary@gmail.com', '0386795789', 'Bollywood Dance', 'Ms. Riya Fernando', '2026-11-27', 'I am interested in learning Bollywood dance.', '2026-11-17 05:02:47', 'Cancelled'),
(3, 'Dil Peris', 'dil@gmail.com', '0772341238', 'K-pop Dance', 'Ms. Hana', '2026-12-04', 'I am interested in learning K-pop dance.', '2026-11-17 05:08:30', 'Confirmed'),
(4, 'Namali perera', 'namali@gmail.com', '0761236784', 'Tap Dance', 'Ms. Linda', '2026-12-05', 'I like to learn tap dance.', '2026-11-29 08:07:15', 'Pending'),
(5, 'Savini Madhumali', 'savi@gmail.com', '0763428324', 'Jazz Dance', 'Ms. Shanya', '2026-12-12', 'I want to attend your classes and learn.', '2026-11-30 16:18:27', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `message_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(20) DEFAULT 'New',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`message_id`, `full_name`, `email`, `message`, `status`, `submitted_at`) VALUES
(1, 'Test Customer', 'testcustomer@gmail.com', 'I would like to know more about your dance classes.', 'New', '2026-11-29 16:35:26'),
(2, 'Melini Gunarathna', 'melini@gmail.com', 'I would like to know more about your traditional dance classes.', 'Read', '2026-11-29 16:40:32');

-- --------------------------------------------------------

--
-- Table structure for table `dance_styles`
--

CREATE TABLE `dance_styles` (
  `style_id` int(11) NOT NULL,
  `style_name` varchar(100) NOT NULL,
  `origin` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `difficulty_level` varchar(50) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dance_styles`
--

INSERT INTO `dance_styles` (`style_id`, `style_name`, `origin`, `description`, `difficulty_level`, `image`, `status`, `created_at`) VALUES
(1, 'Sri Lankan Traditional Dance', 'Sri Lanka', 'Explore the traditional dance forms and cultural movements of Sri Lanka.', 'Intermediate', 'Traditional.jpg', 'Active', '2026-11-30 12:39:31'),
(4, 'Ballroom Dance', 'Europe', 'Experience elegant partner dancing with coordinated movements.', 'Beginner', 'Ballroom.jpg', 'Active', '2026-11-30 12:39:31'),
(5, 'Bollywood Dance', 'India', 'Enjoy expressive choreography inspired by Indian cinema.', 'Beginner', 'Bollywood.jpg', 'Active', '2026-11-30 12:39:31'),
(6, 'Contemporary Dance', 'United States', 'Explore creative movements combining different dance techniques.', 'Advanced', 'Contemporary.jpg', 'Active', '2026-11-30 12:39:31'),
(7, 'Hip Hop Dance', 'United States', 'Discover energetic street dance movements and freestyle techniques.', 'Beginner', 'hip hop.jpg', 'Active', '2026-11-30 12:39:31'),
(8, 'K-pop Dance', 'South Korea', 'Learn choreography inspired by Korean pop music performances.', 'Intermediate', 'k pop1.webp', 'Active', '2026-11-30 12:39:31'),
(9, 'Modern Dance', 'United States', 'Explore expressive movement and modern dance techniques.', 'Intermediate', 'modern.jpg', 'Active', '2026-11-30 12:39:31'),
(10, 'Salsa Dance', 'Cuba', 'Enjoy lively partner dancing with rhythmic footwork.', 'Beginner', 'Salsa Dance.png', 'Active', '2026-11-30 12:39:31'),
(11, 'Tap Dance', 'United States', 'A rhythmic dance style that uses special shoes to create musical sounds through footwork and steps.', 'Intermediate', 'Tap dance.jpg', 'Active', '2026-11-30 14:24:11'),
(14, 'Jazz Dance', 'United States', 'A lively dance style combining rhythm, technique and expressive movements.', 'Advanced', 'Jazz.webp', 'Active', '2026-11-30 15:39:24'),
(15, 'Contemporary Fusion', 'International', 'A creative combination of contemporary movements and modern dance techniques.', 'Intermediate', 'dance_05a46bb741545e0a.jpg', 'Active', '2026-11-30 18:12:17');

-- --------------------------------------------------------

--
-- Table structure for table `dance_style_teachers`
--

CREATE TABLE `dance_style_teachers` (
  `teacher_id` int(11) NOT NULL,
  `style_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dance_style_teachers`
--

INSERT INTO `dance_style_teachers` (`teacher_id`, `style_id`) VALUES
(1, 1),
(3, 4),
(4, 5),
(5, 6),
(6, 7),
(7, 8),
(8, 9),
(9, 11),
(10, 10),
(11, 14),
(12, 15);

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `teacher_id` int(11) NOT NULL,
  `teacher_name` varchar(100) NOT NULL,
  `dance_style` varchar(100) NOT NULL,
  `qualification` varchar(255) DEFAULT NULL,
  `experience` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`teacher_id`, `teacher_name`, `dance_style`, `qualification`, `experience`, `description`, `image`, `created_at`) VALUES
(1, 'Mr. Nimal Perera', 'Sri Lankan Traditional Dance', 'Traditional Dance Instructor', '10 years', 'Specializes in Sri Lankan traditional dance.', NULL, '2026-11-29 09:46:22'),
(3, 'Mr. John Silva', 'Ballroom Dance', 'Professional Dance Instructor', '7 years', 'Specializes in ballroom dancing.', NULL, '2026-11-29 09:46:22'),
(4, 'Ms. Riya Fernando', 'Bollywood Dance', 'Dance Instructor', '5 years', 'Specializes in Bollywood choreography.', NULL, '2026-11-29 09:46:22'),
(5, 'Ms. Kavindi', 'Contemporary Dance', 'Contemporary Dance Instructor', '6 years', 'Passionate about contemporary dance.', NULL, '2026-11-29 09:46:22'),
(6, 'Mr. Kevin', 'Hip Hop Dance', 'Hip Hop Instructor', '5 years', 'Specializes in hip hop choreography.', NULL, '2026-11-29 09:46:22'),
(7, 'Ms. Hana', 'K-pop Dance', 'K-pop Dance Instructor', '4 years', 'Specializes in K-pop choreography.', NULL, '2026-11-29 09:46:22'),
(8, 'Mr. Ashen', 'Modern Dance', 'Modern Dance Instructor', '5 years', 'Specializes in modern dance.', NULL, '2026-11-29 09:46:22'),
(9, 'Ms. Linda', 'Tap Dance', 'Tap Dance Instructor', '7 years', 'Experienced tap dance instructor.', NULL, '2026-11-29 09:46:22'),
(10, 'Mr. Carlos', 'Salsa Dance', 'Salsa Dance Instructor', '8 years', 'Specializes in salsa dancing.', NULL, '2026-11-29 09:46:22'),
(11, 'Ms. Shanya', 'Jazz Dance', 'Dance Instructor', '7 Years', '', NULL, '2026-11-30 15:41:44'),
(12, 'Anjali Perera', 'Contemporary Fusion', 'Diploma in Contemporary Dance and Choreography', '5 Years', 'Passionate and creative dance instructor specializing in Contemporary Fusion. Combines contemporary movement, modern dance techniques, and expressive choreography to create unique performances. Focuses on helping students develop flexibility, body control, creativity, and confidence through dance.', 'teacher_cb30a24839d581e75488d952.jpg', '2026-11-30 18:30:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`message_id`);

--
-- Indexes for table `dance_styles`
--
ALTER TABLE `dance_styles`
  ADD PRIMARY KEY (`style_id`),
  ADD UNIQUE KEY `style_name` (`style_name`);

--
-- Indexes for table `dance_style_teachers`
--
ALTER TABLE `dance_style_teachers`
  ADD PRIMARY KEY (`teacher_id`,`style_id`),
  ADD KEY `style_id` (`style_id`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`teacher_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `dance_styles`
--
ALTER TABLE `dance_styles`
  MODIFY `style_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `teacher_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `dance_style_teachers`
--
ALTER TABLE `dance_style_teachers`
  ADD CONSTRAINT `dance_style_teachers_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`teacher_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `dance_style_teachers_ibfk_2` FOREIGN KEY (`style_id`) REFERENCES `dance_styles` (`style_id`) ON DELETE CASCADE;
SET FOREIGN_KEY_CHECKS=1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
