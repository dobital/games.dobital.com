-- Invitations from the admin area, the link stored only as a hash. On acceptance, address and message
-- are cleared, leaving only the note on the account. Cleanup deletes unused invitations.
CREATE TABLE IF NOT EXISTS invites (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NULL,
  token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  lang CHAR(2) CHARACTER SET ascii NOT NULL DEFAULT 'de',
  message VARCHAR(500) NOT NULL DEFAULT '',
  invited_by INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  accepted_at DATETIME NULL,
  UNIQUE KEY token_hash (token_hash),
  UNIQUE KEY email (email),
  KEY created_at (created_at),
  CONSTRAINT invites_by FOREIGN KEY (invited_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT invites_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
