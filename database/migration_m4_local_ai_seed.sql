-- Sample approved echoes for local matching (idempotent).

INSERT INTO posts (group_id, parent_id, user_id, type, contenu, anonyme, statut)
SELECT g.id, NULL, u.id, 'public',
       'At night the craving to drink hits hardest when I feel alone and stressed after a long day at home.',
       1, 'visible'
FROM support_groups g JOIN users u ON u.email = 'sami@khotwa.tn'
WHERE g.theme = 'alcool'
  AND NOT EXISTS (SELECT 1 FROM posts WHERE contenu LIKE 'At night the craving to drink hits hardest%')
LIMIT 1;

INSERT INTO posts (group_id, parent_id, user_id, type, contenu, anonyme, statut)
SELECT g.id, NULL, u.id, 'public',
       'I was scared my family and parents would judge me if I told them I was struggling with alcohol and hiding it.',
       1, 'visible'
FROM support_groups g JOIN users u ON u.email = 'sami@khotwa.tn'
WHERE g.theme = 'famille'
  AND NOT EXISTS (SELECT 1 FROM posts WHERE contenu LIKE 'I was scared my family and parents would judge me%')
LIMIT 1;

INSERT INTO posts (group_id, parent_id, user_id, type, contenu, anonyme, statut)
SELECT g.id, NULL, u.id, 'public',
       'Feeling anxious and overwhelmed today, but I took a short walk and drank cold water instead of giving in to the urge.',
       1, 'visible'
FROM support_groups g JOIN users u ON u.email = 'sonia@khotwa.tn'
WHERE g.theme IN ('general','rechute','alcool')
  AND NOT EXISTS (SELECT 1 FROM posts WHERE contenu LIKE 'Feeling anxious and overwhelmed today, but I took a short walk%')
LIMIT 1;

-- Approve those 3 sample messages in echo_consents (idempotent).
INSERT INTO echo_consents (post_id, author_consent, status)
SELECT id, 1, 'approved' FROM posts
WHERE type = 'public' AND statut = 'visible'
  AND (
    contenu LIKE 'At night the craving to drink hits hardest%'
    OR contenu LIKE 'I was scared my family and parents would judge me%'
    OR contenu LIKE 'Feeling anxious and overwhelmed today, but I took a short walk%'
    OR contenu LIKE 'My brother is drinking a lot at the moment%'
  )
ON DUPLICATE KEY UPDATE author_consent = 1, status = 'approved';
