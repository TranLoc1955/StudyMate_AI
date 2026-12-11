-- ==============================================================================
-- StudyMate AI - Complete Database Schema (DDL)
-- Target RDBMS: MySQL 8.0+
-- Charset / Collation: utf8mb4 / utf8mb4_unicode_ci
-- Engine: InnoDB
-- ==============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------------------------
-- 1. Identity & Access Management
-- ------------------------------------------------------------------------------

-- Table: roles
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
    `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(30) NOT NULL,
    `name` VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_roles_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: users
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `role_id` TINYINT UNSIGNED NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `password_hash` VARCHAR(255) DEFAULT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `avatar_url` VARCHAR(500) DEFAULT NULL,
    `auth_provider` ENUM('local', 'google') NOT NULL DEFAULT 'local',
    `provider_id` VARCHAR(191) DEFAULT NULL,
    `status` ENUM('active', 'inactive', 'banned', 'pending_verification') NOT NULL DEFAULT 'pending_verification',
    `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_email` (`email`),
    UNIQUE KEY `uk_users_provider_id` (`provider_id`),
    KEY `idx_users_role_id` (`role_id`),
    KEY `idx_users_status` (`status`),
    CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: user_profiles
DROP TABLE IF EXISTS `user_profiles`;
CREATE TABLE `user_profiles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `university_name` VARCHAR(150) DEFAULT NULL,
    `major_id` INT UNSIGNED DEFAULT NULL,
    `student_code` VARCHAR(50) DEFAULT NULL,
    `academic_year` VARCHAR(20) DEFAULT NULL,
    `bio` TEXT DEFAULT NULL,
    `daily_study_goal_minutes` INT UNSIGNED NOT NULL DEFAULT 60,
    `preferred_learning_mode` ENUM('general', 'document', 'exercise_tutor') NOT NULL DEFAULT 'document',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_user_profiles_user_id` (`user_id`),
    KEY `idx_user_profiles_major_id` (`major_id`),
    CONSTRAINT `fk_user_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_user_profiles_major` FOREIGN KEY (`major_id`) REFERENCES `academic_majors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: user_tokens
DROP TABLE IF EXISTS `user_tokens`;
CREATE TABLE `user_tokens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `token_type` ENUM('refresh_token', 'reset_password', 'email_verification') NOT NULL,
    `token_hash` VARCHAR(128) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `is_revoked` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_tokens_user_type` (`user_id`, `token_type`),
    KEY `idx_user_tokens_hash` (`token_hash`),
    CONSTRAINT `fk_user_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 2. Academic Taxonomy
-- ------------------------------------------------------------------------------

-- Table: academic_majors
DROP TABLE IF EXISTS `academic_majors`;
CREATE TABLE `academic_majors` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_academic_majors_code` (`code`),
    KEY `idx_academic_majors_created_by` (`created_by`),
    CONSTRAINT `fk_academic_majors_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: courses
DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `major_id` INT UNSIGNED NOT NULL,
    `code` VARCHAR(50) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `semester_order` TINYINT UNSIGNED DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_courses_major_id` (`major_id`),
    KEY `idx_courses_code` (`code`),
    KEY `idx_courses_created_by` (`created_by`),
    CONSTRAINT `fk_courses_major` FOREIGN KEY (`major_id`) REFERENCES `academic_majors` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_courses_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: chapters
DROP TABLE IF EXISTS `chapters`;
CREATE TABLE `chapters` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `course_id` INT UNSIGNED NOT NULL,
    `chapter_number` SMALLINT UNSIGNED NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_chapters_course_order` (`course_id`, `chapter_number`),
    CONSTRAINT `fk_chapters_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 3. Knowledge Library & Document Processing (RAG Metadata)
-- ------------------------------------------------------------------------------

-- Table: documents
DROP TABLE IF EXISTS `documents`;
CREATE TABLE `documents` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `chapter_id` INT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `file_type` VARCHAR(20) NOT NULL,
    `mime_type` VARCHAR(100) NOT NULL,
    `file_size_bytes` BIGINT UNSIGNED NOT NULL,
    `total_pages` INT UNSIGNED DEFAULT NULL,
    `visibility` ENUM('private', 'public_pending', 'public_approved', 'public_rejected') NOT NULL DEFAULT 'private',
    `rejection_reason` TEXT DEFAULT NULL,
    `reviewed_by` BIGINT UNSIGNED DEFAULT NULL,
    `reviewed_at` DATETIME DEFAULT NULL,
    `processing_status` ENUM('pending', 'parsing', 'chunking', 'embedding', 'completed', 'failed') NOT NULL DEFAULT 'pending',
    `processing_error` TEXT DEFAULT NULL,
    `is_archived` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_documents_user_visibility` (`user_id`, `visibility`),
    KEY `idx_documents_chapter_id` (`chapter_id`),
    KEY `idx_documents_processing_status` (`processing_status`),
    KEY `idx_documents_reviewed_by` (`reviewed_by`),
    CONSTRAINT `fk_documents_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_documents_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_documents_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: document_chunks
