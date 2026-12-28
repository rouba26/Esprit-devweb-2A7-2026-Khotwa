# M1 · Smart Orientation : documentation technique

Module développé dans l'architecture MVC existante de KHOTWA (PHP 8, PDO, MySQL/MariaDB, JavaScript natif).
Aucun framework ni bibliothèque externe ajouté. Les autres modules ne sont pas modifiés.

---

## 0. Périmètre (mise à jour du 01/12/2026)

Le code source ne contient plus que le module **M1 Smart Orientation** et les composants partagés (authentification,
sessions, rôles, navigation générale, layout, MVC, PDO, journal d'activité).

- **Supprimé** : les coquilles vides des autres modules (contrôleurs/modèles `Appointment`, `Campaign`, `Event`, `Feedback`,
  `Goal`, `Lesson`, `Post`, `Progress`, `Quiz`, `SupportGroup`) et les fonctionnalités qui recoupent d'autres modules :
  parcours (M3 Recovery Journey), objectifs (M3), plan de prévention / habitudes & déclencheurs (M5), orientation vers
  les professionnels (M2 Medical Network), notifications / rappels / inactivité, simulateur.
- **Navigation Front Office** : les 8 onglets restent visibles (Vue d'ensemble, Mon résultat, Mon parcours, Objectifs,
  Habitudes & déclencheurs, Mon évolution, Recommandations, Notifications). **« Vue d'ensemble » et « Mon résultat » sont actifs** ; les 6 autres
  sont rendus sans lien (`<span aria-disabled="true">`, classe `.so-tab-off`, non cliquables). Leurs anciennes URL
  (`so_plan`, `so_goals`, `so_prevention`, `so_evolution`, `so_recos`, `so_notifications`) redirigent vers
  « Mon résultat » avec le message « temporairement désactivée » (`AssessmentController::disabledTab`).
- **« Vue d'ensemble »** (`so_space`, `AssessmentController::overview`) : dernier score et niveau, évolution, nombre d'évaluations,
  retours sur recommandations, signal d'évolution, **« Mon évolution »** (suivi longitudinal, voir § 4), tendances, recommandations à essayer, accès rapides.
- **« Mon résultat » regroupe tous les métiers M1** : score pondéré, niveau, catégories, dimensions, patterns, signal
  d'évolution, recommandations personnalisées (feedback, préférences, actualisation), comparaison avec l'évaluation
  précédente, réponses. *(La section « Évolution et historique » — graphiques par type, comparaison libre et tableau de l'historique — a été retirée le 09/12/2026 ; le suivi se fait dans « Mon évolution » de la Vue d'ensemble.)* *(La liste « Signaux d'évolution récents » a été retirée le 09/12/2026 ; le signal de l'évaluation affichée, le moteur Early Warning et ses statistiques Back Office sont conservés.)*
- **Base déjà installée** : exécuter une fois `database/m1_cleanup_hors_perimetre.sql` (supprime les tables retirées et
  corrige les liens de recommandations). Une nouvelle installation utilise directement `database/khotwa.sql`.

---

## 1. Audit de départ

| Élément | État constaté dans le ZIP |
|---|---|
| Architecture | MVC maison : `index.php` (routeur `?action=`), `config/` (PDO singleton, helpers), `models/`, `controllers/`, `views/frontoffice|backoffice/` avec includes communs |
| Module User | Complet (sessions, rôles, CSRF, anti brute force, journal `logs`) |
| M1 | **Vide** : `AssessmentModel.php`, `QuestionModel.php`, `AssessmentController.php`, `QuestionController.php` ne contenaient que `<?php`. Aucune table, aucune route, aucune vue. Liens « bientôt » dans la navbar, la sidebar et le tableau de bord |
| Base | Tables `users` et `logs` uniquement |
| Sécurité existante | Requêtes préparées (`EMULATE_PREPARES=false`), `e()` en sortie, CSP `script-src 'self'` (aucun script inline possible), CSRF de session, `requireAuth()` / `requireRole()` |

Conséquences de conception :
- les **16 métiers « existants »** du cahier des charges ont été **implémentés** (ils n'existaient pas dans le code) puis enrichis ;
- les deux **entités du module sont `Question` et `Assessment`**, reliées par la table de **jointure `assessment_answers`** (une ligne = une réponse figée) ;
- la CSP interdit le JavaScript inline : tout le JS est dans `js/orientation.js`, les graphiques sont des **SVG générés côté serveur** ;
- aucune bibliothèque PDF n'était présente (`lib/` vide) : un générateur PDF minimal a été écrit (`lib/SimplePdf.php`).

---

## 2. Architecture

```
controllers/
  QuestionController.php        Entité Question : CRUD Back Office + règles de gestion + chargement du questionnaire
  AssessmentController.php      Entité Assessment : passation, enregistrement transactionnel, résultat, recommandations
                                personnalisées (feedback, préférences, actualisation), historique, comparaison, PDF,
                                redirection des onglets désactivés
  OrientationAdminController.php Back Office du moteur : statistiques, patterns, recommandations, paramètres
  orientation/                  « Moteurs » = logique métier pure, réutilisable et testable
    OrientationBase.php         trait commun (CSRF, POST, rendu, journal, contrôle des liens)
    OrientationConfig.php       paramètres centralisés (défauts + surcharge en base)
    ScoringEngine.php           score pondéré, pourcentages, niveaux
    AdaptiveEngine.php          Adaptive Smart Assessment (questions conditionnelles, approfondissement)
    PatternEngine.php           détection des patterns comportementaux
    EarlyWarningEngine.php      Early Warning System (signaux d'évolution)
    EvolutionTracker.php        suivi longitudinal « Mon évolution » (lecture seule des scores enregistrés)
    RecommendationEngine.php    Personalized Recommendation Engine + Smart Resource Matching
    ReportBuilder.php           rapport PDF
models/QuestionModel.php, models/AssessmentModel.php    entités (attributs privés, getters/setters, fromArray)
config/orientation.php          catégories, dimensions, motivations, seuils PAR DÉFAUT
lib/SimplePdf.php               PDF 1.4 sans dépendance
views/frontoffice/smart-orientation/   intro, questionnaire, espace (vue d'ensemble), resultat, comparaison (en-tête, pied de page et cartes intégrés dans chaque page ; graphique dessiné par js/orientation.js)
views/backoffice/smart-orientation/    stats, questions, évaluations, settings (+ formulaires) + partiels
                                       (onglet « Patterns » retiré le 09/12/2026 : les patterns restent en base et la détection
                                       des tendances continue à chaque évaluation)
                                       (onglet « Recommandations » retiré le 09/12/2026 : le catalogue reste en base et le moteur
                                       continue d'afficher la recommandation dans « Mon résultat »)
css/orientation.css, css/orientation-admin.css, js/orientation.js
database/m1_smart_orientation.sql      migration idempotente (identique au bloc M1 de khotwa.sql)
database/m1_cleanup_hors_perimetre.sql nettoyage d'une base installée avant la réduction du périmètre
tests/m1_scenarios.php, tests/m1_e2e.py
```

Flux intégré : **Évaluation adaptative → analyse (score pondéré, catégories, dimensions) → patterns → signal d'évolution → recommandations personnalisées → feedback / préférences → nouvelle évaluation → comparaison → historique et statistiques.**
Tout ce qui suit une évaluation est enregistré dans **une seule transaction** (`AssessmentController::persist`).

---

## 3. Base de données

11 tables M1 (aucune table d'un autre module modifiée ni supprimée).

| Table | Rôle | Clés et contraintes notables |
|---|---|---|
| `questions` | **Entité Question** | `condition_question_id` FK auto-référente **RESTRICT** ; `CHECK coefficient 0..5` ; options JSON |
| `assessments` | **Entité Assessment** | FK `users` CASCADE ; `submit_token` **UNIQUE** (anti double soumission) ; seuils figés |
| `assessment_answers` | **Jointure Assessment ↔ Question** | FK assessment CASCADE, FK question **RESTRICT** (question utilisée non supprimable) ; `UNIQUE(assessment_id, question_id)` ; copie figée texte/options/coefficient |
| `orientation_settings` | paramètres administrables | clé primaire `cle` |
| `behavioral_patterns`, `assessment_patterns` | patterns et détections | `UNIQUE(assessment_id, pattern_id)`, FK pattern RESTRICT |
| `recommendations`, `recommendation_links` | catalogue + associations dimension/pattern/motivation | PK composite sur les liens |
| `recommendation_history` | propositions **et** feedback (relation 1-1) | `UNIQUE(assessment_id, recommendation_id)` |
| `orientation_signals` | signaux early warning | `UNIQUE(assessment_id, type_signal)` |
| `orientation_preferences` | préférences de recommandation (motivations, types préférés / exclus) | `user_id` PK, FK CASCADE |

Tables retirées avec le périmètre : `roadmap_templates`, `roadmap_template_steps`, `recovery_plans`, `recovery_steps`,
`goal_templates`, `orientation_goals`, `prevention_plans`, `prevention_items`, `orientation_notifications`.

Exemples de **jointures** utilisées :
- liste Back Office : `questions LEFT JOIN assessment_answers` (nombre d'utilisations) `LEFT JOIN questions c` (texte de la condition) ;
- comparaison : `assessment_answers x JOIN assessment_answers y ON y.question_id = x.question_id` (réponses qui ont changé) ;
- statistiques : `assessment_answers JOIN questions` (répartition des réponses par question).

---

## 4. Métiers et règles

### Existants (implémentés et renforcés)
1. **Score pondéré serveur** : `points = valeur × coefficient`, `max = valeur max × coefficient`. Le navigateur n'envoie que l'identifiant de la question et la valeur choisie ; la valeur doit exister dans les options.
2. **Questions conditionnelles** : opérateurs `>=`, `<=`, `=`. Vérifiées par le serveur à chaque réponse et **rejouées** à la fin (`AdaptiveEngine::replay`) : une réponse à une question non éligible est ignorée.
3. **Pourcentage** calculé uniquement sur les questions réellement présentées et notées.
4. **Niveaux** faible / modéré / élevé : seuils dans `config/orientation.php`, modifiables dans le Back Office, **copiés dans chaque évaluation**.
5. **Recommandations** catégorie + niveau → remplacées par le moteur 2.0 (point 5 ci-dessous).
6. **Comparaison** avec l'évaluation précédente du même type (écart en points).
7. **Graphique d'évolution** SVG avec zones de niveau, une courbe globale + une courbe par catégorie (bilan complet).
8. *(retiré du périmètre : rappels / notifications)*
9. **PDF** : score, niveau, catégories, dimensions, tendances, recommandations et leurs raisons, évolution, signal. Généré à la volée, jamais stocké, `Cache-Control: no-store`, accessible au seul propriétaire.
10. **Historique figé** : texte, options, réponse, coefficient, valeur max et raison de sélection copiés dans `assessment_answers`.
11. **Transaction** : évaluation + réponses + patterns + signal + recommandations ; tout est annulé en cas d'échec.
12. **Double soumission** : jeton unique par passation en session, consommé à l'enregistrement, + contrainte `UNIQUE(submit_token)` ; un renvoi redirige vers l'évaluation déjà enregistrée ; bouton désactivé côté client.
13. **Confidentialité** : chaque requête est filtrée par `user_id` de session ; un identifiant d'un autre utilisateur renvoie une 404 (on ne révèle pas son existence).
14. **Règles Back Office** (messages explicites) : 2 à 8 réponses, pas de doublon (libellé ou valeur), au moins une valeur > 0, Oui/Non = 2 réponses, échelle croissante, coefficient 0 réservé à la motivation, condition dans la même catégorie et placée avant, seuil compris dans les valeurs, pas de cycle, catégorie verrouillée après utilisation, ordre/valeurs compatibles avec les questions dépendantes.
15. **Protection de l'historique** : suppression refusée dans le code **et** par la base (FK RESTRICT) ; désactivation possible.
16. **Statistiques anonymisées** : total, moyenne par catégorie, niveaux, 6 mois, répartition par question, + tendances. *(Les statistiques de signaux d'évolution et le tableau « Recommandations : propositions et retours » ont été retirés du Back Office le 09/12/2026 ; les moteurs Early Warning et de recommandation restent actifs côté utilisateur.)* Tout détail est masqué sous 5 réponses (`stat_seuil_anonymat`).

### Nouveaux
**1. Adaptive Smart Assessment** (`AdaptiveEngine::next`). Ordre de décision :
1. limite `max_questions` ;
2. éligibilité : active, non posée, condition remplie, **groupe anti-répétition** pas encore couvert ;
3. questions de **dépistage** (catégorie puis ordre) ;
4. **approfondissement** des catégories dont le signal ≥ `seuil_approfondissement` (mode complet) ou choisies (mode catégorie), la plus forte d'abord : a) question de suivi conditionnée par une réponse de la même dimension, b) question explorant une **dimension non couverte** (coefficient le plus fort), c) complément si la catégorie a moins de `min_par_categorie` réponses notées ;
5. complément jusqu'à `min_questions` ;
6. sinon : évaluation complète (les questions restantes sont redondantes).
Chaque question affichée a une raison (« Pourquoi cette question ? »), conservée dans l'historique. Le moteur est déterministe : la passation est rejouée par le serveur avant l'enregistrement.

**2. Behavioral Pattern Detection** (`PatternEngine`). Critères pondérés sur une dimension, une catégorie ou une question. Degré = min(1, observé / minimum). Correspondance = Σ(poids × degré) / Σ(poids des critères évaluables). Retenu si correspondance ≥ seuil, couverture ≥ 50 % et au moins un critère pleinement satisfait. Explication générée à partir des libellés des critères. Les patterns ne sont plus modifiables depuis le Back Office (onglet retiré le 09/12/2026).

**4. Early Warning System** (`EarlyWarningEngine::analyze`). Codes : `hausses_repetees` (≥ 2 hausses consécutives et ≥ 15 pts cumulés), `hausse_brutale` (≥ 20 pts), `hausse_<catégorie>` (≥ 20 pts), `niveau_superieur`, `persistant_<dimension>` (≥ 60 % sur 3 évaluations), `reponses_en_hausse` (≥ 3 réponses à +2). Sinon amélioration (baisse ≥ 10 pts), stabilité, ou données insuffisantes. Note sur les évaluations trop rapprochées. Un signal préoccupant identique n'est pas répété pendant 14 jours. Exemple du cahier des charges (25 → 39 → 57 %) testé. Aucune prédiction.

**Mon évolution (suivi longitudinal)** — `EvolutionTracker::build`, partiel `views/frontoffice/smart-orientation/_evolution.php`, module `[data-evolution]` de `js/orientation.js`.
- Données : `assessments.profil` (score global et pourcentage par dimension **tels qu'enregistrés**) de l'utilisateur connecté (`allOwn`, filtre `user_id`). Aucun recalcul, aucune écriture ; « motivation » (non notée) exclue.
- Graphique aux couleurs du thème (zones de niveau, axes, légende) : valeurs affichées sur chaque point, dernier point mis en avant, dessin adapté à la largeur réelle (lisible sur mobile). Un point = une évaluation réelle ; une dimension non évaluée reste vide (pointillé fin entre les points réels, aucune valeur inventée).
- Sélecteurs : type d'évaluation (comparaison à type égal), indicateur suivi (score global ou dimension), comparaison de 1 à 4 indicateurs sur le même graphique.
- Cas particuliers : aucune évaluation (cadre vide + « Commencer le questionnaire »), une seule (point réel + invitation à refaire une évaluation), dimension sans donnée (message explicite).

**5. Personalized Recommendation Engine** : formule détaillée en tête de `RecommendationEngine.php` (catégorie, dimensions, patterns, motivations, préférences, signal, niveau, feedback, lassitude). Exclusions : niveau minimal, catégorie non évaluée, type exclu, « pas pour moi ». Diversité (max par type), alternatives, historique, feedback, préférences (« Personnaliser mes recommandations ») et bouton « Actualiser selon mes retours », le tout dans « Mon résultat ».

**7. Smart Progress Comparison** : catégories, dimensions, patterns (nouveaux / disparus / persistants), réponses modifiées, difficultés persistantes. Résumé dans « Mon résultat », détail sur `so_compare`.

**8. Motivation Detection** : question de motivation non notée (coefficient 0) + motivations déclarées dans les préférences. Utilisées par les recommandations. Présentées comme « ce que tu souhaites », jamais comme une mesure.

**14. Smart Resource Matching** : les ressources sont des recommandations dont le lien est **obligatoirement** une page KHOTWA existante (liste blanche `SO_ALLOWED_LINK_ACTIONS` / `SO_ALLOWED_INFO_PAGES`) ; un lien vers une page désactivée n'affiche aucun bouton.

---

## 5. Back Office et rôles

Accessible uniquement au rôle `admin` (`requireRole('admin')`) : statistiques, questions, patterns (critères éditables), recommandations (associations), paramètres du moteur. L'administrateur **n'a pas d'espace personnel M1** et ne voit **aucune** réponse ou résultat individuel : seulement des agrégats.

---

## 6. Sécurité

| Risque | Mesure |
|---|---|
| Injection SQL | Requêtes préparées partout ; noms de tables uniquement issus de listes blanches internes |
| XSS | `e()` sur toutes les sorties ; JS construit le DOM avec `textContent` |
| CSRF | Jeton de session sur chaque POST |
| Accès aux données d'autrui | Filtre `user_id` systématique, 404 sinon |
| Manipulation du score | Score recalculé depuis la base ; seule la question attendue est acceptée ; rejeu complet avant enregistrement |
| Double soumission | Jeton à usage unique + `UNIQUE(submit_token)` + bouton désactivé |
| Fichiers PDF | Générés à la volée pour le propriétaire, non stockés, `no-store` |
| Redirection ouverte / liens | Liens limités aux pages internes autorisées |
| Accès direct aux fichiers | `.htaccess` « Require all denied » (dont `lib/`) |

---

## 7. Installation

1. **Nouvelle installation** : importer `database/khotwa.sql` dans phpMyAdmin (contient désormais les tables M1 et leurs contenus).
2. **Base existante** : importer `database/m1_smart_orientation.sql` (idempotent, rejouable), puis une seule fois `database/m1_cleanup_hors_perimetre.sql` si la base contenait les anciennes tables (parcours, objectifs, prévention, notifications).
3. Ouvrir `index.php?action=so_intro`. Compte utilisateur : `sami@khotwa.tn` / `Khotwa@2026` ; admin : `admin@khotwa.tn` (Back Office → M1 · Smart Orientation).

## 8. Tests

```bash
php tests/m1_scenarios.php          # vérifications sur les moteurs et la base (crée puis supprime 2 comptes de test)
python3 tests/m1_e2e.py http://localhost/khotwa-new/index.php   # vérifications HTTP (nécessite requests et un compte test_iso@khotwa.tn)
```
Compte pour le test d'isolation : `INSERT INTO users (username,email,password,role) SELECT 'test_iso','test_iso@khotwa.tn',password,'user' FROM users WHERE username='sami_92';`

Couvert : évaluation normale, conditionnelles, réponses invalides, double soumission, historique, patterns, recommandations,
feedback, préférences, évolution préoccupante (EWS), suppression en cascade, liens de ressources, isolation, protection des
questions, PDF, comparaison, onglets désactivés (visibles, sans lien, inaccessibles par URL), routes supprimées (404).

## 9. Nouveaux espaces M1 (ajout du 01/12/2026)

- **Navigation M1 réorganisée** : Vue d’ensemble et Mon résultat sont accessibles. Les onglets des autres fonctionnalités restent visibles mais désactivés.

## 10. État

**Terminé et testé** : questionnaire adaptatif et conditionnel, score pondéré, patterns, Early Warning System, recommandations
personnalisées (feedback, préférences, actualisation), comparaison, historique, statistiques, PDF, Back Office du moteur.

**Limites connues / suites possibles**
- Les onglets désactivés pourront être réactivés quand les modules concernés (M2, M3, M5…) seront livrés.
- Les ressources proposées sont les pages KHOTWA existantes ; quand M5 (leçons) aura sa table, il suffira d'ajouter ses pages à la liste blanche.
- Les contenus (questions, patterns, seuils) sont éducatifs : ils devraient être relus par un professionnel de santé avant une mise en production réelle.


## CRUD des deux entités (Question ⋈ Évaluation)

- **Question** : CRUD complet dans le Back Office (`admin_so_questions`, `admin_so_question_form`, `admin_so_question_delete`).
- **Évaluation** :
  - Create : passation du questionnaire (`so_start` → `so_finish`).
  - Read : `so_result` (front) ; `admin_so_assessments` et `admin_so_assessment` (back, jointures `assessments ⋈ users` et `assessment_answers ⋈ questions`).
  - Update : `so_edit` / `so_update` (front, ses propres évaluations uniquement ; l'admin voit les réponses en lecture seule). Les réponses sont modifiées puis score, niveau, tendances et recommandations sont recalculés à partir de la copie figée des options.
  - Delete : `so_delete` (front) et `admin_so_assessment_delete` (back), avec suppression en cascade des réponses.
- **Jointure** : `assessment_answers` (clés étrangères vers `assessments` et `questions`).
