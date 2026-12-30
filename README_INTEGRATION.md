# KHOTWA — Projet intégré (M1 Smart Orientation + M2 Medical Network + M3 Mon parcours + M4 Communauté + M5 Academy + M6 Awareness)

Ce dossier réunit deux projets dans une seule application PHP MVC :

- **M1 `khotwa-new`** (archive `khotwa-new (3).zip`) : Front Office d'accueil, Smart Orientation, comptes, Back Office.
- **M2 `Khotwa_M2_Final`** : prise de rendez-vous, espace Professionnels, consultations, outils (carte, visio), Back Office M2.
- **M3 `khotwa-new-m3 mon parcours`** (Recovery Journey) : objectifs, progression quotidienne et humeur, analyses, assistant, rapport, Back Office M3 agrégé.
- **M5 `m5preventation and academy`** (Prevention & Education) : Academy (catalogue de leçons), quiz corrigés côté serveur, mini-jeux (échecs, Memory, Puissance 4), espace « Mes leçons » des professionnels validés, publication et modération par l'admin.
- **M4 `khotwa-new-m4`** (Emotional & Social Support) : groupes de parole modérés (messages anonymes possibles, réponses, signalements, masquage automatique), capsule du futur et « Mon futur moi » (privés), Back Office (groupes, modération, statistiques).
- **M6 `m6-awarness`** (Awareness & Community) : campagnes de sensibilisation, événements, calendrier, inscriptions (places limitées), espace organisateur des professionnels, Back Office (campagnes, événements, statistiques).

Les archives sources n'ont pas été modifiées. Le travail a été fait sur une copie extraite.

---

## 1. Lancer le projet

1. Démarrer **Apache** et **MySQL** dans XAMPP.
2. Le dossier doit se trouver dans `C:\xampp\htdocs\khotwa-integration`.
3. Importer la base dans phpMyAdmin (onglet Importer, sans base sélectionnée) avec `database/khotwa_integration.sql`,
   ou en ligne de commande :
   ```
   C:\xampp\mysql\bin\mysql.exe -uroot --default-character-set=utf8mb4 < database\khotwa_integration.sql
   ```
   Le script crée la base **`khotwa_integration`**. Il peut être réimporté sans erreur (`IF NOT EXISTS` / `INSERT IGNORE`).
4. Copier `config/local.example.php` vers `config/local.php` et le remplir (compte MySQL limité, adresse, mode développement).
   Ouvrir <http://localhost/khotwa-integration/>.
5. Les comptes de démonstration et leur mot de passe sont ceux du `README.md` (M1) : admin, sami (patient),
   dr_sonia (pro validé), dr_karim (pro en attente). Un compte `test_iso@khotwa.tn` sert aux tests automatiques.

**Utiliser plutôt l'ancienne base `khotwa_final` (données M1 conservées)** : importer
`database/migration_khotwa_final_add_m2_m3_m4_m5_m6.sql`. Ce script ajoute seulement les tables M2 (4), M3 (2), M4 (2), M5 (2) et M6 (3), avec les données de démo M4, M5 et M6, et ne supprime rien.
Mettre ensuite `dbname=khotwa_final` dans `config/database.php`.
⚠ Ne jamais exécuter l'ancien script M1 `m1_cleanup_hors_perimetre.sql`, qui supprimait les tables M2. Il est exclu de ce dossier.

Assistant IA (chat M2) : comme dans M2, il ne répond que si les variables d'environnement `KHOTWA_AI_DEMO=1`
et `OPENAI_API_KEY` sont définies. Sinon il affiche « IA indisponible ».

---

## 2. Analyse des deux projets

| Élément | M1 (khotwa-new) | M2 (Khotwa_M2_Final) | Décision |
|---|---|---|---|
| Base commune | Même gabarit MVC (index.php routeur `?action=`, `config/`, `controllers/`, `models/`, `views/`) | Idem | Base = M1, ajouts M2 |
| Session | `session_name('KHOTWA_FINAL')`, expiration 30 min | Identique + polling exclu | Fusionné |
| Authentification | `UserController` (réécrit en style lisible) | Même logique, + `requireRole(...$roles)` variadique, `checkCsrf()` public | Version M1 + ajouts M2 |
| BDD | `khotwa_final` : users, logs + 10 tables M1 | `khotwa_final` : users, logs (identiques) + 4 tables M2 | Aucune collision, fusion directe |
| Contrôleurs M2 « vides » | — | Campaign, Event, Goal, Lesson, Post, Progress, Quiz, SupportGroup, Assessment, Question (fichiers de 2 lignes) | Non repris (stubs vides, et `Assessment`/`Question` entraient en conflit de nom avec M1) |
| CSS/JS homonymes | `front.css`, `main.js`, `validation.js`, `home-template.js` | Mêmes fonctions, code minifié + ajouts CSS M2 | Versions M1 gardées, règles M2 isolées dans `css/m2-front.css` |
| Vues communes (login, register, profil…) | Refactorisées | Version compacte, même comportement | Versions M1 gardées |

