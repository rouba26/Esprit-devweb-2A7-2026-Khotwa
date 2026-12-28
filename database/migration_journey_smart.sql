-- Recovery Journey: smart features. Two new tables, no existing table is changed. Can be run again safely.
CREATE TABLE IF NOT EXISTS journey_shown (
  user_id INT NOT NULL,
  idea VARCHAR(40) NOT NULL,
  theme VARCHAR(12) NOT NULL,
  day DATE NOT NULL,
  PRIMARY KEY (user_id, idea, day),
  CONSTRAINT fk_jsh_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journey_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  step_id INT NOT NULL,
  kind ENUM('extend','let_go','revive') NOT NULL,
  old_until DATE DEFAULT NULL,
  new_until DATE DEFAULT NULL,
  reason VARCHAR(12) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_jev (user_id, step_id),
  CONSTRAINT fk_jev_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_jev_step FOREIGN KEY (step_id) REFERENCES journey_steps(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
