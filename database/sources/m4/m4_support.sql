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
('Famille et proches', 'Un espace pour celles et ceux qui s''inquiètent pour un proche : parler, comprendre, ne pas rester seul(e).', 'famille',
 'Respect et bienveillance. Pas de jugement. Pas de conseils médicaux. Une rechute n''est jamais un échec.', (SELECT id FROM users WHERE email = 'sonia@khotwa.tn')),
('Parler d''alcool sans jugement', 'Partager son expérience avec l''alcool, à son rythme et sans pression.', 'alcool',
 'Pas de jugement, pas de promesse de guérison. Ce groupe ne remplace pas un avis médical.', NULL),
('Après une rechute', 'Un rebond est possible. Ici, on se relève ensemble.', 'rechute',
 'Une rechute n''est jamais sanctionnée. Écoute et bienveillance avant tout.', NULL);

INSERT INTO posts (group_id, user_id, contenu, epingle) VALUES
((SELECT id FROM support_groups WHERE nom = 'Famille et proches' LIMIT 1), (SELECT id FROM users WHERE email = 'admin@khotwa.tn'),
 'Bienvenue ! Tu peux écrire sous ton pseudo ou de façon anonyme. KHOTWA ne remplace pas un avis médical : en cas d''urgence, appelle le 190.', 1);

INSERT INTO posts (group_id, user_id, contenu, anonyme) VALUES
((SELECT id FROM support_groups WHERE nom = 'Famille et proches' LIMIT 1), (SELECT id FROM users WHERE email = 'sami@khotwa.tn'),
 'Mon frère boit beaucoup en ce moment et je ne sais pas comment lui en parler. Quelqu''un est passé par là ?', 1);

INSERT INTO posts (group_id, parent_id, user_id, contenu) VALUES
((SELECT id FROM support_groups WHERE nom = 'Famille et proches' LIMIT 1), LAST_INSERT_ID(), (SELECT id FROM users WHERE email = 'sonia@khotwa.tn'),
 'Merci d''avoir écrit. Commence par lui dire que tu es là, sans le juger. Choisis un moment calme pour en parler.');
