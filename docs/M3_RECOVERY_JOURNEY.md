# M3 – Recovery Journey (Aziz)

> Module personnel **M3 – Recovery Journey** de la plateforme **KHOTWA** (*Projet Technologies Web 2A – Esprit School of Engineering, 2026–2027*).

- **Responsable :** Aziz (`azizfarhani9404-commits`)
- **Branche GitHub :** `aziz`
- **Dépôt :** `rouba26/Esprit-devweb-2A7-2026-Khotwa`
- **Périmètre :** Exclusivement M3 – Recovery Journey (aucune modification des modules M1, M2, M4, M5 et M6).

---

## 1. Présentation du module

**M3 – Recovery Journey** (« Mon parcours ») accompagne les utilisateurs dans leur démarche de rétablissement à travers trois espaces complémentaires :

1. **My World (`m3_index`)** : espace interactif personnalisé avec monde virtuel évolutif (maison, compagnon, saison, météo, ciel, objets placables, cadeaux, pierres de progression, fleurs quotidiennes et jours difficiles).
2. **Objectifs & Progression (`GoalModel` / `StepModel`)** : création, adoption et suivi d'étapes et d'objectifs personnels (rythme ponctuel, quotidien ou hebdomadaire), humeur (1–5), notes privées, mise en pause/reprise/abandon bienveillant, garde-fou de sécurité (sevrage alcool/substances orienté vers un professionnel).
3. **Recovery Lab (`m3_lab`)** : atelier d'analyse en lecture seule (*read-only*, sans altérer les tables existantes) regroupant :
   - **Recovery Twin** (`RecoveryTwinService`) : jumeau synthétique de progression ;
   - **Anomaly Detection** (`RecoveryAnomalyService`) : détection d'anomalies et signaux de baisse ;
   - **Simulator** (`RecoverySimulatorService`) : simulation de trajectoire à horizon paramétrable (7/30/90 j, probabilité de rechute, boost) ;
   - **Recovery Graph** (`RecoveryGraphService`) : graphe des relations entre objectifs et progression ;
   - **Journal Intelligence** (`JournalIntelService`) : analyse heuristique locale du journal privé.
4. **Back Office M3 (`m3_admin`)** : vue d'ensemble agrégée (respect du seuil d'anonymat), modération des objectifs sans accès aux notes privées, gestion des modèles de jardin (`templates`) et gestion des idées d'objectifs proposées (`journey_ideas`), export CSV agrégé.

---

## 2. Inventaire des fichiers exclusifs M3

### Contrôleurs (`controllers/`)
| Fichier | Rôle |
|---|---|
| `GoalController.php` | Gestion Back Office des objectifs (`adminList`, `adminDelete`, `adminChangeCategory`, `adminExport`) |
| `WorldController.php` | Front Office *My World* (`home`, `create`, `act`) |
| `GardenController.php` | Gestion Back Office des modèles de jardin (`templates`) |
| `JourneyAdminController.php` | Back Office M3 agrégé (`overview`) et CRUD des idées d'objectifs (`ideas`) |
| `RecoveryLabController.php` | Extension *Recovery Lab* (`index`, `simulate`, `analyze`) |

### Modèles & Services (`models/`)
| Fichier | Rôle |
|---|---|
| `GoalModel.php` | CRUD `goals`, synchronisation et suivi des objectifs utilisateur |
| `WorldModel.php` | Monde personnel, catalogue, objets, cadeaux, état de l'île |
| `StepModel.php` | Étapes (`journey_steps`), marques quotidiennes (`journey_marks`), contrôle de sécurité |
| `GardenModel.php` | Modèles du jardin de rétablissement |
| `IdeaModel.php` | Idées d'objectifs suggérées (override Back Office `journey_ideas`) |
| `SmartModel.php` | Suivi intelligent, comparaisons (7/30/90 j), prolongation/reprise |
| `OverviewModel.php` | Synthèse du parcours |
| `TodayModel.php` | Actions du jour |
| `RecoveryTwinService.php` | Construction du *Recovery Twin* |
| `RecoveryAnomalyService.php` | Détection d'anomalies |
| `RecoverySimulatorService.php` | Simulateur de trajectoire |
| `RecoveryGraphService.php` | Graphe de progression |
| `JournalIntelService.php` | Analyse locale du texte de journal |

