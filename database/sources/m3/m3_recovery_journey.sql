-- KHOTWA · M3 Recovery Journey
-- Exactly two M3 business entities: goals (Goal) and progress (Progress).
-- Import this file after database/khotwa.sql. No additional business table is created.
USE khotwa_final;

CREATE TABLE IF NOT EXISTS goals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  titre VARCHAR(120) NOT NULL,
  description TEXT NULL,
  type ENUM('reduire','arreter','maintenir') NOT NULL,
  categorie ENUM('alcool','drogues','tabac','autre') NOT NULL,
  valeur_depart DECIMAL(6,2) NOT NULL,
  valeur_cible DECIMAL(6,2) NOT NULL,
  unite VARCHAR(30) NOT NULL,
  date_debut DATE NOT NULL,
  date_cible DATE NOT NULL,
  statut ENUM('en_cours','en_pause','atteint','abandonne') NOT NULL DEFAULT 'en_cours',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_goals_user_status (user_id, statut),
  INDEX idx_goals_category (categorie),
  CONSTRAINT fk_goals_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS progress (
  id INT AUTO_INCREMENT PRIMARY KEY,
  goal_id INT NOT NULL,
  date_saisie DATE NOT NULL,
  valeur DECIMAL(6,2) NOT NULL,
  humeur TINYINT NOT NULL,
  note VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_goal_date (goal_id, date_saisie),
  INDEX idx_progress_date (date_saisie),
  CONSTRAINT chk_progress_value CHECK (valeur >= 0),
  CONSTRAINT chk_progress_mood CHECK (humeur BETWEEN 1 AND 5),
  CONSTRAINT fk_progress_goal FOREIGN KEY (goal_id) REFERENCES goals(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Recovery Journey · the olive garden
-- goal_templates: goals proposed by KHOTWA (managed in the back office). A member starts one in one click.
-- goals.template_id: which suggested goal a member's goal came from (NULL for goals they wrote themselves).
-- reflections: private answers written on the garden bench (one per member per day). Never shown to anyone else.
CREATE TABLE IF NOT EXISTS goal_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(120) NOT NULL,
  description VARCHAR(600) NOT NULL,
  type ENUM('reduire','arreter','maintenir') NOT NULL,
  categorie ENUM('alcool','drogues','tabac','autre') NOT NULL,
  valeur_depart DECIMAL(6,2) NOT NULL,
  valeur_cible DECIMAL(6,2) NOT NULL,
  unite VARCHAR(30) NOT NULL,
  duree_jours SMALLINT NOT NULL DEFAULT 30,
  ordre SMALLINT NOT NULL DEFAULT 0,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_template_active (actif, categorie, ordre),
  CONSTRAINT chk_template_days CHECK (duree_jours BETWEEN 1 AND 365)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE goals ADD COLUMN IF NOT EXISTS template_id INT NULL AFTER user_id;
ALTER TABLE goals ADD INDEX IF NOT EXISTS idx_goals_template (template_id);
ALTER TABLE goals ADD CONSTRAINT fk_goals_template FOREIGN KEY IF NOT EXISTS (template_id) REFERENCES goal_templates(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS reflections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  date_reflexion DATE NOT NULL,
  fier VARCHAR(600) NULL,
  appris VARCHAR(600) NULL,
  ameliorer VARCHAR(600) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reflection_day (user_id, date_reflexion),
  CONSTRAINT fk_reflection_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO goal_templates (titre, description, type, categorie, valeur_depart, valeur_cible, unite, duree_jours, ordre)
SELECT * FROM (
  SELECT 'One cigarette fewer, step by step' t, 'Lower your daily count gently, one cigarette at a time. Note each evening how many you smoked.' d, 'reduire' ty, 'tabac' c, 10.00 s, 5.00 g, 'cigarettes a day' u, 21 j, 1 o UNION ALL
  SELECT 'A smoke-free morning', 'Keep your mornings free of cigarettes: the first hours of the day are often the most automatic.', 'reduire', 'tabac', 4.00, 0.00, 'cigarettes before noon', 14, 2 UNION ALL
  SELECT 'Stop smoking', 'Set your quit date and count every smoke-free day. Each day you note zero is a step.', 'arreter', 'tabac', 10.00, 0.00, 'cigarettes a day', 60, 3 UNION ALL
  SELECT 'Fewer drinks each day', 'Bring the number of drinks down to a level that feels safe, at your own pace.', 'reduire', 'alcool', 4.00, 1.00, 'drinks a day', 30, 1 UNION ALL
  SELECT 'A month without alcohol', 'Thirty days to take stock of how you feel without alcohol. Note zero each day you hold on.', 'arreter', 'alcool', 3.00, 0.00, 'drinks a day', 30, 2 UNION ALL
  SELECT 'Use less, one step at a time', 'Reduce how often you use, with no pressure to be perfect. Talk to a professional if you need support.', 'reduire', 'drogues', 3.00, 0.00, 'times a day', 30, 1 UNION ALL
  SELECT 'Thirty clean days', 'Stay away from drugs for thirty days. If a hard day comes, note it honestly and keep going.', 'arreter', 'drogues', 1.00, 0.00, 'uses a day', 30, 2 UNION ALL
  SELECT 'Sleep seven hours', 'Good sleep makes cravings and stress easier to handle. Note how many hours you slept.', 'maintenir', 'autre', 5.00, 7.00, 'hours of sleep', 21, 1 UNION ALL
  SELECT 'Walk twenty minutes a day', 'A short daily walk lifts the mood and gives cravings somewhere to go. Note the minutes you walked.', 'maintenir', 'autre', 0.00, 20.00, 'minutes of walking', 21, 2 UNION ALL
  SELECT 'Fewer moments of strong craving', 'Count the moments when the urge felt strong. Noticing them is the first step to letting them pass.', 'reduire', 'autre', 6.00, 2.00, 'strong cravings a day', 30, 3
) x WHERE NOT EXISTS (SELECT 1 FROM goal_templates);
