-- LASIK Surgery Mumbai — MySQL 8+ schema
SET NAMES utf8mb4;
SET time_zone = '+05:30';

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('owner','admin','editor') NOT NULL DEFAULT 'admin',
  active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NULL,
  setting_type ENUM('text','textarea','boolean','email','url') NOT NULL DEFAULT 'text',
  verification_note VARCHAR(255) NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media_assets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  filename VARCHAR(190) NOT NULL UNIQUE,
  original_filename VARCHAR(255) NOT NULL,
  mime VARCHAR(50) NOT NULL,
  width INT UNSIGNED NOT NULL,
  height INT UNSIGNED NOT NULL,
  file_size INT UNSIGNED NOT NULL,
  alt_text VARCHAR(255) NOT NULL,
  caption VARCHAR(255) NULL,
  source_class ENUM('official','licensed','generated_illustrative') NOT NULL DEFAULT 'official',
  approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_media_approval (approval_status, source_class)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(160) NOT NULL UNIQUE,
  h1 VARCHAR(255) NOT NULL,
  hero_subtitle TEXT NULL,
  intro TEXT NULL,
  body MEDIUMTEXT NULL COMMENT 'Optional administrator override; plain text with blank-line paragraphs',
  page_template VARCHAR(60) NOT NULL DEFAULT 'clinical-page',
  status ENUM('draft','published') NOT NULL DEFAULT 'published',
  canonical_url VARCHAR(255) NULL,
  last_reviewed_at DATE NULL,
  seo_title VARCHAR(255) NOT NULL,
  meta_description VARCHAR(320) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_pages_status (status, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_blocks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  page_id INT UNSIGNED NOT NULL,
  section_key VARCHAR(100) NOT NULL,
  sequence SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  eyebrow VARCHAR(160) NULL,
  heading VARCHAR(255) NULL,
  body MEDIUMTEXT NULL,
  image_id INT UNSIGNED NULL,
  cta_label VARCHAR(120) NULL,
  cta_link VARCHAR(255) NULL,
  visible TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_blocks_page FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
  CONSTRAINT fk_blocks_image FOREIGN KEY (image_id) REFERENCES media_assets(id) ON DELETE SET NULL,
  UNIQUE KEY uq_block (page_id, section_key),
  INDEX idx_blocks_order (page_id, sequence)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(160) NOT NULL,
  specialty VARCHAR(255) NOT NULL,
  credentials_text TEXT NULL,
  description MEDIUMTEXT NULL,
  portrait_media_id INT UNSIGNED NULL,
  source_reference VARCHAR(255) NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'published',
  review_date DATE NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_doctors_media FOREIGN KEY (portrait_media_id) REFERENCES media_assets(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS articles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(180) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  excerpt TEXT NOT NULL,
  body MEDIUMTEXT NOT NULL,
  category VARCHAR(100) NOT NULL DEFAULT 'Patient education',
  cover_image_id INT UNSIGNED NULL,
  author VARCHAR(160) NOT NULL DEFAULT 'Sentra Editorial Team',
  reviewed_by VARCHAR(160) NULL,
  reviewed_at DATE NULL,
  published_at DATETIME NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  seo_title VARCHAR(255) NOT NULL,
  seo_description VARCHAR(320) NOT NULL,
  seo_keywords TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_articles_cover FOREIGN KEY (cover_image_id) REFERENCES media_assets(id) ON DELETE SET NULL,
  INDEX idx_articles_feed (status, published_at),
  FULLTEXT KEY ft_articles (title, excerpt, body)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faqs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(500) NOT NULL,
  answer TEXT NOT NULL,
  grouping VARCHAR(100) NOT NULL DEFAULT 'General',
  page_slug VARCHAR(160) NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  status ENUM('draft','published') NOT NULL DEFAULT 'published',
  reviewed_by VARCHAR(160) NULL,
  reviewed_at DATE NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_faqs_page (page_slug, status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS leads (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_type ENUM('appointment','contact') NOT NULL DEFAULT 'appointment',
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(24) NOT NULL,
  email VARCHAR(190) NULL,
  interest VARCHAR(80) NULL,
  preferred_callback VARCHAR(80) NULL,
  message TEXT NULL,
  consent TINYINT(1) NOT NULL,
  referral_page VARCHAR(255) NULL,
  campaign_source VARCHAR(100) NULL,
  campaign_medium VARCHAR(100) NULL,
  status ENUM('New','Contact Attempted','Consultation Requested','Appointment Confirmed','Not Eligible','Closed','Spam') NOT NULL DEFAULT 'New',
  internal_notes TEXT NULL,
  assigned_admin INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_leads_admin FOREIGN KEY (assigned_admin) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_leads_queue (status, created_at),
  INDEX idx_leads_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lead_activity (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_id BIGINT UNSIGNED NOT NULL,
  admin_id INT UNSIGNED NULL,
  action_type VARCHAR(60) NOT NULL,
  status_from VARCHAR(60) NULL,
  status_to VARCHAR(60) NULL,
  note VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_activity_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
  CONSTRAINT fk_activity_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL,
  INDEX idx_activity_lead (lead_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS testimonials (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source VARCHAR(160) NOT NULL,
  display_name VARCHAR(160) NULL,
  testimonial_text TEXT NOT NULL,
  consent_confirmed TINYINT(1) NOT NULL DEFAULT 0,
  consent_record VARCHAR(255) NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  source_url VARCHAR(255) NULL,
  published_at DATE NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_testimonials_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS procedure_prices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  technique VARCHAR(160) NOT NULL,
  price_min DECIMAL(10,2) NULL,
  price_max DECIMAL(10,2) NULL,
  currency CHAR(3) NOT NULL DEFAULT 'INR',
  billing_unit ENUM('per_eye','both_eyes','package') NOT NULL DEFAULT 'per_eye',
  included_services TEXT NULL,
  excluded_services TEXT NULL,
  last_verified_at DATE NULL,
  verified_by VARCHAR(160) NULL,
  visible TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_prices_visible (visible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS redirects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  old_path VARCHAR(255) NOT NULL UNIQUE,
  new_path VARCHAR(255) NOT NULL,
  response_code SMALLINT NOT NULL DEFAULT 301,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  request_token VARCHAR(128) NOT NULL,
  endpoint VARCHAR(190) NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 1,
  window_started_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  PRIMARY KEY (request_token, endpoint),
  INDEX idx_rate_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
