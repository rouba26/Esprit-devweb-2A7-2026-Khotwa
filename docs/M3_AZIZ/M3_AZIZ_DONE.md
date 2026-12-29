# M3 – AZIZ | RECOVERY JOURNEY — DONE (Réalisations vérifiées)

- **Module :** M3 – Recovery Journey (« Mon parcours »)
- **Responsable :** Aziz (`azizfarhani9404-commits`)
- **Branche GitHub :** `aziz`
- **Dernière mise à jour :** 2026-12-29

> Seules les réalisations **réellement présentes dans le code et vérifiées** (inspection du code, `php -l`, `node --check`, vérification des routes et liens) figurent dans ce document.  
> Aucune tâche non testée en environnement réel MySQL/navigateur n'est marquée ici comme testée E2E : les validations XAMPP/navigateur restent suivies dans [M3_AZIZ_TODO.md](M3_AZIZ_TODO.md).

---

## Recovery Goals Management

- **M3-DONE-001** — Modèle et synchronisation des objectifs personnels (`GoalModel`)
  - **Description :** Implémentation du modèle `GoalModel` avec CRUD des objectifs personnels, synchronisation automatique des étapes (`syncUserSteps`) et agrégation de progression (`listUserGoalsWithProgress`).
  - **Fichiers concernés :** `models/GoalModel.php`
  - **Résultat du test :** `php -l` OK (0 erreur de syntaxe) ; méthode `home()` / `act()` reliée et vérifiée dans `index.php`.
  - **Date de validation :** 2026-12-29

- **M3-DONE-002** — Gestion complète des étapes personnelles (`StepModel`)
  - **Description :** Implémentation du cycle de vie des étapes (`adopt`, `write`, `setStatus` : `active`, `resting`, `done`, `let_go`, `finish`, `dropWords`) avec limite d'étapes actives (`MAX_ACTIVE`) et catalogue par défaut.
  - **Fichiers concernés :** `models/StepModel.php`, `config/journey_steps.php`
  - **Résultat du test :** `php -l` OK (0 erreur de syntaxe).
  - **Date de validation :** 2026-12-29

---

## Progress Tracking

- **M3-DONE-003** — Actions quotidiennes et marquage AJAX/POST (`WorldController::act`)
  - **Description :** Implémentation des actions `mark`, `unmark`, `log_progress`, `create_goal` et gestion duale JSON (avec JS) / redirection (sans JS).
  - **Fichiers concernés :** `controllers/WorldController.php`, `models/TodayModel.php`
  - **Résultat du test :** `php -l` OK (0 erreur) ; route `jw_do` confirmée dans `index.php`.
  - **Date de validation :** 2026-12-29

- **M3-DONE-004** — Rétrocompatibilité des anciennes URLs de suivi M3
  - **Description :** Les 13 anciennes routes (`m3_tracker`, `m3_create`, `m3_edit`, `m3_show`, `m3_status`, `m3_delete`, `m3_progress_add`, `m3_analytics`, `m3_assistant`, `m3_report`, `m3_export`, `m3_adopt`, `m3_reflect`) redirigent proprement vers `m3_index`.
  - **Fichiers concernés :** `index.php`
  - **Résultat du test :** 242/242 routes vérifiées, 0 lien `action=` cassé, 0 `redirect()` cassé.
  - **Date de validation :** 2026-12-29

---

## AI Recovery Assistant

- **M3-DONE-005** — Configuration locale et analyse heuristique du journal privé (`JournalIntelService`)
  - **Description :** Mise en place de `config/journey_ai.php` (`http://127.0.0.1:8001`, timeout `0.6s`) et du service PHP local `JournalIntelService` exposé via `RecoveryLabController::analyze()` (`m3_lab_analyze`) sans envoyer de données privées vers un tiers externe.
  - **Fichiers concernés :** `config/journey_ai.php`, `models/JournalIntelService.php`, `controllers/RecoveryLabController.php`
  - **Résultat du test :** `php -l` OK (0 erreur) ; `py_compile` OK sur `ai_service/*.py` (8/8 scripts Python valides).
  - **Date de validation :** 2026-12-29

---

## AI Progress Analysis

- **M3-DONE-006** — Service *Recovery Twin* (`RecoveryTwinService`)
  - **Description :** Construction en lecture seule du jumeau synthétique de progression d'un utilisateur à partir de ses données M3 existantes.
  - **Fichiers concernés :** `models/RecoveryTwinService.php`, `controllers/RecoveryLabController.php`
  - **Résultat du test :** `php -l` OK (0 erreur) ; route `m3_lab` confirmée.
  - **Date de validation :** 2026-12-29

