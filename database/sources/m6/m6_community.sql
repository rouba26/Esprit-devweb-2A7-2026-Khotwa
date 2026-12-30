-- Module M6 · Awareness & Community (Campaign + Event + inscriptions)
-- A coller a la fin de database/khotwa.sql (ou a executer une seule fois dans phpMyAdmin).
USE khotwa_final;

CREATE TABLE IF NOT EXISTS campaigns (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(150) NOT NULL,
  description TEXT NULL,
  image VARCHAR(255) NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  support_goal INT NOT NULL DEFAULT 100,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_dates (date_debut, date_fin)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  campaign_id INT NOT NULL,
  titre VARCHAR(150) NOT NULL,
  description TEXT NULL,
  date_event DATE NOT NULL,
  heure TIME NOT NULL,
  format ENUM('in_person','online') NOT NULL DEFAULT 'in_person',
  lieu VARCHAR(150) NOT NULL,
  ville VARCHAR(100) NULL,
  capacite INT NOT NULL,
  nb_inscrits INT NOT NULL DEFAULT 0,
  organisateur_id INT NOT NULL,
  statut ENUM('publie','annule') NOT NULL DEFAULT 'publie',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_date (date_event),
  FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
  FOREIGN KEY (organisateur_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table d'association (a valider avec le professeur) : qui est inscrit a quel evenement
CREATE TABLE IF NOT EXISTS event_registrations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_event_user (event_id, user_id),
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Awareness & Community: members who support a campaign ("I support this")
CREATE TABLE IF NOT EXISTS campaign_supports (
  campaign_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (campaign_id, user_id),
  INDEX idx_support_user (user_id),
  FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Donnees de demonstration (dates relatives a aujourd'hui) - a executer une seule fois
INSERT INTO campaigns (titre, description, date_debut, date_fin) VALUES
('Alcohol-free month', 'Un mois pour faire le point, sans jugement, avec des ateliers et des rencontres ouvertes a tous.',
 DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 25 DAY)),
('Semaine de la sante mentale', 'Parler, ecouter, s''informer : une semaine d''actions pour les jeunes.',
 DATE_ADD(CURDATE(), INTERVAL 40 DAY), DATE_ADD(CURDATE(), INTERVAL 47 DAY));

INSERT INTO events (campaign_id, titre, description, date_event, heure, lieu, ville, capacite, organisateur_id)
SELECT c.id, 'Stress management workshop', 'A hands-on workshop to learn simple breathing and relaxation techniques.',
       DATE_ADD(CURDATE(), INTERVAL 10 DAY), '18:00:00', 'Youth centre', 'Tunis', 20, u.id
FROM campaigns c, users u WHERE c.titre = 'Alcohol-free month' AND u.email = 'sonia@khotwa.tn' LIMIT 1;

INSERT INTO events (campaign_id, titre, description, date_event, heure, lieu, ville, capacite, organisateur_id)
SELECT c.id, 'Solidarity walk', 'A group walk to raise awareness and spend time together.',
       DATE_ADD(CURDATE(), INTERVAL 18 DAY), '09:30:00', 'Parc du Belvedere', 'Tunis', 50, u.id
FROM campaigns c, users u WHERE c.titre = 'Alcohol-free month' AND u.email = 'sonia@khotwa.tn' LIMIT 1;
