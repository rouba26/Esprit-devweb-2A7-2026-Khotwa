-- =====================================================================
-- KHOTWA — base de données intégrée (M1 Smart Orientation + M2 Medical Network + M3 Recovery Journey + M4 Emotional & Social Support + M5 Prevention & Education + M6 Awareness & Community)
-- Base : khotwa_integration (utf8mb4)
-- Origine :
--   * users, logs, questions, assessments, ... : khotwa-new (M1) database/khotwa.sql
--   * appointments, consultations, professional_locations, medical_days_off :
--     Khotwa_M2_Final database/KHOTWA_M2_SETUP.sql
-- Les deux projets partageaient déjà le même schéma users/logs (identique) :
-- aucune table n'est renommée, aucune colonne n'est en conflit.
-- Script idempotent (CREATE TABLE IF NOT EXISTS), à importer dans phpMyAdmin.
-- =====================================================================







CREATE DATABASE IF NOT EXISTS khotwa_integration CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE khotwa_integration;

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

INSERT IGNORE INTO users (username, email, password, role, valide, specialite, ville, telephone, description, numero_ordre) VALUES
('admin',     'admin@khotwa.tn',   '$2y$12$9dmRbFjFgDChB.PG2jUjN.pp3cVis2PM.fRxTZJUkxa/11IqHONY2', 'admin',        1, NULL, NULL, NULL, NULL, NULL),
('sami_92',   'sami@khotwa.tn',    '$2y$12$9dmRbFjFgDChB.PG2jUjN.pp3cVis2PM.fRxTZJUkxa/11IqHONY2', 'user',         1, NULL, NULL, NULL, NULL, NULL),
('dr_sonia',  'sonia@khotwa.tn',   '$2y$12$9dmRbFjFgDChB.PG2jUjN.pp3cVis2PM.fRxTZJUkxa/11IqHONY2', 'professional', 1, 'Psychologue',  'Tunis', '20123456', 'Accompagnement des jeunes en difficulte avec l''alcool.', 'PSY-1024'),
('dr_karim',  'karim@khotwa.tn',   '$2y$12$9dmRbFjFgDChB.PG2jUjN.pp3cVis2PM.fRxTZJUkxa/11IqHONY2', 'professional', 0, 'Addictologue', 'Sfax',  '22987654', 'Prise en charge des addictions.', 'ADD-2231');
-- Compte utilisé par les tests automatiques (tests/m1_e2e.py : isolation entre utilisateurs)
INSERT IGNORE INTO users (username, email, password, role, valide) VALUES
('test_iso', 'test_iso@khotwa.tn', '$2y$12$9dmRbFjFgDChB.PG2jUjN.pp3cVis2PM.fRxTZJUkxa/11IqHONY2', 'user', 1);


