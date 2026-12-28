-- =====================================================================
-- Migration ADDITIVE pour une base khotwa_final existante (données M1 conservées).
-- Ajoute uniquement les tables M2, M3, M4, M5 et M6. Ne supprime rien, ne modifie aucune table M1.
-- Ne PAS exécuter l'ancien script M1 m1_cleanup_hors_perimetre.sql : il supprime
-- appointments, professional_locations et medical_days_off.
-- Après import, mettre dbname=khotwa_final dans config/database.php si vous voulez
-- utiliser cette base plutôt que khotwa_integration.
-- =====================================================================
USE khotwa_final;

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


-- =====================================================================
-- M3 Recovery Journey « Mon parcours » (objectifs + progression quotidienne)
-- Relations : goals.user_id -> users.id (CASCADE) ; progress.goal_id -> goals.id (CASCADE)
-- Source : khotwa-new-m3 database/m3_recovery_journey.sql
-- =====================================================================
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


-- =====================================================================
-- M5 Prevention & Education « Academy » (leçons + quiz / mini-jeux)
-- Relations : lessons.auteur_id -> users.id (CASCADE) ; quizzes.lesson_id -> lessons.id (CASCADE, 1 quiz par leçon)
-- Source : m5preventation and academy database/khotwa.sql (game_type déjà inclus)
-- =====================================================================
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
  game_type ENUM('questions','chess','memory','connect4') NOT NULL DEFAULT 'questions',
  score_max INT NOT NULL,
  score_passage INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Démonstration (intégration) : une leçon publiée de sonia@khotwa.tn avec un quiz de 3 questions.
-- Idempotent : n'insère rien si la leçon existe déjà.
INSERT INTO lessons (titre, resume, contenu, niveau, categorie, auteur_id, statut)
SELECT 'Alcohol: spotting the first signs',
       'Understand what risky drinking is and how to react when a friend is struggling.',
       'Drinking becomes risky when you drink more than planned, more often, or to cope with your emotions.\n\nAt a party, drinking a lot in a short time (binge drinking) can cause alcohol poisoning, even in someone who rarely drinks.\n\nIf a friend stops responding: don''t leave them alone, put them in the recovery position and call 190 (SAMU).\n\nTalking about it early, without judgement, with someone you trust or a professional, helps you take back control.',
       'debutant', 'alcool', u.id, 'publie'
FROM users u
WHERE u.email = 'sonia@khotwa.tn'
  AND NOT EXISTS (SELECT 1 FROM lessons WHERE titre = 'Alcohol: spotting the first signs');

INSERT INTO quizzes (lesson_id, titre, questions, game_type, score_max, score_passage)
SELECT l.id, 'Quiz: alcohol and the first signs', '[{"texte": "Can a single night of heavy drinking be dangerous?", "options": ["No, only regular drinking matters", "Yes, it can cause alcohol poisoning", "Only after the age of 40"], "bonne": 1, "explication": "Binge drinking exposes you to alcohol poisoning, accidents and alcohol-induced coma, even if you only drink occasionally."}, {"texte": "What should you do if a friend stops responding after drinking a lot?", "options": ["Let them sleep it off alone", "Give them a coffee", "Put them in the recovery position and call 190"], "bonne": 2, "explication": "Never leave an unconscious person alone: recovery position, then call for help (SAMU 190)."}, {"texte": "What is an early sign that a habit is becoming hard to control?", "options": ["Using more than planned, more often", "Drinking water during the evening", "Going home early"], "bonne": 0, "explication": "Losing control over how much or how often is one of the first warning signs."}]', 'questions', 3, 2
FROM lessons l
WHERE l.titre = 'Alcohol: spotting the first signs'
  AND NOT EXISTS (SELECT 1 FROM quizzes q WHERE q.lesson_id = l.id);