- **M3-DONE-007** — Service de détection d'anomalies (`RecoveryAnomalyService`)
  - **Description :** Détection en lecture seule des signaux de baisse ou d'alerte dans le parcours de récupération de l'utilisateur, sans altération des tables M3.
  - **Fichiers concernés :** `models/RecoveryAnomalyService.php`, `controllers/RecoveryLabController.php`
  - **Résultat du test :** `php -l` OK (0 erreur).
  - **Date de validation :** 2026-12-29

---

## Smart Recommendations

- **M3-DONE-008** — Moteur de suggestions et suivi des comparaisons (`SmartModel`)
  - **Description :** Implémentation de `SmartModel` avec gestion des comparaisons sur 7, 30 et 90 jours, prolongation (`extend`), reprise (`revive`), motif d'abandon bienveillant (`noteLetGo`) et appel optionnel à `/recommend` via `LocalAiClient`.
  - **Fichiers concernés :** `models/SmartModel.php`, `models/LocalAiClient.php`
  - **Résultat du test :** `php -l` OK (0 erreur).
  - **Date de validation :** 2026-12-29

- **M3-DONE-009** — Catalogue d'idées d'objectifs administrable (`IdeaModel`)
  - **Description :** Gestion des idées d'objectifs combinant le catalogue statique (`config/journey_steps.php`) et les surcharges Back Office stockées dans `journey_ideas`.
  - **Fichiers concernés :** `models/IdeaModel.php`, `config/journey_steps.php`
  - **Résultat du test :** `php -l` OK (0 erreur).
  - **Date de validation :** 2026-12-29

---

## Recovery Roadmap

- **M3-DONE-010** — Parcours visuel et vue synthétique (`OverviewModel`)
  - **Description :** Implémentation de `OverviewModel` et de l'état de l'île (`WorldModel::state()`) retraçant les étapes actives, en pause, terminées et les pierres posées.
  - **Fichiers concernés :** `models/OverviewModel.php`, `models/WorldModel.php`, `views/frontoffice/recovery/_progress.php`
  - **Résultat du test :** `php -l` OK (0 erreur).
  - **Date de validation :** 2026-12-29

---

## Mood Tracking

- **M3-DONE-011** — Saisie des jours difficiles et confidentialité des notes/humeurs
  - **Description :** Implémentation de l'action `hard` (fleur bleue nocturne + message sauvegardé dans `journey_marks`), et séparation stricte empêchant toute exposition des notes/humeurs privées dans le Back Office.
  - **Fichiers concernés :** `controllers/WorldController.php`, `models/StepModel.php`, `views/backoffice/recovery/overview.php`
  - **Résultat du test :** `php -l` OK (0 erreur) ; absence de notes privées vérifiée dans `overview.php`.
  - **Date de validation :** 2026-12-29

---

## Gamification & Achievements

- **M3-DONE-012** — Monde virtuel personnalisable *My World* (`WorldModel`)
  - **Description :** Implémentation du catalogue du monde (terrains, maisons, toits, portes, murs, compagnons, saisons, météo, ciel, objets placables) et création initiale du monde (`world_new.php`).
  - **Fichiers concernés :** `models/WorldModel.php`, `config/journey_world.php`, `views/frontoffice/recovery/world_new.php`, `views/frontoffice/recovery/world.php`
  - **Résultat du test :** `php -l` OK (0 erreur) ; assets CSS/JS référencés présents (0 manquant).
  - **Date de validation :** 2026-12-29

- **M3-DONE-013** — Objets placables, cadeaux et pierres de progression
  - **Description :** Implémentation des actions `dress`, `place`, `path`, `gift`, `pickup` gérant les tables `journey_things`, `journey_gifts` et `journey_stones`.
  - **Fichiers concernés :** `controllers/WorldController.php`, `models/WorldModel.php`, `js/khotwa-world.js`
  - **Résultat du test :** `php -l` OK ; `node --check js/khotwa-world.js` OK (0 erreur JS).
  - **Date de validation :** 2026-12-29

---

## Advanced Analytics Dashboard