DROP TABLE IF EXISTS `document_chunks`;
CREATE TABLE `document_chunks` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `document_id` BIGINT UNSIGNED NOT NULL,
    `chunk_index` INT UNSIGNED NOT NULL,
    `page_number` INT UNSIGNED DEFAULT NULL,
    `chunk_text` MEDIUMTEXT NOT NULL,
    `token_count` INT UNSIGNED NOT NULL,
    `chroma_id` VARCHAR(64) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_document_chunks_chroma_id` (`chroma_id`),
    KEY `idx_document_chunks_doc_page` (`document_id`, `page_number`),
    KEY `idx_document_chunks_doc_index` (`document_id`, `chunk_index`),
    CONSTRAINT `fk_document_chunks_document` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: document_processing_jobs
DROP TABLE IF EXISTS `document_processing_jobs`;
CREATE TABLE `document_processing_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `document_id` BIGINT UNSIGNED NOT NULL,
    `job_type` ENUM('parse_text', 'generate_embeddings', 'reindex') NOT NULL,
    `status` ENUM('queued', 'processing', 'completed', 'failed') NOT NULL DEFAULT 'queued',
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `payload` JSON DEFAULT NULL,
    `error_message` TEXT DEFAULT NULL,
    `started_at` DATETIME DEFAULT NULL,
    `finished_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_jobs_document_id` (`document_id`),
    KEY `idx_jobs_status_type` (`status`, `job_type`),
    CONSTRAINT `fk_document_processing_jobs_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 4. AI Learning Assistant (Conversations & Messages)
-- ------------------------------------------------------------------------------

-- Table: conversations
DROP TABLE IF EXISTS `conversations`;
CREATE TABLE `conversations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL DEFAULT 'Cuộc trò chuyện mới',
    `learning_mode` ENUM('general', 'document', 'exercise_tutor') NOT NULL DEFAULT 'document',
    `document_id` BIGINT UNSIGNED DEFAULT NULL,
    `course_id` INT UNSIGNED DEFAULT NULL,
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_conversations_user_updated` (`user_id`, `updated_at`),
    KEY `idx_conversations_document_id` (`document_id`),
    KEY `idx_conversations_course_id` (`course_id`),
    CONSTRAINT `fk_conversations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_conversations_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_conversations_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: conversation_messages
DROP TABLE IF EXISTS `conversation_messages`;
CREATE TABLE `conversation_messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `conversation_id` BIGINT UNSIGNED NOT NULL,
    `sender_type` ENUM('user', 'assistant', 'system') NOT NULL,
    `content` MEDIUMTEXT NOT NULL,
    `is_document_based` TINYINT(1) NOT NULL DEFAULT 0,
    `citations` JSON DEFAULT NULL,
    `token_usage` INT UNSIGNED NOT NULL DEFAULT 0,
    `feedback_rating` ENUM('none', 'like', 'dislike') NOT NULL DEFAULT 'none',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_messages_conversation_created` (`conversation_id`, `created_at`),
    CONSTRAINT `fk_conversation_messages_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 5. Smart Quiz & Flashcards
-- ------------------------------------------------------------------------------

-- Table: quizzes
DROP TABLE IF EXISTS `quizzes`;
CREATE TABLE `quizzes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `source_type` ENUM('document', 'topic', 'manual') NOT NULL,
    `source_document_id` BIGINT UNSIGNED DEFAULT NULL,
    `course_id` INT UNSIGNED DEFAULT NULL,
    `chapter_id` INT UNSIGNED DEFAULT NULL,
    `difficulty_level` ENUM('easy', 'medium', 'hard', 'mixed') NOT NULL DEFAULT 'mixed',
    `total_questions` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    `is_public` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_quizzes_user_id` (`user_id`),
    KEY `idx_quizzes_source_doc` (`source_document_id`),
    KEY `idx_quizzes_course_id` (`course_id`),
    KEY `idx_quizzes_chapter_id` (`chapter_id`),
    CONSTRAINT `fk_quizzes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_quizzes_source_doc` FOREIGN KEY (`source_document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_quizzes_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_quizzes_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: quiz_questions
