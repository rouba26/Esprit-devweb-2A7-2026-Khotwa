# Khotwa – Plateforme de prévention des addictions

> **Ose le premier pas.**

## Overview
Projet réalisé dans le cadre de **Projet Technologies Web 2A** à **Esprit School of Engineering – Tunisia** (année universitaire 2026-2027).
Khotwa aide les jeunes à **prévenir**, **s'orienter** et **être accompagnés** face aux addictions (alcool, drogues), avec anonymat/pseudonymat et sans jugement.
Les informations et résultats sont **indicatifs** et ne remplacent pas un avis médical.

## Features
- **Module User** (fait) : inscription / connexion / sessions sécurisées, rôles (`user`, `professional`, `admin`), CRUD des utilisateurs, profil, validation des professionnels, journal d'activité.
- M1 Smart Orientation · M2 Medical Network · M3 Recovery Journey · M4 Emotional & Social Support · M5 Prevention & Education · M6 Awareness & Community (à compléter par chaque membre).

## Tech Stack
- **Frontend** : HTML5, CSS3, JavaScript (vanilla)
- **Backend** : PHP 8+ (architecture MVC), PDO
- **Base de données** : MySQL / MariaDB (XAMPP)

## Architecture (MVC)
```
khotwa/
├── index.php            Point d'entrée + routeur (?action=...)
├── config/              database.php (PDO Singleton), config.php, helpers.php
├── models/              1 Model par entité (attributs privés + getters/setters)
├── controllers/         1 Controller par entité (logique métier + SQL préparé)
├── views/
│   ├── frontoffice/     includes/ (head, spinner, navbar, footer, scripts) + pages
│   └── backoffice/      includes/ (head, sidebar, footer, scripts) + pages
├── css/  js/  img/  lib/
├── database/khotwa.sql  Structure + données de démonstration
└── storage/             mails.log (mails simulés en local)
```
Règle : **Model** = données seulement · **Controller** = toute la logique · **View** = affichage seulement (`e()` / `htmlspecialchars` sur chaque sortie).

## Getting Started
1. Installer **XAMPP** (PHP ≥ 8.0) et démarrer **Apache** + **MySQL**.
2. Cloner le dépôt dans `C:\xampp\htdocs\` :
   `git clone <url-du-depot> khotwa-final`
3. Ouvrir **phpMyAdmin** → onglet **SQL** → coller le contenu de `database/khotwa.sql` → **Exécuter**.
4. Vérifier `config/database.php` (hôte, utilisateur, mot de passe MySQL) et `BASE_URL` dans `config/config.php`.
5. Ouvrir <http://localhost/khotwa-final/index.php>

**Comptes de démonstration** (mot de passe : `Khotwa@2026`) :
| Rôle | E-mail |
|---|---|
| Administrateur | admin@khotwa.tn |
| Utilisateur | sami@khotwa.tn |
| Professionnel validé | sonia@khotwa.tn |
| Professionnel en attente | karim@khotwa.tn |

> Mot de passe oublié en local : aucun mail n'est envoyé, le lien s'affiche à l'écran (`APP_DEBUG = true`) et est copié dans `storage/mails.log`.

## Module User – fonctionnalités métier
**Basic** : recherche · filtre par rôle et par état · tri · pagination · blocage/déblocage · changement de rôle · validation/refus des professionnels · profil · changement de mot de passe · messages clairs · redirection selon le rôle.
**Avancées** : mot de passe oublié (jeton à usage unique, 1 h) · protection brute force (5 échecs → 15 min) · historique des connexions + journal d'activité · statistiques (inscriptions, connexions) · photo de profil sécurisée · export CSV · suppression de son propre compte (RGPD) · anti-robot · déconnexion immédiate d'un compte bloqué.

## Sécurité
| Risque | Protection |
|---|---|
| Injection SQL | Requêtes préparées PDO (`EMULATE_PREPARES = false`), listes blanches pour le tri |
| Mots de passe | `password_hash()` / `password_verify()` |
| XSS | `e()` en sortie, validation en entrée, Content-Security-Policy |
| CSRF | Jeton par session sur **tous** les formulaires POST |
| Fixation / vol de session | `session_regenerate_id`, cookie HttpOnly + SameSite, expiration 30 min |
| Élévation de privilèges | Rôle jamais choisi par le formulaire public ; rôle relu en base à chaque page ; `requireRole()` |
| Brute force | Verrouillage temporaire du compte |
| Upload | Type MIME réel, taille ≤ 2 Mo, nom aléatoire, exécution PHP interdite dans `img/uploads/` |

## Ajouter un module (pour les autres membres)
1. Branche : `git checkout dev && git pull && git checkout -b feature/module-xxx`
2. Compléter `models/XxxModel.php` et `controllers/XxxController.php` (fichiers vides fournis).
3. Ajouter vos tables à la fin de `database/khotwa.sql`.
4. Ajouter vos pages dans `views/frontoffice/<module>/` et `views/backoffice/<module>/` **en utilisant les includes** (voir `views/frontoffice/user/login.php` comme modèle).
5. Ajouter `require_once` + `case 'mon_action':` dans `index.php` ; protéger avec `UserController::requireAuth()` / `requireRole('admin')`.
6. Commits courts et fréquents, puis Pull Request vers `dev`.

## Contributors
- … – Module User
- … – M1 · … – M2 · … – M3 · … – M4 · … – M5 · … – M6

## Academic Context
Developed at **Esprit School of Engineering – Tunisia** · Projet Technologies Web 2A · 2026-2027

## Acknowledgments
Merci à nos tuteurs pour leur accompagnement.

## Version intégrée
Base isolée : `khotwa_final`. Importer le SQL fourni dans phpMyAdmin. Les modules hors User restent des emplacements à développer. Le design de la foundation a été adapté au routeur MVC original. Le tableau de bord M3 inclut un jardin animé, une chronologie de progression et un accès à la communauté M4. Les exemples de communauté ne sont pas présentés comme des avis clients réels.

---

## M3 · Recovery Journey (Version intégrée)

> **Documentation complète à jour :** voir [M3_RECOVERY_JOURNEY.md](M3_RECOVERY_JOURNEY.md) et la checklist [M3_TODO.md](M3_TODO.md).  
> Ce fichier conserve la présentation d'origine du module M3 mise à jour pour la base intégrée `khotwa_integration`.

Le module M3 est intégré à l'application MVC existante autour de :

- `goals` et `progress` : objectifs personnels et suivi quotidien.
- `journey_worlds`, `journey_steps`, `journey_marks`, `journey_stones`, `journey_things`, `journey_gifts`, `journey_ideas` : espace *My World* et catalogue Back Office.
- `journey_shown`, `journey_events` (`database/migration_journey_smart.sql`) : suivi intelligent.

### Installation de la base de données

1. Démarrer Apache et MySQL dans XAMPP.
2. Importer `database/khotwa_integration.sql` dans phpMyAdmin (contient `goals`, `progress` et les tables `journey_*` de base).
3. Importer ensuite `database/migration_journey_smart.sql` (idempotent) pour `journey_shown` et `journey_events`.
4. Vérifier que `config/database.php` pointe vers `khotwa_integration` (configuration par défaut du projet).
5. Ouvrir `http://localhost/khotwa-integration/index.php?action=m3_index` après connexion.

