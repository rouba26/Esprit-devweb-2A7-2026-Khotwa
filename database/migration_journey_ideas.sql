-- Recovery Journey: goals suggested in My world, edited from the back office. One new table, no existing table is changed.
-- Can be run again safely. Without it the site uses config/journey_steps.php as before. To remove the feature: DROP TABLE journey_ideas.
CREATE TABLE IF NOT EXISTS journey_ideas (
  code VARCHAR(40) NOT NULL PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  why VARCHAR(400) NOT NULL,
  theme VARCHAR(12) NOT NULL,
  focus ENUM('','tabac','alcool','drogues','autre') NOT NULL DEFAULT '',
  size ENUM('small','medium','big') NOT NULL DEFAULT 'small',
  rhythm ENUM('once','daily','weekly') NOT NULL DEFAULT 'once',
  times SMALLINT NOT NULL DEFAULT 1,
  ask ENUM('simple','question','feeling','note') NOT NULL DEFAULT 'simple',
  question VARCHAR(200) NOT NULL DEFAULT '',
  dims VARCHAR(160) NOT NULL DEFAULT '',
  active TINYINT(1) NOT NULL DEFAULT 1,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