DROP TABLE IF EXISTS `quiz_questions`;
CREATE TABLE `quiz_questions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `quiz_id` BIGINT UNSIGNED NOT NULL,
    `question_order` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `question_text` TEXT NOT NULL,
    `options` JSON NOT NULL,
    `correct_option` VARCHAR(10) NOT NULL,
    `explanation` TEXT NOT NULL,
    `topic_tag` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_quiz_questions_quiz_order` (`quiz_id`, `question_order`),
    KEY `idx_quiz_questions_topic` (`topic_tag`),
    CONSTRAINT `fk_quiz_questions_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: quiz_attempts
DROP TABLE IF EXISTS `quiz_attempts`;
CREATE TABLE `quiz_attempts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `quiz_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `total_correct` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `total_questions` SMALLINT UNSIGNED NOT NULL,
    `time_spent_seconds` INT UNSIGNED NOT NULL DEFAULT 0,
    `completed_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_quiz_attempts_user_quiz` (`user_id`, `quiz_id`),
    KEY `idx_quiz_attempts_quiz_id` (`quiz_id`),
    CONSTRAINT `fk_quiz_attempts_quiz` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_quiz_attempts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: quiz_attempt_answers
DROP TABLE IF EXISTS `quiz_attempt_answers`;
CREATE TABLE `quiz_attempt_answers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `attempt_id` BIGINT UNSIGNED NOT NULL,
    `question_id` BIGINT UNSIGNED NOT NULL,
    `selected_option` VARCHAR(10) DEFAULT NULL,
    `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_attempt_answers_attempt` (`attempt_id`),
    KEY `idx_attempt_answers_question` (`question_id`),
    CONSTRAINT `fk_quiz_attempt_answers_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_quiz_attempt_answers_question` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: flashcard_sets
DROP TABLE IF EXISTS `flashcard_sets`;
CREATE TABLE `flashcard_sets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `course_id` INT UNSIGNED DEFAULT NULL,
    `document_id` BIGINT UNSIGNED DEFAULT NULL,
    `total_cards` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_flashcard_sets_user_id` (`user_id`),
    KEY `idx_flashcard_sets_course_id` (`course_id`),
    KEY `idx_flashcard_sets_doc_id` (`document_id`),
    CONSTRAINT `fk_flashcard_sets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_flashcard_sets_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_flashcard_sets_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: flashcards
DROP TABLE IF EXISTS `flashcards`;
CREATE TABLE `flashcards` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `set_id` BIGINT UNSIGNED NOT NULL,
    `front_text` TEXT NOT NULL,
    `back_text` TEXT NOT NULL,
    `hint` TEXT DEFAULT NULL,
    `repetition_level` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `ease_factor` DECIMAL(4,2) NOT NULL DEFAULT 2.50,
    `interval_days` INT UNSIGNED NOT NULL DEFAULT 1,
    `next_review_at` DATETIME NOT NULL,
    `last_reviewed_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_flashcards_set_review` (`set_id`, `next_review_at`),
    CONSTRAINT `fk_flashcards_set` FOREIGN KEY (`set_id`) REFERENCES `flashcard_sets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: flashcard_reviews