Conflits trouvés et résolus :
- **Routes** : aucune action en double (préfixes `so_*` / `admin_so_*` pour M1, `appointment_*`, `medical_*`, `smart_*`, `consultation_*` pour M2).
- **Classes** : `AssessmentController`, `QuestionController`, `AssessmentModel`, `QuestionModel` existent dans les deux projets. Ceux de M2 étaient vides, donc on garde ceux de M1.
- **CSP** : celle de M1 (`'self'` seulement) bloquait Leaflet, FullCalendar et OpenStreetMap. On a fusionné avec celle de M2 et ajouté `font-src 'self' data:`, car les icônes FullCalendar étaient bloquées, y compris dans M2.
- **Design** : M2 chargeait ses CSS/JS (`ux-v9`, `smart-health`, `reminders`) et le chat-widget sur **toutes** les pages. Maintenant ils ne sont chargés que sur les pages M2 (constante `KHOTWA_M2_PAGE`), et l'accueil M1 reste identique.

---

## 3. Architecture finale

```
khotwa-integration/
├── index.php                  ← point d'entrée unique (routes M1 + M2)
├── config/  config.php (charge modèles/contrôleurs M1+M2) · database.php (khotwa_integration)
│            helpers.php · orientation.php (M1) · ai.php (M2)
├── controllers/
│   ├── UserController.php     ← fusionné (auth commune)
│   ├── AssessmentController.php · QuestionController.php · OrientationAdminController.php · orientation/*  (M1)
│   └── AppointmentController.php · ConsultationController.php · MedicalToolsController.php · SmartHealthController.php (M2)
├── models/   UserModel · QuestionModel · AssessmentModel (M1) · AppointmentModel · ConsultationModel · SmartHealthModel (M2)
├── services/ ChatService · ModerationService · LocalModeration (M2)
├── lib/      SimplePdf.php (M1)
├── views/
│   ├── frontoffice/  index.php, info/* , user/* , smart-orientation/* (M1) · medical-network/* (M2)
│   │                 includes/ (navbar, public_nav, head, footer… fusionnés) · chat_widget.php (M2)
│   └── backoffice/   dashboard, users, logs, professionals, smart-orientation/* (M1) · appointments/* , consultations/* (M2)
├── css/ js/          M1 + fichiers propres à M2 · css/m2-front.css (règles M2 isolées)
├── database/ khotwa_integration.sql · migration_khotwa_final_add_m2_m3_m4_m5_m6.sql · sources/{m1,m2,m3,m4,m5,m6}/ (scripts d'origine, archive)
├── docs/     M1_SMART_ORIENTATION.md · M2_README.md · M2_PLAN_VALIDATION.md
└── tests/    m1_e2e.py · m1_scenarios.php (M1) · integration_e2e.py (nouveau)
```

### Navigation
- **Accueil** (`home`) : Front Office M1, inchangé, avec deux ajouts :
  - entrée **Professionnels** dans la navbar ;
  - bouton **Prendre rendez-vous** dans le hero.
  Les liens « Medical Network » (carte de service, ressources, page Explore, footer) mènent maintenant à l'annuaire M2.
- **Professionnels** (`medical_network`) : annuaire M2 avec cartes, fiche pro, carte Leaflet et recherche personnalisée.
- **Prendre rendez-vous** (`prendre_rdv`, nouvelle route) :
  - visiteur : connexion, puis retour sur l'annuaire ;
  - patient : annuaire, bouton « Prendre rendez-vous » sur chaque pro, puis formulaire avec créneaux AJAX ;
  - pro : ses demandes ;
  - admin : gestion des RDV.
- **Navbar de l'espace connecté (M1)** :
  - patient : Mon espace · Smart Orientation · Professionnels · Mes rendez-vous · Mon parcours · Academy · Événements + bouton « Prendre rendez-vous » ;
  - pro : Mon espace · Smart Orientation · Professionnels · Mes rendez-vous · Mes consultations ;
  - visiteur : Autoévaluation · Professionnels · …
  - Le lien inactif « Communauté » (placeholder M1) a été retiré pour que la barre tienne sur une ligne.
- **Mon espace** :
  - patient : design M1 ; les cartes « bientôt » M2 deviennent actives (Trouver un professionnel, Mes rendez-vous avec compteurs) ;
  - professionnel : espace pro M2 (`pro_workspace.php`), car M1 n'avait que des cartes « bientôt » pour les pros.
- **Back Office** : une seule sidebar avec Utilisateurs, Professionnels, Journal, M1 · Smart Orientation, M2 · Rendez-vous / Consultations / Statistiques.

---

## 4. Fichiers créés, modifiés, fusionnés

**Créés**
- `README_INTEGRATION.md`
- `css/m2-front.css`
- `database/khotwa_integration.sql`
- `database/migration_khotwa_final_add_m2_m3_m4_m5_m6.sql`
- `tests/integration_e2e.py`

**Repris de M2 sans modification**
- Contrôleurs : `AppointmentController`, `ConsultationController`, `MedicalToolsController`, `SmartHealthController`
- Modèles : `AppointmentModel`, `ConsultationModel`, `SmartHealthModel`
- `services/*`, `config/ai.php`
- Vues : `views/frontoffice/medical-network/*`, `views/frontoffice/user/pro_workspace.php`, `views/frontoffice/includes/chat_widget.php`, `views/backoffice/appointments/*`, `views/backoffice/consultations/*`
- CSS : `medical-premium`, `medical-tools`, `pro-workspace`, `reminders`, `smart-health`, `ux-v9`
- JS : `chat-widget`, `medical-experience`, `medical-network`, `medical-tools`, `reminders`, `smart-health`, `ux-v9`

**Fusionnés / modifiés (base M1)**

