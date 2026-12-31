-- Description: Phase 5 advanced trip planner fields and itinerary stop details
ALTER TABLE `trips`
    ADD COLUMN `origin` VARCHAR(180) NULL AFTER `name`,
    ADD COLUMN `travel_mode` ENUM('car','bus','train','flight','mixed','other') NOT NULL DEFAULT 'mixed' AFTER `origin`,
    ADD COLUMN `budget_amount` DECIMAL(12,2) NULL AFTER `travel_mode`,
    ADD COLUMN `budget_currency` CHAR(3) NOT NULL DEFAULT 'INR' AFTER `budget_amount`;

ALTER TABLE `trip_destinations`
    ADD COLUMN `planned_visit_date` DATE NULL AFTER `planned_departure_date`,
    ADD COLUMN `arrival_time` TIME NULL AFTER `planned_visit_date`,
    ADD COLUMN `departure_time` TIME NULL AFTER `arrival_time`,
    ADD COLUMN `activity_title` VARCHAR(180) NULL AFTER `departure_time`,
    ADD COLUMN `transport_mode` ENUM('walk','car','bus','train','flight','boat','other') NOT NULL DEFAULT 'other' AFTER `activity_title`,
    ADD COLUMN `estimated_cost` DECIMAL(12,2) NULL AFTER `transport_mode`,
    ADD COLUMN `currency` CHAR(3) NOT NULL DEFAULT 'INR' AFTER `estimated_cost`;
