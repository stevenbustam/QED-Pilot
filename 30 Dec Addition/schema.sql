CREATE DATABASE IF NOT EXISTS qedpilot_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE qedpilot_db;

-- =====================================
-- USERS
-- =====================================

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================
-- NEWS UPDATES
-- =====================================

CREATE TABLE IF NOT EXISTS news_updates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_news_updates_user (user_id),
    INDEX idx_news_updates_created (created_at)
);

CREATE TABLE IF NOT EXISTS news_updates_replies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    news_update_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (news_update_id)
        REFERENCES news_updates(id)
        ON DELETE CASCADE,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_news_updates_replies_parent (news_update_id),
    INDEX idx_news_updates_replies_user (user_id)
);

-- =====================================
-- RULES & GUIDELINES
-- =====================================

CREATE TABLE IF NOT EXISTS rules_guidelines (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_rules_guidelines_user (user_id),
    INDEX idx_rules_guidelines_created (created_at)
);

CREATE TABLE IF NOT EXISTS rules_guidelines_replies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rules_guidelines_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (rules_guidelines_id)
        REFERENCES rules_guidelines(id)
        ON DELETE CASCADE,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_rules_guidelines_replies_parent (rules_guidelines_id),
    INDEX idx_rules_guidelines_replies_user (user_id)
);

-- =====================================
-- GENERAL DISCUSSION
-- =====================================

CREATE TABLE IF NOT EXISTS general_discussion (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_general_discussion_user (user_id),
    INDEX idx_general_discussion_created (created_at)
);

CREATE TABLE IF NOT EXISTS general_discussion_replies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    general_discussion_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (general_discussion_id)
        REFERENCES general_discussion(id)
        ON DELETE CASCADE,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_general_discussion_replies_parent (general_discussion_id),
    INDEX idx_general_discussion_replies_user (user_id)
);

-- =====================================
-- INTRODUCTIONS
-- =====================================

CREATE TABLE IF NOT EXISTS introductions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_introductions_user (user_id),
    INDEX idx_introductions_created (created_at)
);

CREATE TABLE IF NOT EXISTS introductions_replies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    introduction_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (introduction_id)
        REFERENCES introductions(id)
        ON DELETE CASCADE,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_introductions_replies_parent (introduction_id),
    INDEX idx_introductions_replies_user (user_id)
);

-- =====================================
-- PROBLEMS & SOLUTIONS
-- =====================================

CREATE TABLE IF NOT EXISTS problems_solutions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_problems_solutions_user (user_id),
    INDEX idx_problems_solutions_created (created_at)
);

CREATE TABLE IF NOT EXISTS problems_solutions_replies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    problems_solutions_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (problems_solutions_id)
        REFERENCES problems_solutions(id)
        ON DELETE CASCADE,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_problems_solutions_replies_parent (problems_solutions_id),
    INDEX idx_problems_solutions_replies_user (user_id)
);

-- =====================================
-- AVAILABLE CONTESTS
-- =====================================

CREATE TABLE IF NOT EXISTS available_contests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_available_contests_user (user_id),
    INDEX idx_available_contests_created (created_at)
);

CREATE TABLE IF NOT EXISTS available_contests_replies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    available_contest_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (available_contest_id)
        REFERENCES available_contests(id)
        ON DELETE CASCADE,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    INDEX idx_available_contests_replies_parent (available_contest_id),
    INDEX idx_available_contests_replies_user (user_id)
);