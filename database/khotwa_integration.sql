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
('ALC_FREQ', 'À quelle fréquence consommes-tu de l''alcool ?', NULL, 'alcool', 'echelle', 'frequence', 'depistage', NULL, 2.00,
 '[{"label":"Jamais","valeur":0},{"label":"Une fois par mois ou moins","valeur":1},{"label":"2 à 4 fois par mois","valeur":2},{"label":"2 à 3 fois par semaine","valeur":3},{"label":"4 fois par semaine ou plus","valeur":4}]', 1),
('ALC_CTRL', 'Ces derniers mois, t''est-il arrivé de boire plus que ce que tu avais prévu ?', NULL, 'alcool', 'echelle', 'controle', 'depistage', 'alc_controle', 2.00,
 '[{"label":"Jamais","valeur":0},{"label":"Rarement","valeur":1},{"label":"Parfois","valeur":2},{"label":"Souvent","valeur":3},{"label":"Très souvent","valeur":4}]', 2),
('ALC_STRESS', 'Ta consommation augmente-t-elle quand tu te sens stressé·e ou anxieux·se ?', NULL, 'alcool', 'echelle', 'stress', 'approfondissement', NULL, 1.50,
 '[{"label":"Jamais","valeur":0},{"label":"Rarement","valeur":1},{"label":"Parfois","valeur":2},{"label":"Souvent","valeur":3},{"label":"Presque toujours","valeur":4}]', 3),
('ALC_SOCIAL', 'Ressens-tu une pression de ton entourage pour boire lors des sorties ?', NULL, 'alcool', 'echelle', 'social', 'approfondissement', NULL, 1.00,
 '[{"label":"Jamais","valeur":0},{"label":"Rarement","valeur":1},{"label":"Parfois","valeur":2},{"label":"Souvent","valeur":3},{"label":"À chaque sortie","valeur":4}]', 4),
('ALC_CONSEQ', 'As-tu continué à boire malgré des conséquences négatives (disputes, notes, santé) ?', NULL, 'alcool', 'oui_non', 'consequences', 'approfondissement', NULL, 2.00,
 '[{"label":"Non","valeur":0},{"label":"Oui","valeur":2}]', 5),
('ALC_PRESS', 'Pendant les examens ou les périodes chargées, ta consommation change-t-elle ?', NULL, 'alcool', 'choix', 'pression', 'approfondissement', NULL, 1.50,
 '[{"label":"Pas de changement ou elle diminue","valeur":0},{"label":"Légère hausse","valeur":1},{"label":"Hausse nette","valeur":3},{"label":"Forte hausse","valeur":4}]', 6),
('ALC_ENNUI', 'T''arrive-t-il de boire par ennui, quand tu n''as rien à faire ?', NULL, 'alcool', 'echelle', 'ennui', 'approfondissement', NULL, 1.00,
 '[{"label":"Jamais","valeur":0},{"label":"Rarement","valeur":1},{"label":"Parfois","valeur":2},{"label":"Souvent","valeur":3},{"label":"Très souvent","valeur":4}]', 7),
('ALC_MAINT', 'As-tu déjà essayé de réduire ta consommation ?', NULL, 'alcool', 'choix', 'maintien', 'approfondissement', NULL, 1.50,
 '[{"label":"Je n''en ai pas ressenti le besoin","valeur":0},{"label":"Oui, et j''ai réussi à tenir","valeur":1},{"label":"Oui, mais c''était difficile de tenir","valeur":3},{"label":"Plusieurs essais sans y arriver","valeur":4}]', 8);

-- ---- Questions : Drogues ----
INSERT IGNORE INTO questions (code, texte, aide, categorie, type, dimension, niveau, groupe, coefficient, options, ordre) VALUES
('DRG_FREQ', 'Au cours des 3 derniers mois, as-tu consommé une substance (cannabis ou autre) ?', NULL, 'drogues', 'echelle', 'frequence', 'depistage', NULL, 2.00,
 '[{"label":"Jamais","valeur":0},{"label":"Une ou deux fois","valeur":1},{"label":"Chaque mois","valeur":2},{"label":"Chaque semaine","valeur":3},{"label":"Presque tous les jours","valeur":4}]', 1),
