CREATE TABLE IF NOT EXISTS ua_migrations (
 version VARCHAR(32) PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ua_categories (
 id VARCHAR(40) PRIMARY KEY, icon VARCHAR(32) NOT NULL, audience ENUM('all','local','international') NOT NULL DEFAULT 'all', sort_order SMALLINT UNSIGNED NOT NULL, enabled BOOLEAN NOT NULL DEFAULT TRUE, review_status VARCHAR(32) NOT NULL DEFAULT 'unverified_directory', last_verified_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ua_category_translations (
 category_id VARCHAR(40) NOT NULL, locale ENUM('tr','en','fa','ar') NOT NULL, title VARCHAR(255) NOT NULL, PRIMARY KEY(category_id,locale), FOREIGN KEY(category_id) REFERENCES ua_categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ua_sources (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, category_id VARCHAR(40) NOT NULL, name VARCHAR(255) NOT NULL, url VARCHAR(1024) NOT NULL, sort_order SMALLINT UNSIGNED NOT NULL, verified_at DATETIME NULL, UNIQUE KEY category_position(category_id,sort_order), FOREIGN KEY(category_id) REFERENCES ua_categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ua_articles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(100) NOT NULL UNIQUE, category_id VARCHAR(40) NOT NULL, audience ENUM('all','local','international') NOT NULL DEFAULT 'all', status ENUM('draft','review','published','archived') NOT NULL DEFAULT 'draft', published_revision INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX category_status(category_id,status), FOREIGN KEY(category_id) REFERENCES ua_categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ua_article_revisions (
 article_id BIGINT UNSIGNED NOT NULL, revision INT UNSIGNED NOT NULL, verified_at DATETIME NULL, review_due_at DATETIME NULL, expires_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(article_id,revision), FOREIGN KEY(article_id) REFERENCES ua_articles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ua_article_translations (
 article_id BIGINT UNSIGNED NOT NULL, revision INT UNSIGNED NOT NULL, locale ENUM('tr','en','fa','ar') NOT NULL, title VARCHAR(255) NOT NULL, summary TEXT NOT NULL, body MEDIUMTEXT NOT NULL, review_status ENUM('draft','approved') NOT NULL DEFAULT 'draft', PRIMARY KEY(article_id,revision,locale), FOREIGN KEY(article_id,revision) REFERENCES ua_article_revisions(article_id,revision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ua_article_sources (
 article_id BIGINT UNSIGNED NOT NULL, revision INT UNSIGNED NOT NULL, source_order SMALLINT UNSIGNED NOT NULL, name VARCHAR(255) NOT NULL, url VARCHAR(1024) NOT NULL, verified_at DATETIME NULL, PRIMARY KEY(article_id,revision,source_order), FOREIGN KEY(article_id,revision) REFERENCES ua_article_revisions(article_id,revision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
