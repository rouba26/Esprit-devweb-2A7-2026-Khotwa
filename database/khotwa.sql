





CREATE DATABASE IF NOT EXISTS khotwa_final CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE khotwa_final;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50)  NOT NULL UNIQUE,
  email    VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','professional','admin') NOT NULL DEFAULT 'user',
  actif  TINYINT(1) NOT NULL DEFAULT 1,           -- 0 = compte bloque par l'admin
  valide TINYINT(1) NOT NULL DEFAULT 1,           -- 0 = professionnel en attente de validation

  specialite    VARCHAR(100) NULL,
  ville         VARCHAR(100) NULL,
  telephone     VARCHAR(20)  NULL,
  description   TEXT         NULL,
  numero_ordre  VARCHAR(50)  NULL,
  horaire_debut TIME NULL DEFAULT '09:00:00',
  horaire_fin   TIME NULL DEFAULT '17:00:00',
  photo VARCHAR(255) NULL,

  tentatives     INT NOT NULL DEFAULT 0,          -- anti brute force
  bloque_jusqu_a DATETIME NULL,
  reset_token    VARCHAR(64) NULL,                -- empreinte SHA-256 du jeton "mot de passe oublie"
  reset_expire   DATETIME NULL,
  derniere_connexion DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_role (role),
  INDEX idx_reset (reset_token)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action  VARCHAR(50)  NOT NULL,
  details VARCHAR(255) NULL,
  ip      VARCHAR(45)  NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_action (action),
  INDEX idx_created (created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO users (username, email, password, role, valide, specialite, ville, telephone, description, numero_ordre) VALUES
('admin',     'admin@khotwa.tn',   '$2y$12$9dmRbFjFgDChB.PG2jUjN.pp3cVis2PM.fRxTZJUkxa/11IqHONY2', 'admin',        1, NULL, NULL, NULL, NULL, NULL),
('sami_92',   'sami@khotwa.tn',    '$2y$12$9dmRbFjFgDChB.PG2jUjN.pp3cVis2PM.fRxTZJUkxa/11IqHONY2', 'user',         1, NULL, NULL, NULL, NULL, NULL),
('dr_sonia',  'sonia@khotwa.tn',   '$2y$12$9dmRbFjFgDChB.PG2jUjN.pp3cVis2PM.fRxTZJUkxa/11IqHONY2', 'professional', 1, 'Psychologue',  'Tunis', '20123456', 'Accompagnement des jeunes en difficulte avec l''alcool.', 'PSY-1024'),
('dr_karim',  'karim@khotwa.tn',   '$2y$12$9dmRbFjFgDChB.PG2jUjN.pp3cVis2PM.fRxTZJUkxa/11IqHONY2', 'professional', 0, 'Addictologue', 'Sfax',  '22987654', 'Prise en charge des addictions.', 'ADD-2231');

-- M3 · Recovery Journey (les deux seules entités du module)
-- M3 · Recovery Journey (les deux seules entités du module)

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
