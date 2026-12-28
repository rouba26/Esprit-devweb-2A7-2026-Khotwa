-- Recovery Journey: "My world". New tables only, no existing table is changed.
-- Can be run again safely. To remove the feature: drop the six journey_* tables.
CREATE TABLE IF NOT EXISTS journey_worlds (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  name VARCHAR(40) NOT NULL,
  land VARCHAR(20) NOT NULL,
  home VARCHAR(20) NOT NULL,
  roof VARCHAR(20) NOT NULL DEFAULT 'terracotta',
  door VARCHAR(20) NOT NULL DEFAULT 'teal',
  wall VARCHAR(20) NOT NULL DEFAULT 'cream',
  companion VARCHAR(20) NOT NULL,
  companion_name VARCHAR(24) NOT NULL DEFAULT '',
  season VARCHAR(12) NOT NULL DEFAULT 'auto',
  weather VARCHAR(12) NOT NULL DEFAULT 'auto',
  sky VARCHAR(12) NOT NULL DEFAULT 'auto',
  focus ENUM('tabac','alcool','drogues','autre','none') NOT NULL DEFAULT 'none',
  needs VARCHAR(160) NOT NULL DEFAULT '',
  care ENUM('yes','no','unsaid') NOT NULL DEFAULT 'unsaid',
  path VARCHAR(12) DEFAULT NULL,
  seed INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_world_user (user_id),
  CONSTRAINT fk_jw_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journey_steps (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  idea VARCHAR(40) DEFAULT NULL,
  title VARCHAR(120) NOT NULL,
  why VARCHAR(400) NOT NULL DEFAULT '',
  theme VARCHAR(12) NOT NULL,
  size ENUM('small','medium','big') NOT NULL DEFAULT 'small',
  rhythm ENUM('once','daily','weekly') NOT NULL DEFAULT 'once',
  times SMALLINT NOT NULL DEFAULT 1,
  ask ENUM('simple','question','feeling','note') NOT NULL DEFAULT 'simple',
  question VARCHAR(200) NOT NULL DEFAULT '',
  until DATE DEFAULT NULL,
  status ENUM('active','resting','done','let_go') NOT NULL DEFAULT 'active',
  words VARCHAR(600) DEFAULT NULL,
  feeling TINYINT DEFAULT NULL,
  proof ENUM('self','appointment') NOT NULL DEFAULT 'self',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  done_at DATETIME DEFAULT NULL,
  KEY idx_steps_user (user_id, status),
  CONSTRAINT fk_js_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_js_times CHECK (times BETWEEN 1 AND 60)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- one line per day a step was done, or per hard day. slot stops the same day being counted twice.
CREATE TABLE IF NOT EXISTS journey_marks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  step_id INT DEFAULT NULL,
  kind ENUM('done','hard') NOT NULL,
  day DATE NOT NULL,
  slot VARCHAR(32) NOT NULL,
  feeling TINYINT DEFAULT NULL,
  note VARCHAR(400) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_mark_slot (user_id, slot),
  KEY idx_marks_step (step_id),
  CONSTRAINT fk_jm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_jm_step FOREIGN KEY (step_id) REFERENCES journey_steps(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- a finished step, or a finished number goal, lays one stone. region NULL = kept on the shelf only.
CREATE TABLE IF NOT EXISTS journey_stones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  step_id INT DEFAULT NULL,
  goal_id INT DEFAULT NULL,
  region VARCHAR(12) DEFAULT NULL,
  title VARCHAR(120) NOT NULL,
  theme VARCHAR(12) NOT NULL,
  laid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_stone_step (step_id),
  UNIQUE KEY uq_stone_goal (goal_id),
  KEY idx_stones_user (user_id, laid_at),
  CONSTRAINT fk_jt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_jt_step FOREIGN KEY (step_id) REFERENCES journey_steps(id) ON DELETE SET NULL,
  CONSTRAINT fk_jt_goal FOREIGN KEY (goal_id) REFERENCES goals(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- what the person owns: decorations, furniture, companions (pal_*) and small finds (find_*)
CREATE TABLE IF NOT EXISTS journey_things (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  item_key VARCHAR(24) NOT NULL,
  source ENUM('start','gift','found') NOT NULL DEFAULT 'start',
  placed TINYINT(1) NOT NULL DEFAULT 0,
  x DECIMAL(5,2) NOT NULL DEFAULT 0,
  z DECIMAL(5,2) NOT NULL DEFAULT 0,
  rot DECIMAL(4,2) NOT NULL DEFAULT 0,
  got_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_thing (user_id, item_key),
  CONSTRAINT fk_jth_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS journey_gifts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  options VARCHAR(120) NOT NULL,
  chosen VARCHAR(24) DEFAULT NULL,
  given_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  chosen_at DATETIME DEFAULT NULL,
  KEY idx_gifts_user (user_id, chosen),
  CONSTRAINT fk_jg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
