SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

DROP TABLE IF EXISTS activity_logs;

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `action` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;




DROP TABLE IF EXISTS banners;

CREATE TABLE `banners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `button_text` varchar(50) DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO banners VALUES("4","Hè đến rối nè","Sắm ngay ô tô tại TND - Auto để mang lại trải nghiệm tốt nhất.","assets/images/banners/premium_banner_1.png","http://localhost/tnd_auto/cars.php","Chọn xe ngay","0","1","2026-04-19 10:42:45");
INSERT INTO banners VALUES("5","Chốt xe liền tay - Nhận ngay quà xịn","Mua xe còn được tặng quà thì còn gì bằng.","assets/images/banners/1776574821_Rolls-Royce Cullinan.avif","","","1","1","2026-04-19 12:00:00");
INSERT INTO banners VALUES("6","Xe ở TND Auto đẹp hơn người yêu cũ của bạn !","Cùng xem các mẫu xe nổi tiếng và sang trang tại showroom.","assets/images/banners/1776574981_-dsc6220-copy-copy-copy.jpg","","","1","1","2026-04-19 12:02:53");



DROP TABLE IF EXISTS car_color_images;

CREATE TABLE `car_color_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `car_id` int(11) NOT NULL,
  `color_name` varchar(50) NOT NULL,
  `color_code` varchar(10) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `car_id` (`car_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;




DROP TABLE IF EXISTS car_images;

CREATE TABLE `car_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `car_id` int(11) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `image_type` enum('Đại diện','Ngoại thất','Nội thất','Khác') DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `color_code` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `car_id` (`car_id`)
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO car_images VALUES("18","5","uploads/gallery/5_ext_1774970490_894.jpg","","0","");
INSERT INTO car_images VALUES("19","5","uploads/gallery/5_ext_1774970490_832.jpg","","0","");
INSERT INTO car_images VALUES("21","7","uploads/gallery/7_ext_1774970573_157.jpg","","0","");
INSERT INTO car_images VALUES("22","7","uploads/gallery/7_ext_1774970573_894.jpg","","0","");
INSERT INTO car_images VALUES("25","2","uploads/gallery/2_ext_1774970717_610.jpg","","0","");
INSERT INTO car_images VALUES("26","2","uploads/gallery/2_ext_1774970717_575.jpg","","0","");
INSERT INTO car_images VALUES("27","14","uploads/gallery/14_ext_1774970729_163.webp","","0","");
INSERT INTO car_images VALUES("28","14","uploads/gallery/14_ext_1774970729_994.webp","","0","");
INSERT INTO car_images VALUES("29","11","uploads/gallery/11_ext_1774970741_267.jpg","","0","");
INSERT INTO car_images VALUES("30","11","uploads/gallery/11_ext_1774970741_436.jpg","","0","");
INSERT INTO car_images VALUES("31","18","uploads/gallery/18_ext_1774970755_562.jpg","","0","");
INSERT INTO car_images VALUES("32","18","uploads/gallery/18_ext_1774970755_939.jpg","","0","");
INSERT INTO car_images VALUES("33","16","uploads/gallery/16_ext_1774970768_387.jpg","","0","");
INSERT INTO car_images VALUES("34","16","uploads/gallery/16_ext_1774970768_456.jpg","","0","");
INSERT INTO car_images VALUES("35","6","uploads/gallery/6_ext_1774970813_574.jpg","","0","");
INSERT INTO car_images VALUES("36","6","uploads/gallery/6_ext_1774970813_797.jpg","","0","");
INSERT INTO car_images VALUES("37","9","uploads/gallery/9_ext_1774970832_788.avif","","0","");
INSERT INTO car_images VALUES("38","9","uploads/gallery/9_ext_1774970832_186.avif","","0","");
INSERT INTO car_images VALUES("39","8","uploads/gallery/8_ext_1774970842_663.webp","","0","");
INSERT INTO car_images VALUES("40","8","uploads/gallery/8_ext_1774970842_152.webp","","0","");
INSERT INTO car_images VALUES("42","12","uploads/gallery/12_ext_1774970854_654.jpg","","0","");
INSERT INTO car_images VALUES("43","17","uploads/gallery/17_ext_1774970866_916.jpg","","0","");
INSERT INTO car_images VALUES("44","17","uploads/gallery/17_ext_1774970866_841.jpg","","0","");
INSERT INTO car_images VALUES("45","4","uploads/gallery/4_ext_1774970876_815.webp","","0","");
INSERT INTO car_images VALUES("46","4","uploads/gallery/4_ext_1774970876_613.webp","","0","");
INSERT INTO car_images VALUES("47","1","uploads/gallery/1_ext_1774970893_100.webp","","0","");
INSERT INTO car_images VALUES("48","1","uploads/gallery/1_ext_1774970893_166.webp","","0","");
INSERT INTO car_images VALUES("49","15","uploads/gallery/15_ext_1774970903_854.jpg","","0","");
INSERT INTO car_images VALUES("50","15","uploads/gallery/15_ext_1774970903_352.jpg","","0","");
INSERT INTO car_images VALUES("52","12","uploads/gallery/12_ext_1774971113_915.jpg","","0","");
INSERT INTO car_images VALUES("60","0","uploads/gallery/0_ext_1776533946_893.png","Ngoại thất","0","");
INSERT INTO car_images VALUES("62","0","uploads/gallery/0_ext_1776533978_988.png","Khác","0","");
INSERT INTO car_images VALUES("63","0","uploads/gallery/0_int_1776534037_804.png","Nội thất","0","");



DROP TABLE IF EXISTS cars;

CREATE TABLE `cars` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `brand` varchar(50) NOT NULL,
  `model` varchar(50) NOT NULL,
  `year` int(11) NOT NULL,
  `price` decimal(20,2) DEFAULT NULL,
  `old_price` decimal(15,2) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `stock_quantity` int(11) DEFAULT 0,
  `category_id` int(11) DEFAULT NULL,
  `featured` tinyint(1) DEFAULT 0,
  `transmission` varchar(50) DEFAULT NULL,
  `engine_size` varchar(50) DEFAULT NULL,
  `fuel_type` varchar(50) DEFAULT NULL,
  `seating_capacity` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` varchar(50) DEFAULT 'Còn hàng',
  `notes` text DEFAULT NULL,
  `dimensions` varchar(100) DEFAULT NULL,
  `fuel_consumption` varchar(100) DEFAULT NULL,
  `drive_type` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cars_brand` (`brand`),
  KEY `idx_cars_category` (`category_id`),
  KEY `idx_cars_featured` (`featured`),
  CONSTRAINT `cars_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO cars VALUES("1","Toyota","Camry","2023","1000000000.00","","Toyota Camry là sedan phổ thông cao cấp với độ bền cao, tiết kiệm nhiên liệu và vận hành ổn định.","web/anhxe/toyota/1776353965_BeautyPlus-IMAGE-ENHANCER-1775990856820.png","0","1","0","Số tự động","2.5L Dynamic Force","Xăng","5","2026-03-20 13:59:53","2026-04-19 10:34:46","Còn hàng","","4885 x 1840 x 1445 mm","6.5L/100km","FWD (Cầu trước)");
INSERT INTO cars VALUES("2","Honda","CR-V","2023","1100000000.00","","Honda CR-V là mẫu SUV gia đình phổ biến với không gian rộng rãi, tiết kiệm nhiên liệu và nhiều tính năng an toàn.","web/anhxe/honda/1776354055_BeautyPlus-IMAGE-ENHANCER-1775990856820.png","0","2","0","Vô cấp CVT","1.5L VTEC Turbo","Xăng","7","2026-03-20 13:59:53","2026-04-19 10:34:46","Hết hàng","","4623 x 1855 x 1679 mm","6.9L/100km","AWD (4 bánh toàn thời gian)");
INSERT INTO cars VALUES("3","Ford","F-150","2023","900000000.00","","Ford F-150 là mẫu bán tải bán chạy hàng đầu, nổi bật với khả năng vận hành mạnh mẽ, độ bền cao và nhiều công nghệ hỗ trợ lái hiện đại.","web/anhxe/ford/1776223009_BeautyPlus-IMAGE-ENHANCER-1775990856820.png","2","3","0","Số tự động 10 cấp","3.5L EcoBoost V6","Xăng","5","2026-03-20 13:59:53","2026-04-19 10:34:46","Còn hàng","","5890 x 2030 x 1950 mm","12.5L/100km","4WD (2 cầu)");
INSERT INTO cars VALUES("4","Tesla","Model 3","2023","1200000000.00","","Tesla Model 3 là sedan điện nổi bật với công nghệ tự lái, hiệu suất cao và thiết kế tối giản.","assets/images/hinh anh xe/hinh anh xe/tesla/4-Tesla-Model-3-Performance-review.webp","0","5","0","Số điện tử","Dual Motor (Electric)","Điện","5","2026-03-20 13:59:53","2026-04-19 10:34:46","Hết hàng","","4694 x 1849 x 1443 mm","15.0 kWh/100km","AWD (4 bánh toàn thời gian)");
INSERT INTO cars VALUES("5","BMW","3 Series","2023","4100000000.00","","BMW 3 Series 2023 là dòng sedan thể thao hạng sang nổi bật với khả năng vận hành linh hoạt, cảm giác lái tuyệt vời và nội thất đẳng cấp. Đây là lựa chọn hoàn hảo cho những ai yêu thích tốc độ và sự sang trọng.","assets/images/hinh anh xe/hinh anh xe/bmw 3 series/bmw.jpg","0","1","0","Số sàn","2.0L Turbo","Dầu (Diesel)","5","2026-03-20 13:59:53","2026-04-19 09:24:38","Hết hàng","","","","");
INSERT INTO cars VALUES("6","Mercedes-Benz","GLE","2023","2500000000.00","","Mercedes-Benz GLE là SUV hạng sang với thiết kế sang trọng, nội thất cao cấp và nhiều công nghệ hỗ trợ lái tiên tiến.","assets/images/hinh anh xe/hinh anh xe/mercedes benz/108d5092451t87365l0.jpg","0","2","1","","","","","2026-03-20 13:59:53","2026-04-19 09:24:38","Còn hàng","","","","");
INSERT INTO cars VALUES("7","Chevrolet","Silverado","2023","950000000.00","","Chevrolet Silverado là mẫu bán tải mạnh mẽ, phù hợp cho công việc nặng và di chuyển địa hình. Xe có khả năng kéo tải lớn, động cơ bền bỉ và không gian rộng rãi.","uploads/gallery/7_ext_1774970573_157.jpg","3","3","0","","","","","2026-03-20 13:59:53","2026-04-19 09:24:38","Còn hàng","","","","");
INSERT INTO cars VALUES("8","Porsche","911","2023","7000000000.00","","Porsche 911 là dòng xe thể thao huyền thoại với hiệu suất cao, thiết kế đặc trưng và khả năng vận hành đỉnh cao.","assets/images/hinh anh xe/hinh anh xe/porsche/2018-Porsche-911-GT2-RS-1-1-gq-3jul17_pr_b.webp","0","4","1","","","","","2026-03-20 13:59:53","2026-04-19 09:24:38","Còn hàng","","","","");
INSERT INTO cars VALUES("9","Nissan","Leaf","2023","900000000.00","","Nissan Leaf là xe điện phổ thông với chi phí vận hành thấp, phù hợp cho di chuyển trong đô thị.","assets/images/hinh anh xe/hinh anh xe/nissan/2026_nissan_leaf_4dr-hatchback_platinumplus_fq_oem_1_815.avif","8","5","0","","","","","2026-03-20 13:59:53","2026-04-19 09:24:38","Còn hàng","","","","");
INSERT INTO cars VALUES("10","Audi","A4","2023","2000000000.00","","Audi A4 2023 là mẫu sedan hạng sang mang thiết kế hiện đại, nội thất cao cấp và công nghệ tiên tiến. Xe được trang bị động cơ mạnh mẽ, vận hành êm ái, phù hợp cho doanh nhân và người yêu thích sự sang trọng.","uploads/gallery/10_main_1776568747_175.png","0","1","0","Số tự động","2.0L Turbo","Xăng","5","2026-03-20 13:59:53","2026-04-19 10:37:49","Hết hàng","","","","");
INSERT INTO cars VALUES("11","Jeep","Grand Cherokee","2023","1300000000.00","","Jeep Grand Cherokee là SUV địa hình mạnh mẽ, phù hợp cho những chuyến đi off-road và địa hình phức tạp.","assets/images/hinh anh xe/hinh anh xe/jeep/xehay-jeep-grand-cherokee-l-09012021-10_result.jpg","6","2","1","","","","","2026-03-20 13:59:53","2026-04-19 09:24:38","Còn hàng","","","","");
INSERT INTO cars VALUES("12","Ram","1500","2023","1100000000.00","","Ram 1500 là bán tải mạnh mẽ với khả năng kéo tải lớn và nội thất tiện nghi.","assets/images/hinh anh xe/hinh anh xe/ram/xehay-Ram-1500-Limited-Night-Edition-05092020-2_result.jpg","4","3","0","","","","","2026-03-20 13:59:53","2026-04-19 09:24:38","Còn hàng","","","","");
INSERT INTO cars VALUES("13","Ferrari","488","2023","8000000000.00","","Ferrari 488 là siêu xe thể thao với thiết kế khí động học, động cơ V8 tăng áp mạnh mẽ và khả năng tăng tốc ấn tượng. Đây là biểu tượng của tốc độ và đẳng cấp.","assets/images/hinh anh xe/hinh anh xe/ferrari/ferrari 488.jpg","4","4","0","0","","","5","2026-03-20 13:59:53","2026-04-19 10:38:36","Còn hàng","","","","");
INSERT INTO cars VALUES("14","Hyundai","Ioniq 5","2023","1200000000.00","","Hyundai Ioniq 5 là xe điện hiện đại với thiết kế tương lai, khả năng sạc nhanh và công nghệ tiên tiến thân thiện môi trường.","assets/images/hinh anh xe/hinh anh xe/hyndai/2 Hyundai Ioniq 5.webp","7","5","0","","","","","2026-03-20 13:59:53","2026-04-19 09:24:38","Còn hàng","","","","");
INSERT INTO cars VALUES("15","Volkswagen","Golf","2023","900000000.00","","Volkswagen Golf là hatchback nhỏ gọn, linh hoạt và tiết kiệm nhiên liệu.","assets/images/hinh anh xe/hinh anh xe/volkswagen/xehay-volkswagen-golf-r-05112020-1_result.jpg","12","6","1","","","","","2026-03-20 13:59:53","2026-04-19 09:24:38","Đã đặt cọc","","","","");
INSERT INTO cars VALUES("16","Mazda","MX-5 Miata","2023","800000000.00","","Mazda MX-5 là xe mui trần thể thao nhỏ gọn, mang lại cảm giác lái thú vị và thiết kế trẻ trung.","assets/images/hinh anh xe/hinh anh xe/mazda/suc-hut-mau-xe-mada-cx5.jpg","0","8","1","","","","","2026-03-20 13:59:53","2026-04-19 10:17:23","Còn hàng","","","","");
INSERT INTO cars VALUES("17","Subaru","Outback","2023","1000000000.00","","Subaru Outback là wagon đa dụng với hệ dẫn động AWD, phù hợp cho gia đình và du lịch.","assets/images/hinh anh xe/hinh anh xe/subaru/2026-subaru-outback-03-69156a11ea394.jpg","0","9","0","","","","","2026-03-20 13:59:53","2026-04-19 09:24:38","Hết hàng","","","","");
INSERT INTO cars VALUES("18","Lexus","LS","2023","6000000000.00","","Lexus LS là sedan hạng sang cao cấp với nội thất cực kỳ tinh tế, vận hành êm ái và công nghệ hiện đại hàng đầu.","web/anhxe/lexus/1776580564_-dsc6220-copy-copy-copy.jpg","5","10","0","Số tự động","2.0L Turbo","Dầu (Diesel)","5","2026-03-20 13:59:53","2026-04-19 13:36:04","Đã bán","","","","FWD (Cầu trước)");
INSERT INTO cars VALUES("21","Rollroy","Rolls-Royce Cullinan","2005","32000000000.00","","","web/anhxe/rolls-royce-cullinan/1.avif","0","10","0","Số tự động","3.0","Dầu (Diesel)","5","2026-04-18 12:45:10","2026-04-19 12:14:32","Hết hàng","","4885 x 8456 x 4654","7.0L/100 Km","FWD (Cầu trước)");



DROP TABLE IF EXISTS categories;

CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO categories VALUES("1","Sedan","Comfortable family cars","2026-03-20 13:59:53");
INSERT INTO categories VALUES("2","SUV","Sport Utility Vehicles","2026-03-20 13:59:53");
INSERT INTO categories VALUES("3","Truck","Pickup trucks","2026-03-20 13:59:53");
INSERT INTO categories VALUES("4","Sports Car","High-performance vehicles","2026-03-20 13:59:53");
INSERT INTO categories VALUES("5","Electric","Electric and hybrid vehicles","2026-03-20 13:59:53");
INSERT INTO categories VALUES("6","Hatchback","Compact and efficient cars","2026-03-20 13:59:53");
INSERT INTO categories VALUES("7","Coupe","Stylish two-door vehicles","2026-03-20 13:59:53");
INSERT INTO categories VALUES("8","Convertible","Open-top cars for enjoyable drives","2026-03-20 13:59:53");
INSERT INTO categories VALUES("9","Wagon","Versatile family vehicles","2026-03-20 13:59:53");
INSERT INTO categories VALUES("10","Luxury","Premium and high-end automobiles","2026-03-20 13:59:53");



DROP TABLE IF EXISTS contacts;

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('new','read','responded') DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_contacts_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;




DROP TABLE IF EXISTS inventory_logs;

CREATE TABLE `inventory_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `car_id` int(11) NOT NULL,
  `action_type` enum('import','export') NOT NULL,
  `quantity` int(11) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `vin_list` text DEFAULT NULL,
  `exported_by_name` varchar(255) DEFAULT NULL,
  `log_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `admin_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO inventory_logs VALUES("1","10","export","5","Bán xe","","","2026-04-18","2026-04-18 15:15:27","0");
INSERT INTO inventory_logs VALUES("2","17","export","6","Bán xe","","","2026-04-18","2026-04-18 15:16:47","0");
INSERT INTO inventory_logs VALUES("3","5","import","12","","","","2026-04-18","2026-04-18 22:35:27","0");
INSERT INTO inventory_logs VALUES("4","5","export","10","Bán xe","","","2026-04-18","2026-04-18 22:36:11","0");
INSERT INTO inventory_logs VALUES("5","5","export","2","Bảo hành / Sửa chữa","","Đinh Hữu Duy","2026-04-18","2026-04-18 22:46:12","0");
INSERT INTO inventory_logs VALUES("6","10","import","10","","VIN123123123","","2026-04-18","2026-04-18 23:02:11","0");
INSERT INTO inventory_logs VALUES("7","2","import","10","","","","2026-04-18","2026-04-18 23:09:31","0");
INSERT INTO inventory_logs VALUES("8","2","export","10","Bán xe","","Đinh Hữu Duy","2026-04-18","2026-04-18 23:10:15","0");
INSERT INTO inventory_logs VALUES("9","10","import","11","","","","2026-04-18","2026-04-18 23:28:05","0");
INSERT INTO inventory_logs VALUES("10","21","export","1","Bán xe","","Đinh Hữu Duy","2026-04-18","2026-04-19 00:49:37","0");
INSERT INTO inventory_logs VALUES("11","4","export","3","Bán xe","","Đinh Hữu Duy","2026-04-18","2026-04-19 01:05:06","0");
INSERT INTO inventory_logs VALUES("12","10","import","1","","","","2026-04-19","2026-04-19 10:37:32","0");
INSERT INTO inventory_logs VALUES("13","10","export","20","Bán xe","","Đinh Hữu Duy","2026-04-19","2026-04-19 10:37:49","0");



DROP TABLE IF EXISTS news;

CREATE TABLE `news` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `published_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `author_id` int(11) DEFAULT NULL,
  `status` enum('draft','published') DEFAULT 'published',
  PRIMARY KEY (`id`),
  KEY `author_id` (`author_id`),
  KEY `idx_news_published` (`published_date`),
  CONSTRAINT `news_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO news VALUES("1","WELCOM TO TND AUTO","<p>Chào mừng đến với TND AUTO - Nơi bạn được thỏa sức khám phá các hãng xe sang nổi tiếng thới giới.</p>","assets/images/uploads/news/1776535167_Rolls-Royce Cullinan.avif","2026-03-20 13:59:53","7","published");
INSERT INTO news VALUES("2","Xu hướng xe điện ngày càng phát triển","<p>Trong những năm gần đây, nhu cầu sử dụng xe điện đang tăng mạnh trên toàn cầu. Với ưu điểm thân thiện môi trường, chi phí vận hành thấp và công nghệ hiện đại, xe điện đang dần thay thế các dòng xe sử dụng động cơ đốt trong. Các hãng xe lớn liên tục ra mắt nhiều mẫu xe điện mới với phạm vi hoạt động xa hơn và thời gian sạc nhanh hơn, mang đến trải nghiệm tiện lợi cho người dùng.</p>","assets/images/news/cau-tao-xe-dien-1024x591.png","2026-03-20 13:59:53","","published");
INSERT INTO news VALUES("3","Công nghệ an toàn trên SUV hiện đại","Các dòng SUV hiện đại ngày nay được trang bị hàng loạt công nghệ an toàn tiên tiến nhằm bảo vệ người lái và hành khách. Những tính năng như cảnh báo va chạm, hỗ trợ giữ làn, phanh khẩn cấp tự động và camera 360 độ đang trở thành tiêu chuẩn phổ biến.\n\nNhờ những cải tiến này, SUV không chỉ mạnh mẽ mà còn là lựa chọn an toàn cho gia đình trong mọi hành trình.","assets/images/news/he-thong-adas-4.webp","2026-03-20 13:59:53","","published");
INSERT INTO news VALUES("4","Bí quyết bảo dưỡng xe sang đúng cách","Việc bảo dưỡng định kỳ là yếu tố quan trọng giúp duy trì hiệu suất và giá trị của xe sang. Chủ xe nên tuân thủ lịch bảo dưỡng, sử dụng phụ tùng chính hãng và kiểm tra các hệ thống quan trọng như động cơ, phanh và hệ thống điện.\n\nNgoài ra, việc vệ sinh nội thất và bảo quản xe đúng cách cũng góp phần giữ cho xe luôn như mới và hoạt động ổn định lâu dài.","assets/images/news/3.6.jpg","2026-03-20 13:59:53","","published");
INSERT INTO news VALUES("5","Hướng dẫn chọn mua xe bán tải","Khi lựa chọn xe bán tải, người dùng cần cân nhắc nhiều yếu tố như mục đích sử dụng, khả năng tải trọng, mức tiêu hao nhiên liệu và các tính năng hỗ trợ lái.\n\nNhững dòng xe bán tải hiện đại không chỉ mạnh mẽ mà còn được trang bị nhiều tiện nghi như xe du lịch, phù hợp cho cả công việc và gia đình.\n\nHãy tham khảo kỹ các thông số và trải nghiệm thực tế để chọn được chiếc xe phù hợp nhất với nhu cầu của bạn.","assets/images/news/Xe-Ban-Tai.jpg","2026-03-20 13:59:53","","published");



DROP TABLE IF EXISTS order_items;

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `car_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `price` decimal(20,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `car_id` (`car_id`),
  KEY `idx_order_items_order` (`order_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO order_items VALUES("36","36","16","2","800000000.00");
INSERT INTO order_items VALUES("37","37","13","1","8000000000.00");



DROP TABLE IF EXISTS orders;

CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `customer_phone` varchar(50) DEFAULT NULL,
  `customer_id_card` varchar(50) DEFAULT NULL,
  `total_amount` decimal(20,2) DEFAULT NULL,
  `status` enum('pending','confirmed','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `shipping_address` text DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `customer_image` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO orders VALUES("36","10","","","","1600000000.00","pending","2026-04-19 10:17:23","Cao lãnh đồng tháp","cash","","");
INSERT INTO orders VALUES("37","10","Đinh Hữu Duy","0763230052","123","8000000000.00","pending","2026-04-19 10:38:36","Cao lãnh đồng tháp","Tiền mặt","","");



DROP TABLE IF EXISTS password_reset_requests;

CREATE TABLE `password_reset_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `verified_at` datetime DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `attempt_count` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_password_reset_email` (`email`),
  KEY `idx_password_reset_expires` (`expires_at`),
  KEY `fk_password_reset_user` (`user_id`),
  CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO password_reset_requests VALUES("1","7","dinhhuuduy0406@gmail.com","$2y$10$F7VjjTEYuv2pOJphBbJDHOtx.xai55IaYe.kGScx1XDUGDPaOEWjy","2026-04-01 11:16:36","","2026-04-01 11:06:38","0","2026-04-01 11:06:36");
INSERT INTO password_reset_requests VALUES("2","7","dinhhuuduy0406@gmail.com","$2y$10$.8aIZLDacy2nkx786ekcU.pzEhy7JXfMTCYy3pOVPySzk02dx8ZXK","2026-04-01 11:22:26","","2026-04-01 11:12:28","0","2026-04-01 11:12:26");
INSERT INTO password_reset_requests VALUES("3","7","dinhhuuduy0406@gmail.com","$2y$10$QS3Y0C4kTPluTYQAiOeL4.D0qvHx3e4AvB9YA5TPJ4xlsZIfu/kAy","2026-04-01 11:22:35","","2026-04-01 11:12:37","0","2026-04-01 11:12:35");
INSERT INTO password_reset_requests VALUES("4","7","dinhhuuduy0406@gmail.com","$2y$10$eMVkD19F5CQnHy.AMKGkNO3vRbatD.6YU7jaW1DJe4f5PV/QmKxlm","2026-04-01 11:22:38","","2026-04-01 11:12:40","0","2026-04-01 11:12:38");
INSERT INTO password_reset_requests VALUES("5","7","dinhhuuduy0406@gmail.com","$2y$10$8XeFkEUc7Jxwz2nSA9nDveJFLr8IQDt.2dwBRTOxnpQhyPqKVM2oe","2026-04-01 11:25:11","","2026-04-01 11:15:11","0","2026-04-01 11:15:11");
INSERT INTO password_reset_requests VALUES("6","7","dinhhuuduy0406@gmail.com","$2y$10$rk/6iVlnH.3d6vjNqENWOeODZnzAHm.fgsxORd6XoXPY.f2BwNSTW","2026-04-01 13:37:41","","2026-04-01 13:27:41","0","2026-04-01 13:27:41");
INSERT INTO password_reset_requests VALUES("7","7","dinhhuuduy0406@gmail.com","$2y$10$.tnps4EHSiHIsZATWzmSdub46HF.MYlnromu6qxTXJJOB6J5azcYi","2026-04-01 13:53:34","2026-04-01 13:45:02","2026-04-01 13:46:15","1","2026-04-01 13:43:34");
INSERT INTO password_reset_requests VALUES("8","10","huynhnhu240905@gmail.com","$2y$10$WbDxLGrchtKmw0amFuYDiOPxdMG.lnDP7/Gqw3E5GmSpgUbgGgqtq","2026-04-01 14:01:11","2026-04-01 13:51:30","2026-04-01 13:51:37","1","2026-04-01 13:51:11");
INSERT INTO password_reset_requests VALUES("9","7","dinhhuuduy0406@gmail.com","$2y$10$KIgsk.AWYvZYzOhZnGnY3uhsb840msGogYRux7vz820eBhKLHBwjS","2026-04-01 14:41:33","2026-04-01 14:31:58","2026-04-01 14:32:04","1","2026-04-01 14:31:33");
INSERT INTO password_reset_requests VALUES("10","7","dinhhuuduy0406@gmail.com","$2y$10$NimmDXRkR443/YehAQQAx.aIJiis021KTbkSHu6Wg6qFRrPCGM2Cu","2026-04-01 14:51:13","","2026-04-01 14:42:33","0","2026-04-01 14:41:13");
INSERT INTO password_reset_requests VALUES("11","7","dinhhuuduy0406@gmail.com","$2y$10$wzXtK.UN1YFUqiicZS.Le.J0uSdZBU4.y8G.sauowGpBj8YN.slMu","2026-04-01 14:52:34","","2026-04-01 14:43:03","0","2026-04-01 14:42:34");
INSERT INTO password_reset_requests VALUES("12","7","dinhhuuduy0406@gmail.com","$2y$10$Rgf4sOHem16I5xf7m69pb.6W206P40qKEeyGVz9rEaEHkmar1BA0G","2026-04-01 14:53:03","","2026-04-01 14:43:39","0","2026-04-01 14:43:03");
INSERT INTO password_reset_requests VALUES("13","7","dinhhuuduy0406@gmail.com","$2y$10$4aKxYH5EffJhO/c5MIBRBOphI0toB9Tt4.WstTcspYOaK1dxm2zPW","2026-04-01 14:53:40","","2026-04-01 14:45:32","0","2026-04-01 14:43:40");
INSERT INTO password_reset_requests VALUES("14","7","dinhhuuduy0406@gmail.com","$2y$10$BRUWVpYjMiAmIlWBp0Ym9udygSU.VHy9SjYpkJcEZEJu7yj5UyR6W","2026-04-01 14:55:32","","2026-04-01 14:46:36","0","2026-04-01 14:45:32");
INSERT INTO password_reset_requests VALUES("15","7","dinhhuuduy0406@gmail.com","$2y$10$4vplzk3hoN1TDWnfplpJpOnC8am4lWHb92gg5BClAJGg/JTwged8q","2026-04-01 14:56:36","","2026-04-13 16:25:13","0","2026-04-01 14:46:36");
INSERT INTO password_reset_requests VALUES("16","7","dinhhuuduy0406@gmail.com","$2y$10$aDY7nxlnvgY/bneFCM7EEOHrSMBpFEKNfjIuMpBP.CpQ57j47AEYi","2026-04-13 16:35:13","2026-04-13 16:26:13","2026-04-13 16:26:24","1","2026-04-13 16:25:13");
INSERT INTO password_reset_requests VALUES("17","7","dinhhuuduy0406@gmail.com","$2y$10$igGHDipX9A.8OgL/2nYY..O1CPlHl9bFZk3kS649ol1VClwUkJyVa","2026-04-13 23:56:20","","2026-04-13 23:46:26","0","2026-04-13 23:46:20");
INSERT INTO password_reset_requests VALUES("18","7","dinhhuuduy0406@gmail.com","$2y$10$IYqQlkPur7FaYtQ52Jt0y.jq.bN2IRKyeTCbkpmOIU44x6CHH9hZy","2026-04-13 23:56:26","","2026-04-17 11:52:34","0","2026-04-13 23:46:26");
INSERT INTO password_reset_requests VALUES("19","10","huynhnhu240905@gmail.com","$2y$10$rvFmHTDLFJlbrrpxZG5QR.f995HpBevzBy.QrM4KPfjE8SWj5yNRm","2026-04-17 11:15:15","2026-04-17 11:05:41","","0","2026-04-17 11:05:15");
INSERT INTO password_reset_requests VALUES("20","7","dinhhuuduy0406@gmail.com","$2y$10$/K5XOyflT0J0ZcGIszgvWOi7N33ipiwHrhhkl5Jc01kGQ1atMZ7f.","2026-04-17 12:02:34","2026-04-17 11:53:03","","0","2026-04-17 11:52:34");
INSERT INTO password_reset_requests VALUES("21","7","dinhhuuduy0406@gmail.com","$2y$10$S.qgN5Alp7YGawzx9yJeQepxJIQOrzf8Er8FEtexgCJ8I5A8arVwi","2026-04-17 12:03:42","2026-04-17 11:55:47","","0","2026-04-17 11:53:42");
INSERT INTO password_reset_requests VALUES("22","7","dinhhuuduy0406@gmail.com","$2y$10$McItDt5KZA/r3R240nMcVuMlQf9xri16djUM1i3diEAFtFMAj4Q9a","2026-04-17 12:07:23","2026-04-17 11:57:43","","0","2026-04-17 11:57:23");
INSERT INTO password_reset_requests VALUES("23","7","dinhhuuduy0406@gmail.com","$2y$10$T1BBMS9OeGXy6yGUhqfezub.k94NWdQV.oLjSTe917cK8LMfFSJgy","2026-04-17 12:09:52","2026-04-17 12:00:20","","0","2026-04-17 11:59:52");
INSERT INTO password_reset_requests VALUES("24","7","dinhhuuduy0406@gmail.com","$2y$10$A9sCN4PfpHTPBNKuzAs4YekWNKu/rO13bi77uFsg690NaJoooxXmi","2026-04-18 10:37:08","","","0","2026-04-18 10:27:08");



DROP TABLE IF EXISTS promotions;

CREATE TABLE `promotions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `discount_percent` int(11) DEFAULT NULL,
  `apply_for` varchar(100) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;




DROP TABLE IF EXISTS quotes;

CREATE TABLE `quotes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `car_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` enum('pending','responded','closed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `responded_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `car_id` (`car_id`),
  KEY `idx_quotes_status` (`status`),
  CONSTRAINT `quotes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `quotes_ibfk_2` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO quotes VALUES("19","10","4","Huỳnh Như","huynhnhu240905@gmail.com","0329731142","","pending","2026-04-17 11:29:43","");



DROP TABLE IF EXISTS system_settings;

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO system_settings VALUES("1","site_name","TND Auto","Tên website hiển thị");
INSERT INTO system_settings VALUES("2","site_email","contact@tndauto.vn","Email liên hệ hệ thống");
INSERT INTO system_settings VALUES("3","site_hotline","0991.369.932","Số điện thoại đường dây nóng");
INSERT INTO system_settings VALUES("4","site_address","Lê Đại Hành, Cao Lãnh, Đồng Tháp","Địa chỉ showroom");
INSERT INTO system_settings VALUES("5","site_logo","assets/images/uploads/logo_site_1776533634.png","Đường dẫn file logo");



DROP TABLE IF EXISTS user_notifications;

CREATE TABLE `user_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `user_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=113 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO user_notifications VALUES("112","10","Yêu cầu Lái thử xe đã được duyệt","Chúc mừng! Yêu cầu Lái thử xe mẫu Lexus LS của bạn đã được quản trị viên duyệt.","1","2026-04-19 09:04:43");



DROP TABLE IF EXISTS users;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_email` (`email`),
  KEY `idx_users_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO users VALUES("7","dinhhuuduy0406","dinhhuuduy0406@gmail.com","$2y$10$iqyOQ9jlYA8ETMb1wB.nN.vTUOuBmQhWI5yV/kdyuM8WC298t.UWS","Đinh Hữu Duy","0329731142","","admin","active","2026-03-21 00:13:01","2026-04-19 10:38:10");
INSERT INTO users VALUES("10","huynhnhu240905","huynhnhu240905@gmail.com","$2y$10$kZ3ayqhTjn/85FE8Ilwmh.PBemjV9q1XJF1kOCG.5xpbkHLXZL8Dm","Huỳnh Như","0763230052","Cao lãnh đồng tháp","user","active","2026-04-01 13:50:37","2026-04-19 13:25:23");



DROP TABLE IF EXISTS utility_requests;

CREATE TABLE `utility_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `request_type` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `car_model` varchar(120) DEFAULT NULL,
  `preferred_date` date DEFAULT NULL,
  `message` text DEFAULT NULL,
  `metadata` longtext DEFAULT NULL,
  `status` enum('new','processing','completed','cancelled') DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_utility_type` (`request_type`),
  KEY `idx_utility_status` (`status`),
  KEY `idx_utility_created` (`created_at`),
  KEY `fk_utility_requests_user` (`user_id`),
  CONSTRAINT `fk_utility_requests_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