-- =====================================================================
-- M1 Smart Orientation (identique à database/m1_smart_orientation.sql)
-- =====================================================================
USE khotwa_integration;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. ENTITÉ QUESTION
-- Les options (2 à 8) sont stockées en JSON : [{"label":..,"valeur":..,"code":..}]
-- condition_* : la question n'apparaît que si la réponse à condition_question_id
--               respecte "operateur valeur" (même catégorie, placée avant).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NULL UNIQUE,
  texte VARCHAR(255) NOT NULL,
  aide  VARCHAR(255) NULL,
  categorie ENUM('alcool','drogues','general') NOT NULL,
  type ENUM('choix','oui_non','echelle') NOT NULL,
  dimension VARCHAR(30) NOT NULL,
  niveau ENUM('depistage','approfondissement') NOT NULL DEFAULT 'depistage',
  groupe VARCHAR(40) NULL,                     -- anti-répétition : une seule question par groupe
  coefficient DECIMAL(4,2) NOT NULL DEFAULT 1.00,
  options JSON NOT NULL,
  ordre INT NOT NULL DEFAULT 1,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  condition_question_id INT NULL,
  condition_operateur ENUM('>=','<=','=') NULL,
  condition_valeur INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_q_cat (categorie, actif, ordre),
  CONSTRAINT fk_q_condition FOREIGN KEY (condition_question_id) REFERENCES questions(id) ON DELETE RESTRICT,
  CONSTRAINT chk_q_coef CHECK (coefficient >= 0 AND coefficient <= 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. ENTITÉ ASSESSMENT (une évaluation terminée)
-- profil : instantané JSON des pourcentages par catégorie / dimension + motivations.
-- seuil_* : seuils en vigueur au moment de l'évaluation (historique figé).
-- submit_token UNIQUE : impossible d'enregistrer deux fois la même passation.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS assessments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  categorie ENUM('alcool','drogues','general','complet') NOT NULL,
  score DECIMAL(8,2) NOT NULL,
  score_max DECIMAL(8,2) NOT NULL,
  pourcentage DECIMAL(5,2) NOT NULL,
  niveau ENUM('faible','modere','eleve') NOT NULL,
  alerte TINYINT(1) NOT NULL DEFAULT 0,
  recommandation TEXT NULL,
  profil JSON NULL,
  nb_questions SMALLINT NOT NULL DEFAULT 0,
  seuil_modere DECIMAL(5,2) NOT NULL,
  seuil_eleve  DECIMAL(5,2) NOT NULL,
  duree_secondes INT NULL,
  submit_token CHAR(32) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_assessment_token (submit_token),
  INDEX idx_a_user (user_id, created_at),
  INDEX idx_a_created (created_at),
  CONSTRAINT fk_a_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_a_pct CHECK (pourcentage >= 0 AND pourcentage <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. JOINTURE ASSESSMENT <-> QUESTION (réponses)
-- Copie figée du texte, des options, de la valeur et du coefficient.
-- ON DELETE RESTRICT sur question_id : une question utilisée ne peut pas être supprimée.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS assessment_answers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  assessment_id INT NOT NULL,
  question_id INT NOT NULL,
  ordre_presentation SMALLINT NOT NULL,
  question_texte VARCHAR(255) NOT NULL,
  categorie ENUM('alcool','drogues','general') NOT NULL,
  dimension VARCHAR(30) NOT NULL,
  coefficient DECIMAL(4,2) NOT NULL,
  options_snapshot JSON NOT NULL,
  reponse_label VARCHAR(150) NOT NULL,
  reponse_code VARCHAR(30) NULL,
  valeur INT NOT NULL,
  valeur_max INT NOT NULL,
  points DECIMAL(8,2) NOT NULL,
  raison_selection VARCHAR(255) NULL,
  UNIQUE KEY uq_answer (assessment_id, question_id),
  INDEX idx_ans_question (question_id, valeur),
  CONSTRAINT fk_ans_assessment FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
  CONSTRAINT fk_ans_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. PARAMÈTRES ADMINISTRABLES (surcharge de config/orientation.php)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS orientation_settings (
  cle VARCHAR(60) PRIMARY KEY,
  valeur VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. PATTERNS COMPORTEMENTAUX (règles transparentes)
-- regles JSON : [{"type":"dimension|categorie|question","cle":"stress","min":50,"poids":2,"libelle":"..."}]
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS behavioral_patterns (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  nom VARCHAR(120) NOT NULL,
  description VARCHAR(500) NOT NULL,
  categorie ENUM('alcool','drogues','general') NULL,
  regles JSON NOT NULL,
  seuil DECIMAL(5,2) NOT NULL DEFAULT 60,
  conseil VARCHAR(500) NULL,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assessment_patterns (
  id INT AUTO_INCREMENT PRIMARY KEY,
  assessment_id INT NOT NULL,
  pattern_id INT NOT NULL,
  pattern_nom VARCHAR(120) NOT NULL,
  score_correspondance DECIMAL(5,2) NOT NULL,
  explication TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ap (assessment_id, pattern_id),
  INDEX idx_ap_pattern (pattern_id),
  CONSTRAINT fk_ap_assessment FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
  CONSTRAINT fk_ap_pattern FOREIGN KEY (pattern_id) REFERENCES behavioral_patterns(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. RECOMMANDATIONS + ASSOCIATIONS (dimension / pattern / motivation)
-- lien : uniquement une page KHOTWA existante (contrôlé par le Back Office).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS recommendations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  titre VARCHAR(150) NOT NULL,
  description VARCHAR(500) NOT NULL,
  action_concrete VARCHAR(300) NOT NULL,
  type ENUM('respiration','activite','ressource','professionnel','soutien','reflexion') NOT NULL,
  categorie ENUM('alcool','drogues','general') NULL,
  niveau_min ENUM('faible','modere','eleve') NOT NULL DEFAULT 'faible',
  priorite TINYINT NOT NULL DEFAULT 3,
  lien VARCHAR(255) NULL,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_reco_prio CHECK (priorite BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recommendation_links (
  recommendation_id INT NOT NULL,
  cible_type ENUM('dimension','pattern','motivation') NOT NULL,
  cible_code VARCHAR(40) NOT NULL,
  PRIMARY KEY (recommendation_id, cible_type, cible_code),
  INDEX idx_rl_cible (cible_type, cible_code),
  CONSTRAINT fk_rl_reco FOREIGN KEY (recommendation_id) REFERENCES recommendations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historique des propositions ; le feedback est 1-1 avec une proposition (pas de table séparée).
CREATE TABLE IF NOT EXISTS recommendation_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  assessment_id INT NOT NULL,
  recommendation_id INT NOT NULL,
  rang TINYINT NOT NULL,
  est_alternative TINYINT(1) NOT NULL DEFAULT 0,
  score_pertinence DECIMAL(6,2) NOT NULL,
  raisons JSON NOT NULL,
  feedback ENUM('utile','pas_pour_moi','deja_fait') NULL,
  commentaire VARCHAR(300) NULL,
  date_proposition TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  date_feedback DATETIME NULL,
  UNIQUE KEY uq_rh (assessment_id, recommendation_id),
  INDEX idx_rh_user (user_id, recommendation_id),
  CONSTRAINT fk_rh_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_rh_assessment FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
  CONSTRAINT fk_rh_reco FOREIGN KEY (recommendation_id) REFERENCES recommendations(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. SIGNAUX D'ÉVOLUTION (Early Warning System)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS orientation_signals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  assessment_id INT NOT NULL,
  type_signal ENUM('amelioration','stabilite','preoccupant','donnees_insuffisantes') NOT NULL,
  niveau ENUM('info','attention') NOT NULL DEFAULT 'info',
  codes VARCHAR(255) NOT NULL DEFAULT '',
  explication TEXT NOT NULL,
  action_proposee VARCHAR(255) NULL,
  statut ENUM('nouveau','vu') NOT NULL DEFAULT 'nouveau',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_signal (assessment_id, type_signal),
  INDEX idx_sig_user (user_id, created_at),
  CONSTRAINT fk_sig_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_sig_assessment FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- ---------------------------------------------------------------------


-- =====================================================================
-- CONTENUS VALIDÉS (questions, patterns, recommandations)
-- =====================================================================

-- ---- Questions : Alcool ----
INSERT IGNORE INTO questions (code, texte, aide, categorie, type, dimension, niveau, groupe, coefficient, options, ordre) VALUES
('ALC_FREQ', 'How often do you drink alcohol?', NULL, 'alcool', 'echelle', 'frequence', 'depistage', NULL, 2.00,
 '[{"label":"Never","valeur":0},{"label":"Once a month or less","valeur":1},{"label":"2 to 4 times a month","valeur":2},{"label":"2 to 3 times a week","valeur":3},{"label":"4 times a week or more","valeur":4}]', 1),
('ALC_CTRL', 'In the last few months, have you drunk more than you had planned?', NULL, 'alcool', 'echelle', 'controle', 'depistage', 'alc_controle', 2.00,
 '[{"label":"Never","valeur":0},{"label":"Rarely","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Often","valeur":3},{"label":"Very often","valeur":4}]', 2),
('ALC_STRESS', 'Do you drink more when you feel stressed or anxious?', NULL, 'alcool', 'echelle', 'stress', 'approfondissement', NULL, 1.50,
 '[{"label":"Never","valeur":0},{"label":"Rarely","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Often","valeur":3},{"label":"Almost always","valeur":4}]', 3),
('ALC_SOCIAL', 'Do you feel pressure from the people around you to drink when you go out?', NULL, 'alcool', 'echelle', 'social', 'approfondissement', NULL, 1.00,
 '[{"label":"Never","valeur":0},{"label":"Rarely","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Often","valeur":3},{"label":"Every time I go out","valeur":4}]', 4),
('ALC_CONSEQ', 'Have you kept drinking despite negative consequences (arguments, grades, health)?', NULL, 'alcool', 'oui_non', 'consequences', 'approfondissement', NULL, 2.00,
 '[{"label":"No","valeur":0},{"label":"Yes","valeur":2}]', 5),
('ALC_PRESS', 'During exams or busy periods, does your drinking change?', NULL, 'alcool', 'choix', 'pression', 'approfondissement', NULL, 1.50,
 '[{"label":"No change, or it goes down","valeur":0},{"label":"A slight increase","valeur":1},{"label":"A clear increase","valeur":3},{"label":"A sharp increase","valeur":4}]', 6),
('ALC_ENNUI', 'Do you ever drink out of boredom, when you have nothing to do?', NULL, 'alcool', 'echelle', 'ennui', 'approfondissement', NULL, 1.00,
 '[{"label":"Never","valeur":0},{"label":"Rarely","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Often","valeur":3},{"label":"Very often","valeur":4}]', 7),
('ALC_MAINT', 'Have you ever tried to cut down on your drinking?', NULL, 'alcool', 'choix', 'maintien', 'approfondissement', NULL, 1.50,
 '[{"label":"I haven''t felt the need","valeur":0},{"label":"Yes, and I managed to stick to it","valeur":1},{"label":"Yes, but it was hard to stick to","valeur":3},{"label":"Several tries without success","valeur":4}]', 8);

-- ---- Questions : Drogues ----
INSERT IGNORE INTO questions (code, texte, aide, categorie, type, dimension, niveau, groupe, coefficient, options, ordre) VALUES
('DRG_FREQ', 'In the last 3 months, have you used a substance (cannabis or other)?', NULL, 'drogues', 'echelle', 'frequence', 'depistage', NULL, 2.00,
 '[{"label":"Never","valeur":0},{"label":"Once or twice","valeur":1},{"label":"Every month","valeur":2},{"label":"Every week","valeur":3},{"label":"Almost every day","valeur":4}]', 1),
('DRG_CTRL', 'Have you ever wanted to cut down without managing to?', NULL, 'drogues', 'echelle', 'controle', 'depistage', 'drg_controle', 2.00,
 '[{"label":"Never","valeur":0},{"label":"Rarely","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Often","valeur":3},{"label":"Very often","valeur":4}]', 2),
('DRG_STRESS', 'Do you use a substance to calm down or forget your worries?', NULL, 'drogues', 'echelle', 'stress', 'approfondissement', NULL, 1.50,
 '[{"label":"Never","valeur":0},{"label":"Rarely","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Often","valeur":3},{"label":"Almost always","valeur":4}]', 3),
('DRG_SOCIAL', 'Do you mostly use to fit in with your group of friends?', NULL, 'drogues', 'echelle', 'social', 'approfondissement', NULL, 1.00,
 '[{"label":"Never","valeur":0},{"label":"Rarely","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Often","valeur":3},{"label":"Always","valeur":4}]', 4),
('DRG_CONSEQ', 'Has your use ever caused problems (school, family, money, health)?', NULL, 'drogues', 'oui_non', 'consequences', 'approfondissement', NULL, 2.00,
 '[{"label":"No","valeur":0},{"label":"Yes","valeur":2}]', 5),
('DRG_PRESS', 'During periods of pressure, do you use more?', NULL, 'drogues', 'echelle', 'pression', 'approfondissement', NULL, 1.50,
 '[{"label":"Never","valeur":0},{"label":"Rarely","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Often","valeur":3},{"label":"Almost always","valeur":4}]', 6),
('DRG_ENNUI', 'Do you ever use out of boredom?', NULL, 'drogues', 'echelle', 'ennui', 'approfondissement', NULL, 1.00,
 '[{"label":"Never","valeur":0},{"label":"Rarely","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Often","valeur":3},{"label":"Very often","valeur":4}]', 7),
('DRG_MAINT', 'When you stopped or cut down, how long did you keep it up?', NULL, 'drogues', 'choix', 'maintien', 'approfondissement', NULL, 1.50,
 '[{"label":"I haven''t tried","valeur":0},{"label":"Several months","valeur":1},{"label":"A few weeks","valeur":2},{"label":"Only a few days","valeur":4}]', 8);

-- ---- Questions : Bien-être général ----
INSERT IGNORE INTO questions (code, texte, aide, categorie, type, dimension, niveau, groupe, coefficient, options, ordre) VALUES
('GEN_STRESS', 'Over the last two weeks, how stressed have you felt?', NULL, 'general', 'echelle', 'stress', 'depistage', NULL, 1.50,
 '[{"label":"Not at all","valeur":0},{"label":"A little","valeur":1},{"label":"Moderately","valeur":2},{"label":"A lot","valeur":3},{"label":"Extremely","valeur":4}]', 1),
('GEN_ISOL', 'Do you feel lonely or isolated?', NULL, 'general', 'echelle', 'isolement', 'depistage', NULL, 1.50,
 '[{"label":"Never","valeur":0},{"label":"Rarely","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Often","valeur":3},{"label":"Almost always","valeur":4}]', 2),
('GEN_MOTIV', 'What would you like most today?', 'This answer doesn''t count in the score: it helps us tailor your support.', 'general', 'choix', 'motivation', 'depistage', NULL, 0.00,
 '[{"label":"Understand my habits better","valeur":1,"code":"comprendre"},{"label":"Cut down on a habit","valeur":2,"code":"reduire"},{"label":"Manage stress better","valeur":3,"code":"stress"},{"label":"Get support from someone","valeur":4,"code":"accompagnement"},{"label":"Keep up my progress","valeur":5,"code":"maintenir"}]', 3),
('GEN_PRESS', 'Are exams or busy periods hard for you to cope with?', NULL, 'general', 'echelle', 'pression', 'approfondissement', NULL, 1.50,
 '[{"label":"Not at all","valeur":0},{"label":"A little","valeur":1},{"label":"Moderately","valeur":2},{"label":"A lot","valeur":3},{"label":"Extremely","valeur":4}]', 4),
('GEN_ACTIV', 'Do you do any physical activity?', NULL, 'general', 'choix', 'activite', 'approfondissement', NULL, 1.00,
 '[{"label":"Regularly","valeur":0},{"label":"Sometimes","valeur":1},{"label":"Rarely","valeur":3},{"label":"Never","valeur":4}]', 5),
('GEN_ENNUI', 'Do you often feel bored?', NULL, 'general', 'echelle', 'ennui', 'approfondissement', NULL, 1.00,
 '[{"label":"Never","valeur":0},{"label":"Rarely","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Often","valeur":3},{"label":"Very often","valeur":4}]', 6),
('GEN_SOUTIEN', 'Do you have someone to talk to when things aren''t going well?', NULL, 'general', 'choix', 'isolement', 'approfondissement', NULL, 1.50,
 '[{"label":"Yes, several people","valeur":0},{"label":"One person","valeur":1},{"label":"Not really","valeur":3},{"label":"No one","valeur":4}]', 7),
('GEN_MAINT', 'When you decide to change a habit, do you manage to stick to it?', NULL, 'general', 'echelle', 'maintien', 'approfondissement', NULL, 1.00,
 '[{"label":"Easily","valeur":0},{"label":"Mostly yes","valeur":1},{"label":"Sometimes","valeur":2},{"label":"Rarely","valeur":3},{"label":"Never","valeur":4}]', 8);

-- ---- Conditions (même catégorie, question placée avant) ----
UPDATE questions q JOIN questions c ON c.code = 'ALC_FREQ' SET q.condition_question_id = c.id, q.condition_operateur = '>=', q.condition_valeur = 1
 WHERE q.code IN ('ALC_CTRL','ALC_STRESS','ALC_SOCIAL','ALC_CONSEQ','ALC_PRESS','ALC_ENNUI') AND q.condition_question_id IS NULL;
UPDATE questions q JOIN questions c ON c.code = 'ALC_CTRL' SET q.condition_question_id = c.id, q.condition_operateur = '>=', q.condition_valeur = 2
 WHERE q.code = 'ALC_MAINT' AND q.condition_question_id IS NULL;
UPDATE questions q JOIN questions c ON c.code = 'DRG_FREQ' SET q.condition_question_id = c.id, q.condition_operateur = '>=', q.condition_valeur = 1
 WHERE q.code IN ('DRG_CTRL','DRG_STRESS','DRG_SOCIAL','DRG_CONSEQ','DRG_PRESS','DRG_ENNUI') AND q.condition_question_id IS NULL;
UPDATE questions q JOIN questions c ON c.code = 'DRG_CTRL' SET q.condition_question_id = c.id, q.condition_operateur = '>=', q.condition_valeur = 2
 WHERE q.code = 'DRG_MAINT' AND q.condition_question_id IS NULL;
UPDATE questions q JOIN questions c ON c.code = 'GEN_ISOL' SET q.condition_question_id = c.id, q.condition_operateur = '>=', q.condition_valeur = 2
 WHERE q.code = 'GEN_SOUTIEN' AND q.condition_question_id IS NULL;

-- ---- Patterns comportementaux ----
INSERT IGNORE INTO behavioral_patterns (code, nom, description, categorie, regles, seuil, conseil) VALUES
('stress_conso', 'Use linked to stress', 'Your answers suggest that your habits increase when you feel stressed or under pressure.', NULL,
 '[{"type":"dimension","cle":"stress","min":50,"poids":3,"libelle":"Habits more frequent under stress"},{"type":"dimension","cle":"controle","min":40,"poids":2,"libelle":"Hard to stay in control"},{"type":"dimension","cle":"pression","min":50,"poids":2,"libelle":"Exam or pressure periods are difficult"}]',
 60, 'Spot your stressful moments and prepare a short alternative (breathing, a walk, a call) before they come.'),
('ennui', 'Habits linked to boredom', 'Your answers suggest that some habits show up mostly when you''re bored.', NULL,
 '[{"type":"dimension","cle":"ennui","min":50,"poids":3,"libelle":"Use or cravings linked to boredom"},{"type":"dimension","cle":"activite","min":50,"poids":1,"libelle":"Few regular activities"},{"type":"dimension","cle":"frequence","min":25,"poids":1,"libelle":"Regular use"}]',
 60, 'Build a short list of ready-to-go activities for idle moments.'),
('controle', 'Difficulty staying in control', 'Your answers suggest that you sometimes use more than planned or find it hard to cut down.', NULL,
 '[{"type":"dimension","cle":"controle","min":50,"poids":3,"libelle":"Using more than planned"},{"type":"dimension","cle":"frequence","min":50,"poids":2,"libelle":"High frequency"},{"type":"dimension","cle":"maintien","min":50,"poids":1,"libelle":"Hard to keep up a reduction"}]',
 60, 'Set a clear limit in advance and talk about it with someone you trust or a professional.'),
('social', 'Use linked to social situations', 'Your answers suggest that group pressure or going out plays an important role.', NULL,
 '[{"type":"dimension","cle":"social","min":50,"poids":3,"libelle":"Group pressure when going out"},{"type":"dimension","cle":"frequence","min":25,"poids":1,"libelle":"Regular use"}]',
 65, 'Prepare a simple sentence to say no, and spot the outings where it''s harder.'),
('pression', 'Difficulties during periods of pressure', 'Your answers suggest that exams and busy periods are sensitive times for you.', NULL,
 '[{"type":"dimension","cle":"pression","min":50,"poids":3,"libelle":"Busy periods are difficult"},{"type":"dimension","cle":"stress","min":50,"poids":2,"libelle":"High stress felt"}]',
 60, 'Plan your busy periods: breaks, sleep, and a plan for difficult evenings.'),
('consequences', 'Repeating despite the consequences', 'Your answers suggest that some habits continue despite negative consequences.', NULL,
 '[{"type":"dimension","cle":"consequences","min":50,"poids":3,"libelle":"Negative consequences reported"},{"type":"dimension","cle":"controle","min":40,"poids":2,"libelle":"Hard to stay in control"}]',
 60, 'Talking with a professional can help you understand what keeps this cycle going.'),
('maintien', 'Difficulty keeping up changes', 'Your answers suggest that you''ve already tried to change, but keeping it up over time is hard.', NULL,
 '[{"type":"dimension","cle":"maintien","min":50,"poids":3,"libelle":"Changes are hard to keep up"},{"type":"dimension","cle":"controle","min":25,"poids":1,"libelle":"Control is sometimes difficult"}]',
 60, 'Move forward in small, measurable steps and note what helped in your previous attempts.'),
('isolement', 'Isolation and lack of support', 'Your answers suggest that you sometimes feel lonely and that support is missing.', 'general',
 '[{"type":"dimension","cle":"isolement","min":50,"poids":3,"libelle":"Feeling isolated"},{"type":"dimension","cle":"stress","min":40,"poids":1,"libelle":"Stress felt"}]',
 60, 'Find one person you trust and discover the KHOTWA support spaces.');

-- ---- Recommandations (ressources KHOTWA existantes uniquement) ----
INSERT IGNORE INTO recommendations (code, titre, description, action_concrete, type, categorie, niveau_min, priorite, lien) VALUES
('respiration_478', '4-7-8 breathing', 'A short breathing exercise to bring the tension down when a craving or stress rises.', 'Breathe in for 4 seconds, hold for 7 seconds, breathe out for 8 seconds. Repeat 4 times as soon as you feel the tension rising.', 'respiration', NULL, 'faible', 4, 'index.php?action=info&page=emotional-support'),
('marche_10', 'A 10-minute walk', 'Moving a little breaks the automatic habit and helps you handle stress or boredom.', 'When the craving comes, go for a 10-minute walk before deciding anything.', 'activite', NULL, 'faible', 3, 'index.php?action=info&page=recovery-journey'),
('prevention_infos', 'Understand the effects and risks', 'Clear, non-judgmental information to better understand what''s going on.', 'Read the Prevention page and note one piece of information that surprised you.', 'ressource', NULL, 'faible', 3, 'index.php?action=info&page=prevention'),
('journal_declencheurs', 'Trigger journal', 'Writing down the situations that trigger a craving helps you spot your own patterns.', 'For 7 days, note each craving: time, place, emotion, intensity (1 to 5).', 'reflexion', NULL, 'faible', 4, NULL),
('plan_prevention', 'Prepare for difficult moments', 'Deciding in advance what to do in difficult moments makes them easier to get through.', 'Write down at least 2 situations that are hard for you and, for each one, a concrete alternative.', 'reflexion', NULL, 'modere', 4, NULL),
('soutien_communaute', 'Support and listening spaces', 'Talking about what you''re going through with caring people helps you feel less alone.', 'Discover the support spaces and find the one that suits you.', 'soutien', NULL, 'faible', 3, 'index.php?action=info&page=community'),
('personne_confiance', 'Find someone you trust', 'Having someone to reach out to when things get hard is an important protection.', 'Choose someone you could talk to when things get hard, and tell them they can be part of your journey.', 'soutien', NULL, 'faible', 3, NULL),
('pro_orientation', 'Talk to a professional', 'A professional can help you understand your situation and move forward at your own pace, in complete confidence.', 'Read the introduction to the KHOTWA medical network and find the type of professional that matches your need.', 'professionnel', NULL, 'modere', 5, 'index.php?action=info&page=medical-network'),
('limite_sortie', 'Set a limit before going out', 'Deciding your limit in advance makes it easier to stick to it with the group.', 'Before your next night out, write down your limit and a sentence to say no politely.', 'reflexion', NULL, 'faible', 3, NULL),
('activites_ennui', 'Anti-boredom list', 'Having ready-to-go activities stops the habit from filling your idle moments.', 'Write down 5 activities under 30 minutes that you can do on your own, and keep the list on your phone.', 'activite', NULL, 'faible', 3, NULL),
('planning_examens', 'Organize your exam periods', 'Planning breaks, sleep and time to relax reduces the pressure you feel.', 'Make a revision schedule with a 10-minute break every hour and one free evening a week.', 'activite', NULL, 'faible', 3, 'index.php?action=info&page=recovery-journey'),
('medical_network', 'Discover the KHOTWA medical network', 'The medical network brings together professionals trained to support young people.', 'Read the introduction to the medical network to see how a first contact works.', 'professionnel', NULL, 'faible', 2, 'index.php?action=info&page=medical-network'),
('suivi_evolution', 'Follow your progress', 'Comparing your assessments over time shows what is really changing.', 'Come back for a new assessment in a few weeks and compare the results in “My result”.', 'reflexion', NULL, 'faible', 2, 'index.php?action=so_intro');

-- Associations recommandation <-> dimension / pattern / motivation
INSERT IGNORE INTO recommendation_links (recommendation_id, cible_type, cible_code)
SELECT r.id, l.t, l.c FROM recommendations r JOIN (
  SELECT 'respiration_478' k, 'dimension' t, 'stress' c UNION ALL SELECT 'respiration_478','dimension','pression' UNION ALL SELECT 'respiration_478','pattern','stress_conso' UNION ALL SELECT 'respiration_478','motivation','stress'
  UNION ALL SELECT 'marche_10','dimension','activite' UNION ALL SELECT 'marche_10','dimension','ennui' UNION ALL SELECT 'marche_10','dimension','stress' UNION ALL SELECT 'marche_10','pattern','ennui'
  UNION ALL SELECT 'prevention_infos','dimension','frequence' UNION ALL SELECT 'prevention_infos','motivation','comprendre'
  UNION ALL SELECT 'journal_declencheurs','dimension','controle' UNION ALL SELECT 'journal_declencheurs','pattern','stress_conso' UNION ALL SELECT 'journal_declencheurs','pattern','ennui' UNION ALL SELECT 'journal_declencheurs','motivation','comprendre'
  UNION ALL SELECT 'plan_prevention','dimension','maintien' UNION ALL SELECT 'plan_prevention','pattern','maintien' UNION ALL SELECT 'plan_prevention','pattern','controle' UNION ALL SELECT 'plan_prevention','motivation','reduire' UNION ALL SELECT 'plan_prevention','motivation','maintenir'
  UNION ALL SELECT 'soutien_communaute','dimension','isolement' UNION ALL SELECT 'soutien_communaute','pattern','isolement' UNION ALL SELECT 'soutien_communaute','motivation','accompagnement'
  UNION ALL SELECT 'personne_confiance','dimension','isolement' UNION ALL SELECT 'personne_confiance','pattern','isolement' UNION ALL SELECT 'personne_confiance','pattern','controle'
  UNION ALL SELECT 'pro_orientation','dimension','controle' UNION ALL SELECT 'pro_orientation','dimension','consequences' UNION ALL SELECT 'pro_orientation','pattern','consequences' UNION ALL SELECT 'pro_orientation','pattern','controle' UNION ALL SELECT 'pro_orientation','motivation','accompagnement'
  UNION ALL SELECT 'limite_sortie','dimension','social' UNION ALL SELECT 'limite_sortie','pattern','social'
  UNION ALL SELECT 'activites_ennui','dimension','ennui' UNION ALL SELECT 'activites_ennui','pattern','ennui'
  UNION ALL SELECT 'planning_examens','dimension','pression' UNION ALL SELECT 'planning_examens','pattern','pression'
  UNION ALL SELECT 'medical_network','dimension','consequences' UNION ALL SELECT 'medical_network','motivation','accompagnement'
  UNION ALL SELECT 'suivi_evolution','motivation','maintenir' UNION ALL SELECT 'suivi_evolution','dimension','maintien'
) l ON l.k = r.code;


-- =====================================================================
-- M2 Medical Network (rendez-vous, consultations, localisation, congés)
-- Relations : appointments.user_id / professional_id -> users.id (CASCADE)
--             consultations.appointment_id -> appointments.id (RESTRICT)
--             professional_locations / medical_days_off -> users.id (CASCADE)
-- =====================================================================
USE khotwa_integration;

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

-- Donnée de démonstration M2 : position du cabinet de dr_sonia (carte de l'annuaire)
INSERT IGNORE INTO professional_locations (professional_id, latitude, longitude)
SELECT id, 36.806500, 10.181500 FROM users WHERE username = 'dr_sonia';


-- =====================================================================
-- M3 Recovery Journey « Mon parcours » (objectifs + progression quotidienne)
-- Relations : goals.user_id -> users.id (CASCADE) ; progress.goal_id -> goals.id (CASCADE)
-- Source : khotwa-new-m3 database/m3_recovery_journey.sql
-- =====================================================================
USE khotwa_integration;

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
USE khotwa_integration;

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

-- Prevention & Education: lessons a member marked as finished
CREATE TABLE IF NOT EXISTS lesson_progress (
  user_id INT NOT NULL,
  lesson_id INT NOT NULL,
  finished_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, lesson_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Prevention & Education: lessons saved for later
CREATE TABLE IF NOT EXISTS lesson_bookmarks (
  user_id INT NOT NULL,
  lesson_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, lesson_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Prevention & Education: every quiz attempt and its score
CREATE TABLE IF NOT EXISTS quiz_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  quiz_id INT NOT NULL,
  score INT NOT NULL,
  score_max INT NOT NULL,
  passed TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempt_user (user_id, created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Prevention & Education: "Myth or fact of the day" statements (managed in the back office)
CREATE TABLE IF NOT EXISTS myth_facts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  statement VARCHAR(255) NOT NULL,
  is_fact TINYINT(1) NOT NULL,
  explanation VARCHAR(600) NOT NULL,
  categorie ENUM('alcool','drogues','tabac','sante_mentale','proches') NOT NULL DEFAULT 'alcool',
  actif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_myth_statement (statement)
) ENGINE=InnoDB;

-- Prevention & Education: one myth-or-fact answer per member per day
CREATE TABLE IF NOT EXISTS myth_answers (
  user_id INT NOT NULL,
  answered_on DATE NOT NULL,
  myth_id INT NOT NULL,
  answer TINYINT(1) NOT NULL,
  correct TINYINT(1) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, answered_on),
  INDEX idx_myth_answers (myth_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (myth_id) REFERENCES myth_facts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO myth_facts (statement, is_fact, explanation, categorie) VALUES
('A cold shower or a strong coffee helps you sober up faster.', 0, 'Only time lowers the amount of alcohol in the blood. Coffee or a shower can make you feel more awake, but you are just as drunk, and just as unsafe to drive.', 'alcool'),
('Eating before drinking stops you from getting drunk.', 0, 'Food slows down how fast alcohol reaches the blood, but it does not stop it. You can still get drunk, and even get alcohol poisoning, on a full stomach.', 'alcool'),
('Someone can have a drinking problem even if they only drink at weekends.', 1, 'A problem is about losing control and the harm it causes, not only about how often. Heavy weekend drinking can already be risky and hard to stop.', 'alcool'),
('Mixing alcohol with other drugs or medication increases the risks.', 1, 'Mixing substances can multiply their effects in unpredictable ways, for example on breathing or heart rate. Ask a doctor or pharmacist before combining anything with alcohol.', 'drogues'),
('Cannabis is natural, so it is harmless.', 0, 'Natural does not mean safe. Cannabis can affect memory, attention and mood, and it can lead to dependence, especially when use starts young.', 'drogues'),
('The teenage brain is more sensitive to alcohol and drugs.', 1, 'The brain keeps developing until around the age of 25. Using early raises the risk of harm to learning and memory, and of dependence later in life.', 'drogues'),
('Nicotine is one of the most addictive substances.', 1, 'Nicotine creates dependence quickly, which is why stopping smoking can be hard. Support and nicotine replacement can double the chances of success.', 'tabac'),
('Vaping is completely risk-free.', 0, 'Vaping is less harmful than smoking for a smoker who switches completely, but it is not risk-free and it still contains nicotine, which is addictive.', 'tabac'),
('A relapse means that recovery has failed.', 0, 'Relapse is common on the road to recovery. It is a sign to adjust the plan and ask for support, not a reason to give up.', 'sante_mentale'),
('Regular physical activity can help reduce stress and cravings.', 1, 'Exercise releases chemicals that improve mood and help with stress, which can make cravings easier to manage.', 'sante_mentale'),
('You have to hit rock bottom before you can get help.', 0, 'Help works at any stage. The earlier someone gets support, the easier it often is to change.', 'proches'),
('Talking calmly, without judgement, can help a loved one open up about their use.', 1, 'Blame and lectures often close the conversation. Choosing a calm moment, listening and saying you are worried makes it easier for them to talk.', 'proches');


-- =====================================================================
-- M6 Awareness & Community (campagnes, événements, inscriptions)
-- Relations : events.campaign_id -> campaigns.id (CASCADE) ; events.organisateur_id -> users.id (CASCADE)
--             event_registrations.event_id -> events.id (CASCADE) ; event_registrations.user_id -> users.id (CASCADE)
--             UNIQUE (event_id, user_id) : pas de double inscription
-- Source : m6-awarness database/m6_community.sql
-- =====================================================================
USE khotwa_integration;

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


-- Emotional & Social Support: one mood check-in per member per day
CREATE TABLE IF NOT EXISTS mood_checkins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  mood TINYINT NOT NULL,
  note VARCHAR(280) NULL,
  day DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_mood_day (user_id, day),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Emotional & Social Support: supportive reactions on group messages
CREATE TABLE IF NOT EXISTS post_reactions (
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  kind ENUM('relate','strength','proud') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (post_id, user_id, kind),
  INDEX idx_reaction_post (post_id),
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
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

-- =====================================================================
-- M3 · Recovery Journey : le monde du membre (7 tables journey_*)
-- Copie de migration_journey_world.sql et migration_journey_ideas.sql
-- =====================================================================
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
