-- Description: Seed the four approved risk category reference records.
-- Weight values deliberately remain centralized in config/risk.php.

INSERT IGNORE INTO `risk_categories` (`code`,`name`,`description`,`display_order`,`is_active`) VALUES
('weather','Weather','Weather conditions and supported severe-weather information.',1,1),
('health','Health','Destination-specific public-health and travel-health information.',2,1),
('political','Political / Security','Official travel advisories and supported political or security information.',3,1),
('disaster','Natural Disaster','Supported natural-hazard and disaster information.',4,1);