- **M3-DONE-014** — Simulateur de trajectoire *Recovery Lab* (`RecoverySimulatorService`)
  - **Description :** Simulation parametrable d'un objectif sélectionné (horizon, probabilité de rechute, boost) via l'endpoint JSON protégé `m3_lab_simulate`.
  - **Fichiers concernés :** `models/RecoverySimulatorService.php`, `controllers/RecoveryLabController.php`, `js/recovery-lab.js`
  - **Résultat du test :** `php -l` OK ; `node --check js/recovery-lab.js` OK (0 erreur JS).
  - **Date de validation :** 2026-12-29

- **M3-DONE-015** — Graphe relationnel de récupération (`RecoveryGraphService`)
  - **Description :** Construction du graphe liant objectifs et progression dans l'atelier en lecture seule `m3_lab`.
  - **Fichiers concernés :** `models/RecoveryGraphService.php`, `views/frontoffice/recovery/lab.php`, `css/recovery-lab.css`
  - **Résultat du test :** `php -l` OK (0 erreur).
  - **Date de validation :** 2026-12-29

---

## Recovery Reports

- **M3-DONE-016** — Export CSV agrégé Back Office (`GoalController::adminExport`)
  - **Description :** Export CSV agrégé des objectifs depuis le Back Office M3 sans inclusion des notes ni humeurs privées.
  - **Fichiers concernés :** `controllers/GoalController.php`, `index.php`
  - **Résultat du test :** `php -l` OK (0 erreur) ; route `m3_admin_export` confirmée.
  - **Date de validation :** 2026-12-29

---

## Front Office

- **M3-DONE-017** — Vues Front Office *My World* et *Recovery Lab*
  - **Description :** Ensemble complet des vues Front Office (`world.php`, `world_new.php`, `lab.php`, `_layout_top.php`, `_layout_bottom.php`, `_progress.php`) et page publique d'information `recovery-journey.php`.
  - **Fichiers concernés :** `views/frontoffice/recovery/*.php`, `views/frontoffice/info/recovery-journey.php`
  - **Résultat du test :** `php -l` OK sur les 7 vues (0 erreur).
  - **Date de validation :** 2026-12-29

- **M3-DONE-018** — Scripts et feuilles de style dédiés M3
  - **Description :** Scripts `js/m3.js`, `js/khotwa-world.js`, `js/recovery-lab.js` et feuilles `css/m3.css`, `css/place-journey.css`, `css/place-world.css`, `css/recovery-lab.css`.
  - **Fichiers concernés :** `js/m3.js`, `js/khotwa-world.js`, `js/recovery-lab.js`, `css/m3.css`, `css/place-journey.css`, `css/place-world.css`, `css/recovery-lab.css`
  - **Résultat du test :** `node --check` OK (0 erreur) ; 0 référence d'asset manquante dans les vues.
  - **Date de validation :** 2026-12-29

- **M3-DONE-019** — Prise en charge Arabe (RTL) complète des styles M3
  - **Description :** Feuilles RTL disponibles pour les 4 styles M3, dont la nouvelle feuille `css/rtl/recovery-lab.css` ajoutée pour le *Recovery Lab*.
  - **Fichiers concernés :** `css/rtl/m3.css`, `css/rtl/place-journey.css`, `css/rtl/place-world.css`, `css/rtl/recovery-lab.css`
  - **Résultat du test :** Fichiers présents et vérifiés ; chargement automatique confirmé dans `config/i18n.php` (ligne 286).
  - **Date de validation :** 2026-12-29

---

## Back Office

- **M3-DONE-020** — Vue d'ensemble agrégée respectant le seuil d'anonymat (`m3_admin`)
  - **Description :** Tableau de bord Back Office affichant les totaux (mondes, actifs/mois, objectifs en cours/atteints/abandonnés sans pénalité, répartition mensuelle et par thème/focus) en masquant les lignes sous le seuil `stat_seuil_anonymat`.
  - **Fichiers concernés :** `controllers/JourneyAdminController.php`, `views/backoffice/recovery/overview.php`
  - **Résultat du test :** `php -l` OK (0 erreur) ; route `m3_admin` confirmée.
  - **Date de validation :** 2026-12-29

- **M3-DONE-021** — CRUD Back Office des idées d'objectifs (`m3_admin_ideas*`)
  - **Description :** Liste filtrable/recherchable/paginée, formulaire création/édition avec validation et garde-fou médical, activation/désactivation et suppression/restauration.
  - **Fichiers concernés :** `controllers/JourneyAdminController.php`, `views/backoffice/recovery/ideas.php`, `views/backoffice/recovery/idea_form.php`
  - **Résultat du test :** `php -l` OK (0 erreur) ; 4 routes `m3_admin_idea*` confirmées.
  - **Date de validation :** 2026-12-29