-- =====================================================================
-- M6 Awareness & Community (campagnes, événements, inscriptions)
-- Relations : events.campaign_id -> campaigns.id (CASCADE) ; events.organisateur_id -> users.id (CASCADE)
--             event_registrations.event_id -> events.id (CASCADE) ; event_registrations.user_id -> users.id (CASCADE)
--             UNIQUE (event_id, user_id) : pas de double inscription
-- Source : m6-awarness database/m6_community.sql
-- =====================================================================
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

-- Démonstration (reprise de M6, rendue idempotente) : 2 campagnes, 2 événements organisés par sonia@khotwa.tn.
INSERT INTO campaigns (titre, description, date_debut, date_fin)
SELECT 'Alcohol-free month', 'One month to take stock, without judgement, with workshops and meetups open to everyone.',
       DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 25 DAY)
WHERE NOT EXISTS (SELECT 1 FROM campaigns WHERE titre = 'Alcohol-free month');
INSERT INTO campaigns (titre, description, date_debut, date_fin)
SELECT 'Mental health week', 'Talk, listen, learn: a week of actions for young people.',
       DATE_ADD(CURDATE(), INTERVAL 40 DAY), DATE_ADD(CURDATE(), INTERVAL 47 DAY)
WHERE NOT EXISTS (SELECT 1 FROM campaigns WHERE titre = 'Mental health week');

INSERT INTO events (campaign_id, titre, description, date_event, heure, lieu, ville, capacite, organisateur_id)
SELECT c.id, 'Stress management workshop', 'A hands-on workshop to learn simple breathing and relaxation techniques.',
       DATE_ADD(CURDATE(), INTERVAL 10 DAY), '18:00:00', 'Youth centre', 'Tunis', 20, u.id
FROM campaigns c JOIN users u ON u.email = 'sonia@khotwa.tn'
WHERE c.titre = 'Alcohol-free month' AND NOT EXISTS (SELECT 1 FROM events WHERE titre = 'Stress management workshop') LIMIT 1;
INSERT INTO events (campaign_id, titre, description, date_event, heure, lieu, ville, capacite, organisateur_id)
SELECT c.id, 'Solidarity walk', 'A group walk to raise awareness and spend time together.',
       DATE_ADD(CURDATE(), INTERVAL 18 DAY), '09:30:00', 'Belvedere Park', 'Tunis', 50, u.id
FROM campaigns c JOIN users u ON u.email = 'sonia@khotwa.tn'
WHERE c.titre = 'Alcohol-free month' AND NOT EXISTS (SELECT 1 FROM events WHERE titre = 'Solidarity walk') LIMIT 1;
INSERT INTO events (campaign_id, titre, description, date_event, heure, format, lieu, ville, capacite, organisateur_id)
SELECT c.id, 'Online Q&A: talking to a friend about drinking', 'An open video call with a professional: how to start the conversation, what to say and what to avoid. Questions can stay anonymous.',
       DATE_ADD(CURDATE(), INTERVAL 14 DAY), '19:00:00', 'online', 'Online (the link is sent to registrants)', NULL, 100, u.id
FROM campaigns c JOIN users u ON u.email = 'sonia@khotwa.tn'
WHERE c.titre = 'Alcohol-free month' AND NOT EXISTS (SELECT 1 FROM events WHERE titre = 'Online Q&A: talking to a friend about drinking') LIMIT 1;

USE khotwa_final;

