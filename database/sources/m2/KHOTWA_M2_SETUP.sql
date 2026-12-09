-- Khotwa M2 - schema installer
-- Safe for an existing khotwa_final database: CREATE TABLE IF NOT EXISTS only.
-- It does not delete or overwrite existing data.
CREATE DATABASE IF NOT EXISTS khotwa_final CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE khotwa_final;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','professional','admin') NOT NULL DEFAULT 'user',
  actif TINYINT(1) NOT NULL DEFAULT 1,
  valide TINYINT(1) NOT NULL DEFAULT 1,
  specialite VARCHAR(100) NULL,
  ville VARCHAR(100) NULL,
  telephone VARCHAR(20) NULL,
  description TEXT NULL,
  numero_ordre VARCHAR(50) NULL,
  horaire_debut TIME NULL DEFAULT '09:00:00',
  horaire_fin TIME NULL DEFAULT '17:00:00',
  photo VARCHAR(255) NULL,
  tentatives INT NOT NULL DEFAULT 0,
  bloque_jusqu_a DATETIME NULL,
  reset_token VARCHAR(64) NULL,
  reset_expire DATETIME NULL,
  derniere_connexion DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_role (role),
  INDEX idx_reset (reset_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(50) NOT NULL,
  details VARCHAR(255) NULL,
  ip VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_action (action),
  INDEX idx_created (created_at),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  professional_id INT NOT NULL,
  date_rdv DATE NOT NULL,
  heure TIME NOT NULL,
  motif TEXT NULL,
  mode ENUM('presentiel','en_ligne') NOT NULL DEFAULT 'presentiel',
  statut ENUM('en_attente','confirme','refuse','annule','termine') NOT NULL DEFAULT 'en_attente',
  meeting_url VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_creneau (professional_id,date_rdv,heure),
  INDEX idx_patient_date (user_id,date_rdv),
  CONSTRAINT fk_appointments_patient FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_appointments_professional FOREIGN KEY (professional_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS consultations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  appointment_id INT NOT NULL UNIQUE,
  motif VARCHAR(255) NOT NULL,
  symptomes TEXT NOT NULL,
  diagnostic TEXT NOT NULL,
  traitement TEXT NOT NULL,
  date_consultation DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_consultation_appointment FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS professional_locations (
  professional_id INT PRIMARY KEY,
  latitude DECIMAL(9,6) NOT NULL,
  longitude DECIMAL(9,6) NOT NULL,
  CONSTRAINT fk_professional_location_user FOREIGN KEY (professional_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS medical_days_off (
  professional_id INT NOT NULL,
  day_off DATE NOT NULL,
  PRIMARY KEY (professional_id,day_off),
  CONSTRAINT fk_medical_days_off_user FOREIGN KEY (professional_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
