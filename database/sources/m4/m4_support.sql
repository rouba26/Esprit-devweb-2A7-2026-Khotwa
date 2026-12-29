-- M4 · Emotional & Social Support (SupportGroup + Post)
-- À coller à la fin de database/khotwa.sql (ou à exécuter seul dans phpMyAdmin). À exécuter UNE fois.
USE khotwa_final;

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

-- parent_id : une réponse est un Post (le brief M4 le prévoit : « commentaires = Posts avec parent_id »)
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

-- Données de démonstration
INSERT INTO support_groups (nom, description, theme, regles, animateur_id) VALUES
('Family and loved ones', 'A space for anyone worried about someone close to them: talk, understand, and not stay alone with it.', 'famille',
 'Respect and kindness. No judgement. No medical advice. A relapse is never a failure.', (SELECT id FROM users WHERE email = 'sonia@khotwa.tn')),
('Talking about alcohol without judgement', 'Share your experience with alcohol, at your own pace and without pressure.', 'alcool',
 'No judgement, no promise of a cure. This group does not replace medical advice.', NULL),
('After a relapse', 'Bouncing back is possible. Here, we get back up together.', 'rechute',
 'A relapse is never punished. Listening and kindness come first.', NULL);

INSERT INTO posts (group_id, user_id, contenu, epingle) VALUES
((SELECT id FROM support_groups WHERE nom = 'Family and loved ones' LIMIT 1), (SELECT id FROM users WHERE email = 'admin@khotwa.tn'),
 'Welcome! You can write under your username or anonymously. KHOTWA does not replace medical advice: in an emergency, call 190.', 1);

INSERT INTO posts (group_id, user_id, contenu, anonyme) VALUES
((SELECT id FROM support_groups WHERE nom = 'Family and loved ones' LIMIT 1), (SELECT id FROM users WHERE email = 'sami@khotwa.tn'),
 'My brother is drinking a lot at the moment and I don''t know how to bring it up with him. Has anyone been through this?', 1);

INSERT INTO posts (group_id, parent_id, user_id, contenu) VALUES
((SELECT id FROM support_groups WHERE nom = 'Family and loved ones' LIMIT 1), LAST_INSERT_ID(), (SELECT id FROM users WHERE email = 'sonia@khotwa.tn'),
 'Thank you for writing. Start by telling him you''re there for him, without judging. Pick a calm moment to talk.');
