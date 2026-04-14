SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET collation_connection = 'utf8mb4_unicode_ci';
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

DROP DATABASE IF EXISTS `giyuwb`;
CREATE DATABASE `giyuwb` 
    CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;
USE `giyuwb`;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(32) NOT NULL,
    `mc_username` VARCHAR(32) NULL COMMENT 'Minecraft oyun içi adı',
    `email` VARCHAR(255) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `uuid` VARCHAR(36) DEFAULT NULL COMMENT 'Minecraft UUID',
    `avatar_url` VARCHAR(500) DEFAULT NULL,
    `role` ENUM('user','vip','mvp','mvpplus','moderator','admin','owner') NOT NULL DEFAULT 'user',
    `credits` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_play_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Dakika cinsinden',
    `total_kills` INT UNSIGNED NOT NULL DEFAULT 0,
    `total_deaths` INT UNSIGNED NOT NULL DEFAULT 0,
    `total_blocks_broken` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `total_blocks_placed` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `discord_id` VARCHAR(32) DEFAULT NULL,
    `discord_username` VARCHAR(64) DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `last_server` VARCHAR(32) DEFAULT NULL,
    `is_online` TINYINT(1) NOT NULL DEFAULT 0,
    `is_banned` TINYINT(1) NOT NULL DEFAULT 0,
    `ban_reason` VARCHAR(500) DEFAULT NULL,
    `ban_expires` DATETIME DEFAULT NULL,
    `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `verification_token` VARCHAR(128) DEFAULT NULL,
    `remember_token` VARCHAR(128) DEFAULT NULL,
    `password_reset_token` VARCHAR(128) DEFAULT NULL,
    `password_reset_expires` DATETIME DEFAULT NULL,
    `first_login` DATETIME DEFAULT NULL,
    `last_login` DATETIME DEFAULT NULL,
    `last_logout` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_username` (`username`),
    UNIQUE KEY `uk_email` (`email`),
    UNIQUE KEY `uk_uuid` (`uuid`),
    KEY `idx_role` (`role`),
    KEY `idx_is_online` (`is_online`),
    KEY `idx_is_banned` (`is_banned`),
    KEY `idx_credits` (`credits`),
    KEY `idx_total_play_time` (`total_play_time`),
    KEY `idx_total_kills` (`total_kills`),
    KEY `idx_discord_id` (`discord_id`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `user_sessions`;
CREATE TABLE `user_sessions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `session_token` VARCHAR(255) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `device_type` ENUM('desktop','mobile','tablet','unknown') DEFAULT 'unknown',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `expires_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_session_token` (`session_token`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_is_active` (`is_active`),
    KEY `idx_expires_at` (`expires_at`),
    CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `user_logs`;
CREATE TABLE `user_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `action` VARCHAR(64) NOT NULL COMMENT 'login, logout, register, purchase, vote, etc.',
    `description` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `extra_data` JSON DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_action` (`action`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `servers`;
CREATE TABLE `servers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(64) NOT NULL,
    `slug` VARCHAR(64) NOT NULL,
    `display_name` VARCHAR(128) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(255) DEFAULT NULL,
    `port` INT UNSIGNED DEFAULT 25565,
    `icon` VARCHAR(16) DEFAULT NULL COMMENT 'Emoji icon',
    `color` VARCHAR(7) DEFAULT '#6366f1' COMMENT 'Hex renk kodu',
    `game_mode` ENUM('survival','skyblock','pvp','minigames','factions','creative','rpg','bedwars','skywars','other') NOT NULL DEFAULT 'survival',
    `version` VARCHAR(32) DEFAULT '1.21',
    `max_players` INT UNSIGNED NOT NULL DEFAULT 100,
    `current_players` INT UNSIGNED NOT NULL DEFAULT 0,
    `peak_players` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `is_maintenance` TINYINT(1) NOT NULL DEFAULT 0,
    `maintenance_message` VARCHAR(500) DEFAULT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_slug` (`slug`),
    KEY `idx_game_mode` (`game_mode`),
    KEY `idx_is_active` (`is_active`),
    KEY `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `player_server_stats`;
CREATE TABLE `player_server_stats` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `server_id` INT UNSIGNED NOT NULL,
    `play_time` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Dakika',
    `kills` INT UNSIGNED NOT NULL DEFAULT 0,
    `deaths` INT UNSIGNED NOT NULL DEFAULT 0,
    `blocks_broken` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `blocks_placed` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `mob_kills` INT UNSIGNED NOT NULL DEFAULT 0,
    `balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Oyun içi para',
    `level` INT UNSIGNED NOT NULL DEFAULT 1,
    `exp` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `island_level` INT UNSIGNED DEFAULT NULL COMMENT 'SkyBlock ada seviyesi',
    `faction_name` VARCHAR(64) DEFAULT NULL,
    `extra_stats` JSON DEFAULT NULL,
    `last_played` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_server` (`user_id`, `server_id`),
    KEY `idx_play_time` (`play_time`),
    KEY `idx_kills` (`kills`),
    KEY `idx_level` (`level`),
    KEY `idx_balance` (`balance`),
    CONSTRAINT `fk_pss_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pss_server` FOREIGN KEY (`server_id`) REFERENCES `servers`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `news`;
CREATE TABLE `news` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `author_id` INT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `summary` VARCHAR(500) DEFAULT NULL,
    `content` LONGTEXT NOT NULL,
    `cover_image` VARCHAR(500) DEFAULT NULL,
    `category` ENUM('guncelleme','etkinlik','bakim','duyuru','blog','yama_notu') NOT NULL DEFAULT 'duyuru',
    `tags` JSON DEFAULT NULL,
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `is_published` TINYINT(1) NOT NULL DEFAULT 0,
    `view_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `like_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `comment_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `published_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_slug` (`slug`),
    KEY `idx_author` (`author_id`),
    KEY `idx_category` (`category`),
    KEY `idx_is_published` (`is_published`),
    KEY `idx_is_pinned` (`is_pinned`),
    KEY `idx_published_at` (`published_at`),
    CONSTRAINT `fk_news_author` FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `news_comments`;
CREATE TABLE `news_comments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `news_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `parent_id` INT UNSIGNED DEFAULT NULL COMMENT 'Yanıt ise parent yorum',
    `content` TEXT NOT NULL,
    `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
    `like_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_news_id` (`news_id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_parent_id` (`parent_id`),
    CONSTRAINT `fk_comments_news` FOREIGN KEY (`news_id`) REFERENCES `news`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_comments_parent` FOREIGN KEY (`parent_id`) REFERENCES `news_comments`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `product_categories`;
CREATE TABLE `product_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(128) NOT NULL,
    `slug` VARCHAR(128) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `icon` VARCHAR(16) DEFAULT NULL,
    `color` VARCHAR(7) DEFAULT '#6366f1',
    `server_id` INT UNSIGNED DEFAULT NULL COMMENT 'Belirli sunucuya özel',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_slug` (`slug`),
    KEY `idx_server_id` (`server_id`),
    KEY `idx_is_active` (`is_active`),
    CONSTRAINT `fk_prodcat_server` FOREIGN KEY (`server_id`) REFERENCES `servers`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED DEFAULT NULL,
    `server_id` INT UNSIGNED DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `short_description` VARCHAR(500) DEFAULT NULL,
    `icon` VARCHAR(16) DEFAULT NULL,
    `image_url` VARCHAR(500) DEFAULT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `discount_price` DECIMAL(10,2) DEFAULT NULL,
    `discount_percent` INT UNSIGNED DEFAULT NULL,
    `currency` ENUM('TRY','USD','EUR','credit') NOT NULL DEFAULT 'credit',
    `stock` INT DEFAULT -1 COMMENT '-1 = sınırsız',
    `duration_days` INT DEFAULT NULL COMMENT 'Süreli ürünler için gün',
    `commands` JSON DEFAULT NULL COMMENT 'Satın alımda çalışacak komutlar',
    `required_rank` ENUM('user','vip','mvp','mvpplus') DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `is_popular` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `total_sold` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_slug` (`slug`),
    KEY `idx_category` (`category_id`),
    KEY `idx_server` (`server_id`),
    KEY `idx_is_active` (`is_active`),
    KEY `idx_is_featured` (`is_featured`),
    KEY `idx_price` (`price`),
    KEY `idx_sort_order` (`sort_order`),
    CONSTRAINT `fk_products_cat` FOREIGN KEY (`category_id`) REFERENCES `product_categories`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_products_server` FOREIGN KEY (`server_id`) REFERENCES `servers`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cart`;
CREATE TABLE `cart` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_number` VARCHAR(32) NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `final_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `currency` ENUM('TRY','USD','EUR','credit') NOT NULL DEFAULT 'credit',
    `payment_method` ENUM('credit','credit_card','bank_transfer','papara','paypal','crypto','coupon') DEFAULT NULL,
    `payment_id` VARCHAR(255) DEFAULT NULL COMMENT 'Ödeme gateway ID',
    `status` ENUM('pending','processing','completed','failed','refunded','cancelled') NOT NULL DEFAULT 'pending',
    `coupon_id` INT UNSIGNED DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `completed_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_order_number` (`order_number`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_status` (`status`),
    KEY `idx_payment_method` (`payment_method`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `product_name` VARCHAR(255) NOT NULL COMMENT 'Anlık kopya',
    `server_id` INT UNSIGNED DEFAULT NULL,
    `server_name` VARCHAR(64) DEFAULT NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10,2) NOT NULL,
    `total_price` DECIMAL(10,2) NOT NULL,
    `commands_executed` TINYINT(1) NOT NULL DEFAULT 0,
    `expires_at` DATETIME DEFAULT NULL COMMENT 'Süreli ürünler için',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_order_id` (`order_id`),
    KEY `idx_product_id` (`product_id`),
    CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `coupons`;
CREATE TABLE `coupons` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(32) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `discount_type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    `discount_value` DECIMAL(10,2) NOT NULL,
    `min_purchase` DECIMAL(10,2) DEFAULT NULL,
    `max_discount` DECIMAL(10,2) DEFAULT NULL,
    `usage_limit` INT DEFAULT NULL COMMENT 'NULL = sınırsız',
    `usage_per_user` INT NOT NULL DEFAULT 1,
    `times_used` INT UNSIGNED NOT NULL DEFAULT 0,
    `applicable_products` JSON DEFAULT NULL COMMENT 'Belirli ürün ID listesi',
    `applicable_categories` JSON DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `starts_at` DATETIME DEFAULT NULL,
    `expires_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_code` (`code`),
    KEY `idx_is_active` (`is_active`),
    KEY `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `coupon_usage`;
CREATE TABLE `coupon_usage` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `coupon_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `discount_amount` DECIMAL(10,2) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_coupon_user` (`coupon_id`, `user_id`),
    CONSTRAINT `fk_cu_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_cu_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_cu_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `credit_transactions`;
CREATE TABLE `credit_transactions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `type` ENUM('deposit','purchase','refund','admin_add','admin_remove','bonus','gift_sent','gift_received') NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL COMMENT 'Pozitif = ekleme, negatif = çıkarma',
    `balance_before` DECIMAL(10,2) NOT NULL,
    `balance_after` DECIMAL(10,2) NOT NULL,
    `description` VARCHAR(500) DEFAULT NULL,
    `reference_type` VARCHAR(32) DEFAULT NULL COMMENT 'order, credit_package, admin, etc.',
    `reference_id` BIGINT UNSIGNED DEFAULT NULL,
    `payment_method` VARCHAR(32) DEFAULT NULL,
    `payment_id` VARCHAR(255) DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_type` (`type`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_ct_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `credit_packages`;
CREATE TABLE `credit_packages` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(128) NOT NULL,
    `credits` INT UNSIGNED NOT NULL,
    `bonus_credits` INT UNSIGNED NOT NULL DEFAULT 0,
    `price` DECIMAL(10,2) NOT NULL,
    `currency` ENUM('TRY','USD','EUR') NOT NULL DEFAULT 'TRY',
    `features` JSON DEFAULT NULL,
    `is_popular` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `game_modes`;
CREATE TABLE `game_modes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `server_id` INT UNSIGNED DEFAULT NULL,
    `name` VARCHAR(64) NOT NULL,
    `slug` VARCHAR(64) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `icon` VARCHAR(16) DEFAULT NULL,
    `banner_color` VARCHAR(32) DEFAULT 'surv',
    `features` JSON DEFAULT NULL,
    `current_players` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `is_coming_soon` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_slug` (`slug`),
    KEY `idx_server_id` (`server_id`),
    CONSTRAINT `fk_gm_server` FOREIGN KEY (`server_id`) REFERENCES `servers`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `admin_gifts`;
CREATE TABLE `admin_gifts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `mc_username` VARCHAR(64) NOT NULL,
    `item_command` VARCHAR(500) NOT NULL,
    `note` VARCHAR(500) DEFAULT NULL,
    `given_by` INT UNSIGNED DEFAULT NULL,
    `status` ENUM('pending','done','failed') NOT NULL DEFAULT 'pending',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_status` (`status`),
    KEY `idx_mc_username` (`mc_username`),
    CONSTRAINT `fk_gifts_admin` FOREIGN KEY (`given_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `tickets`;
CREATE TABLE `tickets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_number` VARCHAR(16) NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `assigned_to` INT UNSIGNED DEFAULT NULL COMMENT 'Atanan yetkili',
    `category` ENUM('genel','teknik','odeme','hile_rapor','ban_itiraz','oneri','bug') NOT NULL DEFAULT 'genel',
    `priority` ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    `subject` VARCHAR(255) NOT NULL,
    `status` ENUM('open','in_progress','waiting_reply','resolved','closed') NOT NULL DEFAULT 'open',
    `server_id` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `closed_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_ticket_number` (`ticket_number`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_assigned_to` (`assigned_to`),
    KEY `idx_status` (`status`),
    KEY `idx_category` (`category`),
    KEY `idx_priority` (`priority`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_tickets_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_tickets_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ticket_messages`;
CREATE TABLE `ticket_messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_id` BIGINT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `message` TEXT NOT NULL,
    `is_staff_reply` TINYINT(1) NOT NULL DEFAULT 0,
    `attachments` JSON DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ticket_id` (`ticket_id`),
    CONSTRAINT `fk_tm_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_tm_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `bans`;
CREATE TABLE `bans` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `banned_by` INT UNSIGNED DEFAULT NULL,
    `ban_type` ENUM('temp','permanent','ip','warning') NOT NULL DEFAULT 'temp',
    `reason` VARCHAR(500) NOT NULL,
    `server_id` INT UNSIGNED DEFAULT NULL COMMENT 'NULL = tüm sunucular',
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `evidence` TEXT DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `appealed` TINYINT(1) NOT NULL DEFAULT 0,
    `appeal_reason` TEXT DEFAULT NULL,
    `appeal_status` ENUM('pending','accepted','rejected') DEFAULT NULL,
    `expires_at` DATETIME DEFAULT NULL COMMENT 'NULL = kalıcı',
    `unbanned_at` DATETIME DEFAULT NULL,
    `unbanned_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_is_active` (`is_active`),
    KEY `idx_ban_type` (`ban_type`),
    KEY `idx_expires_at` (`expires_at`),
    CONSTRAINT `fk_bans_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_bans_banned_by` FOREIGN KEY (`banned_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `warnings`;
CREATE TABLE `warnings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `warned_by` INT UNSIGNED DEFAULT NULL,
    `reason` VARCHAR(500) NOT NULL,
    `server_id` INT UNSIGNED DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    CONSTRAINT `fk_warnings_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_warnings_by` FOREIGN KEY (`warned_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `launcher_versions`;
CREATE TABLE `launcher_versions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `version` VARCHAR(16) NOT NULL,
    `platform` ENUM('windows','macos','linux') NOT NULL,
    `download_url` VARCHAR(500) NOT NULL,
    `file_size` VARCHAR(16) DEFAULT NULL,
    `changelog` TEXT DEFAULT NULL,
    `min_requirements` JSON DEFAULT NULL,
    `download_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_latest` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `released_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_platform` (`platform`),
    KEY `idx_is_latest` (`is_latest`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `faq`;
CREATE TABLE `faq` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `question` VARCHAR(500) NOT NULL,
    `answer` TEXT NOT NULL,
    `category` VARCHAR(64) DEFAULT 'genel',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `view_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_category` (`category`),
    KEY `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `type` ENUM('system','purchase','ticket','news','rank','ban','warning','gift','custom') NOT NULL DEFAULT 'system',
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `icon` VARCHAR(16) DEFAULT NULL,
    `action_url` VARCHAR(500) DEFAULT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_is_read` (`is_read`),
    KEY `idx_type` (`type`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `friendships`;
CREATE TABLE `friendships` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `friend_id` INT UNSIGNED NOT NULL,
    `status` ENUM('pending','accepted','blocked') NOT NULL DEFAULT 'pending',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_friendship` (`user_id`, `friend_id`),
    KEY `idx_friend_id` (`friend_id`),
    KEY `idx_status` (`status`),
    CONSTRAINT `fk_friend_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_friend_friend` FOREIGN KEY (`friend_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `private_messages`;
CREATE TABLE `private_messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sender_id` INT UNSIGNED NOT NULL,
    `receiver_id` INT UNSIGNED NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sender` (`sender_id`),
    KEY `idx_receiver` (`receiver_id`),
    KEY `idx_is_read` (`is_read`),
    CONSTRAINT `fk_pm_sender` FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pm_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `gifts`;
CREATE TABLE `gifts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sender_id` INT UNSIGNED NOT NULL,
    `receiver_id` INT UNSIGNED NOT NULL,
    `gift_type` ENUM('product','credits','rank') NOT NULL,
    `product_id` INT UNSIGNED DEFAULT NULL,
    `credits_amount` DECIMAL(10,2) DEFAULT NULL,
    `message` VARCHAR(500) DEFAULT NULL,
    `status` ENUM('pending','claimed','expired') NOT NULL DEFAULT 'pending',
    `gift_code` VARCHAR(32) NOT NULL,
    `claimed_at` DATETIME DEFAULT NULL,
    `expires_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_gift_code` (`gift_code`),
    KEY `idx_sender` (`sender_id`),
    KEY `idx_receiver` (`receiver_id`),
    KEY `idx_status` (`status`),
    CONSTRAINT `fk_gifts_sender` FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_gifts_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `votes`;
CREATE TABLE `votes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `vote_site` VARCHAR(64) NOT NULL COMMENT 'Oy sitesi adı',
    `reward_credits` INT NOT NULL DEFAULT 0,
    `reward_commands` JSON DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_vote_site` (`vote_site`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_votes_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `achievements`;
CREATE TABLE `achievements` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(128) NOT NULL,
    `slug` VARCHAR(128) NOT NULL,
    `description` VARCHAR(500) NOT NULL,
    `icon` VARCHAR(16) DEFAULT NULL,
    `category` VARCHAR(64) DEFAULT 'genel',
    `requirement_type` VARCHAR(64) NOT NULL COMMENT 'kills, playtime, blocks, etc.',
    `requirement_value` INT UNSIGNED NOT NULL,
    `reward_credits` INT UNSIGNED NOT NULL DEFAULT 0,
    `reward_exp` INT UNSIGNED NOT NULL DEFAULT 0,
    `rarity` ENUM('common','uncommon','rare','epic','legendary') NOT NULL DEFAULT 'common',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_slug` (`slug`),
    KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `user_achievements`;
CREATE TABLE `user_achievements` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `achievement_id` INT UNSIGNED NOT NULL,
    `progress` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
    `completed_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_achievement` (`user_id`, `achievement_id`),
    CONSTRAINT `fk_ua_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ua_achievement` FOREIGN KEY (`achievement_id`) REFERENCES `achievements`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `key` VARCHAR(128) NOT NULL,
    `value` TEXT DEFAULT NULL,
    `type` ENUM('string','int','bool','json','text') NOT NULL DEFAULT 'string',
    `group` VARCHAR(64) NOT NULL DEFAULT 'general',
    `description` VARCHAR(500) DEFAULT NULL,
    `is_public` TINYINT(1) NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_key` (`key`),
    KEY `idx_group` (`group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `social_links`;
CREATE TABLE `social_links` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `platform` VARCHAR(32) NOT NULL,
    `url` VARCHAR(500) NOT NULL,
    `icon_class` VARCHAR(64) NOT NULL COMMENT 'FontAwesome class',
    `color` VARCHAR(7) DEFAULT '#ffffff',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `page_views`;
CREATE TABLE `page_views` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `page` VARCHAR(255) NOT NULL,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `referrer` VARCHAR(500) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_page` (`page`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`key`, `value`, `type`, `group`, `description`, `is_public`) VALUES
('site_name', 'Giyuwb Network', 'string', 'general', 'Site başlığı', 1),
('site_description', 'Türkiye\'nin en kaliteli Minecraft sunucu ağı', 'string', 'general', 'Site açıklaması', 1),
('server_ip', 'play.giyuwb.com.tr', 'string', 'general', 'Sunucu IP adresi', 1),
('server_port', '25565', 'int', 'general', 'Sunucu portu', 1),
('discord_invite', 'https://discord.com/invite/nTTZMWMXd3', 'string', 'social', 'Discord davet linki', 1),
('maintenance_mode', '0', 'bool', 'general', 'Bakım modu', 0),
('registration_enabled', '1', 'bool', 'general', 'Kayıt açık mı', 0),
('max_sessions_per_user', '5', 'int', 'security', 'Kullanıcı başı max oturum', 0),
('vote_cooldown_hours', '24', 'int', 'voting', 'Oy bekleme süresi (saat)', 0),
('default_credits_on_register', '0', 'int', 'economy', 'Kayıtta verilen kredi', 0),
('store_currency', 'TRY', 'string', 'economy', 'Mağaza para birimi', 1),
('launcher_version', '2.4.1', 'string', 'launcher', 'Güncel launcher versiyonu', 1);

INSERT INTO `social_links` (`platform`, `url`, `icon_class`, `color`, `sort_order`) VALUES
('Discord', 'https://discord.com/invite/nTTZMWMXd3', 'fab fa-discord', '#5865f2', 1),
('Twitter', '#', 'fab fa-x-twitter', '#1da1f2', 2),
('Instagram', '#', 'fab fa-instagram', '#e4405f', 3),
('Youtube', '#', 'fab fa-youtube', '#ff0000', 4),
('Facebook', '#', 'fab fa-facebook', '#1877f2', 5);

INSERT INTO `servers` (`name`, `slug`, `display_name`, `description`, `icon`, `color`, `game_mode`, `version`, `max_players`, `current_players`, `peak_players`, `is_active`, `sort_order`) VALUES
('survival', 'survival', 'Survival', 'Klasik hayatta kalma deneyimi. Kaynak topla, ev yap, keşfet!', '🌲', '#10b981', 'survival', '1.20-1.21', 200, 64, 187, 1, 1),
('skyblock', 'skyblock', 'SkyBlock', 'Havada bir ada, sınırsız macera. Adanı büyüt, zengin ol!', '🏝️', '#06b6d4', 'skyblock', '1.20-1.21', 150, 38, 142, 1, 2),
('pvp', 'pvp', 'PvP', 'KitPvP, Duels ve Practice. PvP yeteneğini kanıtla!', '⚔️', '#ef4444', 'pvp', '1.8-1.21', 100, 29, 98, 1, 3),
('minigames', 'minigames', 'MiniGames', 'BedWars, SkyWars, TNT Run ve daha fazlası!', '🎯', '#a855f7', 'minigames', '1.8-1.21', 200, 16, 156, 1, 4),
('factions', 'factions', 'Factions', 'Klan kur, toprak fethet, düşman kalelerini ele geçir!', '🏰', '#f59e0b', 'factions', '1.8-1.21', 100, 0, 0, 1, 5);

INSERT INTO `users` (`username`, `email`, `password`, `role`, `credits`, `total_play_time`, `total_kills`, `total_deaths`, `is_online`, `is_verified`, `last_login`, `created_at`) VALUES
('ByKasapBey', 'kasapbey@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vip', 250.00, 28920, 1247, 432, 1, 1, NOW(), '2024-01-15 10:00:00'),
('xNotchTR', 'notch@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mvp', 180.00, 25260, 986, 567, 1, 1, NOW(), '2024-02-20 14:30:00'),
('ProPvPer', 'propvp@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vip', 75.00, 23880, 1523, 312, 0, 1, '2025-01-10 18:00:00', '2024-03-05 09:15:00'),
('DiamondHunter', 'diamond@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 45.00, 22020, 734, 289, 1, 1, NOW(), '2024-03-18 16:45:00'),
('MCKral', 'mckral@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mvpplus', 520.00, 20700, 621, 198, 0, 1, '2025-01-09 22:00:00', '2024-04-02 11:00:00'),
('ShadowX', 'shadow@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vip', 90.00, 18720, 892, 445, 1, 1, NOW(), '2024-04-15 08:30:00'),
('TurkGamer', 'turkgamer@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 30.00, 17880, 567, 321, 0, 1, '2025-01-08 15:00:00', '2024-05-10 13:20:00'),
('BuildMaster', 'builder@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 60.00, 16560, 234, 156, 0, 1, '2025-01-07 20:00:00', '2024-05-25 17:00:00'),
('EfsaneOyuncu', 'efsane@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 15.00, 15240, 445, 267, 1, 1, NOW(), '2024-06-08 10:45:00'),
('NetherKing', 'nether@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 40.00, 13920, 678, 334, 0, 1, '2025-01-06 12:00:00', '2024-06-20 14:00:00'),
('CreeperSlayer', 'creeper@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 20.00, 13080, 823, 512, 1, 1, NOW(), '2024-07-01 09:00:00'),
('SkyWarrior', 'skywarrior@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 10.00, 12060, 534, 398, 0, 1, '2025-01-05 18:30:00', '2024-07-15 16:30:00'),
('AdminGiyuwb', 'admin@giyuwb.com.tr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner', 99999.00, 50000, 5000, 100, 1, 1, NOW(), '2024-01-01 00:00:00'),
('ModeratorAli', 'modali@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'moderator', 500.00, 30000, 2000, 300, 1, 1, NOW(), '2024-01-10 00:00:00');

INSERT INTO `player_server_stats` (`user_id`, `server_id`, `play_time`, `kills`, `deaths`, `blocks_broken`, `blocks_placed`, `mob_kills`, `balance`, `level`, `exp`, `last_played`) VALUES
(1, 1, 18000, 800, 250, 125000, 98000, 3400, 45000.50, 42, 125000, NOW()),
(1, 2, 8000, 200, 80, 45000, 62000, 1200, 12000.00, 28, 67000, '2025-01-09 15:00:00'),
(1, 3, 2920, 247, 102, 5000, 2000, 100, 3000.00, 15, 18000, '2025-01-08 20:00:00'),
(2, 2, 15000, 500, 300, 200000, 180000, 5000, 78000.00, 55, 200000, NOW()),
(2, 1, 10260, 486, 267, 80000, 65000, 2100, 25000.00, 35, 95000, NOW()),
(3, 3, 20000, 1400, 280, 15000, 8000, 500, 8000.00, 60, 300000, '2025-01-10 18:00:00'),
(3, 1, 3880, 123, 32, 25000, 18000, 800, 5500.00, 18, 22000, '2025-01-05 10:00:00'),
(4, 1, 22020, 734, 289, 180000, 150000, 4500, 55000.00, 48, 160000, NOW()),
(5, 2, 14000, 400, 120, 160000, 140000, 3800, 92000.00, 52, 185000, '2025-01-09 22:00:00'),
(5, 1, 6700, 221, 78, 70000, 55000, 1800, 18000.00, 30, 72000, '2025-01-08 14:00:00'),
(6, 3, 12000, 800, 380, 8000, 4000, 300, 5000.00, 45, 140000, NOW()),
(6, 1, 6720, 92, 65, 40000, 35000, 1000, 12000.00, 22, 38000, NOW()),
(7, 1, 17880, 567, 321, 95000, 78000, 2800, 32000.00, 38, 108000, '2025-01-08 15:00:00'),
(8, 1, 4560, 34, 56, 250000, 280000, 200, 8000.00, 20, 28000, '2025-01-07 20:00:00'),
(8, 5, 12000, 200, 100, 50000, 30000, 600, 15000.00, 35, 90000, '2025-01-07 18:00:00'),
(9, 1, 15240, 445, 267, 72000, 58000, 2200, 22000.00, 33, 88000, NOW()),
(10, 1, 8000, 400, 200, 55000, 42000, 1500, 15000.00, 28, 62000, '2025-01-06 12:00:00'),
(10, 3, 5920, 278, 134, 3000, 1500, 200, 4000.00, 20, 35000, '2025-01-05 16:00:00'),
(11, 3, 9000, 700, 400, 6000, 3000, 250, 6000.00, 38, 105000, NOW()),
(11, 1, 4080, 123, 112, 30000, 25000, 800, 8000.00, 16, 20000, NOW()),
(12, 2, 12060, 534, 398, 130000, 110000, 3200, 42000.00, 40, 120000, '2025-01-05 18:30:00');

INSERT INTO `product_categories` (`name`, `slug`, `description`, `icon`, `server_id`, `sort_order`) VALUES
('Ranklar', 'ranklar', 'VIP, MVP ve MVP+ üyelik paketleri', '⭐', NULL, 1),
('Kasalar', 'kasalar', 'Özel item kazanabileceğin kasa anahtarları', '🔑', NULL, 2),
('Komutlar', 'komutlar', 'Özel komut yetkileri', '⚡', NULL, 3),
('Kozmetikler', 'kozmetikler', 'Özel efektler ve görünümler', '🎨', NULL, 4),
('Survival Ürünler', 'survival-urunler', 'Survival sunucuya özel ürünler', '🌲', 1, 5),
('SkyBlock Ürünler', 'skyblock-urunler', 'SkyBlock sunucuya özel ürünler', '🏝️', 2, 6),
('PvP Ürünler', 'pvp-urunler', 'PvP sunucuya özel ürünler', '⚔️', 3, 7);

INSERT INTO `products` (`category_id`, `server_id`, `name`, `slug`, `description`, `short_description`, `icon`, `price`, `discount_price`, `currency`, `duration_days`, `commands`, `is_featured`, `is_popular`, `is_active`, `sort_order`, `total_sold`) VALUES
(1, NULL, 'VIP Üyelik', 'vip-uyelik', 'Özel komutlar, kit ve ayrıcalıklar ile oyun deneyimini geliştir. /fly, /heal, /feed komutları, özel VIP kiti ve daha fazlası.', 'Özel komutlar, kit ve ayrıcalıklar', '⭐', 49.90, NULL, 'TRY', NULL, '["lp user {player} parent set vip"]', 1, 1, 1, 1, 156),
(1, NULL, 'MVP Üyelik', 'mvp-uyelik', 'VIP\'in tüm özellikleri + ekstra komutlar, pet sistemi, özel partiküller ve daha fazlası.', 'VIP+ ekstra özellikler', '👑', 99.90, NULL, 'TRY', NULL, '["lp user {player} parent set mvp"]', 1, 1, 1, 2, 89),
(1, NULL, 'MVP+ Üyelik', 'mvpplus-uyelik', 'En yüksek rank! Tüm özellikler, özel efektler, öncelikli destek ve exclusive içerikler.', 'En üst düzey rank', '💎', 149.90, NULL, 'TRY', NULL, '["lp user {player} parent set mvpplus"]', 1, 0, 1, 3, 42),
(2, 1, 'Spawner Kasası Anahtarı', 'spawner-kasasi', 'Özel spawner\'lar kazanma şansı! Nadir itemler içerir. Creeper, Skeleton, Zombie ve daha fazla spawner.', 'Nadir spawnerlar kazanma şansı', '🔑', 14.90, NULL, 'TRY', NULL, '["crate give {player} spawner 1"]', 0, 0, 1, 4, 324),
(2, 3, 'Kılıç Kasası Anahtarı', 'kilic-kasasi', 'Efsanevi kılıçlar ve silahlar kazanma şansı. Sharpness V, Fire Aspect II ve daha fazlası.', 'Efsanevi silahlar kazanma şansı', '⚔️', 14.90, NULL, 'TRY', NULL, '["crate give {player} sword 1"]', 0, 0, 1, 5, 267),
(3, 1, 'Fly Komutu', 'fly-komutu', 'Survival sunucuda 30 gün boyunca /fly komutu kullanma yetkisi.', '30 gün uçma yetkisi', '🪽', 29.90, NULL, 'TRY', 30, '["lp user {player} permission settemp essentials.fly true 30d"]', 0, 0, 1, 6, 198),
(7, 3, 'Kit VIP', 'kit-vip', 'Her gün kullanabileceğin güçlü PvP kiti. Diamond set, enchanted silahlar ve golden apple.', 'Güçlü günlük PvP kiti', '🛡️', 19.90, NULL, 'TRY', NULL, '["lp user {player} permission set essentials.kit.vip true"]', 0, 0, 1, 7, 145),
(3, NULL, 'WorldEdit Yetkisi', 'worldedit', 'Creative sunucuda WorldEdit kullanma yetkisi. //set, //replace, //copy ve tüm WE komutları.', 'WorldEdit komut yetkisi', '🎨', 24.90, NULL, 'TRY', NULL, '["lp user {player} permission set worldedit.* true"]', 0, 0, 1, 8, 67),
(5, 1, 'Ekstra Ev Hakkı', 'ekstra-ev', '5 adet ekstra ev kurma hakkı. /sethome ile daha fazla ev kaydet.', '+5 ev hakkı', '🏠', 9.90, NULL, 'TRY', NULL, '["lp user {player} permission set essentials.sethome.multiple.extra true"]', 0, 0, 1, 9, 412);

INSERT INTO `credit_packages` (`name`, `credits`, `bonus_credits`, `price`, `currency`, `features`, `is_popular`, `sort_order`) VALUES
('Başlangıç', 100, 0, 9.90, 'TRY', '["Mağaza alışverişi", "Anında yükleme", "7/24 destek"]', 0, 1),
('Standart', 250, 25, 22.90, 'TRY', '["Mağaza alışverişi", "Anında yükleme", "7/24 destek", "+%10 bonus"]', 0, 2),
('Premium', 500, 100, 39.90, 'TRY', '["Mağaza alışverişi", "Anında yükleme", "7/24 destek", "+%20 bonus", "Özel rozet"]', 1, 3),
('Ultimate', 1000, 300, 74.90, 'TRY', '["Mağaza alışverişi", "Anında yükleme", "7/24 destek", "+%30 bonus", "Özel rozet", "VIP destek"]', 0, 4);

INSERT INTO `game_modes` (`server_id`, `name`, `slug`, `description`, `icon`, `banner_color`, `features`, `current_players`, `is_active`, `is_coming_soon`, `sort_order`) VALUES
(1, 'Survival', 'survival', 'Klasik hayatta kalma deneyimi. Kaynak topla, ev yap, keşfet ve hayatta kal!', '🌲', 'surv', '["Towny", "mcMMO", "Jobs", "Ekonomi", "Claim"]', 64, 1, 0, 1),
(2, 'SkyBlock', 'skyblock', 'Havada bir ada ile başla, kaynakları genişlet ve adanı büyük bir imparatorluğa dönüştür.', '🏝️', 'sky', '["Ada Sistemi", "Görevler", "Minion", "Ekonomi"]', 38, 1, 0, 2),
(3, 'PvP', 'pvp', 'Diğer oyunculara karşı savaş! KitPvP, Duels ve Practice modları.', '⚔️', 'pvp', '["KitPvP", "Duels", "Practice", "Ranked", "Turnuvalar"]', 29, 1, 0, 3),
(4, 'MiniGames', 'minigames', 'BedWars, SkyWars, TNT Run ve daha birçok eğlenceli mini oyun.', '🎯', 'mini', '["BedWars", "SkyWars", "TNT Run", "Build Battle"]', 16, 1, 0, 4),
(5, 'Factions', 'factions', 'Klan kur, toprak fethet, düşman kalelerini ele geçir ve güç kazan!', '🏰', 'fac', '["Klan Sistemi", "Savaşlar", "Raid", "TNT Cannon"]', 0, 1, 1, 5);

INSERT INTO `orders` (`order_number`, `user_id`, `total_amount`, `discount_amount`, `final_amount`, `currency`, `payment_method`, `status`, `completed_at`, `created_at`) VALUES
('GYW-20250110-001', 1, 14.90, 0, 14.90, 'credit', 'credit', 'completed', '2025-01-10 14:30:00', '2025-01-10 14:30:00'),
('GYW-20250110-002', 1, 14.90, 0, 14.90, 'credit', 'credit', 'completed', '2025-01-10 14:32:00', '2025-01-10 14:32:00'),
('GYW-20250109-001', 2, 99.90, 0, 99.90, 'TRY', 'credit_card', 'completed', '2025-01-09 16:00:00', '2025-01-09 16:00:00'),
('GYW-20250109-002', 9, 29.90, 0, 29.90, 'credit', 'credit', 'completed', '2025-01-09 18:00:00', '2025-01-09 18:00:00'),
('GYW-20250108-001', 3, 14.90, 0, 14.90, 'credit', 'credit', 'completed', '2025-01-08 20:00:00', '2025-01-08 20:00:00'),
('GYW-20250108-002', 5, 49.90, 0, 49.90, 'TRY', 'credit_card', 'completed', '2025-01-08 12:00:00', '2025-01-08 12:00:00'),
('GYW-20250107-001', 7, 9.90, 0, 9.90, 'credit', 'credit', 'completed', '2025-01-07 15:00:00', '2025-01-07 15:00:00'),
('GYW-20250107-002', 6, 19.90, 0, 19.90, 'credit', 'credit', 'completed', '2025-01-07 18:00:00', '2025-01-07 18:00:00'),
('GYW-20250106-001', 8, 24.90, 0, 24.90, 'credit', 'credit', 'completed', '2025-01-06 10:00:00', '2025-01-06 10:00:00'),
('GYW-20250106-002', 4, 14.90, 0, 14.90, 'credit', 'credit', 'completed', '2025-01-06 14:00:00', '2025-01-06 14:00:00');

INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `server_id`, `server_name`, `quantity`, `unit_price`, `total_price`, `commands_executed`) VALUES
(1, 4, 'Spawner Kasası Anahtarı', 1, 'Survival', 1, 14.90, 14.90, 1),
(2, 4, 'Spawner Kasası Anahtarı', 1, 'Survival', 1, 14.90, 14.90, 1),
(3, 2, 'VIP Üyelik', NULL, NULL, 1, 99.90, 99.90, 1),
(4, 6, 'Fly Komutu', 1, 'Survival', 1, 29.90, 29.90, 1),
(5, 5, 'Kılıç Kasası Anahtarı', 3, 'PvP', 1, 14.90, 14.90, 1),
(6, 1, 'Rank Yükseltme', 2, 'SkyBlock', 1, 49.90, 49.90, 1),
(7, 9, 'Elytra', 1, 'Survival', 1, 9.90, 9.90, 1),
(8, 7, 'Kit VIP', 3, 'PvP', 1, 19.90, 19.90, 1),
(9, 8, 'WorldEdit Yetkisi', NULL, NULL, 1, 24.90, 24.90, 1),
(10, 4, 'Spawner Kasası Anahtarı', 1, 'Survival', 1, 14.90, 14.90, 1);

INSERT INTO `credit_transactions` (`user_id`, `type`, `amount`, `balance_before`, `balance_after`, `description`, `reference_type`, `payment_method`, `created_at`) VALUES
(1, 'deposit', 500.00, 0, 500.00, 'Premium kredi paketi yüklendi', 'credit_package', 'credit_card', '2025-01-05 10:00:00'),
(1, 'purchase', -14.90, 500.00, 485.10, 'Spawner Kasası Anahtarı satın alındı', 'order', 'credit', '2025-01-10 14:30:00'),
(1, 'purchase', -14.90, 485.10, 470.20, 'Spawner Kasası Anahtarı satın alındı', 'order', 'credit', '2025-01-10 14:32:00'),
(2, 'deposit', 250.00, 0, 250.00, 'Standart kredi paketi yüklendi', 'credit_package', 'credit_card', '2025-01-03 12:00:00'),
(5, 'deposit', 1000.00, 0, 1000.00, 'Ultimate kredi paketi yüklendi', 'credit_package', 'bank_transfer', '2025-01-02 09:00:00'),
(5, 'purchase', -49.90, 1000.00, 950.10, 'VIP Üyelik satın alındı', 'order', 'credit', '2025-01-08 12:00:00'),
(9, 'deposit', 100.00, 0, 100.00, 'Başlangıç kredi paketi yüklendi', 'credit_package', 'credit_card', '2025-01-09 17:00:00'),
(9, 'purchase', -29.90, 100.00, 70.10, 'Fly Komutu satın alındı', 'order', 'credit', '2025-01-09 18:00:00');

INSERT INTO `coupons` (`code`, `description`, `discount_type`, `discount_value`, `min_purchase`, `usage_limit`, `usage_per_user`, `is_active`, `expires_at`) VALUES
('HOSGELDIN', 'Yeni üye indirim kodu', 'percent', 10.00, 20.00, NULL, 1, 1, '2025-12-31 23:59:59'),
('YAZ2025', 'Yaz kampanyası', 'percent', 20.00, 50.00, 100, 1, 1, '2025-08-31 23:59:59'),
('VIP50', 'VIP indirimi', 'fixed', 50.00, 100.00, 50, 1, 1, '2025-06-30 23:59:59'),
('DISCORD10', 'Discord özel kodu', 'percent', 10.00, NULL, 500, 1, 1, '2025-12-31 23:59:59');

INSERT INTO `faq` (`question`, `answer`, `category`, `sort_order`) VALUES
('Sunucuya nasıl bağlanırım?', 'Minecraft\'ı açın, Multiplayer > Add Server kısmına play.giyuwb.com.tr IP adresini yazarak bağlanabilirsiniz. Sunucu 1.8-1.21 arası tüm sürümleri desteklemektedir.', 'genel', 1),
('Kayıt olmak zorunlu mu?', 'Evet, sunucuya ilk girişinizde /register şifre şifre komutu ile kayıt olmanız gerekmektedir. Sonraki girişlerde /login şifre ile giriş yapabilirsiniz.', 'genel', 2),
('Kredi nasıl yüklenir?', 'Web sitemizden Kredi sayfasına giderek istediğiniz paketi seçebilirsiniz. Kredi kartı, banka havalesi ve Papara ile ödeme yapılabilir.', 'odeme', 3),
('Satın aldığım ürün gelmedi, ne yapmalıyım?', 'Öncelikle sunucuya bağlı olduğunuzdan emin olun. Ürün 5 dakika içinde otomatik verilir. Hâlâ gelmediyse Discord sunucumuzda ticket açın.', 'odeme', 4),
('Haksız ban yedim, itiraz edebilir miyim?', 'Discord sunucumuzda #ban-itiraz kanalından itiraz formunu doldurabilirsiniz. İtirazlar 48 saat içinde değerlendirilir.', 'destek', 5),
('Sunucu lag yapıyor, ne yapabilirim?', 'İnternet bağlantınızı kontrol edin. Sunucu tarafında bir sorun olması durumunda Discord duyuru kanalımızdan bilgi verilir.', 'teknik', 6),
('Launcher nedir ve neden kullanmalıyım?', 'Giyuwb Launcher, sunucumuza özel geliştirilmiş bir başlatıcıdır. Otomatik mod yükleme, optimize ayarlar ve tek tıkla bağlanma özelliği sunar.', 'teknik', 7);

INSERT INTO `launcher_versions` (`version`, `platform`, `download_url`, `file_size`, `changelog`, `min_requirements`, `is_latest`, `released_at`) VALUES
('2.4.1', 'windows', '/downloads/GiyuwbLauncher-2.4.1-win.exe', '68 MB', 'Bug düzeltmeleri ve performans iyileştirmeleri', '{"os": "Windows 10+", "ram": "4 GB", "java": "Java 17+"}', 1, '2025-01-08 12:00:00'),
('2.4.1', 'macos', '/downloads/GiyuwbLauncher-2.4.1-mac.dmg', '72 MB', 'Bug düzeltmeleri ve performans iyileştirmeleri', '{"os": "macOS 12+", "ram": "4 GB", "java": "Java 17+"}', 1, '2025-01-08 12:00:00'),
('2.4.1', 'linux', '/downloads/GiyuwbLauncher-2.4.1-linux.AppImage', '64 MB', 'Bug düzeltmeleri ve performans iyileştirmeleri', '{"os": "Ubuntu 20.04+ / Fedora 36+", "ram": "4 GB", "java": "Java 17+"}', 1, '2025-01-08 12:00:00');

INSERT INTO `achievements` (`name`, `slug`, `description`, `icon`, `category`, `requirement_type`, `requirement_value`, `reward_credits`, `reward_exp`, `rarity`) VALUES
('İlk Adım', 'ilk-adim', 'Sunucuya ilk kez bağlan', '👣', 'genel', 'first_login', 1, 10, 100, 'common'),
('Madenci', 'madenci', '1000 blok kır', '⛏️', 'mining', 'blocks_broken', 1000, 25, 500, 'common'),
('Uzman Madenci', 'uzman-madenci', '50.000 blok kır', '💎', 'mining', 'blocks_broken', 50000, 100, 2500, 'rare'),
('Savaşçı', 'savasci', '100 oyuncu öldür', '⚔️', 'pvp', 'kills', 100, 50, 1000, 'uncommon'),
('Efsane Savaşçı', 'efsane-savasci', '1000 oyuncu öldür', '🏆', 'pvp', 'kills', 1000, 250, 5000, 'epic'),
('Yaşayan Efsane', 'yasayan-efsane', '5000 oyuncu öldür', '👑', 'pvp', 'kills', 5000, 1000, 15000, 'legendary'),
('Zamansız', 'zamansiz', '100 saat oyna', '⏰', 'playtime', 'play_time', 6000, 75, 1500, 'uncommon'),
('Hayatsız', 'hayatsiz', '500 saat oyna', '🌙', 'playtime', 'play_time', 30000, 300, 7500, 'epic'),
('Mimar', 'mimar', '10.000 blok yerleştir', '🏗️', 'building', 'blocks_placed', 10000, 50, 1000, 'uncommon'),
('Zengin', 'zengin', '100.000 oyun içi para kazan', '💰', 'economy', 'balance', 100000, 100, 2000, 'rare');

INSERT INTO `user_achievements` (`user_id`, `achievement_id`, `progress`, `is_completed`, `completed_at`) VALUES
(1, 1, 1, 1, '2024-01-15 10:05:00'),
(1, 2, 1000, 1, '2024-02-01 15:00:00'),
(1, 3, 50000, 1, '2024-08-15 20:00:00'),
(1, 4, 100, 1, '2024-03-20 18:00:00'),
(1, 5, 1000, 1, '2024-10-05 22:00:00'),
(1, 7, 6000, 1, '2024-04-10 12:00:00'),
(1, 8, 28920, 0, NULL),
(2, 1, 1, 1, '2024-02-20 14:35:00'),
(2, 2, 1000, 1, '2024-03-15 10:00:00'),
(2, 4, 100, 1, '2024-05-10 16:00:00'),
(2, 7, 6000, 1, '2024-06-01 08:00:00'),
(3, 1, 1, 1, '2024-03-05 09:20:00'),
(3, 4, 100, 1, '2024-04-01 14:00:00'),
(3, 5, 1000, 1, '2024-07-20 20:00:00'),
(3, 6, 1523, 0, NULL);

INSERT INTO `bans` (`user_id`, `banned_by`, `ban_type`, `reason`, `server_id`, `is_active`, `expires_at`, `created_at`) VALUES
(7, 14, 'temp', 'Küfür ve hakaret', NULL, 0, '2025-01-10 15:00:00', '2025-01-08 15:00:00'),
(10, 13, 'temp', 'Hile kullanımı şüphesi', 3, 0, '2025-01-12 12:00:00', '2025-01-06 12:00:00');

INSERT INTO `tickets` (`ticket_number`, `user_id`, `assigned_to`, `category`, `priority`, `subject`, `status`, `server_id`, `created_at`) VALUES
('TKT-00001', 1, 14, 'odeme', 'medium', 'Satın aldığım ürün gelmedi', 'resolved', 1, '2025-01-09 10:00:00'),
('TKT-00002', 3, 13, 'hile_rapor', 'high', 'Oyuncu xHacker fly kullanıyor', 'in_progress', 3, '2025-01-10 08:00:00'),
('TKT-00003', 7, NULL, 'ban_itiraz', 'medium', 'Haksız ban itirazı', 'open', NULL, '2025-01-08 16:00:00'),
('TKT-00004', 5, 14, 'teknik', 'low', 'Launcher açılmıyor', 'resolved', NULL, '2025-01-07 14:00:00'),
('TKT-00005', 9, NULL, 'genel', 'low', 'Nasıl VIP olurum?', 'closed', NULL, '2025-01-06 09:00:00');

INSERT INTO `ticket_messages` (`ticket_id`, `user_id`, `message`, `is_staff_reply`, `created_at`) VALUES
(1, 1, 'Merhaba, dün gece Spawner Kasası Anahtarı satın aldım ama oyunda gelmedi. Sipariş numaram GYW-20250110-001.', 0, '2025-01-09 10:00:00'),
(1, 14, 'Merhaba, kontrol ediyorum. Birazdan bilgi vereceğim.', 1, '2025-01-09 10:15:00'),
(1, 14, 'Ürününüz başarıyla teslim edildi. Envanterinizi kontrol ediniz. İyi oyunlar!', 1, '2025-01-09 10:25:00'),
(1, 1, 'Geldi, teşekkür ederim!', 0, '2025-01-09 10:30:00'),
(2, 3, 'PvP sunucusunda xHacker isimli oyuncu fly hack kullanıyor. Kanıt videom var.', 0, '2025-01-10 08:00:00'),
(2, 13, 'Teşekkürler, inceliyoruz. Kanıt videosunu Discord üzerinden gönderebilir misiniz?', 1, '2025-01-10 08:30:00'),
(3, 7, 'Küfür etmedim, yanlış anlaşılma oldu. Lütfen chat loglarını kontrol edin.', 0, '2025-01-08 16:00:00'),
(5, 9, 'VIP olmak istiyorum, nasıl satın alabilirim?', 0, '2025-01-06 09:00:00'),
(5, 14, 'Mağaza sayfamızdan VIP üyelik satın alabilirsiniz. Kredi yükleyip mağazadan alım yapabilirsiniz.', 1, '2025-01-06 09:30:00');

INSERT INTO `notifications` (`user_id`, `type`, `title`, `message`, `icon`, `action_url`, `is_read`, `created_at`) VALUES
(1, 'purchase', 'Satın Alma Başarılı', 'Spawner Kasası Anahtarı başarıyla satın alındı.', '🛒', '/orders', 1, '2025-01-10 14:30:00'),
(1, 'purchase', 'Satın Alma Başarılı', 'Spawner Kasası Anahtarı başarıyla satın alındı.', '🛒', '/orders', 1, '2025-01-10 14:32:00'),
(1, 'system', 'Hoş Geldin!', 'Giyuwb Network\'e hoş geldin! İyi oyunlar dileriz.', '👋', NULL, 1, '2024-01-15 10:00:00'),
(2, 'rank', 'Rank Yükseltme', 'MVP rankına yükseltildiniz. Tebrikler!', '👑', NULL, 1, '2025-01-09 16:00:00'),
(3, 'ticket', 'Ticket Güncellendi', 'TKT-00002 numaralı destek talebiniz güncellendi.', '📋', '/tickets/TKT-00002', 0, '2025-01-10 08:30:00'),
(7, 'ban', 'Ban Bilgilendirme', '2 günlük geçici ban uygulandı. Sebep: Küfür ve hakaret.', '⛔', NULL, 1, '2025-01-08 15:00:00'),
(7, 'system', 'Ban Süresi Doldu', 'Ban süreniz dolmuştur. Kurallara uymanızı rica ederiz.', '✅', NULL, 0, '2025-01-10 15:00:00');

INSERT INTO `votes` (`user_id`, `vote_site`, `reward_credits`, `ip_address`, `created_at`) VALUES
(1, 'minecraft-sunucular.com', 5, '192.168.1.1', '2025-01-10 10:00:00'),
(1, 'mclisttr.com', 5, '192.168.1.1', '2025-01-10 10:05:00'),
(2, 'minecraft-sunucular.com', 5, '192.168.1.2', '2025-01-10 11:00:00'),
(4, 'minecraft-sunucular.com', 5, '192.168.1.4', '2025-01-10 09:00:00'),
(6, 'mclisttr.com', 5, '192.168.1.6', '2025-01-10 12:00:00'),
(9, 'minecraft-sunucular.com', 5, '192.168.1.9', '2025-01-10 08:00:00'),
(11, 'minecraft-sunucular.com', 5, '192.168.1.11', '2025-01-10 14:00:00');

CREATE OR REPLACE VIEW `v_recent_purchases` AS
SELECT 
    oi.id,
    u.username,
    u.avatar_url,
    s.display_name AS server_name,
    s.game_mode,
    oi.product_name,
    p.icon AS product_icon,
    oi.total_price,
    o.created_at
FROM order_items oi
JOIN orders o ON o.id = oi.order_id
JOIN users u ON u.id = o.user_id
LEFT JOIN servers s ON s.id = oi.server_id
LEFT JOIN products p ON p.id = oi.product_id
WHERE o.status = 'completed'
ORDER BY o.created_at DESC
LIMIT 20;

CREATE OR REPLACE VIEW `v_player_rankings` AS
SELECT 
    u.id,
    u.username,
    u.avatar_url,
    u.role,
    u.total_play_time,
    u.total_kills,
    u.total_deaths,
    u.total_blocks_broken,
    u.is_online,
    u.last_login,
    CASE WHEN u.total_deaths > 0 
        THEN ROUND(u.total_kills / u.total_deaths, 2) 
        ELSE u.total_kills 
    END AS kd_ratio
FROM users u
WHERE u.role NOT IN ('admin', 'owner')
ORDER BY u.total_play_time DESC;

CREATE OR REPLACE VIEW `v_server_rankings` AS
SELECT 
    pss.id,
    u.username,
    u.avatar_url,
    u.role,
    s.display_name AS server_name,
    s.slug AS server_slug,
    s.game_mode,
    pss.play_time,
    pss.kills,
    pss.deaths,
    pss.blocks_broken,
    pss.blocks_placed,
    pss.balance,
    pss.level,
    pss.exp,
    pss.island_level,
    pss.last_played,
    CASE WHEN pss.deaths > 0 
        THEN ROUND(pss.kills / pss.deaths, 2) 
        ELSE pss.kills 
    END AS kd_ratio
FROM player_server_stats pss
JOIN users u ON u.id = pss.user_id
JOIN servers s ON s.id = pss.server_id
ORDER BY pss.play_time DESC;

CREATE OR REPLACE VIEW `v_online_players` AS
SELECT 
    u.id,
    u.username,
    u.avatar_url,
    u.role,
    u.last_server,
    u.last_login
FROM users u
WHERE u.is_online = 1
ORDER BY u.last_login DESC;

CREATE OR REPLACE VIEW `v_store_products` AS
SELECT 
    p.*,
    pc.name AS category_name,
    pc.slug AS category_slug,
    s.display_name AS server_name,
    s.slug AS server_slug,
    COALESCE(p.discount_price, p.price) AS final_price
FROM products p
LEFT JOIN product_categories pc ON pc.id = p.category_id
LEFT JOIN servers s ON s.id = p.server_id
WHERE p.is_active = 1
ORDER BY p.sort_order ASC;


CREATE PROCEDURE `sp_add_credits`(
    IN p_user_id INT,
    IN p_amount DECIMAL(10,2),
    IN p_description VARCHAR(500),
    IN p_payment_method VARCHAR(32)
)
BEGIN
    DECLARE v_current_balance DECIMAL(10,2);
    
    SELECT credits INTO v_current_balance FROM users WHERE id = p_user_id FOR UPDATE;
    
    UPDATE users SET credits = credits + p_amount WHERE id = p_user_id;
    
    INSERT INTO credit_transactions (user_id, type, amount, balance_before, balance_after, description, reference_type, payment_method)
    VALUES (p_user_id, 'deposit', p_amount, v_current_balance, v_current_balance + p_amount, p_description, 'credit_package', p_payment_method);
    
    INSERT INTO notifications (user_id, type, title, message, icon)
    VALUES (p_user_id, 'system', 'Kredi Yüklendi', CONCAT(p_amount, ' kredi hesabınıza eklendi.'), '💰');
END //

CREATE PROCEDURE `sp_spend_credits`(
    IN p_user_id INT,
    IN p_amount DECIMAL(10,2),
    IN p_description VARCHAR(500),
    IN p_order_id BIGINT,
    OUT p_success TINYINT
)
BEGIN
    DECLARE v_current_balance DECIMAL(10,2);
    
    SELECT credits INTO v_current_balance FROM users WHERE id = p_user_id FOR UPDATE;
    
    IF v_current_balance >= p_amount THEN
        UPDATE users SET credits = credits - p_amount WHERE id = p_user_id;
        
        INSERT INTO credit_transactions (user_id, type, amount, balance_before, balance_after, description, reference_type, reference_id, payment_method)
        VALUES (p_user_id, 'purchase', -p_amount, v_current_balance, v_current_balance - p_amount, p_description, 'order', p_order_id, 'credit');
        
        SET p_success = 1;
    ELSE
        SET p_success = 0;
    END IF;
END //

CREATE PROCEDURE `sp_search_player`(
    IN p_query VARCHAR(64)
)
BEGIN
    SELECT 
        u.id, u.username, u.avatar_url, u.role,
        u.total_play_time, u.total_kills, u.total_deaths,
        u.is_online, u.last_login, u.created_at,
        u.credits
    FROM users u
    WHERE u.username LIKE CONCAT('%', p_query, '%')
    ORDER BY 
        CASE WHEN u.username = p_query THEN 0
             WHEN u.username LIKE CONCAT(p_query, '%') THEN 1
             ELSE 2
        END,
        u.total_play_time DESC
    LIMIT 20;
END //

CREATE PROCEDURE `sp_get_daily_stats`()
BEGIN
    SELECT 
        (SELECT COUNT(*) FROM users) AS total_users,
        (SELECT COUNT(*) FROM users WHERE is_online = 1) AS online_players,
        (SELECT COALESCE(MAX(current_players), 0) FROM servers) AS peak_today,
        (SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE() AND status = 'completed') AS orders_today,
        (SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE DATE(created_at) = CURDATE() AND status = 'completed') AS revenue_today,
        (SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()) AS new_users_today,
        (SELECT COUNT(*) FROM tickets WHERE status IN ('open', 'in_progress')) AS open_tickets;
END //

DELIMITER ;

CREATE TRIGGER `trg_order_completed` 
AFTER UPDATE ON `orders`
FOR EACH ROW
BEGIN
    IF NEW.status = 'completed' AND OLD.status != 'completed' THEN
        UPDATE products p
        JOIN order_items oi ON oi.product_id = p.id
        SET p.total_sold = p.total_sold + oi.quantity
        WHERE oi.order_id = NEW.id;
    END IF;
END //

CREATE TRIGGER `trg_new_user` 
AFTER INSERT ON `users`
FOR EACH ROW
BEGIN
    INSERT INTO notifications (user_id, type, title, message, icon)
    VALUES (NEW.id, 'system', 'Hoş Geldin!', 'Giyuwb Network\'e hoş geldin! İyi oyunlar dileriz.', '👋');
    
    INSERT INTO user_logs (user_id, action, description)
    VALUES (NEW.id, 'register', CONCAT('Yeni kullanıcı kaydı: ', NEW.username));
END //

CREATE TRIGGER `trg_new_ban`
AFTER INSERT ON `bans`
FOR EACH ROW
BEGIN
    IF NEW.is_active = 1 THEN
        UPDATE users SET is_banned = 1, ban_reason = NEW.reason, ban_expires = NEW.expires_at
        WHERE id = NEW.user_id;
        
        INSERT INTO notifications (user_id, type, title, message, icon)
        VALUES (NEW.user_id, 'ban', 'Ban Bilgilendirme', 
            CONCAT(CASE NEW.ban_type 
                WHEN 'permanent' THEN 'Kalıcı ban' 
                WHEN 'temp' THEN 'Geçici ban' 
                ELSE 'Ban' 
            END, ' uygulandı. Sebep: ', NEW.reason), '⛔');
    END IF;
END //

DELIMITER ;

CREATE INDEX `idx_orders_user_status` ON `orders` (`user_id`, `status`);
CREATE INDEX `idx_orders_created_status` ON `orders` (`created_at`, `status`);
CREATE INDEX `idx_bans_user_active` ON `bans` (`user_id`, `is_active`);
CREATE INDEX `idx_tickets_user_status` ON `tickets` (`user_id`, `status`);
CREATE INDEX `idx_notifications_user_read` ON `notifications` (`user_id`, `is_read`);
CREATE INDEX `idx_votes_user_date` ON `votes` (`user_id`, `created_at`);
CREATE INDEX `idx_pss_server_kills` ON `player_server_stats` (`server_id`, `kills` DESC);
CREATE INDEX `idx_pss_server_playtime` ON `player_server_stats` (`server_id`, `play_time` DESC);
CREATE INDEX `idx_pss_server_level` ON `player_server_stats` (`server_id`, `level` DESC);

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- BITTI AMK!
-- =====================================================