| Fichier | Modification |
|---|---|
| `index.php` | Toutes les routes M2. Route `prendre_rdv`. Constante `KHOTWA_M2_PAGE`. CSP fusionnée (+ `font-src`). Le polling `smart_reminders` / `smart_notice_count` ne prolonge pas la session. Stats M2 : colonnes `moyenne` / `total_avis` à 0 pour corriger des warnings PHP présents dans M2. |
| `config/config.php` | Charge les modèles et contrôleurs M2 ; `BASE_URL`. |
| `config/database.php` | Base `khotwa_integration`. |
| `config/helpers.php` | `avatar_url()` sécurisé, version M2 (extension + existence du fichier). Nouveau `is_m2_page()`. |
| `controllers/UserController.php` | `requireRole(string ...$roles)`, `checkCsrf()` public, `dashboard()` + `appointmentWorkspace()` (données RDV M2), redirection vers l'annuaire après connexion depuis « Prendre rendez-vous ». |
| `views/frontoffice/includes/head.php`, `footer.php`, `public_footer.php` | Assets M2 et chat-widget chargés uniquement sur les pages M2. |
| `views/frontoffice/includes/navbar.php`, `public_nav.php` | Entrées Professionnels / Mes rendez-vous / Mes consultations / Prendre rendez-vous. |
| `views/frontoffice/index.php`, `info/explore.php`, `info/medical-network.php` | Liens vers l'annuaire et bouton « Prendre rendez-vous ». |
| `views/frontoffice/user/dashboard.php` | Patient : design M1 avec cartes M2 actives. Pro : espace pro M2. |
| `views/backoffice/includes/sidebar.php` | Entrées M2 · Rendez-vous / Consultations / Statistiques. |
| `css/front.css` | Navbar sans retour à la ligne au-dessus de 1060 px (plus d'entrées). |

**Non repris**
- Stubs M2 de 2 lignes.
- `patient_workspace.php` et `patient-workspace.css` (M2) : remplacés par « Mon espace » M1, qui affiche les mêmes accès (annuaire, mes RDV, compteurs).
- `m1_cleanup_hors_perimetre.sql` (supprimait les tables M2).
- `tests/__pycache__`.

---

## 5. Base de données

`database/khotwa_integration.sql` contient 25 tables :

- **Communes** (identiques dans M1 et M2) : `users`, `logs`
- **M1** : `questions`, `assessments`, `assessment_answers`, `orientation_settings`, `behavioral_patterns`, `assessment_patterns`, `recommendations`, `recommendation_links`, `recommendation_history`, `orientation_signals`
- **M2** : `appointments`, `consultations`, `professional_locations`, `medical_days_off`
- **M4** : `support_groups` (animateur → `users`, SET NULL), `posts` (→ `support_groups`, → `posts` pour les réponses et → `users`, CASCADE ; `type` = public / capsule / futur)
- **M6** : `campaigns`, `events` (→ `campaigns` et → `users`, CASCADE), `event_registrations` (→ `events` et → `users`, CASCADE ; UNIQUE événement + utilisateur)
- **M5** : `lessons` (→ `users`, CASCADE), `quizzes` (→ `lessons`, CASCADE ; un quiz ou un jeu par leçon, questions en JSON, `game_type`)
- **M3** : `goals` (→ `users`, CASCADE), `progress` (→ `goals`, CASCADE ; une saisie par objectif et par jour ; contrôles `valeur >= 0` et `humeur` entre 1 et 5)

Relations M2 conservées :
- `appointments.user_id` / `professional_id` → `users.id` (CASCADE) ;
- `consultations.appointment_id` → `appointments.id` (RESTRICT) ;
- `professional_locations` / `medical_days_off` → `users.id` (CASCADE).

Aucune table ni colonne renommée : il n'y avait pas de conflit. Données de départ : comptes de démo, questions / patterns / recommandations M1, position du cabinet de dr_sonia (pour la carte) et compte `test_iso` (tests).

---

## 6. Routes finales (`index.php?action=…`)

- **Public / compte (M1)** : `home`, `info&page=…`, `register`, `login`, `logout`, `forgot`, `reset`, `dashboard`, `profile`, `profile_edit`, `password`, `delete_account`
- **Back Office comptes (M1)** : `admin`, `admin_users`, `admin_user_create|edit|toggle|role|delete`, `admin_pros`, `admin_pro_decision`, `admin_logs`, `admin_export`
- **Smart Orientation FO (M1)** : `so_intro`, `so_start`, `so_quiz`, `so_answer`, `so_back`, `so_cancel`, `so_finish`, `so_result`, `so_result_last`, `so_space`, `so_compare`, `so_edit`, `so_update`, `so_delete`, `so_pdf`, `so_feedback`, `so_recos_refresh` (+ onglets désactivés `so_plan|goals|prevention|evolution|recos|notifications`)
- **Smart Orientation BO (M1)** : `admin_so`, `admin_so_questions`, `admin_so_question_form|toggle|delete`, `admin_so_assessments`, `admin_so_assessment`, `admin_so_assessment_delete`, `admin_so_settings`
- **Medical Network FO (M2)** : `prendre_rdv` (nouveau), `medical_network`, `professional_details`, `appointment_booking`, `appointment_create|update|cancel|delete`, `my_appointments`, `professional_appointments`, `appointment_status`, `professional_agenda`, `my_consultations`, `consultation_new|edit|save|delete`, `medical_tools`, `medical_location`, `medical_video`, `medical_chat`, `smart_health|slots|reminders|notice_count|read|off|on|wait|leave`
- **Medical Network BO (M2)** : `admin_appointments`, `admin_appointment_cancel|delete`, `admin_consultations`, `admin_consultation_new|edit|save|delete`, `admin_medical_stats`

---

## 7. Tests exécutés (réels, 9 décembre 2026, XAMPP PHP 8.5 / MariaDB 10.11)

- **Lint** : `php -l` sur tous les fichiers PHP, 0 erreur.
- **SQL** : import sur une base vide, puis réimport : OK. 25 tables et 30 clés étrangères vérifiées.
- **`tests/integration_e2e.py`** (nouveau) : **223/223** (dont 28 contrôles M3, 44 contrôles M4, 39 contrôles M5 et 42 contrôles M6), exécuté deux fois de suite sur une base neuve. Il couvre :
  - accueil M1 sans asset M2 ;
  - Professionnels (annuaire, fiche, pro non validé masqué) ;
  - « Prendre rendez-vous » pour chaque rôle ;
  - connexion puis retour sur l'annuaire ;
  - créneaux AJAX ;
  - réservation, refus du double créneau, annulation ;
  - confirmation par le pro, agenda, outils, consultation ;
  - Back Office M1 + M2 ;
  - permissions 403 croisées, export CSV, déconnexion, 404.
- **`tests/m1_e2e.py`** (M1) : 69/74. **`tests/m1_scenarios.php`** (M1) : 68/69.
  Les mêmes tests lancés sur le **projet M1 d'origine** (copie temporaire) donnent exactement les mêmes échecs. Ils viennent de M1, pas de l'intégration :
  - test `so_reco_prefs` : la route n'existe pas dans M1 ;
  - libellés « Vue d’ensemble » et « Tendances identifiées » modifiés ;
  - scénario du moteur de recommandations.
  Remarque : `m1_e2e.py` suppose une base neuve. Après plusieurs passages, les recommandations de `sami_92` sont toutes marquées « pas pour moi » et le test s'arrête.
- **Navigateur** (panneau intégré) :
  - accueil M1, clic Professionnels, clic Prendre rendez-vous, connexion patient ;
  - réservation via le formulaire M2 (créneau chargé en AJAX), « Mes rendez-vous » avec calendrier FullCalendar ;
  - Mon espace, questionnaire Smart Orientation ;
  - menu mobile (375 px), déconnexion.

## 8. Incompatibilités / points restants

- **Dans M2, hors intégration** :
  - supprimer un utilisateur qui a un rendez-vous avec une consultation échoue, car la clé étrangère `consultations → appointments` est en RESTRICT ;
  - le titre du hero de l'annuaire déborde légèrement à 375 px.
- **Dans M1** : une erreur console SVG sur l'accueil (`path d`), déjà présente dans M1.
- Le chat IA a besoin d'une clé OpenAI (variables d'environnement). Sans elle, il affiche « IA indisponible ».

