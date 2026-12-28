-- Khotwa M5 · Prevention & Education
-- Run this file on an existing khotwa_final database.
USE khotwa_final;

CREATE TABLE IF NOT EXISTS lessons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(150) NOT NULL,
  resume VARCHAR(300) NULL,
  contenu MEDIUMTEXT NOT NULL,
  niveau ENUM('debutant','intermediaire','avance') NOT NULL DEFAULT 'debutant',
  categorie ENUM('alcool','drogues','tabac','sante_mentale','proches') NOT NULL,
  video_url VARCHAR(255) NULL,
  image VARCHAR(255) NULL,
  auteur_id INT NOT NULL,
  statut ENUM('brouillon','publie') NOT NULL DEFAULT 'brouillon',
  vues INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_lesson_catalogue (statut,categorie,niveau),
  FOREIGN KEY (auteur_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quizzes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lesson_id INT NOT NULL UNIQUE,
  titre VARCHAR(150) NOT NULL,
  questions MEDIUMTEXT NOT NULL,
  score_max INT NOT NULL,
  score_passage INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB;