### Configuration (`config/`)
- `config/journey_ai.php` (adresse locale du service Python optionnel `http://127.0.0.1:8001`)
- `config/journey_steps.php` (catalogue des idées d'objectifs par défaut)
- `config/journey_world.php` (catalogue du monde, thèmes, objets, compagnons)

### Vues (`views/`)
- **Front Office** (`views/frontoffice/recovery/`) :
  - `world.php`, `world_new.php`, `lab.php`
  - `_layout_top.php`, `_layout_bottom.php`, `_progress.php`
- **Page d'information** : `views/frontoffice/info/recovery-journey.php`
- **Back Office** (`views/backoffice/recovery/`) :
  - `overview.php`, `list.php`, `ideas.php`, `idea_form.php`, `templates.php`

### Styles & Scripts (`css/`, `js/`)
- `css/m3.css`, `css/place-journey.css`, `css/place-world.css`, `css/recovery-lab.css`
- `css/rtl/m3.css`, `css/rtl/place-journey.css`, `css/rtl/place-world.css` (support Arabe RTL)
- `js/m3.js`, `js/khotwa-world.js`, `js/recovery-lab.js`

### Base de données (`database/`)
- `database/migration_journey_world.sql` (idempotent : 6 tables `journey_*`)
- `database/migration_journey_smart.sql` (idempotent : `journey_shown`, `journey_events`)
- `database/migration_journey_ideas.sql` (idempotent : `journey_ideas`)
- `database/sources/m3/` (`khotwa.sql`, `m3_recovery_journey.sql` – archive d'origine)

### Documentation
- `docs/M3_README.md` (documentation d'origine M3)
- `docs/M3_RECOVERY_JOURNEY.md` (ce document)
- `docs/M3_TODO.md` (TODO List & checklist M3)

---

## 3. Routes M3 (`index.php?action=...`)

### Front Office (authentification requise)
| Action | Contrôleur / Méthode | Description |
|---|---|---|
| `m3_index` | `WorldController::home()` | Accueil *My World* (ou création si premier accès) |
| `jw_new` | `WorldController::create()` | Création initiale du monde personnel (POST + CSRF) |
| `jw_do` | `WorldController::act()` | Actions AJAX/POST sur le monde, étapes, objectifs et marques |
| `m3_lab` | `RecoveryLabController::index()` | Tableau de bord *Recovery Lab* |
| `m3_lab_simulate` | `RecoveryLabController::simulate()` | Endpoint JSON de simulation (POST + CSRF) |
| `m3_lab_analyze` | `RecoveryLabController::analyze()` | Endpoint JSON d'analyse de texte (POST + CSRF) |
| `m3_tracker`, `m3_create`, `m3_edit`, `m3_show`, `m3_status`, `m3_delete`, `m3_progress_add`, `m3_analytics`, `m3_assistant`, `m3_report`, `m3_export`, `m3_adopt`, `m3_reflect` | Redirection | Redirigent proprement vers `m3_index` (rétrocompatibilité) |

### Back Office (rôle `admin` requis)
| Action | Contrôleur / Méthode | Description |
|---|---|---|
| `m3_admin` | `JourneyAdminController::overview()` | Statistiques agrégées M3 |
| `m3_admin_list` | `GoalController::adminList()` | Liste/modération des objectifs (sans notes privées) |
| `m3_admin_delete` | `GoalController::adminDelete()` | Suppression d'un objectif |
| `m3_admin_category` | `GoalController::adminChangeCategory()` | Changement de catégorie |
| `m3_admin_export` | `GoalController::adminExport()` | Export CSV agrégé |
| `m3_admin_templates` | `GardenController::adminTemplates()` | Liste des modèles de jardin |
| `m3_admin_template_save` | `GardenController::adminTemplateSave()` | Ajout/édition d'un modèle |
| `m3_admin_template_toggle` | `GardenController::adminTemplateToggle()` | Activation/désactivation |
| `m3_admin_template_delete` | `GardenController::adminTemplateDelete()` | Suppression d'un modèle |
| `m3_admin_ideas` | `JourneyAdminController::ideas()` | Catalogue des idées d'objectifs |
| `m3_admin_idea_form` | `JourneyAdminController::form()` | Création/modification d'une idée |
| `m3_admin_idea_toggle` | `JourneyAdminController::toggle()` | Afficher/masquer une idée |
| `m3_admin_idea_delete` | `JourneyAdminController::delete()` | Supprimer ou restaurer le texte d'origine |

---

## 4. Schéma de base de données M3

| Table | Script SQL | Relations FK |
|---|---|---|
| `goals` | `khotwa_integration.sql` / `sources/m3/` | `user_id` → `users(id)` (`CASCADE`) |
| `progress` | `khotwa_integration.sql` / `sources/m3/` | `goal_id` → `goals(id)` (`CASCADE`) |
| `journey_worlds` | `migration_journey_world.sql` | `user_id` → `users(id)` (`CASCADE`, `UNIQUE`) |
| `journey_steps` | `migration_journey_world.sql` | `user_id` → `users(id)` (`CASCADE`) |
| `journey_marks` | `migration_journey_world.sql` | `user_id` → `users(id)`, `step_id` → `journey_steps(id)` (`CASCADE`) |
| `journey_stones` | `migration_journey_world.sql` | `user_id` → `users(id)` (`CASCADE`), `step_id`/`goal_id` (`SET NULL`) |
| `journey_things` | `migration_journey_world.sql` | `user_id` → `users(id)` (`CASCADE`) |
| `journey_gifts` | `migration_journey_world.sql` | `user_id` → `users(id)` (`CASCADE`) |
| `journey_shown` | `migration_journey_smart.sql` | `user_id` → `users(id)` (`CASCADE`) |
| `journey_events` | `migration_journey_smart.sql` | `user_id` → `users(id)`, `step_id` → `journey_steps(id)` (`CASCADE`) |
| `journey_ideas` | `migration_journey_ideas.sql` | Aucune (table de configuration Back Office) |

---

## 5. Dépendances avec l'intégration globale

| Dépendance | Module | Type | Impact |
|---|---|---|---|
| `Database::getConnexion()` | Socle commun | PHP (PDO) | Requis |
| `UserController::requireAuth()` / `requireRole('admin')` / `checkCsrf()` | Socle commun | Auth & Sécurité | Requis |
| `users(id)` | Socle commun | Clé étrangère SQL | Requis (`ON DELETE CASCADE`) |
| `OrientationConfig::get('stat_seuil_anonymat')` | M1 | Seuil d'anonymat BO | Utilisé dans `JourneyAdminController` |
| `ad_get`, `ad_search`, `ad_slice`, `app_log` | Socle Back Office | Helpers | Utilisés dans `JourneyAdminController` |
| M2, M4, M5, M6 | Autres modules | **Aucune dépendance** | M3 n'importe ni ne modifie aucune table/classe de M2, M4, M5 ou M6 |

Les seuls points de liaison UI existants dans l'intégration globale sont des liens entrants vers `index.php?action=m3_index` (navbar, carte *Mon espace*, résultat M1 Smart Orientation, sidebar Back Office).

---

## 6. Installation & Vérification

### Prérequis
- XAMPP (PHP ≥ 8.0, MySQL / MariaDB)
- Base `khotwa_integration` importée (ou base compatible avec la table `users`)

### Étapes d'installation
1. Démarrer **Apache** et **MySQL** dans XAMPP.
2. Si la base est neuve, importer `database/khotwa_integration.sql`.
3. Pour ajouter ou mettre à jour uniquement les tables M3 sur une base existante (scripts idempotents) :
   ```sql
   SOURCE database/migration_journey_world.sql;
   SOURCE database/migration_journey_smart.sql;
   SOURCE database/migration_journey_ideas.sql;
   ```
4. Copier `config/local.example.php` vers `config/local.php` (ne jamais publier `config/local.php`).
5. Accéder à :
   - Front Office : `http://localhost/khotwa-integration/index.php?action=m3_index`
   - Recovery Lab : `http://localhost/khotwa-integration/index.php?action=m3_lab`
   - Back Office : `http://localhost/khotwa-integration/index.php?action=m3_admin`

### Vérification syntaxique (exécutée)
```powershell
php -l controllers/GoalController.php controllers/WorldController.php controllers/GardenController.php controllers/JourneyAdminController.php controllers/RecoveryLabController.php
```
Résultat : **0 erreur de syntaxe** sur les 5 contrôleurs, 13 modèles/services, 3 fichiers de configuration et 12 vues M3.