- **M3-DONE-022** — Modération des objectifs et modèles de jardin (`GoalController`, `GardenController`)
  - **Description :** Routes Back Office `m3_admin_list`, `m3_admin_delete`, `m3_admin_category`, `m3_admin_templates`, `m3_admin_template_save`, `m3_admin_template_toggle`, `m3_admin_template_delete`.
  - **Fichiers concernés :** `controllers/GoalController.php`, `controllers/GardenController.php`, `models/GardenModel.php`, `views/backoffice/recovery/list.php`, `views/backoffice/recovery/templates.php`
  - **Résultat du test :** `php -l` OK (0 erreur) ; 7 routes confirmées dans `index.php`.
  - **Date de validation :** 2026-12-29

---

## Database & SQL

- **M3-DONE-023** — Tables *My World* et migration idempotente (`migration_journey_world.sql`)
  - **Description :** Définition des 6 tables `journey_worlds`, `journey_steps`, `journey_marks`, `journey_stones`, `journey_things`, `journey_gifts` avec `IF NOT EXISTS` et clés étrangères `ON DELETE CASCADE`/`SET NULL`, déjà incluses dans `database/khotwa_integration.sql`.
  - **Fichiers concernés :** `database/migration_journey_world.sql`, `database/khotwa_integration.sql`
  - **Résultat du test :** Structure SQL auditée et concordance des tables vérifiée.
  - **Date de validation :** 2026-12-29

- **M3-DONE-024** — Migration idempotente `migration_journey_smart.sql`
  - **Description :** Ajout des tables `journey_shown` et `journey_events` sans modifier aucune table existante.
  - **Fichiers concernés :** `database/migration_journey_smart.sql`
  - **Résultat du test :** Structure SQL auditée et documentée dans `README.md`.
  - **Date de validation :** 2026-12-29

- **M3-DONE-025** — Migration idempotente `migration_journey_ideas.sql`
  - **Description :** Table de configuration Back Office `journey_ideas` déjà présente dans `database/khotwa_integration.sql`.
  - **Fichiers concernés :** `database/migration_journey_ideas.sql`, `database/khotwa_integration.sql`
  - **Résultat du test :** Présence confirmée dans `khotwa_integration.sql`.
  - **Date de validation :** 2026-12-29

---

## Security & Validation

- **M3-DONE-026** — Contrôles d'accès, sessions et protection CSRF dans M3
  - **Description :** Vérification systématique de `UserController::requireAuth()`, `UserController::requireRole('admin')`, `UserController::checkCsrf()` sur les endpoints POST/AJAX, et lecture de l'ID utilisateur exclusivement depuis `$_SESSION['user_id']`.
  - **Fichiers concernés :** `controllers/WorldController.php`, `controllers/RecoveryLabController.php`, `controllers/JourneyAdminController.php`, `controllers/GoalController.php`, `controllers/GardenController.php`
  - **Résultat du test :** Inspection statique confirmée + `php -l` OK.
  - **Date de validation :** 2026-12-29

- **M3-DONE-027** — Garde-fou de sécurité médicale sur les objectifs sensibles
  - **Description :** Détection des objectifs demandant un arrêt brutal de l'alcool ou d'une substance sans suivi médical (`StepModel::risky()`), appliquée côté Front Office (`write`) et Back Office (`JourneyAdminController::check()`).
  - **Fichiers concernés :** `models/StepModel.php`, `controllers/WorldController.php`, `controllers/JourneyAdminController.php`
  - **Résultat du test :** Inspection du code confirmée + `php -l` OK.
  - **Date de validation :** 2026-12-29

---

## Testing & Integration

- **M3-DONE-028** — Audit global de syntaxe, routes, liens et isolation M3 sur branche `aziz`
  - **Description :** Validation complète sans toucher M1, M2, M4, M5 ni M6 ; documentation complète ajoutée (`docs/M3_RECOVERY_JOURNEY.md`, `docs/M3_README.md` mis à jour, `docs/M3_TODO.md`, `README.md` corrigé).
  - **Fichiers concernés :** `docs/M3_RECOVERY_JOURNEY.md`, `docs/M3_README.md`, `docs/M3_TODO.md`, `README.md`
  - **Résultat du test :** `php -l` 273/273 OK, JS 48/48 OK, Python 8/8 OK, 164/164 routes `Controller::method` OK, 0 lien cassé, 0 secret tracké dans Git.
  - **Date de validation :** 2026-12-29