---

## 9. Intégration M3 « Mon parcours » (Recovery Journey)

**Analyse.** M3 part du même gabarit que M1 et M2. Le module est autonome :
- 2 entités : `GoalController`/`GoalModel`, `ProgressController`/`ProgressModel` ;
- 2 tables : `goals`, `progress` ;
- des routes préfixées `m3_*` ;
- des vues dans `views/*/recovery/`, avec `css/m3.css` et `js/m3.js`.

Il n'y a aucun conflit de classe, de route ou de table avec M1 ou M2. Les autres contrôleurs et modèles de l'archive M3 (Appointment, Feedback, Campaign…) sont des fichiers vides de 2 lignes : ils ne sont pas repris.

Les fichiers communs de M3 (UserController, helpers, head, footer…) ne contiennent rien de propre à M3 ; ils correspondent simplement à une base sans M2. Les versions intégrées sont donc conservées, avec les ajouts suivants :

| Fichier | Modification |
|---|---|
| `index.php` | 16 routes M3 : `m3_index`, `m3_create`, `m3_edit`, `m3_show`, `m3_status`, `m3_delete`, `m3_progress_add`, `m3_analytics`, `m3_assistant`, `m3_report`, `m3_export`, `m3_admin`, `m3_admin_list`, `m3_admin_delete`, `m3_admin_category`, `m3_admin_export` |
| `config/config.php` | Charge `GoalModel`, `ProgressModel`, `GoalController`, `ProgressController` |
| `views/frontoffice/smart-orientation/resultat.php` | **« Commencer votre parcours »** : le bouton sans action devient un lien vers `m3_index`. « Prendre un rendez-vous » mène déjà à `prendre_rdv`. |
| `views/frontoffice/includes/navbar.php` | « Mon parcours » actif pour le patient et le professionnel (M3 l'ouvre à tout compte non admin) |
| `views/frontoffice/user/dashboard.php` | Carte « Mon parcours » dans « Mon espace » (patient) |
| `views/frontoffice/info/recovery-journey.php` | Bouton « Commencer mon parcours ». L'avertissement « service en construction » est remplacé par une mention de confidentialité. |
| `views/backoffice/includes/sidebar.php` | « M3 · Recovery Journey » → `m3_admin` (stats agrégées, modération, export CSV) |
| `database/khotwa_integration.sql` | Ajout de `goals` et `progress` (source : `database/sources/m3/`) |

**Repris sans modification :**
- `controllers/GoalController.php`, `controllers/ProgressController.php`
- `models/GoalModel.php`, `models/ProgressModel.php`
- `views/frontoffice/recovery/*`, `views/backoffice/recovery/*`
- `css/m3.css`, `js/m3.js`, `docs/M3_README.md`

**Tests M3 (réels)** : 28 contrôles dans `tests/integration_e2e.py`, tous OK :
- bouton du résultat Smart Orientation vers M3 ;
- page Mon parcours, navbar active, carte dans Mon espace ;
- création d'objectif, avec refus d'un objectif incohérent ;
- 3 saisies quotidiennes, avec refus d'une date future ;
- progression à 75 %, pages analyses / rapport / assistant, export CSV ;
- changement de statut ;
- isolation entre utilisateurs (404, suppression refusée) ;
- Back Office M3 (403 pour un patient, statistiques, modération sans les notes privées, export agrégé) ;
- suppression avec effacement en cascade des saisies ;
- accès refusé à un visiteur.

Dans le navigateur : connexion patient, puis « Mon résultat », puis clic sur « Commencer votre parcours » : la page « Mon parcours de récupération » s'affiche avec le design M3.

Non-régression sur base neuve : M1 69/74 et 68/69, mêmes échecs que le M1 d'origine ; intégration 98/98 ; `php -l` OK sur tous les fichiers.

---

## 10. Intégration M5 « Prevention & Education » (Academy)

**Analyse.** M5 repose sur l'ancienne base « Module User », sans M1, M2 ni M3. Son code propre se limite à :
- 2 contrôleurs et 2 modèles : `LessonController`/`LessonModel` et `QuizController`/`QuizModel` ;
- 2 tables : `lessons` et `quizzes` ;
- les vues `views/*/education/` ;
- les scripts `js/education.js`, `js/quiz-form.js` et `js/learning-games.js` ;
- un bloc « M5 · Academy » dans son `front.css`.

Il n'y a aucun conflit de classe, de route ou de table. M5 utilise la même session (`KHOTWA_FINAL`), le même jeton CSRF (`$_SESSION['csrf_token']`) et les mêmes helpers (`e`, `flash`, `redirect`, `csrf_field`, `render_errors`). Les autres fichiers de l'archive sont soit vides (2 lignes : Appointment, Goal, Feedback…), soit des versions plus anciennes des fichiers communs : ils ne sont pas repris.

| Fichier | Modification |
|---|---|
| `index.php` | 14 routes M5 : `academy`, `lesson`, `lesson_mine`, `lesson_form`, `lesson_delete`, `quiz_take`, `quiz_result`, `quiz_form`, `quiz_delete`, `admin_lessons`, `admin_lesson_status`, `admin_lesson_delete`, `admin_quizzes`, `admin_quiz_delete`. Ajout de `M5_ACTIONS` / `KHOTWA_M5_PAGE`. CSP : `https://cdnjs.cloudflare.com` ajouté à `script-src` pour chess.js, comme dans M5. |
| `config/config.php`, `config/helpers.php` | Chargement des modèles et contrôleurs M5 ; nouveau `is_m5_page()` |
| `css/m5.css` (nouveau) | Règles M5 extraites de son `front.css`. Chargé **uniquement** sur les pages M5, pour que la règle globale sur les boutons radio de M5 ne touche pas M1 ni M2. |
| `views/frontoffice/includes/head.php` | Charge `css/m5.css` si `is_m5_page()` |
| `views/frontoffice/includes/navbar.php` | « Academy » actif pour le visiteur (avant : « bientôt »), le patient, le professionnel et l'admin |
| `css/front.css` | Menu plus large et plus compact sur écrans moyens, car Academy est une entrée de plus. Vérifié sans débordement horizontal à 1366 px et 1100 px. |
| `views/frontoffice/education/catalogue.php` | Bouton « Mes leçons » pour le professionnel et l'admin. C'est le seul ajout dans une vue M5 : il évite une 8ᵉ entrée dans la navbar du professionnel. |
| `views/frontoffice/info/prevention.php` | Bouton « Ouvrir l'Academy ». L'avertissement « service en construction » est remplacé. |
| `views/frontoffice/user/dashboard.php` | Carte « Academy » dans « Mon espace » (patient) |
| `views/backoffice/includes/sidebar.php` | « M5 · Leçons » (`admin_lessons`) et « M5 · Quiz & jeux » (`admin_quizzes`) dans les modules actifs. Retiré de « Modules à venir ». |
| `models/LessonModel.php` | **Correction d'un bug M5** : la recherche par mot-clé réutilisait le paramètre `:q` 3 fois. Avec `EMULATE_PREPARES=false` (configuration identique dans M5), cela provoque une erreur fatale `SQLSTATE[HY093]` et une page blanche. La requête utilise maintenant `:q1`, `:q2` et `:q3`. |
| `database/khotwa_integration.sql` | Tables `lessons` et `quizzes`, avec `game_type` déjà inclus (source : `database/sources/m5/`). Ajout d'une leçon de démo publiée de `sonia@khotwa.tn`, avec un quiz de 3 questions ; l'insertion est idempotente. |

**Repris sans modification :**
- `controllers/LessonController.php`, `controllers/QuizController.php`
- `models/QuizModel.php`
- `views/frontoffice/education/*` (sauf le bouton du catalogue), `views/backoffice/education/*`
- `js/education.js`, `js/quiz-form.js`, `js/learning-games.js`, `docs/M5_README.md`

**Non branché :** `views/frontoffice/games.php` et `js/games.js` (3 jeux narratifs). M5 ne leur donne aucune route et n'a pas leur CSS (classes `games-intro`, `game-tab`… absentes). Ils sont archivés dans `docs/m5-unrouted/` pour un branchement ultérieur.

**Tests M5 (réels)** : 39 contrôles dans `tests/integration_e2e.py`, tous OK :
- Academy publique : catalogue, filtre, recherche, vues incrémentées ; `m5.css` chargé seulement sur M5 ; CSP ;
- patient : quiz affiché sans réponses ni explications, correction serveur (3/3 réussi, 0/3 avec explications), CSRF exigé, pages pro et admin refusées (403) ;
- professionnel non validé : connexion refusée ;
- professionnel validé :
  - leçon invalide refusée ;
  - leçon créée en brouillon, invisible publiquement (404) mais visible par son auteur ;
  - mini-jeu Memory associé à une leçon ;
  - quiz de moins de 3 questions refusé ;
- admin : sidebar, statistiques, CSRF exigé pour publier, publication puis visibilité dans l'Academy, liste des quiz, suppression d'une leçon avec son quiz en cascade.

Dans le navigateur, avec le compte professionnel : Academy et navbar sans débordement. Le jeu d'échecs se charge : chess.js est autorisé par la CSP, les 64 cases s'affichent, aucune erreur console.

Non-régression sur base neuve : M1 64/68 et 68/69, mêmes échecs que le M1 d'origine ; intégration 137/137 ; `php -l` OK sur tous les fichiers.

---

## 11. Intégration M6 « Awareness & Community » (campagnes, événements)

**Analyse.** M6 repose sur la même ancienne base « Module User ». L'archive contient aussi un `khotwa_m6.zip` imbriqué : c'est une version plus ancienne du même module (2 fichiers diffèrent, sans la gestion des campagnes par les professionnels). C'est la version du dossier, plus complète, qui est intégrée.

Le code propre au module :
- `CampaignController`/`CampaignModel` et `EventController`/`EventModel` ;
- `config/helpers_community.php` (helpers préfixés, fichier séparé) ;
- les vues `views/*/community/` ;
- `js/community.js` et `css/front_m6_append.css` ;
- 3 tables : `campaigns`, `events` et `event_registrations`.

Il n'y a aucun conflit de route, de classe, de fonction ou de table. M6 utilise `UserController::checkCsrf()` (déjà public), `isAuthenticated`, `requireAuth`, `requireRole` et `notFound`, qui existent déjà.

| Fichier | Modification |
|---|---|
| `index.php` | 28 routes M6 (front : `campaigns`, `campaign`, `manage_campaigns`, `campaign_create`, `campaign_edit`, `events`, `event`, `calendar`, `event_login`, `event_register`, `event_unregister`, `my_events`, `organized`, `event_create`, `event_edit`, `event_cancel`, `event_registrants`, `event_export` ; back : `admin_campaigns`, `admin_campaign_create`, `admin_campaign_edit`, `admin_campaign_delete`, `admin_events`, `admin_event_create`, `admin_event_edit`, `admin_event_delete`, `admin_event_registrants`, `admin_community_stats`). `info&page=community` redirige vers `campaigns`, comme dans M6. Ajout de `M6_ACTIONS` / `KHOTWA_M6_PAGE`. CSP inchangée : M6 n'utilise que `'self'`. |
| `config/config.php`, `config/helpers.php` | Chargement de `helpers_community.php`, des modèles et des contrôleurs M6 ; nouveau `is_m6_page()` |
| `controllers/UserController.php` | `login()` : retour sur l'événement voulu (`$_SESSION['return_event']`), comme le demande le README M6. Le retour M2 (`after_login`) est conservé. |
| `css/m6.css` (nouveau) | Contenu de `front_m6_append.css`, chargé seulement sur les pages M6 |
| `views/frontoffice/includes/navbar.php` | « Événements » pour le visiteur (avant : « bientôt »), le patient, le professionnel et l'admin. Il est actif sur toutes les pages Campagnes / Événements. |
| `views/frontoffice/includes/public_nav.php` | « Événements » dans le menu de l'accueil |
| `views/frontoffice/community/events.php` | Boutons « Mes événements organisés » et « Gérer les campagnes » pour le professionnel et l'admin. Dans M6, c'étaient 2 entrées de la navbar du professionnel ; il n'y a plus la place. |
| `views/frontoffice/user/dashboard.php` | Carte « Mes événements » (patient) |
| `views/backoffice/includes/sidebar.php` | « M6 · Campagnes », « M6 · Événements » et « M6 · Statistiques » dans les modules actifs. Retiré de « Modules à venir ». |
| `css/front.css`, `css/home-template.css` | Menus encore plus compacts entre 1061 et 1279 px. Le menu de l'accueil ne passe plus à la ligne. Vérifié à 1366 px et 1100 px. |
| `database/khotwa_integration.sql` | 3 tables M6 et les données de démo de M6 (2 campagnes, 2 événements de `sonia@khotwa.tn`). Les INSERT ont été réécrits pour être idempotents ; ceux de M6 se dupliquaient à chaque import. |

Liens existants qui mènent maintenant à M6 :
- la carte « Awareness & Community » de l'accueil ;
- le bouton « Voir les campagnes de sensibilisation » de la page Prevention ;
- les liens Community du pied de page.

Tous passent par `info&page=community`, qui redirige vers les campagnes.

**Repris sans modification :** contrôleurs, modèles, `helpers_community.php`, `js/community.js`, `views/backoffice/community/*`, `views/frontoffice/community/*` (sauf `events.php`), `docs/M6_README.md`.

**Tests M6 (réels)** : 42 contrôles dans `tests/integration_e2e.py`, tous OK :
- **Visiteur :**
  - menu, redirection vers les campagnes, filtres, calendrier, détail d'une campagne et d'un événement, 404 ;
  - « S'inscrire » mène à la connexion, puis ramène sur l'événement.
- **Patient :**
  - inscription (CSRF exigé, compteur et table mis à jour), double inscription refusée ;
  - Mes événements, carte dans Mon espace, pages organisateur et admin refusées (403).
- **Places limitées :** un événement complet refuse une deuxième personne ; la désinscription libère la place.
- **Professionnel :**
  - outils organisateur ;
  - événement invalide refusé (hors période de la campagne, capacité 0) ;
  - création (l'organisateur vient de la session), liste des inscrits, export CSV ;
  - annulation avec mail simulé aux inscrits.
- **Admin :**
  - sidebar ;
  - suppression d'une campagne qui contient des événements refusée ; création puis suppression d'une campagne vide ;
  - liste des événements, statistiques ;
  - suppression d'un événement, avec ses inscriptions en cascade.

Non-régression sur base neuve : M1 64/68 et 68/69, mêmes échecs que le M1 d'origine ; intégration 179/179 ; `php -l` OK sur tous les fichiers.

Point connu : sur l'accueil M1, un cercle décoratif (`xp-circle`) dépasse de 8 px à droite. Il ne vient pas du menu et existait déjà avant l'intégration M6.

---

## 12. Intégration M4 « Emotional & Social Support » (Communauté)

**Analyse.** M4 repose sur la même ancienne base « Module User ». Son `patches/INTEGRATION.md` liste 6 modifications ; elles ont été reportées à la main, sans remplacer aucun fichier commun : `UserController`, `navbar.php`, `sidebar.php`, `front.css` et `back.css` de M4 sont les anciennes versions de base, et `front.css` / `back.css` n'apportent rien de nouveau.

Le code propre au module :
- `SupportGroupController`/`SupportGroupModel` et `PostController`/`PostModel` ;
- les vues `views/*/support/` ;
- `css/support.css` (classes préfixées `sp-`, chargé par les vues M4 elles-mêmes) et `js/support.js` ;
- 2 tables : `support_groups` et `posts`.

Il n'y a aucun conflit de route, de classe ou de table. M4 utilise `Database::getConnexion()`, `UserController::checkCsrf()` (déjà public), `requireAuth`, `requireRole`, la table `logs` et les helpers `flash`, `render_flashes`, `csrf_field`, `qs`, qui existent déjà. Les messages d'avertissement (`alert-warning`) ont déjà un style dans `front.css`.

| Fichier | Modification |
|---|---|
| `index.php` | 17 routes M4 (front : `support_groups`, `support_group`, `post_create`, `post_edit`, `post_delete`, `post_report`, `support_mine`, `support_capsules`, `support_futur` ; back : `admin_support_groups`, `admin_support_group_create`, `admin_support_group_edit`, `admin_support_group_toggle`, `admin_support_group_delete`, `admin_support_stats`, `admin_support_moderation`, `admin_post_decision`). CSP inchangée. |
| `config/config.php` | Chargement des modèles et contrôleurs M4 |
| `views/frontoffice/includes/navbar.php` | « Communauté » pour le visiteur, le patient et le professionnel, actif sur toutes les pages M4 |
| `views/frontoffice/includes/public_nav.php` | « Communauté » dans le menu de l'accueil |
| `views/frontoffice/info/emotional-support.php` | Remplacé par `patches/emotional-support.php` de M4 : bouton « Visit the community ». Le message « service en construction » disparaît. |
| `views/frontoffice/support/_post.php` | Le lien « Prendre rendez-vous avec un professionnel » sous un message de professionnel mène à `medical_network` (M2) au lieu de la page d'info statique. |
| `views/frontoffice/user/dashboard.php` | Carte « Communauté » (patient) |
| `views/backoffice/includes/sidebar.php` | « M4 · Groupes de soutien », « M4 · Modération » et « M4 · Statistiques ». La section « Modules à venir » est supprimée : les 6 modules sont intégrés. |
| `database/khotwa_integration.sql` | 2 tables M4 et les données de démo (3 groupes, un message épinglé, un message anonyme de sami et la réponse de sonia). Les INSERT ont été réécrits pour être idempotents : celui de M4 utilisait `LAST_INSERT_ID()` et dupliquait tout à chaque import. |

Liens existants qui mènent maintenant à M4 : la carte « Emotional & Social Support » et le bloc « Le Cercle Invisible » de l'accueil, et le lien du pied de page. Tous passent par `info&page=emotional-support`, qui affiche maintenant « Visit the community ».

**Repris sans modification :** contrôleurs, modèles, `css/support.css`, `js/support.js`, `views/backoffice/support/*`, `views/frontoffice/support/*` (sauf `_post.php`), `docs/M4_README.md`, `docs/M4_INTEGRATION.md`.

**Tests M4 (réels)** : 44 contrôles dans `tests/integration_e2e.py`, tous OK :
- **Visiteur :** menu, bouton de la page Emotional Support, liste des groupes sans aucun message, page d'un groupe → connexion.
- **Patient :**
  - fil du groupe (épinglé, anonyme, réponse) ;
  - publication : CSRF exigé, HTML refusé, 5 caractères minimum, auteur pris dans la session ;
  - mot de détresse → message d'aide avec le 190 ; mot interdit → message signalé d'office ;
  - modification et suppression de ses messages, « Mes publications » ;
  - capsule du futur scellée jusqu'à sa date, puis lisible ; « Mon futur moi » avec étapes ;
  - Back Office M4 refusé (403).
- **Autre membre :** pseudo caché sur un message anonyme ; modification du message d'un autre refusée ; signalement unique ; 3e signalement → masquage automatique et contenu non envoyé.
- **Professionnel :** badges « Professionnel » et « Animateur », lien vers les professionnels.
- **Admin :**
  - voit le contenu masqué et l'auteur réel d'un message anonyme ;
  - file de modération (sans jamais afficher capsules ni futur moi), rétablir, épingler, bloquer l'auteur ;
  - groupe invalide refusé (dont un animateur non validé), création, archivage (lecture seule), suppression avec ses messages en cascade ;
  - statistiques.

Non-régression sur base neuve : M1 64/68 et 68/69, mêmes échecs que le M1 d'origine ; intégration 223/223, deux fois de suite ; `php -l` OK. La migration a été testée deux fois de suite sur une base jetable créée depuis le script M1 : 25 tables, sans doublon.

Point ouvert : avec « Communauté », le menu du patient déborde de 63 px à 1366 px et de 39 px à 1100 px ; celui du professionnel, de 70 px et 53 px. Le visiteur et l'accueil ne débordent pas. Raccourcir « Smart Orientation » en « Orientation », « Mes rendez-vous » en « Rendez-vous » et « Mes consultations » en « Consultations » suffit (mesuré dans le navigateur). Ce n'est pas appliqué tant que ce n'est pas validé.

## Back Office, version de décembre 2026

- Structure : `config/helpers_admin.php` (`ad_nav()` = menu et onglets, un module par section, `ad_open()` / `ad_close()` = cadre de chaque page), `css/admin.css`, `js/admin.js`. Textes en anglais, comme le site.
- Nouvelles routes : `admin_ratings`, `admin_so_patterns|_pattern_form|_pattern_toggle`, `admin_so_advice|_advice_form|_advice_toggle|_advice_delete`, `m3_admin_ideas|_idea_form|_idea_toggle|_idea_delete`, `admin_lesson_form`, `admin_quiz_form`.
- Nouvelle table : `journey_ideas` (`database/migration_journey_ideas.sql`), objectifs proposés dans My world. Elle ne garde que les ajouts et les changements ; les textes d'origine restent dans `config/`.
- Test : `python tests/backoffice_e2e.py URL` remplit les formulaires de chaque module puis retire tout ce qu'il a créé.

## Langues (EN, FR, AR), décembre 2026

- Le site est écrit en anglais dans les vues et les contrôleurs. Une fois la page finie, `config/i18n.php` (`i18n_page()`) la rend dans la langue choisie. Les boutons EN / FR / AR ajoutent `?lang=` à l'adresse ; le choix est gardé un an dans le cookie `khotwa_lang`. En anglais, rien n'est modifié.
- Textes : `lang/fr.php` et `lang/ar.php`, une ligne par phrase, la clé est la phrase anglaise. `{1}`, `{2}` = nombres, `{d}` = date, `{x}` = mot variable, `<1>…</1>` = balise. `||` sépare les formes (singulier, pluriel ; en arabe : 1, 2, 3 à 10, au-delà).
- Textes écrits par les scripts (boutons, bulles, messages) : même principe dans `js/lang/fr.js` et `js/lang/ar.js` ; le moteur commenté est `js/lang/engine.src.js`.
- Changer un texte anglais oblige à changer sa clé dans les deux fichiers, sinon il reste en anglais. Un contenu ajouté depuis le Back Office (leçon, événement, question) reste dans la langue où il est écrit tant que sa phrase n'est pas dans `lang/*.php`.
- Texte PHP qui ne passe pas par une page (e-mail, fichier) : `t('…')`.
- Trouver les oublis : enregistrer des pages en `.html`, puis `php tools/lang_missing.php dossier fr` (ou `ar`).
- Arabe : la page passe en `dir="rtl"`. `css/rtl/` est produit par `node tools/rtl.mjs DOSSIER` (un dossier où `npm install rtlcss` a été fait), à relancer après chaque changement dans `css/` ; `css/ar.css` se modifie à la main (police, cas particuliers). Le logo n'est jamais retourné.
- Restent dans leur langue d'origine : messages des membres, noms d'utilisateur, détails du journal. Le rapport PDF existe en anglais et en français ; en arabe il sort en anglais, car ses polices n'ont pas de lettres arabes. Les e-mails de validation, de refus et d'annulation d'événement sont en anglais.

## Nettoyage du 24/12/2026

Fichiers et fonctions que plus aucune page n'utilisait, retirés : anciens styles (`back`, `com`, `edu`, `info-pages`, `intro`, `medical-premium`, `olive-*`, `orientation-admin`, `pro-space`, `pro-workspace`, `sup`, `support`), scripts `chat-widget`, `intro`, `olive-*`, services `ModerationService` et `LocalModeration`, modèles `HouseModel`, `OliveTreeModel`, `ProgressModel`, contrôleur `ProgressController`, anciennes pages « objectifs chiffrés » et leurs images. Aucune table de la base n'a été modifiée.

## Mise à jour finale M2
Voir [docs/M2_FINAL_UPGRADE.md](docs/M2_FINAL_UPGRADE.md) pour les corrections, la dictée vocale, les tests et les instructions de mise à jour sans réimporter une base déjà compatible.

## M6 — Smart Event Assistant

Voir [le guide M6](docs/M6_EVENT_ASSISTANT.md) pour lancer le service Python local (port 8767), tester les recommandations et consulter les résultats de validation. Aucun nouvel import SQL requis pour cette fonctionnalité.
