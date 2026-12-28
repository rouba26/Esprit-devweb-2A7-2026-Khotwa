-- KHOTWA · new front-office features (support, education, events).
-- Safe to run more than once: every table is created only if missing.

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

-- Awareness & Community: online or in-person events (filter), a supporter goal per campaign, and supporters
ALTER TABLE events ADD COLUMN IF NOT EXISTS format ENUM('in_person','online') NOT NULL DEFAULT 'in_person' AFTER heure;
ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS support_goal INT NOT NULL DEFAULT 100 AFTER date_fin;

CREATE TABLE IF NOT EXISTS campaign_supports (
  campaign_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (campaign_id, user_id),
  INDEX idx_support_user (user_id),
  FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Demo campaigns and events in English (the site is in English)
UPDATE campaigns SET titre = 'Alcohol-free month', description = 'One month to take stock, without judgement, with workshops and meetups open to everyone.' WHERE titre = 'Mois sans alcool';
UPDATE campaigns SET titre = 'Mental health week', description = 'Talk, listen, learn: a week of actions for young people.' WHERE titre = 'Semaine de la santé mentale';
UPDATE events SET titre = 'Stress management workshop', description = 'A hands-on workshop to learn simple breathing and relaxation techniques.', lieu = 'Youth centre' WHERE titre = 'Atelier gestion du stress';
UPDATE events SET titre = 'Solidarity walk', description = 'A group walk to raise awareness and spend time together.', lieu = 'Belvedere Park' WHERE titre = 'Marche solidaire';
INSERT INTO events (campaign_id, titre, description, date_event, heure, format, lieu, ville, capacite, organisateur_id)
SELECT c.id, 'Online Q&A: talking to a friend about drinking', 'An open video call with a professional: how to start the conversation, what to say and what to avoid. Questions can stay anonymous.',
       DATE_ADD(CURDATE(), INTERVAL 14 DAY), '19:00:00', 'online', 'Online (the link is sent to registrants)', NULL, 100, u.id
FROM campaigns c JOIN users u ON u.email = 'sonia@khotwa.tn'
WHERE c.titre = 'Alcohol-free month' AND NOT EXISTS (SELECT 1 FROM events WHERE titre = 'Online Q&A: talking to a friend about drinking') LIMIT 1;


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