DROP TABLE IF EXISTS `flashcard_reviews`;
CREATE TABLE `flashcard_reviews` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `flashcard_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `rating` ENUM('again', 'hard', 'good', 'easy') NOT NULL,
    `reviewed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_flashcard_reviews_user_card` (`user_id`, `flashcard_id`),
    KEY `idx_flashcard_reviews_card` (`flashcard_id`),
    CONSTRAINT `fk_flashcard_reviews_card` FOREIGN KEY (`flashcard_id`) REFERENCES `flashcards` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_flashcard_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 6. Study Productivity (Tasks, Notes, Sessions)
-- ------------------------------------------------------------------------------

-- Table: study_tasks
DROP TABLE IF EXISTS `study_tasks`;
CREATE TABLE `study_tasks` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `course_id` INT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `task_type` ENUM('assignment', 'exam', 'reading', 'revision', 'personal') NOT NULL DEFAULT 'assignment',
    `priority` ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
    `status` ENUM('todo', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'todo',
    `due_date` DATETIME DEFAULT NULL,
    `estimated_minutes` INT UNSIGNED NOT NULL DEFAULT 60,
    `completed_at` DATETIME DEFAULT NULL,
    `google_calendar_event_id` VARCHAR(255) DEFAULT NULL,
    `sync_status` ENUM('not_synced', 'synced', 'sync_failed') NOT NULL DEFAULT 'not_synced',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_study_tasks_user_status_due` (`user_id`, `status`, `due_date`),
    KEY `idx_study_tasks_course_id` (`course_id`),
    KEY `idx_study_tasks_gcal_id` (`google_calendar_event_id`),
    CONSTRAINT `fk_study_tasks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_study_tasks_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: study_notes
DROP TABLE IF EXISTS `study_notes`;
CREATE TABLE `study_notes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `course_id` INT UNSIGNED DEFAULT NULL,
    `chapter_id` INT UNSIGNED DEFAULT NULL,
    `document_id` BIGINT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `content_markdown` MEDIUMTEXT NOT NULL,
    `tags` VARCHAR(255) DEFAULT NULL,
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_study_notes_user_updated` (`user_id`, `updated_at`),
    KEY `idx_study_notes_course_id` (`course_id`),
    KEY `idx_study_notes_chapter_id` (`chapter_id`),
    KEY `idx_study_notes_doc_id` (`document_id`),
    CONSTRAINT `fk_study_notes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_study_notes_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_study_notes_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `chapters` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_study_notes_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: study_sessions
DROP TABLE IF EXISTS `study_sessions`;
CREATE TABLE `study_sessions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `task_id` BIGINT UNSIGNED DEFAULT NULL,
    `course_id` INT UNSIGNED DEFAULT NULL,
    `session_type` ENUM('pomodoro_focus', 'short_break', 'long_break', 'free_study') NOT NULL,
    `duration_minutes` SMALLINT UNSIGNED NOT NULL,
    `actual_minutes` SMALLINT UNSIGNED NOT NULL,
    `status` ENUM('completed', 'abandoned', 'interrupted') NOT NULL DEFAULT 'completed',
    `notes` TEXT DEFAULT NULL,
    `started_at` DATETIME NOT NULL,
    `ended_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_study_sessions_user_date` (`user_id`, `started_at`),
    KEY `idx_study_sessions_task_id` (`task_id`),
    KEY `idx_study_sessions_course_id` (`course_id`),
    CONSTRAINT `fk_study_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_study_sessions_task` FOREIGN KEY (`task_id`) REFERENCES `study_tasks` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_study_sessions_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 7. AI Personalization, Goals & Roadmaps
-- ------------------------------------------------------------------------------

-- Table: learning_goals
DROP TABLE IF EXISTS `learning_goals`;
CREATE TABLE `learning_goals` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `course_id` INT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL,
    `target_description` TEXT DEFAULT NULL,
    `target_date` DATE NOT NULL,
    `status` ENUM('active', 'achieved', 'abandoned') NOT NULL DEFAULT 'active',
    `progress_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_learning_goals_user_status` (`user_id`, `status`),
    KEY `idx_learning_goals_course_id` (`course_id`),
    CONSTRAINT `fk_learning_goals_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_learning_goals_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: learning_roadmaps
DROP TABLE IF EXISTS `learning_roadmaps`;
CREATE TABLE `learning_roadmaps` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `goal_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `overview` TEXT DEFAULT NULL,
    `total_milestones` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `completed_milestones` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `ai_adjustment_notes` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_learning_roadmaps_goal_id` (`goal_id`),
    KEY `idx_learning_roadmaps_user_id` (`user_id`),
    CONSTRAINT `fk_learning_roadmaps_goal` FOREIGN KEY (`goal_id`) REFERENCES `learning_goals` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_learning_roadmaps_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: roadmap_milestones
DROP TABLE IF EXISTS `roadmap_milestones`;
CREATE TABLE `roadmap_milestones` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `roadmap_id` BIGINT UNSIGNED NOT NULL,
    `milestone_order` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `recommended_duration_days` SMALLINT UNSIGNED NOT NULL DEFAULT 7,
    `status` ENUM('pending', 'in_progress', 'completed') NOT NULL DEFAULT 'pending',
    `deadline` DATE DEFAULT NULL,
    `completed_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_milestones_roadmap_order` (`roadmap_id`, `milestone_order`),
    CONSTRAINT `fk_roadmap_milestones_roadmap` FOREIGN KEY (`roadmap_id`) REFERENCES `learning_roadmaps` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: learning_reports
