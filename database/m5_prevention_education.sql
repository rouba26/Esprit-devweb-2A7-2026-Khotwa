-- =====================================================================
-- KHOTWA · M5 Prevention & Education (standalone SQL)
-- Tables: lessons, quizzes, lesson_progress, lesson_bookmarks,
--         quiz_attempts, myth_facts, myth_answers
-- Requires the existing `users` table. Idempotent (safe to re-run).
-- =====================================================================

-- Relations : lessons.auteur_id -> users.id (CASCADE) ; quizzes.lesson_id -> lessons.id (CASCADE, 1 quiz par leçon)
-- Source : m5preventation and academy database/khotwa.sql (game_type déjà inclus)
-- =====================================================================
-- Select your target Khotwa database before running this script.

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