('DRG_CTRL', 'As-tu déjà eu envie de réduire sans y parvenir ?', NULL, 'drogues', 'echelle', 'controle', 'depistage', 'drg_controle', 2.00,
 '[{"label":"Jamais","valeur":0},{"label":"Rarement","valeur":1},{"label":"Parfois","valeur":2},{"label":"Souvent","valeur":3},{"label":"Très souvent","valeur":4}]', 2),
('DRG_STRESS', 'Utilises-tu une substance pour te calmer ou oublier tes soucis ?', NULL, 'drogues', 'echelle', 'stress', 'approfondissement', NULL, 1.50,
 '[{"label":"Jamais","valeur":0},{"label":"Rarement","valeur":1},{"label":"Parfois","valeur":2},{"label":"Souvent","valeur":3},{"label":"Presque toujours","valeur":4}]', 3),
('DRG_SOCIAL', 'Consommes-tu surtout pour faire comme ton groupe d''amis ?', NULL, 'drogues', 'echelle', 'social', 'approfondissement', NULL, 1.00,
 '[{"label":"Jamais","valeur":0},{"label":"Rarement","valeur":1},{"label":"Parfois","valeur":2},{"label":"Souvent","valeur":3},{"label":"Toujours","valeur":4}]', 4),
('DRG_CONSEQ', 'Ta consommation a-t-elle déjà causé des problèmes (école, famille, argent, santé) ?', NULL, 'drogues', 'oui_non', 'consequences', 'approfondissement', NULL, 2.00,
 '[{"label":"Non","valeur":0},{"label":"Oui","valeur":2}]', 5),
('DRG_PRESS', 'Pendant les périodes de pression, consommes-tu davantage ?', NULL, 'drogues', 'echelle', 'pression', 'approfondissement', NULL, 1.50,
 '[{"label":"Jamais","valeur":0},{"label":"Rarement","valeur":1},{"label":"Parfois","valeur":2},{"label":"Souvent","valeur":3},{"label":"Presque toujours","valeur":4}]', 6),
('DRG_ENNUI', 'T''arrive-t-il de consommer par ennui ?', NULL, 'drogues', 'echelle', 'ennui', 'approfondissement', NULL, 1.00,
 '[{"label":"Jamais","valeur":0},{"label":"Rarement","valeur":1},{"label":"Parfois","valeur":2},{"label":"Souvent","valeur":3},{"label":"Très souvent","valeur":4}]', 7),
('DRG_MAINT', 'Quand tu as arrêté ou réduit, combien de temps as-tu tenu ?', NULL, 'drogues', 'choix', 'maintien', 'approfondissement', NULL, 1.50,
 '[{"label":"Je n''ai pas essayé","valeur":0},{"label":"Plusieurs mois","valeur":1},{"label":"Quelques semaines","valeur":2},{"label":"Quelques jours seulement","valeur":4}]', 8);

-- ---- Questions : Bien-être général ----
INSERT IGNORE INTO questions (code, texte, aide, categorie, type, dimension, niveau, groupe, coefficient, options, ordre) VALUES
('GEN_STRESS', 'Ces deux dernières semaines, à quel point t''es-tu senti·e stressé·e ?', NULL, 'general', 'echelle', 'stress', 'depistage', NULL, 1.50,
 '[{"label":"Pas du tout","valeur":0},{"label":"Un peu","valeur":1},{"label":"Moyennement","valeur":2},{"label":"Beaucoup","valeur":3},{"label":"Énormément","valeur":4}]', 1),
