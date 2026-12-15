CREATE TABLE IF NOT EXISTS `#__ohdear_options` (
  `name` varchar(191) NOT NULL,
  `value` mediumtext NOT NULL,
  `expires_at` int unsigned DEFAULT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
