# M3 – AZIZ | RECOVERY JOURNEY — TODO List

- **Module :** M3 – Recovery Journey (« Mon parcours »)
- **Responsable :** Aziz (`azizfarhani9404-commits`)
- **Branche GitHub :** `aziz`
- **Dernière mise à jour :** 2026-12-29

> Ce fichier recense **exclusivement** les tâches M3 qui restent à réaliser, compléter, tester en environnement réel ou corriger.  
> Les tâches terminées et vérifiées se trouvent dans [M3_AZIZ_DONE.md](M3_AZIZ_DONE.md).  
> Le tableau de synthèse se trouve dans [M3_AZIZ_PROGRESS.md](M3_AZIZ_PROGRESS.md).

---

## Recovery Goals Management

- **M3-TODO-001** — Validation fonctionnelle de la synchronisation `goals` ↔ `journey_steps`
  - **Description :** Tester sur MySQL/XAMPP la création, modification, mise en pause, reprise et suppression d'objectifs personnels avec synchronisation automatique vers l'île *My World* (isolation stricte entre deux comptes membres).
  - **Priorité :** High
  - **Statut :** TODO
  - **Fichiers concernés :** `controllers/WorldController.php`, `models/GoalModel.php`, `models/StepModel.php`

---

## Progress Tracking

- **M3-TODO-002** — Vérification end-to-end du suivi quotidien et anti-doublon
  - **Description :** Vérifier sur base réelle qu'une même journée ne peut pas être comptée deux fois (`uq_mark_slot` dans `journey_marks`), que les dates futures sont refusées et que la suppression d'une marque (`unmark`) met correctement à jour l'état visuel.
  - **Priorité :** High
  - **Statut :** TODO
  - **Fichiers concernés :** `controllers/WorldController.php`, `models/StepModel.php`, `models/GoalModel.php`

---

## AI Recovery Assistant

- **M3-TODO-003** — Validation bout en bout du service Python `ai_service` (port `8001`)
  - **Description :** Installer les dépendances dans un `.venv` local propre, lancer `uvicorn main:app --port 8001`, puis valider les appels réels depuis `LocalAiClient` (`/recommend`, `/analysis`) ainsi que le fallback gracieux lorsque le service est éteint.
  - **Priorité :** High
  - **Statut :** TODO
  - **Fichiers concernés :** `config/journey_ai.php`, `models/LocalAiClient.php`, `models/SmartModel.php`, `ai_service/main.py`
  - **Dépendance externe :** Service Python `ai_service` (partagé avec M1/M4 — seul l'endpoint `/recommend` et le client M3 relèvent d'Aziz).

- **M3-TODO-004** — Interface d'état clair pour l'assistant de réflexion / recommandations locales
  - **Description :** Afficher explicitement à l'utilisateur dans l'UI M3 lorsque les suggestions utilisent le mode local heuristique (sans service `ai_service` actif) afin de garantir une transparence totale.
  - **Priorité :** Medium
  - **Statut :** TODO
  - **Fichiers concernés :** `views/frontoffice/recovery/world.php`, `views/frontoffice/recovery/lab.php`, `models/SmartModel.php`

---

## AI Progress Analysis

- **M3-TODO-005** — Tests de précision sur la détection d'anomalies et le *Recovery Twin*
  - **Description :** Préparer un jeu de données fictif varié (régularité élevée, baisse brutale, jours difficiles consécutifs, absence de saisie) pour valider les seuils de `RecoveryAnomalyService` et les scores de `RecoveryTwinService`.
  - **Priorité :** Medium
  - **Statut :** TODO
  - **Fichiers concernés :** `models/RecoveryAnomalyService.php`, `models/RecoveryTwinService.php`, `controllers/RecoveryLabController.php`

---

## Smart Recommendations

- **M3-TODO-006** — Vérification du cycle d'affichage et de renouvellement des idées (`journey_shown`)
  - **Description :** Après import de `database/migration_journey_smart.sql`, tester que les idées déjà proposées ne se répètent pas abusivement la même journée et que le filtre par thème fonctionne correctement en AJAX (`do=suggest`).
  - **Priorité :** Medium
  - **Statut :** TODO
  - **Fichiers concernés :** `models/SmartModel.php`, `models/IdeaModel.php`, `database/migration_journey_smart.sql`