('GEN_ISOL', 'Te sens-tu seul·e ou isolé·e ?', NULL, 'general', 'echelle', 'isolement', 'depistage', NULL, 1.50,
 '[{"label":"Jamais","valeur":0},{"label":"Rarement","valeur":1},{"label":"Parfois","valeur":2},{"label":"Souvent","valeur":3},{"label":"Presque toujours","valeur":4}]', 2),
('GEN_MOTIV', 'Qu''aimerais-tu en priorité aujourd''hui ?', 'Cette réponse n''entre pas dans le score : elle sert à adapter ton accompagnement.', 'general', 'choix', 'motivation', 'depistage', NULL, 0.00,
 '[{"label":"Mieux comprendre mes habitudes","valeur":1,"code":"comprendre"},{"label":"Réduire une habitude","valeur":2,"code":"reduire"},{"label":"Mieux gérer le stress","valeur":3,"code":"stress"},{"label":"Être accompagné·e par quelqu''un","valeur":4,"code":"accompagnement"},{"label":"Maintenir mes progrès","valeur":5,"code":"maintenir"}]', 3),
('GEN_PRESS', 'Les examens ou les périodes chargées sont-ils difficiles à vivre pour toi ?', NULL, 'general', 'echelle', 'pression', 'approfondissement', NULL, 1.50,
 '[{"label":"Pas du tout","valeur":0},{"label":"Un peu","valeur":1},{"label":"Moyennement","valeur":2},{"label":"Beaucoup","valeur":3},{"label":"Énormément","valeur":4}]', 4),
('GEN_ACTIV', 'Pratiques-tu une activité physique ?', NULL, 'general', 'choix', 'activite', 'approfondissement', NULL, 1.00,
 '[{"label":"Régulièrement","valeur":0},{"label":"Parfois","valeur":1},{"label":"Rarement","valeur":3},{"label":"Jamais","valeur":4}]', 5),
('GEN_ENNUI', 'T''ennuies-tu souvent ?', NULL, 'general', 'echelle', 'ennui', 'approfondissement', NULL, 1.00,
 '[{"label":"Jamais","valeur":0},{"label":"Rarement","valeur":1},{"label":"Parfois","valeur":2},{"label":"Souvent","valeur":3},{"label":"Très souvent","valeur":4}]', 6),
('GEN_SOUTIEN', 'As-tu quelqu''un à qui parler quand ça ne va pas ?', NULL, 'general', 'choix', 'isolement', 'approfondissement', NULL, 1.50,
 '[{"label":"Oui, plusieurs personnes","valeur":0},{"label":"Une personne","valeur":1},{"label":"Pas vraiment","valeur":3},{"label":"Personne","valeur":4}]', 7),
('GEN_MAINT', 'Quand tu décides de changer une habitude, arrives-tu à tenir ?', NULL, 'general', 'echelle', 'maintien', 'approfondissement', NULL, 1.00,
 '[{"label":"Facilement","valeur":0},{"label":"Plutôt oui","valeur":1},{"label":"Parfois","valeur":2},{"label":"Rarement","valeur":3},{"label":"Jamais","valeur":4}]', 8);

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
('stress_conso', 'Consommation associée au stress', 'Tes réponses suggèrent que tes habitudes augmentent quand tu te sens stressé·e ou sous pression.', NULL,
 '[{"type":"dimension","cle":"stress","min":50,"poids":3,"libelle":"Habitudes plus fréquentes en cas de stress"},{"type":"dimension","cle":"controle","min":40,"poids":2,"libelle":"Difficulté à garder le contrôle"},{"type":"dimension","cle":"pression","min":50,"poids":2,"libelle":"Périodes d''examens ou de pression difficiles"}]',
 60, 'Repérer les moments de stress et préparer une alternative courte (respiration, marche, appel) avant qu''ils arrivent.'),
