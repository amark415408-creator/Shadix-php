-- =====================================================================
-- SHADIX ESPORTS — Complete MySQL 8 / MariaDB Schema & Seed Data
-- Compatible with BOTH XAMPP (phpMyAdmin) AND InfinityFree Shared Hosting
-- NOTE: No CREATE DATABASE / USE statement so InfinityFree imports cleanly!
-- Just select your database in phpMyAdmin and click Import.
-- =====================================================================

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(191) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  ign VARCHAR(40) DEFAULT NULL,
  ff_uid VARCHAR(20) DEFAULT NULL,
  phone VARCHAR(25) DEFAULT NULL,
  role ENUM('participant','captain','moderator','admin') NOT NULL DEFAULT 'participant',
  wallet_balance INT NOT NULL DEFAULT 0,
  winning_total INT NOT NULL DEFAULT 0,
  referral_code VARCHAR(20) DEFAULT NULL,
  referred_by VARCHAR(20) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  code_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_resets_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teams (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  tag VARCHAR(8) NOT NULL,
  captain_user_id INT NOT NULL,
  invite_code VARCHAR(20) DEFAULT NULL,
  region VARCHAR(40) NOT NULL DEFAULT 'India',
  logo_color VARCHAR(10) NOT NULL DEFAULT '#9333EA',
  members_json TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (captain_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tournaments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL UNIQUE,
  mode ENUM('Squad','Duo','Solo','Clash Squad','Lone Wolf 1v1') NOT NULL DEFAULT 'Squad',
  map_name ENUM('Bermuda','Purgatory','Kalahari','Alpine','NeXTerra') NOT NULL DEFAULT 'Bermuda',
  image_url VARCHAR(255) NOT NULL DEFAULT 'assets/images/map_bermuda_tactical_1798522071126.jpg',
  entry_fee INT NOT NULL DEFAULT 0,
  prize_pool INT NOT NULL DEFAULT 0,
  max_slots INT NOT NULL DEFAULT 12,
  starts_at DATETIME NOT NULL,
  status ENUM('upcoming','live','completed','cancelled') NOT NULL DEFAULT 'upcoming',
  upi_id VARCHAR(120) NOT NULL DEFAULT 'shadixesports@upi',
  rules TEXT,
  room_id VARCHAR(40) DEFAULT NULL,
  room_password VARCHAR(40) DEFAULT NULL,
  room_published TINYINT(1) NOT NULL DEFAULT 0,
  room_early_override TINYINT(1) NOT NULL DEFAULT 0,
  room_opens_note VARCHAR(120) NOT NULL DEFAULT 'Unlocks 15 minutes before match start',
  winner_team_name VARCHAR(80) DEFAULT NULL,
  winner_user_id INT DEFAULT NULL,
  created_by_user_id INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registrations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tournament_id INT NOT NULL,
  user_id INT NOT NULL,
  team_id INT DEFAULT NULL,
  team_name_snapshot VARCHAR(80) NOT NULL,
  captain_ign VARCHAR(40) NOT NULL,
  captain_ff_uid VARCHAR(20) NOT NULL,
  slot_number INT DEFAULT NULL,
  payment_amount INT NOT NULL DEFAULT 0,
  payment_method ENUM('UPI','WALLET','FREE') NOT NULL DEFAULT 'UPI',
  payment_utr VARCHAR(40) DEFAULT NULL,
  payment_note VARCHAR(240) DEFAULT NULL,
  payment_proof_url VARCHAR(500) DEFAULT NULL,
  payment_status ENUM('pending','approved','rejected','free') NOT NULL DEFAULT 'pending',
  rejection_reason VARCHAR(255) DEFAULT NULL,
  reviewed_by_user_id INT DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_tournament (tournament_id, user_id),
  FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wallet_transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type ENUM('deposit','withdrawal','entry_fee','prize_payout','referral_bonus','refund') NOT NULL,
  amount INT NOT NULL,
  status ENUM('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending',
  upi_id VARCHAR(120) DEFAULT NULL,
  utr VARCHAR(40) DEFAULT NULL,
  proof_url VARCHAR(500) DEFAULT NULL,
  note VARCHAR(255) DEFAULT NULL,
  rejection_reason VARCHAR(255) DEFAULT NULL,
  reviewed_by_user_id INT DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_wallet_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  target_role VARCHAR(30) NOT NULL DEFAULT 'all',
  title VARCHAR(120) NOT NULL,
  message TEXT NOT NULL,
  type VARCHAR(30) NOT NULL DEFAULT 'info',
  created_by_user_id INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_reads (
  notification_id INT NOT NULL,
  user_id INT NOT NULL,
  read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (notification_id, user_id),
  FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  category VARCHAR(40) NOT NULL DEFAULT 'Other',
  subject VARCHAR(120) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('open','in_progress','resolved') NOT NULL DEFAULT 'open',
  admin_reply TEXT DEFAULT NULL,
  replied_by_user_id INT DEFAULT NULL,
  replied_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS match_results (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tournament_id INT NOT NULL,
  match_number INT NOT NULL DEFAULT 1,
  team_name VARCHAR(80) NOT NULL,
  team_tag VARCHAR(8) NOT NULL,
  placement INT NOT NULL,
  kills INT NOT NULL DEFAULT 0,
  placement_points INT NOT NULL DEFAULT 0,
  kill_points INT NOT NULL DEFAULT 0,
  total_points INT NOT NULL DEFAULT 0,
  is_booyah TINYINT(1) NOT NULL DEFAULT 0,
  updated_by_user_id INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_config (
  config_key VARCHAR(60) PRIMARY KEY,
  config_value VARCHAR(500) NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  actor_user_id INT DEFAULT NULL,
  action VARCHAR(80) NOT NULL,
  target_type VARCHAR(40) NOT NULL,
  target_id VARCHAR(40) NOT NULL,
  details TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default global configuration
INSERT INTO app_config (config_key, config_value) VALUES
  ('default_upi_id', 'shadixesports@upi'),
  ('min_deposit', '20'),
  ('min_withdrawal', '50'),
  ('referral_bonus', '15'),
  ('room_release_minutes', '15'),
  ('support_whatsapp', '+91 98765 43210')
ON DUPLICATE KEY UPDATE config_key = config_key;

-- Sample Free Fire India tournaments
INSERT IGNORE INTO tournaments (id, title, slug, mode, map_name, image_url, entry_fee, prize_pool, max_slots, starts_at, status, upi_id, rules, room_id, room_password, room_published) VALUES
  (1, 'SHADIX India Pro Series — Week 4', 'shadix-pro-series-w4', 'Squad', 'Bermuda', 'assets/images/map_bermuda_tactical_1798522071126.jpg', 200, 25000, 12, DATE_ADD(NOW(), INTERVAL 10 MINUTE), 'live', 'shadixesports@upi', 'Mobile only. No emulators, panels, or scripts. All 4 squad UIDs must match registration.', '88421059', 'SDX4', 1),
  (2, 'Purgatory Night Scrims Championship', 'purgatory-night-scrims', 'Squad', 'Purgatory', 'assets/images/map_purgatory_tactical_1798522069571.jpg', 100, 10000, 12, DATE_ADD(NOW(), INTERVAL 1 DAY), 'upcoming', 'shadixesports@upi', 'Official Free Fire India scoring. Join custom room strictly within 10 minutes of password unlock.', NULL, NULL, 0),
  (3, 'Kalahari Desert Duel Showdown', 'kalahari-duel-showdown', 'Duo', 'Kalahari', 'assets/images/map_kalahari_tactical_1798522070809.jpg', 0, 5000, 24, DATE_ADD(NOW(), INTERVAL 2 DAY), 'upcoming', 'shadixesports@upi', 'Free community lobby. Verified Free Fire India accounts only.', NULL, NULL, 0),
  (4, 'Sunday Lone Wolf 1v1 Arena', 'sunday-lone-wolf-1v1', 'Lone Wolf 1v1', 'Alpine', 'assets/images/map_purgatory_tactical_1798522069571.jpg', 50, 2000, 32, DATE_ADD(NOW(), INTERVAL 3 DAY), 'upcoming', 'shadixesports@upi', 'Standard gunplay only. No grenades or PC players allowed.', NULL, NULL, 0),
  (5, 'SHADIX Monsoon Clash Finals', 'shadix-monsoon-finals', 'Clash Squad', 'Bermuda', 'assets/images/hero_esports_arena_1798522071006.jpg', 150, 15000, 16, DATE_SUB(NOW(), INTERVAL 2 DAY), 'completed', 'shadixesports@upi', 'Finals completed. Congratulations to Garuda Esports!', NULL, NULL, 0);

-- Sample live match leaderboard entries
INSERT IGNORE INTO match_results (id, tournament_id, match_number, team_name, team_tag, placement, kills, placement_points, kill_points, total_points, is_booyah) VALUES
  (1, 1, 1, 'Garuda Esports', 'GRD', 1, 11, 12, 11, 23, 1),
  (2, 1, 1, 'Shadow Vipers', 'SDV', 2, 9, 9, 9, 18, 0),
  (3, 1, 1, 'Deccan Wolves', 'DCW', 3, 7, 8, 7, 15, 0),
  (4, 1, 1, 'Kalinga Titans', 'KLT', 4, 6, 7, 6, 13, 0),
  (5, 1, 2, 'Shadow Vipers', 'SDV', 1, 8, 12, 8, 20, 1),
  (6, 1, 2, 'Garuda Esports', 'GRD', 3, 8, 8, 8, 16, 0),
  (7, 1, 2, 'Deccan Wolves', 'DCW', 2, 6, 9, 6, 15, 0),
  (8, 1, 2, 'Kalinga Titans', 'KLT', 6, 6, 5, 6, 11, 0);

-- Welcome broadcast notifications
INSERT IGNORE INTO notifications (id, user_id, target_role, title, message, type) VALUES
  (1, NULL, 'all', 'Welcome to SHADIX ESPORTS Season 4', 'Add funds to your wallet via UPI for instant tournament entry. Room ID and password unlock automatically 15 minutes before match start.', 'tournament'),
  (2, NULL, 'all', 'Anti-Emulator Fair Play Notice', 'All Free Fire India rooms are strictly mobile-only. Captains must verify all squad UIDs before lobby lock.', 'info');
