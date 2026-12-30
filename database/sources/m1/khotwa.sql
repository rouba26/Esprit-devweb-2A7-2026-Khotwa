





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


-- =====================================================================
-- M1 Smart Orientation (identique à database/m1_smart_orientation.sql)
-- =====================================================================
USE khotwa_final;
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
