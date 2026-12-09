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
