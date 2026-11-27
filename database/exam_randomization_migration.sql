CREATE TABLE IF NOT EXISTS `exam_versions` (
  `version_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id` int(10) UNSIGNED NOT NULL,
  `version_label` char(1) COLLATE utf8mb4_unicode_ci NOT NULL,
  `question_ids` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`version_id`),
  UNIQUE KEY `uq_exam_version` (`exam_id`,`version_label`),
  KEY `idx_exam_versions_exam` (`exam_id`),
  CONSTRAINT `exam_versions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `examinations` (`exam_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `exam_attempts`
  ADD COLUMN `version_id` int(10) UNSIGNED DEFAULT NULL AFTER `current_question_index`,
  ADD KEY `idx_attempt_version` (`version_id`),
  ADD CONSTRAINT `exam_attempts_ibfk_3` FOREIGN KEY (`version_id`) REFERENCES `exam_versions` (`version_id`) ON DELETE SET NULL;