('ennui', 'Habitudes associées à l''ennui', 'Tes réponses suggèrent que certaines habitudes apparaissent surtout quand tu t''ennuies.', NULL,
 '[{"type":"dimension","cle":"ennui","min":50,"poids":3,"libelle":"Consommation ou envie liée à l''ennui"},{"type":"dimension","cle":"activite","min":50,"poids":1,"libelle":"Peu d''activités régulières"},{"type":"dimension","cle":"frequence","min":25,"poids":1,"libelle":"Consommation régulière"}]',
 60, 'Construire une petite liste d''activités prêtes à l''emploi pour les temps morts.'),
('controle', 'Difficultés de contrôle', 'Tes réponses suggèrent qu''il t''arrive de consommer plus que prévu ou d''avoir du mal à réduire.', NULL,
 '[{"type":"dimension","cle":"controle","min":50,"poids":3,"libelle":"Consommer plus que prévu"},{"type":"dimension","cle":"frequence","min":50,"poids":2,"libelle":"Fréquence élevée"},{"type":"dimension","cle":"maintien","min":50,"poids":1,"libelle":"Difficulté à tenir une réduction"}]',
 60, 'Fixer une limite précise à l''avance et en parler à une personne de confiance ou à un professionnel.'),
('social', 'Consommation liée aux situations sociales', 'Tes réponses suggèrent que la pression du groupe ou les sorties jouent un rôle important.', NULL,
 '[{"type":"dimension","cle":"social","min":50,"poids":3,"libelle":"Pression du groupe lors des sorties"},{"type":"dimension","cle":"frequence","min":25,"poids":1,"libelle":"Consommation régulière"}]',
 65, 'Préparer une phrase simple pour refuser et repérer les sorties où c''est plus difficile.'),
('pression', 'Difficultés pendant les périodes de pression', 'Tes réponses suggèrent que les examens et périodes chargées sont des moments sensibles.', NULL,
 '[{"type":"dimension","cle":"pression","min":50,"poids":3,"libelle":"Périodes chargées difficiles"},{"type":"dimension","cle":"stress","min":50,"poids":2,"libelle":"Stress ressenti élevé"}]',
 60, 'Planifier les périodes chargées : pauses, sommeil, et un plan pour les soirs difficiles.'),
('consequences', 'Répétition malgré les conséquences', 'Tes réponses suggèrent que certaines habitudes continuent malgré des conséquences négatives.', NULL,
 '[{"type":"dimension","cle":"consequences","min":50,"poids":3,"libelle":"Conséquences négatives déclarées"},{"type":"dimension","cle":"controle","min":40,"poids":2,"libelle":"Difficulté à garder le contrôle"}]',
 60, 'En parler avec un professionnel peut aider à comprendre ce qui entretient ce cercle.'),
('maintien', 'Difficultés à maintenir les changements', 'Tes réponses suggèrent que tu as déjà essayé de changer, mais que tenir dans la durée est difficile.', NULL,
 '[{"type":"dimension","cle":"maintien","min":50,"poids":3,"libelle":"Changements difficiles à maintenir"},{"type":"dimension","cle":"controle","min":25,"poids":1,"libelle":"Contrôle parfois difficile"}]',
 60, 'Avancer par petites étapes mesurables et noter ce qui a aidé lors des essais précédents.'),
('isolement', 'Isolement et manque de soutien', 'Tes réponses suggèrent que tu te sens parfois seul·e et que le soutien manque.', 'general',
 '[{"type":"dimension","cle":"isolement","min":50,"poids":3,"libelle":"Sentiment d''isolement"},{"type":"dimension","cle":"stress","min":40,"poids":1,"libelle":"Stress ressenti"}]',
 60, 'Identifier une personne de confiance et découvrir les espaces de soutien KHOTWA.');

