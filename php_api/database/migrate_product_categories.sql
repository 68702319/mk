SET NAMES utf8mb4;

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `categories` (`category_name`) VALUES
('เนื้อสัตว์'),
('ผัก'),
('เครื่องดื่ม');

ALTER TABLE `products`
  ADD COLUMN `category_id` int(11) DEFAULT NULL,
  ADD KEY `category_id` (`category_id`),
  ADD CONSTRAINT `products_ibfk_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE SET NULL;

UPDATE `products`
SET `category_id` = 1
WHERE `category_id` IS NULL
  AND (
    `product_name` LIKE '%หมู%'
    OR `product_name` LIKE '%เนื้อ%'
    OR `product_name` LIKE '%ลูกชิ้น%'
    OR `product_name` LIKE '%ชาบู%'
  );
