CREATE TABLE IF NOT EXISTS meta (
  k VARCHAR(40) NOT NULL PRIMARY KEY,
  v VARCHAR(190) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(20) NOT NULL,
  name_key VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('pending','active','blocked') NOT NULL DEFAULT 'pending',
  newsletter TINYINT NOT NULL DEFAULT 0,
  totp_secret VARCHAR(255) NULL,
  totp_pending VARCHAR(255) NULL,
  totp_last_step INT UNSIGNED NOT NULL DEFAULT 0,
  recovery_codes TEXT NULL,
  created_at DATETIME NOT NULL,
  verified_at DATETIME NULL,
  last_login_at DATETIME NULL,
  UNIQUE KEY name_key (name_key),
  UNIQUE KEY email (email),
  KEY status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Namen, die vorübergehend niemand registrieren kann (gelöschte Konten), nur als Hash
CREATE TABLE IF NOT EXISTS name_holds (
  name_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  until DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Einmal-Links aus E-Mails und laufende Zwei-Faktor-Anmeldungen, nur als Hash
CREATE TABLE IF NOT EXISTS tokens (
  token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  purpose ENUM('confirm','reset','email','mfa') NOT NULL,
  data VARCHAR(190) NULL,
  expires_at DATETIME NOT NULL,
  KEY user_purpose (user_id, purpose),
  CONSTRAINT tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sessions (
  id_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  remember TINYINT NOT NULL DEFAULT 0,
  mfa TINYINT NOT NULL DEFAULT 0,
  user_agent VARCHAR(190) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  last_seen_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  KEY user_id (user_id),
  CONSTRAINT sessions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Nachweis der Einwilligungen (Art. 7 Abs. 1 DSGVO)
CREATE TABLE IF NOT EXISTS consents (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(20) NOT NULL,
  granted TINYINT NOT NULL,
  wording VARCHAR(500) NOT NULL,
  source VARCHAR(40) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY user_id (user_id),
  CONSTRAINT consents_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rate_hits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  hit_at INT UNSIGNED NOT NULL,
  KEY bucket_hit (bucket, hit_at),
  KEY hit_at (hit_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS newsletters (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(190) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  status ENUM('draft','sending','sent') NOT NULL DEFAULT 'draft',
  recipients INT UNSIGNED NOT NULL DEFAULT 0,
  sent INT UNSIGNED NOT NULL DEFAULT 0,
  skipped INT UNSIGNED NOT NULL DEFAULT 0,
  failed INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  started_at DATETIME NULL,
  finished_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Warteschlange: einzelne E-Mails (payload, verschlüsselt) und Newsletter-Empfänger (newsletter_id)
CREATE TABLE IF NOT EXISTS mail_queue (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payload MEDIUMTEXT NULL,
  newsletter_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  not_before DATETIME NOT NULL,
  claim CHAR(32) NULL,
  claimed_until DATETIME NULL,
  last_error VARCHAR(190) NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY newsletter_user (newsletter_id, user_id),
  KEY due (not_before),
  KEY claim (claim),
  CONSTRAINT queue_newsletter FOREIGN KEY (newsletter_id) REFERENCES newsletters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS runs (
  id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  game VARCHAR(40) NOT NULL,
  user_id INT UNSIGNED NULL,
  started DOUBLE NOT NULL,
  last_report DOUBLE NOT NULL,
  first_level SMALLINT NOT NULL DEFAULT 1,
  next_level SMALLINT NOT NULL DEFAULT 1,
  total INT NOT NULL DEFAULT 0,
  continues SMALLINT NOT NULL DEFAULT 0,
  status ENUM('active','done','rejected') NOT NULL DEFAULT 'active',
  reason VARCHAR(120) NULL,
  ip_hash CHAR(64) NOT NULL,
  KEY ip_started (ip_hash, started),
  KEY started (started),
  CONSTRAINT runs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS run_levels (
  run_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  level SMALLINT NOT NULL,
  score INT NOT NULL,
  seconds DOUBLE NOT NULL,
  stats TEXT NOT NULL,
  PRIMARY KEY (run_id, level),
  CONSTRAINT levels_run FOREIGN KEY (run_id) REFERENCES runs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- continues = wie oft ein Speicherpunkt geladen wurde; 0 = in einem Rutsch gespielt
CREATE TABLE IF NOT EXISTS scores (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  game VARCHAR(40) NOT NULL,
  run_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  user_id INT UNSIGNED NULL,
  guest_name VARCHAR(40) NULL,
  score INT NOT NULL,
  level SMALLINT NOT NULL,
  victory TINYINT NOT NULL DEFAULT 0,
  continues SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  UNIQUE KEY run_id (run_id),
  KEY game_score (game, score),
  KEY game_created (game, created_at),
  KEY user_game (user_id, game),
  CONSTRAINT scores_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saves (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  game VARCHAR(40) NOT NULL,
  slot TINYINT NOT NULL,
  level SMALLINT NOT NULL,
  score INT NOT NULL,
  continues SMALLINT NOT NULL DEFAULT 0,
  state TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY user_game_slot (user_id, game, slot),
  CONSTRAINT saves_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  actor_id INT UNSIGNED NULL,
  action VARCHAR(40) NOT NULL,
  target VARCHAR(190) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  KEY created_at (created_at),
  CONSTRAINT audit_actor FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