DROP TABLE IF EXISTS `learning_reports`;
CREATE TABLE `learning_reports` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `report_period` ENUM('weekly', 'monthly') NOT NULL DEFAULT 'weekly',
    `period_start` DATE NOT NULL,
    `period_end` DATE NOT NULL,
    `total_study_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
    `total_quizzes_taken` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `average_quiz_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `strong_topics` JSON DEFAULT NULL,
    `weak_topics` JSON DEFAULT NULL,
    `ai_feedback_summary` TEXT DEFAULT NULL,
    `ai_action_plan` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_learning_reports_user_period` (`user_id`, `period_start`, `period_end`),
    CONSTRAINT `fk_learning_reports_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 8. Integrations & Notifications
-- ------------------------------------------------------------------------------

-- Table: google_calendar_connections
DROP TABLE IF EXISTS `google_calendar_connections`;
CREATE TABLE `google_calendar_connections` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `calendar_id` VARCHAR(255) NOT NULL DEFAULT 'primary',
    `access_token_encrypted` TEXT NOT NULL,
    `refresh_token_encrypted` TEXT NOT NULL,
    `token_expires_at` DATETIME NOT NULL,
    `sync_token` VARCHAR(255) DEFAULT NULL,
    `is_sync_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `last_synced_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_gcal_user_id` (`user_id`),
    CONSTRAINT `fk_gcal_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: telegram_connections
DROP TABLE IF EXISTS `telegram_connections`;
CREATE TABLE `telegram_connections` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `telegram_chat_id` BIGINT NOT NULL,
    `telegram_username` VARCHAR(100) DEFAULT NULL,
    `verification_code` VARCHAR(32) DEFAULT NULL,
    `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_telegram_user_id` (`user_id`),
    UNIQUE KEY `uk_telegram_chat_id` (`telegram_chat_id`),
    CONSTRAINT `fk_telegram_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: notification_preferences
DROP TABLE IF EXISTS `notification_preferences`;
CREATE TABLE `notification_preferences` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `web_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `email_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `telegram_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `notify_task_due` TINYINT(1) NOT NULL DEFAULT 1,
    `notify_pomodoro` TINYINT(1) NOT NULL DEFAULT 1,
    `notify_doc_approved` TINYINT(1) NOT NULL DEFAULT 1,
    `notify_weekly_report` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_notif_pref_user_id` (`user_id`),
    CONSTRAINT `fk_notif_pref_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: notifications
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `type` ENUM('system', 'task_reminder', 'quiz_result', 'document_status', 'ai_recommendation', 'security') NOT NULL,
    `channel` ENUM('web', 'email', 'telegram', 'all') NOT NULL DEFAULT 'web',
    `data_payload` JSON DEFAULT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------------------
-- 9. Governance, Auditing & Configuration
-- ------------------------------------------------------------------------------

-- Table: ai_usage_logs
DROP TABLE IF EXISTS `ai_usage_logs`;
CREATE TABLE `ai_usage_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED DEFAULT NULL,
    `feature_name` ENUM('chat_general', 'chat_document', 'chat_exercise', 'quiz_gen', 'flashcard_gen', 'doc_summarize', 'roadmap_gen', 'public_demo') NOT NULL,
    `provider` VARCHAR(50) NOT NULL DEFAULT 'gemini',
    `model_name` VARCHAR(100) NOT NULL DEFAULT 'gemini-1.5-flash',
    `prompt_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
    `completion_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
    `total_tokens` INT UNSIGNED NOT NULL DEFAULT 0,
    `latency_ms` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('success', 'failed') NOT NULL DEFAULT 'success',
    `error_message` TEXT DEFAULT NULL,
    `details` JSON DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ai_usage_feature_created` (`feature_name`, `created_at`),
    KEY `idx_ai_usage_user_id` (`user_id`),
    CONSTRAINT `fk_ai_usage_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: system_logs
DROP TABLE IF EXISTS `system_logs`;
CREATE TABLE `system_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `details` JSON DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_system_logs_action_created` (`action`, `created_at`),
    KEY `idx_system_logs_user_id` (`user_id`),
    CONSTRAINT `fk_system_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: system_settings
DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` TEXT NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `updated_by` BIGINT UNSIGNED DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_system_settings_key` (`setting_key`),
    KEY `idx_system_settings_updated_by` (`updated_by`),
    CONSTRAINT `fk_system_settings_updater` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
-- ==============================================================================
-- End of Database Schema Definition
-- ==============================================================================