-- ---- Recommandations (ressources KHOTWA existantes uniquement) ----
INSERT IGNORE INTO recommendations (code, titre, description, action_concrete, type, categorie, niveau_min, priorite, lien) VALUES
('respiration_478', 'Respiration 4-7-8', 'Un exercice de respiration court pour faire redescendre la tension au moment où l''envie ou le stress monte.', 'Inspire 4 secondes, bloque 7 secondes, expire 8 secondes. Répète 4 fois dès que tu sens la tension monter.', 'respiration', NULL, 'faible', 4, 'index.php?action=info&page=emotional-support'),
('marche_10', 'Marche de 10 minutes', 'Bouger un peu interrompt l''automatisme et aide à gérer le stress ou l''ennui.', 'Quand l''envie arrive, sors marcher 10 minutes avant de décider quoi que ce soit.', 'activite', NULL, 'faible', 3, 'index.php?action=info&page=recovery-journey'),
('prevention_infos', 'Comprendre les effets et les risques', 'Des informations claires et sans jugement pour mieux comprendre ce qui se passe.', 'Lis la page Prévention et note une information qui t''a surpris·e.', 'ressource', NULL, 'faible', 3, 'index.php?action=info&page=prevention'),
('journal_declencheurs', 'Journal des déclencheurs', 'Noter les situations qui déclenchent l''envie permet de repérer tes propres schémas.', 'Pendant 7 jours, note chaque envie : moment, lieu, émotion, intensité (1 à 5).', 'reflexion', NULL, 'faible', 4, NULL),
('plan_prevention', 'Préparer les moments difficiles', 'Préparer à l''avance quoi faire dans les moments difficiles rend ces moments plus faciles à traverser.', 'Écris au moins 2 situations qui te mettent en difficulté et, pour chacune, une alternative concrète.', 'reflexion', NULL, 'modere', 4, NULL),
('soutien_communaute', 'Espaces de soutien et d''écoute', 'Parler de ce que tu vis avec des personnes bienveillantes aide à se sentir moins seul·e.', 'Découvre les espaces de soutien et repère celui qui te correspond.', 'soutien', NULL, 'faible', 3, 'index.php?action=info&page=community'),
('personne_confiance', 'Identifier une personne de confiance', 'Avoir quelqu''un à prévenir quand ça devient difficile est une protection importante.', 'Choisis une personne à qui tu pourrais parler quand ça devient difficile, et dis-lui qu''elle peut compter dans ton chemin.', 'soutien', NULL, 'faible', 3, NULL),
('pro_orientation', 'Parler à un professionnel', 'Un professionnel peut t''aider à comprendre ta situation et à avancer à ton rythme, en toute confidentialité.', 'Lis la présentation du réseau médical KHOTWA et repère le type de professionnel qui correspond à ton besoin.', 'professionnel', NULL, 'modere', 5, 'index.php?action=info&page=medical-network'),
('limite_sortie', 'Fixer une limite avant de sortir', 'Décider à l''avance de ta limite rend plus facile de la respecter face au groupe.', 'Avant ta prochaine sortie, écris ta limite et une phrase pour refuser poliment.', 'reflexion', NULL, 'faible', 3, NULL),
('activites_ennui', 'Liste anti-ennui', 'Avoir des activités prêtes à l''emploi évite de laisser l''habitude remplir les temps morts.', 'Écris 5 activités de moins de 30 minutes que tu peux faire seul·e, et garde la liste sur ton téléphone.', 'activite', NULL, 'faible', 3, NULL),
('planning_examens', 'Organiser les périodes d''examens', 'Planifier pauses, sommeil et moments de détente réduit la pression ressentie.', 'Prépare un planning de révision avec une pause de 10 minutes toutes les heures et une soirée libre par semaine.', 'activite', NULL, 'faible', 3, 'index.php?action=info&page=recovery-journey'),
('medical_network', 'Découvrir le réseau médical KHOTWA', 'Le réseau médical rassemble des professionnels formés à l''accompagnement des jeunes.', 'Lis la présentation du réseau médical pour savoir comment se passe un premier contact.', 'professionnel', NULL, 'faible', 2, 'index.php?action=info&page=medical-network'),
('suivi_evolution', 'Suivre ton évolution', 'Comparer tes évaluations dans le temps permet de voir ce qui change vraiment.', 'Reviens refaire une évaluation dans quelques semaines et compare les résultats dans « Mon résultat ».', 'reflexion', NULL, 'faible', 2, 'index.php?action=so_intro');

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
SELECT 'Alcool : repérer les premiers signes',
       'Comprendre ce qu''est une consommation à risque et comment réagir face à un ami en difficulté.',
       'Une consommation devient à risque quand on boit plus que prévu, plus souvent, ou pour gérer ses émotions.\n\nEn soirée, une forte consommation en peu de temps (binge drinking) peut provoquer une intoxication aiguë, même chez quelqu''un qui boit rarement.\n\nSi un ami ne répond plus : ne le laisse pas seul, mets-le en position latérale de sécurité et appelle le 190 (SAMU).\n\nEn parler tôt, sans jugement, avec une personne de confiance ou un professionnel, aide à reprendre le contrôle.',
       'debutant', 'alcool', u.id, 'publie'