---

## Recovery Roadmap

- **M3-TODO-007** — Enrichir la visualisation des jalons et prolongations de dates
  - **Description :** Améliorer la lisibilité chronologique des étapes actives, en pause, terminées ou abandonnées sans pénalité (`let_go`), ainsi que la traçabilité des événements dans `journey_events` (`extend`, `revive`, `let_go`).
  - **Priorité :** Medium
  - **Statut :** TODO
  - **Fichiers concernés :** `views/frontoffice/recovery/world.php`, `models/SmartModel.php`, `models/StepModel.php`

---

## Mood Tracking

- **M3-TODO-008** — Contrôle fonctionnel de la saisie d'humeur et des jours difficiles
  - **Description :** Tester sur navigateur et MySQL la saisie d'humeur (1–5), l'enregistrement des « jours difficiles » (`kind='hard'`), l'ouverture de la fleur bleue nocturne et la confidentialité absolue des notes/humeurs (jamais visibles dans le Back Office).
  - **Priorité :** High
  - **Statut :** TODO
  - **Fichiers concernés :** `controllers/WorldController.php`, `models/StepModel.php`, `views/frontoffice/recovery/_progress.php`

---

## Gamification & Achievements

- **M3-TODO-009** — Test visuel complet des récompenses (pierres, cadeaux, objets placables)
  - **Description :** Vérifier dans un vrai navigateur le choix d'un cadeau (`do=gift`), la découverte d'objets (`do=pickup`), le placement/rotation sur l'île (`do=place`) et la persistance après rechargement de la page.
  - **Priorité :** Medium
  - **Statut :** TODO
  - **Fichiers concernés :** `controllers/WorldController.php`, `models/WorldModel.php`, `js/khotwa-world.js`

---

## Advanced Analytics Dashboard

- **M3-TODO-010** — Vérification interactive des graphiques et simulations du *Recovery Lab*
  - **Description :** Tester le simulateur de trajectoire (`m3_lab_simulate`), le rendu du `<canvas>` et du graphe SVG (`RecoveryGraphService`) avec différents horizons (7/30/90 j), probabilités de rechute et facteurs de boost sur Desktop et Mobile.
  - **Priorité :** High
  - **Statut :** TODO
  - **Fichiers concernés :** `views/frontoffice/recovery/lab.php`, `js/recovery-lab.js`, `models/RecoverySimulatorService.php`, `models/RecoveryGraphService.php`

---

## Recovery Reports

- **M3-TODO-011** — Décision et intégration d'un export privé imprimable/PDF pour *My World*
  - **Description :** Les anciennes routes `m3_report` et `m3_export` redirigent actuellement vers `m3_index`. Concevoir une vue de synthèse imprimable/enregistrable en PDF (et/ou export CSV privé) propre à *My World*, sans exposer de données d'autres utilisateurs.
  - **Priorité :** Low
  - **Statut :** TODO
  - **Fichiers concernés :** `index.php`, `controllers/WorldController.php`, `views/frontoffice/recovery/`

---

## Front Office

- **M3-TODO-012** — Vérification visuelle Arabe (RTL) et responsive mobile (375 px)
  - **Description :** Contrôler visuellement dans un navigateur les pages `m3_index`, `world_new` et `m3_lab` en langue arabe (`?lang=ar`), notamment la nouvelle feuille `css/rtl/recovery-lab.css`, ainsi que le mode `prefers-reduced-motion`.
  - **Priorité :** High
  - **Statut :** TODO
  - **Fichiers concernés :** `css/rtl/recovery-lab.css`, `css/rtl/place-world.css`, `css/rtl/place-journey.css`, `views/frontoffice/recovery/world.php`, `views/frontoffice/recovery/lab.php`

- **M3-TODO-013** — Audit d'accessibilité clavier et lecteur d'écran
  - **Description :** Vérifier la navigation clavier (`Tab`, `Enter`, `Escape`), le contraste et les attributs `aria-*` des modales et contrôles interactifs dans `js/khotwa-world.js` et `js/recovery-lab.js`.
  - **Priorité :** Low
  - **Statut :** TODO
  - **Fichiers concernés :** `js/khotwa-world.js`, `js/recovery-lab.js`, `views/frontoffice/recovery/world.php`, `views/frontoffice/recovery/lab.php`