### Routes M3

| Fonction | Route |
|---|---|
| Mes objectifs | `index.php?action=m3_index` |
| Créer un objectif | `index.php?action=m3_create` |
| Détail / journal | `index.php?action=m3_show&id=ID` |
| Modifier | `index.php?action=m3_edit&id=ID` |
| Analyses, calendrier d'humeur | `index.php?action=m3_analytics` |
| Assistant de réflexion local | `index.php?action=m3_assistant` |
| Rapport privé imprimable | `index.php?action=m3_report` |
| Export du journal privé CSV | `index.php?action=m3_export` |
| Back Office M3 | `index.php?action=m3_admin` |
| Modération des objectifs | `index.php?action=m3_admin_list` |

### Métiers inclus

1. Assistant de réflexion local à règles (sans API externe, sans diagnostic ; le nom ne prétend pas qu’un modèle IA est connecté).
2. Progression prédictive indicative basée sur les saisies historiques.
3. Recommandations intelligentes selon les objectifs et jalons.
4. Analyse des tendances d'humeur et alerte après trois jours consécutifs notés 1/5.
5. Badges 25/50/75/100 %, 7 jours et 30 saisies, sans classement.
6. Recovery Roadmap avec jalons et Virtual Recovery Garden persistant.
7. Courbe de progression, statistiques, streaks et comparaison des objectifs.
8. Living Recovery World : jardin animé évoluant selon les progrès enregistrés.
9. Time Machine : jalons visuels pour relire le parcours sans classement ni comparaison.
10. Accès à la communauté M4 pour découvrir les échanges ; aucun faux avis client n’est inventé et les témoignages doivent être volontaires et modérés.
11. Calendrier d'humeur / historique du parcours (anciennement sur 90 jours, unifié dans *My World* et *Recovery Lab*).
12. Objectifs en retard, transitions de statut et suggestions d'ajustement.
13. Rapport et analyses *Recovery Lab* (`m3_lab`) : *Recovery Twin*, détection d'anomalies, simulateur et analyse locale de journal.

Des compléments sont inclus : filtres, recommandations par règles, historique quotidien, dashboard admin agrégé, export CSV admin agrégé, journalisation des actions importantes et liens d'orientation vers M2/M4.

### Sécurité et limites

- Chaque page M3 exige une session authentifiée ; les statistiques et la modération exigent le rôle `admin`.
- L'identifiant utilisateur provient exclusivement de `$_SESSION['user_id']`.
- Les Progress sont lus/écrits via une jointure vers Goal avec vérification de `user_id`.
- Les modifications utilisent POST + CSRF ; la vérification CSRF de `UserController` est publique pour permettre son usage par les autres contrôleurs, comme demandé par le cahier des charges.
- PDO et requêtes préparées, validation serveur, échappement `e()` dans les vues.
- L'admin ne reçoit jamais les notes ou humeurs privées ; ses vues et exports sont agrégés ou limités aux champs de modération prévus.
- L'assistant et les prédictions sont des aides heuristiques locales. Ils ne sont pas un véritable modèle IA connecté, ne diagnostiquent pas et ne remplacent pas un professionnel.
- Le rapport est une page optimisée pour impression : choisir « Enregistrer au format PDF » dans la boîte d'impression du navigateur.

### Fichiers M3

- `models/GoalModel.php`, `models/ProgressModel.php`
- `controllers/GoalController.php`, `controllers/ProgressController.php`
- `views/frontoffice/recovery/`
- `views/backoffice/recovery/`
- `css/m3.css`, `js/m3.js`
- `database/m3_recovery_journey.sql`
