-- Equipment Remarks Table
-- This table stores remarks/comments for each equipment item

CREATE TABLE IF NOT EXISTS `equipment_remarks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `equipment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `remark` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `equipment_id` (`equipment_id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key constraints if the tables exist
-- ALTER TABLE `equipment_remarks` 
--   ADD CONSTRAINT `fk_equipment_remarks_equipment` 
--   FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE;

-- ALTER TABLE `equipment_remarks` 
--   ADD CONSTRAINT `fk_equipment_remarks_user` 
--   FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