---

## Back Office

- **M3-TODO-014** — Test complet du Back Office M3 sur XAMPP (seuil d'anonymat & CRUD)
  - **Description :** Tester avec un compte `admin` : vue d'ensemble agrégée (`m3_admin`), respect du seuil d'anonymat `stat_seuil_anonymat` (dépendance M1 `OrientationConfig`), modération (`m3_admin_list`), export CSV (`m3_admin_export`), CRUD `m3_admin_ideas` et `m3_admin_templates`.
  - **Priorité :** High
  - **Statut :** TODO
  - **Fichiers concernés :** `controllers/JourneyAdminController.php`, `controllers/GoalController.php`, `controllers/GardenController.php`, `views/backoffice/recovery/`
  - **Dépendance :** `OrientationConfig::get('stat_seuil_anonymat')` (M1).

---

## Database & SQL

- **M3-TODO-015** — Test d'import SQL sur base MySQL vierge (XAMPP)
  - **Description :** Exécuter `database/khotwa_integration.sql` puis `database/migration_journey_smart.sql` sur une base vide dans MariaDB/MySQL, puis ré-exécuter les migrations M3 pour confirmer leur idempotence et l'absence d'erreur de clé étrangère.
  - **Priorité :** Critical
  - **Statut :** TODO
  - **Fichiers concernés :** `database/khotwa_integration.sql`, `database/migration_journey_world.sql`, `database/migration_journey_smart.sql`, `database/migration_journey_ideas.sql`

---

## Security & Validation

- **M3-TODO-016** — Test de sécurité croisée (CSRF, 403, isolation inter-utilisateurs)
  - **Description :** Vérifier en conditions réelles qu'un visiteur non connecté est redirigé, qu'un membre ne peut pas modifier/supprimer les objectifs d'un autre, qu'un POST sans jeton CSRF renvoie 403 et qu'un membre reçoit 403 sur `m3_admin*`.
  - **Priorité :** Critical
  - **Statut :** TODO
  - **Fichiers concernés :** `controllers/WorldController.php`, `controllers/RecoveryLabController.php`, `controllers/JourneyAdminController.php`, `controllers/GoalController.php`

---

## Testing & Integration

- **M3-TODO-017** — Créer une suite de tests automatisés dédiée uniquement à M3
  - **Description :** Ajouter un script de test ciblant exclusivement M3 (*My World*, objectifs, *Recovery Lab*, Back Office M3) afin de valider rapidement chaque évolution sans dépendre des sélecteurs des autres modules.
  - **Priorité :** High
  - **Statut :** TODO
  - **Fichiers concernés :** `tests/` (nouveau script à créer, ex. `tests/m3_e2e.py` ou `tests/m3_scenarios.php`)

- **M3-TODO-018** — Mettre à jour les sélecteurs M3 dans `tests/integration_e2e.py`
  - **Description :** Adapter les anciens scénarios M3 qui attendaient l'ancienne interface afin qu'ils correspondent à l'interface actuelle *My World* (`m3_index`) et *Recovery Lab* (`m3_lab`).
  - **Priorité :** Medium
  - **Statut :** TODO
  - **Fichiers concernés :** `tests/integration_e2e.py`
  - **Dépendance :** Script d'intégration partagé entre M1–M6.

- **M3-TODO-019** — Vérifier la conformité détaillée avec `Validation_finale.pdf`
  - **Description :** Obtenir et relire le document officiel `Validation_finale.pdf` (absent du dépôt et du workspace) pour contrôler point par point chaque exigence spécifique applicable à M3.
  - **Priorité :** Critical
  - **Statut :** TODO
  - **Fichiers concernés :** Document externe `Validation_finale.pdf`

- **M3-TODO-020** — Statuer sur l'ancienne branche `M3-Recovery-Journey` et préparer la PR `aziz` → `main`
  - **Description :** Documenter ou archiver l'ancienne branche `M3-Recovery-Journey` (commit du 9 décembre 2026) pour éviter toute confusion lors de l'évaluation, puis ouvrir une Pull Request propre de `aziz` vers `main` après validation de l'équipe.
  - **Priorité :** Low
  - **Statut :** TODO
  - **Fichiers concernés :** Branches GitHub `aziz`, `M3-Recovery-Journey`, `main`
