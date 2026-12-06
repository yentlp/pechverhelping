CREATE DATABASE IF NOT EXISTS roadside_assistance;
USE roadside_assistance;

-- roadside_assistance.resolution_options definition

CREATE TABLE `resolution_options` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- roadside_assistance.roles definition

CREATE TABLE `roles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`name`) VALUES ('klant'), ('monteur'), ('beheerder')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);


-- roadside_assistance.users definition

CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- roadside_assistance.user_roles definition

CREATE TABLE `user_roles` (
  `user_id` int unsigned NOT NULL,
  `role_id` int unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `fk_user_roles_role` (`role_id`),
  CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- roadside_assistance.vehicles definition

CREATE TABLE `vehicles` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `license_plate` varchar(20) NOT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `license_plate` (`license_plate`),
  KEY `fk_vehicles_user` (`user_id`),
  CONSTRAINT `fk_vehicles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- roadside_assistance.memberships definition

CREATE TABLE `memberships` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `vehicle_id` int unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `base_price_incl_vat` decimal(10,2) NOT NULL,
  `discount_percentage` decimal(5,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `fk_memberships_vehicle` (`vehicle_id`),
  CONSTRAINT `fk_memberships_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`),
  CONSTRAINT `chk_memberships_base_price` CHECK ((`base_price_incl_vat` >= 0)),
  CONSTRAINT `chk_memberships_dates` CHECK ((`end_date` > `start_date`)),
  CONSTRAINT `chk_memberships_discount` CHECK (((`discount_percentage` >= 0) and (`discount_percentage` <= 100)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- roadside_assistance.breakdown_calls definition

CREATE TABLE `breakdown_calls` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `membership_id` int unsigned NOT NULL,
  `mechanic_id` int unsigned DEFAULT NULL,
  `resolution_option_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `location` varchar(255) NOT NULL,
  `problem_description` text NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'open',
  `extra_cost_confirmed_at` datetime DEFAULT NULL,
  `resolution_notes` text,
  `closed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_breakdown_calls_membership` (`membership_id`),
  KEY `fk_breakdown_calls_mechanic` (`mechanic_id`),
  KEY `fk_breakdown_calls_resolution` (`resolution_option_id`),
  CONSTRAINT `fk_breakdown_calls_mechanic` FOREIGN KEY (`mechanic_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_breakdown_calls_membership` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`),
  CONSTRAINT `fk_breakdown_calls_resolution` FOREIGN KEY (`resolution_option_id`) REFERENCES `resolution_options` (`id`),
  CONSTRAINT `chk_breakdown_calls_status` CHECK ((`status` in (_utf8mb4'open',_utf8mb4'accepted',_utf8mb4'on_the_way',_utf8mb4'on_site',_utf8mb4'closed')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- roadside_assistance.company_costs definition

CREATE TABLE `company_costs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `breakdown_call_id` int unsigned NOT NULL,
  `amount_incl_vat` decimal(10,2) NOT NULL,
  `vat_percentage` decimal(5,2) NOT NULL,
  `recorded_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `breakdown_call_id` (`breakdown_call_id`),
  CONSTRAINT `fk_company_costs_breakdown_call` FOREIGN KEY (`breakdown_call_id`) REFERENCES `breakdown_calls` (`id`),
  CONSTRAINT `chk_company_costs_amount` CHECK ((`amount_incl_vat` >= 0)),
  CONSTRAINT `chk_company_costs_vat` CHECK (((`vat_percentage` >= 0) and (`vat_percentage` <= 100)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- roadside_assistance.payments definition

CREATE TABLE `payments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `membership_id` int unsigned DEFAULT NULL,
  `breakdown_call_id` int unsigned DEFAULT NULL,
  `amount_incl_vat` decimal(10,2) NOT NULL,
  `vat_percentage` decimal(5,2) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `paid_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payments_membership` (`membership_id`),
  UNIQUE KEY `uq_payments_breakdown_call` (`breakdown_call_id`),
  CONSTRAINT `fk_payments_breakdown_call` FOREIGN KEY (`breakdown_call_id`) REFERENCES `breakdown_calls` (`id`),
  CONSTRAINT `fk_payments_membership` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`),
  CONSTRAINT `chk_payments_amount` CHECK ((`amount_incl_vat` >= 0)),
  CONSTRAINT `chk_payments_one_reference` CHECK ((((`membership_id` is not null) and (`breakdown_call_id` is null)) or ((`membership_id` is null) and (`breakdown_call_id` is not null)))),
  CONSTRAINT `chk_payments_paid_at` CHECK ((((`status` = _utf8mb4'pending') and (`paid_at` is null)) or ((`status` = _utf8mb4'paid') and (`paid_at` is not null)))),
  CONSTRAINT `chk_payments_status` CHECK ((`status` in (_utf8mb4'pending',_utf8mb4'paid'))),
  CONSTRAINT `chk_payments_vat` CHECK (((`vat_percentage` >= 0) and (`vat_percentage` <= 100)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;