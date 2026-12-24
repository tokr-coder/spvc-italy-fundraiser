SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS administrators (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  name VARCHAR(120) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  succeeded TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at DATETIME NOT NULL,
  INDEX idx_login_email_time (email, attempted_at),
  INDEX idx_login_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  body TEXT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  show_on_live TINYINT(1) NOT NULL DEFAULT 0,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS team_members (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role ENUM('player','coach','staff') NOT NULL,
  display_name VARCHAR(120) NOT NULL,
  jersey_number VARCHAR(10) NULL,
  bio TEXT NULL,
  fundraising_message TEXT NULL,
  photo_path VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  consent_on_file TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX idx_team_role (role, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journey_routes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  origin_label VARCHAR(120) NOT NULL,
  destination_label VARCHAR(120) NOT NULL,
  total_km DECIMAL(10,2) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journey_segments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  route_id INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  description TEXT NULL,
  start_km DECIMAL(10,2) NOT NULL,
  end_km DECIMAL(10,2) NOT NULL,
  sponsorship_cents INT UNSIGNED NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('available','reserved','sponsored') NOT NULL DEFAULT 'available',
  sponsor_id INT UNSIGNED NULL,
  payment_id INT UNSIGNED NULL,
  CONSTRAINT fk_segment_route FOREIGN KEY (route_id) REFERENCES journey_routes(id) ON DELETE CASCADE,
  INDEX idx_segment_route (route_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journey_milestones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  route_id INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  description TEXT NULL,
  km_mark DECIMAL(10,2) NOT NULL,
  unlock_cents INT UNSIGNED NOT NULL DEFAULT 0,
  is_completed TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_milestone_route FOREIGN KEY (route_id) REFERENCES journey_routes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journey_updates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  milestone_id INT UNSIGNED NULL,
  segment_id INT UNSIGNED NULL,
  title VARCHAR(190) NOT NULL,
  body TEXT NOT NULL,
  media_url VARCHAR(500) NULL,
  media_type ENUM('photo','video','none') NOT NULL DEFAULT 'none',
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_update_milestone FOREIGN KEY (milestone_id) REFERENCES journey_milestones(id) ON DELETE SET NULL,
  CONSTRAINT fk_update_segment FOREIGN KEY (segment_id) REFERENCES journey_segments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mosaic_config (
  id TINYINT UNSIGNED PRIMARY KEY,
  rows_count INT UNSIGNED NOT NULL,
  cols_count INT UNSIGNED NOT NULL,
  tile_price_cents INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'CAD',
  text_max_chars INT UNSIGNED NOT NULL DEFAULT 90,
  reservation_minutes INT UNSIGNED NOT NULL DEFAULT 30,
  tile_pixel_size INT UNSIGNED NOT NULL DEFAULT 400,
  export_tile_size INT UNSIGNED NOT NULL DEFAULT 160,
  image_grayscale TINYINT(1) NOT NULL DEFAULT 1,
  image_brightness INT NOT NULL DEFAULT 8,
  image_contrast INT NOT NULL DEFAULT 12,
  image_tint_strength DECIMAL(4,2) NOT NULL DEFAULT 0.42,
  poll_seconds INT UNSIGNED NOT NULL DEFAULT 8,
  live_idle_seconds INT UNSIGNED NOT NULL DEFAULT 60,
  live_idle_message VARCHAR(190) NOT NULL DEFAULT 'Buy a Tile',
  live_idle_linger_seconds INT UNSIGNED NOT NULL DEFAULT 20,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sponsors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  display_name VARCHAR(190) NOT NULL,
  contact_name VARCHAR(190) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(50) NULL,
  website_url VARCHAR(255) NULL,
  logo_path VARCHAR(255) NULL,
  is_public TINYINT(1) NOT NULL DEFAULT 0,
  recognition_blurb TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_ref CHAR(32) NOT NULL UNIQUE,
  purpose ENUM('tile','journey_segment','journey_distance','donation') NOT NULL,
  amount_cents INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL,
  status ENUM('pending','paid','failed','expired','refunded','partially_refunded') NOT NULL DEFAULT 'pending',
  stripe_checkout_session_id VARCHAR(255) NULL UNIQUE,
  stripe_payment_intent_id VARCHAR(255) NULL,
  stripe_customer_email VARCHAR(190) NULL,
  tile_id INT UNSIGNED NULL,
  reservation_id INT UNSIGNED NULL,
  segment_id INT UNSIGNED NULL,
  sponsor_id INT UNSIGNED NULL,
  km_amount DECIMAL(10,2) NULL,
  metadata_json JSON NULL,
  paid_at DATETIME NULL,
  refunded_at DATETIME NULL,
  resolution_notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX idx_payment_status (status),
  INDEX idx_payment_purpose (purpose)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  stripe_event_id VARCHAR(255) NOT NULL UNIQUE,
  event_type VARCHAR(120) NOT NULL,
  payment_id INT UNSIGNED NULL,
  payload_json MEDIUMTEXT NOT NULL,
  processed_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mosaic_tiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  row_index INT UNSIGNED NOT NULL,
  col_index INT UNSIGNED NOT NULL,
  flag_section ENUM('green','white','red') NOT NULL,
  status ENUM('available','reserved','paid_pending','approved','rejected','revision_requested','removed') NOT NULL DEFAULT 'available',
  reservation_id INT UNSIGNED NULL,
  payment_id INT UNSIGNED NULL,
  submission_id INT UNSIGNED NULL,
  public_visible TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uniq_tile_pos (row_index, col_index),
  INDEX idx_tile_status (status),
  INDEX idx_tile_public (public_visible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tile_reservations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token CHAR(64) NOT NULL UNIQUE,
  tile_id INT UNSIGNED NOT NULL,
  status ENUM('held','converted','expired','released') NOT NULL DEFAULT 'held',
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_res_tile (tile_id, status),
  INDEX idx_res_expires (expires_at),
  CONSTRAINT fk_res_tile FOREIGN KEY (tile_id) REFERENCES mosaic_tiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS submissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tile_id INT UNSIGNED NULL,
  payment_id INT UNSIGNED NOT NULL,
  sponsor_id INT UNSIGNED NOT NULL,
  submission_type ENUM('photo','selfie','text') NOT NULL,
  moderation_status ENUM('pending','flagged','approved','rejected','revision_requested','removed') NOT NULL DEFAULT 'pending',
  revision_token CHAR(64) NULL UNIQUE,
  revision_notes TEXT NULL,
  consent_publish TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX idx_sub_mod (moderation_status),
  INDEX idx_sub_tile (tile_id),
  CONSTRAINT fk_sub_tile FOREIGN KEY (tile_id) REFERENCES mosaic_tiles(id),
  CONSTRAINT fk_sub_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
  CONSTRAINT fk_sub_sponsor FOREIGN KEY (sponsor_id) REFERENCES sponsors(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS submission_media (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  submission_id INT UNSIGNED NOT NULL,
  original_path VARCHAR(255) NOT NULL,
  processed_path VARCHAR(255) NULL,
  mime_type VARCHAR(80) NOT NULL,
  width INT UNSIGNED NULL,
  height INT UNSIGNED NULL,
  crop_json JSON NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_media_sub FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS text_tile_content (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  submission_id INT UNSIGNED NOT NULL UNIQUE,
  headline VARCHAR(190) NOT NULL,
  message TEXT NOT NULL,
  dedication VARCHAR(190) NULL,
  organization VARCHAR(190) NULL,
  rendered_path VARCHAR(255) NULL,
  style_seed INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_text_sub FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS moderation_results (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  submission_id INT UNSIGNED NOT NULL,
  provider VARCHAR(40) NOT NULL,
  model VARCHAR(120) NULL,
  flagged TINYINT(1) NOT NULL,
  categories_json JSON NULL,
  raw_response MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_mod_sub FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS review_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  submission_id INT UNSIGNED NOT NULL,
  administrator_id INT UNSIGNED NULL,
  action ENUM('approve','reject','request_revision','remove','regenerate','refund_note') NOT NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_review_sub FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journey_contributions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id INT UNSIGNED NOT NULL,
  segment_id INT UNSIGNED NULL,
  km_amount DECIMAL(10,2) NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_contrib_payment FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(190) NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_type ENUM('admin','system','public') NOT NULL,
  actor_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  details TEXT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