FROM users u
WHERE u.email = 'sonia@khotwa.tn'
  AND NOT EXISTS (SELECT 1 FROM lessons WHERE titre = 'Alcool : repérer les premiers signes');

INSERT INTO quizzes (lesson_id, titre, questions, game_type, score_max, score_passage)
SELECT l.id, 'Quiz : alcool et premiers signes', '[{"texte": "Une seule soirée de forte consommation d''alcool peut-elle être dangereuse ?", "options": ["Non, seule la consommation régulière compte", "Oui, elle peut provoquer une intoxication aiguë", "Seulement après 40 ans"], "bonne": 1, "explication": "Le binge drinking expose à l''intoxication, aux accidents et aux comas éthyliques, même chez un consommateur occasionnel."}, {"texte": "Que faire si un ami ne répond plus après avoir beaucoup bu ?", "options": ["Le laisser dormir seul", "Lui donner un café", "Le mettre en position latérale de sécurité et appeler le 190"], "bonne": 2, "explication": "Ne jamais laisser seule une personne inconsciente : position latérale de sécurité et appel aux secours (SAMU 190)."}, {"texte": "Quel est un premier signe qu''une habitude devient difficile à contrôler ?", "options": ["Consommer plus que prévu, plus souvent", "Boire de l''eau pendant la soirée", "Rentrer tôt"], "bonne": 0, "explication": "Perdre le contrôle des quantités ou de la fréquence est l''un des premiers signaux d''alerte."}]', 'questions', 3, 2
FROM lessons l
WHERE l.titre = 'Alcool : repérer les premiers signes'
  AND NOT EXISTS (SELECT 1 FROM quizzes q WHERE q.lesson_id = l.id);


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

-- Démonstration (reprise de M6, rendue idempotente) : 2 campagnes, 2 événements organisés par sonia@khotwa.tn.
INSERT INTO campaigns (titre, description, date_debut, date_fin)
SELECT 'Mois sans alcool', 'Un mois pour faire le point, sans jugement, avec des ateliers et des rencontres ouvertes à tous.',
       DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 25 DAY)
WHERE NOT EXISTS (SELECT 1 FROM campaigns WHERE titre = 'Mois sans alcool');
INSERT INTO campaigns (titre, description, date_debut, date_fin)
SELECT 'Semaine de la santé mentale', 'Parler, écouter, s''informer : une semaine d''actions pour les jeunes.',
       DATE_ADD(CURDATE(), INTERVAL 40 DAY), DATE_ADD(CURDATE(), INTERVAL 47 DAY)
WHERE NOT EXISTS (SELECT 1 FROM campaigns WHERE titre = 'Semaine de la santé mentale');

INSERT INTO events (campaign_id, titre, description, date_event, heure, lieu, ville, capacite, organisateur_id)
SELECT c.id, 'Atelier gestion du stress', 'Un atelier pratique pour apprendre des techniques simples de respiration et de relaxation.',
       DATE_ADD(CURDATE(), INTERVAL 10 DAY), '18:00:00', 'Maison des jeunes', 'Tunis', 20, u.id