-- =====================================================================
-- M4 Emotional & Social Support (groupes de soutien + posts)
-- Relations : support_groups.animateur_id -> users.id (SET NULL) ;
--             posts.group_id -> support_groups.id (CASCADE) ; posts.parent_id -> posts.id (CASCADE) ;
--             posts.user_id -> users.id (CASCADE)
-- posts.type : 'public' (message de groupe), 'capsule' (capsule du futur, privée), 'futur' (Mon futur moi, privé)
-- Source : khotwa-new-m4 database/m4_support.sql
-- =====================================================================
CREATE TABLE IF NOT EXISTS support_groups (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  description TEXT,
  theme ENUM('alcool','drogues','famille','general','rechute') NOT NULL DEFAULT 'general',
  regles TEXT,
  statut ENUM('actif','archive') NOT NULL DEFAULT 'actif',
  animateur_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (animateur_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  group_id INT NULL,
  parent_id INT NULL,
  user_id INT NOT NULL,
  type ENUM('public','capsule','futur') NOT NULL DEFAULT 'public',
  contenu TEXT,
  anonyme TINYINT(1) NOT NULL DEFAULT 0,
  epingle TINYINT(1) NOT NULL DEFAULT 0,
  statut ENUM('visible','signale','masque') NOT NULL DEFAULT 'visible',
  nb_signalements INT NOT NULL DEFAULT 0,
  signaleurs TEXT,
  date_cible DATE NULL,
  vision TEXT,
  lettre TEXT,
  etapes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_group (group_id, created_at),
  INDEX idx_parent (parent_id),
  INDEX idx_user_type (user_id, type),
  FOREIGN KEY (group_id)  REFERENCES support_groups(id) ON DELETE CASCADE,
  FOREIGN KEY (parent_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Démonstration (reprise de M4, rendue idempotente) : 3 groupes, 1 message épinglé, 1 message anonyme et 1 réponse.
INSERT INTO support_groups (nom, description, theme, regles, animateur_id)
SELECT 'Family and loved ones', 'A space for anyone worried about someone close to them: talk, understand, and not stay alone with it.', 'famille',
       'Respect and kindness. No judgement. No medical advice. A relapse is never a failure.',
       (SELECT id FROM users WHERE email = 'sonia@khotwa.tn')
WHERE NOT EXISTS (SELECT 1 FROM support_groups WHERE nom = 'Family and loved ones');
INSERT INTO support_groups (nom, description, theme, regles, animateur_id)
SELECT 'Talking about alcohol without judgement', 'Share your experience with alcohol, at your own pace and without pressure.', 'alcool',
       'No judgement, no promise of a cure. This group does not replace medical advice.', NULL
WHERE NOT EXISTS (SELECT 1 FROM support_groups WHERE nom = 'Talking about alcohol without judgement');
INSERT INTO support_groups (nom, description, theme, regles, animateur_id)
SELECT 'After a relapse', 'Bouncing back is possible. Here, we get back up together.', 'rechute',
       'A relapse is never punished. Listening and kindness come first.', NULL
WHERE NOT EXISTS (SELECT 1 FROM support_groups WHERE nom = 'After a relapse');

INSERT INTO posts (group_id, user_id, contenu, epingle)
SELECT g.id, u.id, 'Welcome! You can write under your username or anonymously. KHOTWA does not replace medical advice: in an emergency, call 190.', 1
FROM support_groups g JOIN users u ON u.email = 'admin@khotwa.tn'
WHERE g.nom = 'Family and loved ones' AND NOT EXISTS (SELECT 1 FROM posts WHERE contenu LIKE 'Bienvenue ! Tu peux écrire%') LIMIT 1;
INSERT INTO posts (group_id, user_id, contenu, anonyme)
SELECT g.id, u.id, 'My brother is drinking a lot at the moment and I don''t know how to bring it up with him. Has anyone been through this?', 1
FROM support_groups g JOIN users u ON u.email = 'sami@khotwa.tn'
WHERE g.nom = 'Family and loved ones' AND NOT EXISTS (SELECT 1 FROM posts WHERE contenu LIKE 'Mon frère boit beaucoup%') LIMIT 1;
INSERT INTO posts (group_id, parent_id, user_id, contenu)
SELECT p.group_id, p.id, u.id, 'Thank you for writing. Start by telling him you''re there for him, without judging. Pick a calm moment to talk.'
FROM posts p JOIN users u ON u.email = 'sonia@khotwa.tn'
WHERE p.contenu LIKE 'Mon frère boit beaucoup%' AND p.parent_id IS NULL
  AND NOT EXISTS (SELECT 1 FROM posts WHERE contenu LIKE 'Merci d''avoir écrit. Commence par%') LIMIT 1;
