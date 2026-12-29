# M3 – Recovery Journey · TODO List & Checklist

- **Module :** M3 – Recovery Journey (« Mon parcours »)
- **Responsable :** Aziz (`azizfarhani9404-commits`)
- **Branche GitHub :** `aziz`
- **Dernière mise à jour :** 29 décembre 2026

> Cette TODO List concerne **exclusivement** le module M3 – Recovery Journey. Les autres modules (M1, M2, M4, M5, M6) ne sont pas inclus ici.

---

## 1. Fonctionnalités terminées (TO-DO Checklist)

### Architecture & Intégration
- [x] Architecture MVC respectée (`models/`, `controllers/`, `views/*/recovery/`, `config/journey_*.php`)
- [x] Isolation des routes M3 (`m3_*`, `jw_new`, `jw_do`) sans conflit avec M1, M2, M4, M5, M6
- [x] Rétrocompatibilité des anciennes URLs M3 (redirection propre vers `m3_index`)
- [x] Vérification syntaxique `php -l` sur tous les fichiers PHP M3 (33 fichiers, 0 erreur)
- [x] Vérification des dépendances avec le socle commun et M1 (`OrientationConfig::get('stat_seuil_anonymat')`)
- [x] Aucune modification, suppression ou écrasement des modules M1, M2, M4, M5, M6

### Base de données & Migrations
- [x] Tables `goals` et `progress` intégrées avec clés étrangères `ON DELETE CASCADE`
- [x] Migration idempotente `database/migration_journey_world.sql` (6 tables `journey_*`)
- [x] Migration idempotente `database/migration_journey_smart.sql` (`journey_shown`, `journey_events`)
- [x] Migration idempotente `database/migration_journey_ideas.sql` (`journey_ideas`)
- [x] Données sensibles (`config/local.php`, `config/mail.php`) et `.venv` exclues du dépôt

### Front Office – My World & Objectifs
- [x] Création initiale du monde personnel (`world_new.php` / `jw_new`)
- [x] Affichage du monde interactif (`world.php` / `m3_index`) : maison, compagnon, météo, saison, ciel
- [x] Gestion des objets placables, cadeaux et pierres de progression
- [x] Ajout, adoption, suivi, pause, reprise et abandon bienveillant d'étapes (`journey_steps`)
- [x] Saisie quotidienne de progression et de jours difficiles (`journey_marks`)
- [x] Garde-fou de sécurité : alerte en cas de sevrage alcool/substances sans suivi médical
- [x] Page d'information publique `views/frontoffice/info/recovery-journey.php`

### Recovery Lab (Extension analytique)
- [x] Tableau de bord *Recovery Lab* (`m3_lab`, lecture seule)
- [x] Service *Recovery Twin* (`RecoveryTwinService`)
- [x] Service de détection d'anomalies (`RecoveryAnomalyService`)
- [x] Simulateur de trajectoire AJAX (`m3_lab_simulate` / `RecoverySimulatorService`)
- [x] Graphe de progression (`RecoveryGraphService`)
- [x] Analyse heuristique locale du journal (`m3_lab_analyze` / `JournalIntelService`)

### Back Office M3
- [x] Vue d'ensemble agrégée respectant le seuil d'anonymat (`m3_admin`)
- [x] Modération des objectifs sans exposition des notes ni humeurs privées (`m3_admin_list`)
- [x] Changement de catégorie, suppression et export CSV agrégé
- [x] Gestion des modèles de jardin (`m3_admin_templates`)
- [x] Gestion CRUD des idées d'objectifs (`m3_admin_ideas`, `m3_admin_idea_form`)

### Sécurité & Confidentialité
- [x] Authentification obligatoire sur toutes les pages Front Office M3 (`UserController::requireAuth()`)
- [x] Contrôle de rôle `admin` sur toutes les routes Back Office M3 (`UserController::requireRole('admin')`)
- [x] Protection CSRF sur toutes les actions POST / AJAX (`UserController::checkCsrf()`)
- [x] Requêtes préparées PDO (`EMULATE_PREPARES = false`)
- [x] Identifiant utilisateur lu exclusivement depuis `$_SESSION['user_id']`
- [x] Échappement systématique des sorties dans les vues

### Internationalisation & Design
- [x] Feuilles de style dédiées M3 (`css/m3.css`, `css/place-journey.css`, `css/place-world.css`, `css/recovery-lab.css`)
- [x] Feuilles RTL pour l'arabe (`css/rtl/m3.css`, `css/rtl/place-journey.css`, `css/rtl/place-world.css`, `css/rtl/recovery-lab.css`)
- [x] Documentation complète M3 (`docs/M3_RECOVERY_JOURNEY.md`)

---

## 2. Tâches restantes / Améliorations prévues

### Qualité & Tests
- [ ] Créer une suite de tests automatisés dédiée uniquement à M3 (scénarios *My World*, objectifs, *Recovery Lab*, Back Office)
- [ ] Mettre à jour les anciens sélecteurs M3 dans `tests/integration_e2e.py` (adaptés à la nouvelle interface *My World*)
- [ ] Tester le parcours complet M3 dans un vrai navigateur sur XAMPP (Windows) : Chrome, Firefox, mobile 375 px
- [ ] Vérifier visuellement le rendu Arabe (RTL) sur `m3_index`, `world_new` et `m3_lab`
- [x] Créer `css/rtl/recovery-lab.css` pour la prise en charge Arabe (RTL) du *Recovery Lab*

### Fonctionnalités & UX
- [ ] Valider le fonctionnement de bout en bout du service Python optionnel `ai_service` (port `8001`) avec `config/journey_ai.php`
- [ ] Ajouter un écran d'export privé imprimable/PDF dédié à l'historique *My World* (si réintroduit)
- [ ] Enrichir les retours visuels et l'accessibilité clavier/lecteur d'écran dans `js/khotwa-world.js` et `js/recovery-lab.js`
- [ ] Vérifier le comportement des animations sur écrans mobiles et en mode `prefers-reduced-motion`

### Documentation & GitHub
- [ ] Ouvrir une Pull Request `aziz` → `main` si des évolutions de code M3 sont ajoutées par la suite
- [ ] Archiver ou documenter l'ancienne branche `M3-Recovery-Journey` (commit du 9 décembre 2026) pour éviter toute confusion