FROM campaigns c JOIN users u ON u.email = 'sonia@khotwa.tn'
WHERE c.titre = 'Mois sans alcool' AND NOT EXISTS (SELECT 1 FROM events WHERE titre = 'Atelier gestion du stress') LIMIT 1;
INSERT INTO events (campaign_id, titre, description, date_event, heure, lieu, ville, capacite, organisateur_id)
SELECT c.id, 'Marche solidaire', 'Une marche collective pour sensibiliser et se retrouver.',
       DATE_ADD(CURDATE(), INTERVAL 18 DAY), '09:30:00', 'Parc du Belvédère', 'Tunis', 50, u.id
FROM campaigns c JOIN users u ON u.email = 'sonia@khotwa.tn'
WHERE c.titre = 'Mois sans alcool' AND NOT EXISTS (SELECT 1 FROM events WHERE titre = 'Marche solidaire') LIMIT 1;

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
SELECT 'Famille et proches', 'Un espace pour celles et ceux qui s''inquiètent pour un proche : parler, comprendre, ne pas rester seul(e).', 'famille',
       'Respect et bienveillance. Pas de jugement. Pas de conseils médicaux. Une rechute n''est jamais un échec.',
       (SELECT id FROM users WHERE email = 'sonia@khotwa.tn')
WHERE NOT EXISTS (SELECT 1 FROM support_groups WHERE nom = 'Famille et proches');
INSERT INTO support_groups (nom, description, theme, regles, animateur_id)
SELECT 'Parler d''alcool sans jugement', 'Partager son expérience avec l''alcool, à son rythme et sans pression.', 'alcool',
       'Pas de jugement, pas de promesse de guérison. Ce groupe ne remplace pas un avis médical.', NULL
WHERE NOT EXISTS (SELECT 1 FROM support_groups WHERE nom = 'Parler d''alcool sans jugement');
INSERT INTO support_groups (nom, description, theme, regles, animateur_id)
SELECT 'Après une rechute', 'Un rebond est possible. Ici, on se relève ensemble.', 'rechute',
       'Une rechute n''est jamais sanctionnée. Écoute et bienveillance avant tout.', NULL
WHERE NOT EXISTS (SELECT 1 FROM support_groups WHERE nom = 'Après une rechute');

INSERT INTO posts (group_id, user_id, contenu, epingle)
SELECT g.id, u.id, 'Bienvenue ! Tu peux écrire sous ton pseudo ou de façon anonyme. KHOTWA ne remplace pas un avis médical : en cas d''urgence, appelle le 190.', 1
FROM support_groups g JOIN users u ON u.email = 'admin@khotwa.tn'
WHERE g.nom = 'Famille et proches' AND NOT EXISTS (SELECT 1 FROM posts WHERE contenu LIKE 'Bienvenue ! Tu peux écrire%') LIMIT 1;
INSERT INTO posts (group_id, user_id, contenu, anonyme)
SELECT g.id, u.id, 'Mon frère boit beaucoup en ce moment et je ne sais pas comment lui en parler. Quelqu''un est passé par là ?', 1
FROM support_groups g JOIN users u ON u.email = 'sami@khotwa.tn'
WHERE g.nom = 'Famille et proches' AND NOT EXISTS (SELECT 1 FROM posts WHERE contenu LIKE 'Mon frère boit beaucoup%') LIMIT 1;
INSERT INTO posts (group_id, parent_id, user_id, contenu)
SELECT p.group_id, p.id, u.id, 'Merci d''avoir écrit. Commence par lui dire que tu es là, sans le juger. Choisis un moment calme pour en parler.'
FROM posts p JOIN users u ON u.email = 'sonia@khotwa.tn'
WHERE p.contenu LIKE 'Mon frère boit beaucoup%' AND p.parent_id IS NULL
  AND NOT EXISTS (SELECT 1 FROM posts WHERE contenu LIKE 'Merci d''avoir écrit. Commence par%') LIMIT 1;
