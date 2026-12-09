-- Persistent "Remember Me" login (students + admins). Only a SHA-256 hash of the validator is stored.
-- (The app also creates this table automatically on first use.)
CREATE TABLE IF NOT EXISTS remember_tokens (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  selector       CHAR(24) NOT NULL UNIQUE,
  validator_hash CHAR(64) NOT NULL,
  user_agent     VARCHAR(255) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at     DATETIME NOT NULL,
  INDEX idx_remember_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
