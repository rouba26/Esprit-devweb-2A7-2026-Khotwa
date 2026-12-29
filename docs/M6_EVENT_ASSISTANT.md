# KHOTWA · M6 — Khotwa Event Assistant

## Installation sous Windows / XAMPP

M6 est intégré au projet final ; les autres modules (dont l'écoutant M1 et son installation Docker) sont conservés.

1. Sauvegarder le dossier actuel et la base de données avant de remplacer les fichiers.
2. Démarrer Apache et MySQL dans XAMPP. **Pas de nouvelle table ni d'import SQL pour M6.** Le code lit les tables existantes de `khotwa_integration`. Si installation neuve uniquement, suivre README_INTEGRATION.md et importer la base intégrée.
3. Garder le `config/local.php` et le `config/mail.php` propres à la machine (modèles : `local.example.php`, `mail.example.php`). Ne pas partager les fichiers contenant des mots de passe.
4. Installer Python 3.11 64 bits si besoin. Dans `C:\xampp\htdocs\khotwa-integration\event_service`, double-cliquer sur **start_event_ai.bat** (ou le lancer dans PowerShell avec `.\start_event_ai.bat`).
5. Le premier lancement installe les dépendances puis télécharge le modèle sémantique multilingue (Internet requis lors de cette étape, espace disque et patience nécessaires). Garder cette fenêtre ouverte. La ligne attendue est `Khotwa Event Assistant ready: http://127.0.0.1:8767 (semantic)`. Si le modèle n'est pas disponible, le service utilise TF-IDF et indique `(tfidf)`, mode de similarité textuelle réel, non simulé.
6. On peut démarrer directement le mode léger avec `.\start_event_ai.bat lexical` ; les dépendances de base sont requises. En cas de panne du service, le catalogue fonctionne sans recommandations.
7. Ouvrir `http://localhost/khotwa-integration/`, se connecter, puis **Awareness & Community → Events**. L'assistant apparaît avant le catalogue. Si le dossier a un autre nom, utiliser ce nom dans l'URL.
8. Le service M6 (8767) est indépendant de M2 Voice-to-Consultation (8765) et des autres services. Pour tester le métier vocal, lancer aussi le script de M2 dans `voice_service` comme avant. Ne pas exposer les services Python sur le réseau public.

## Scénario de démonstration

Dans le Back Office, créer plusieurs événements **publiés, futurs, avec des places libres**, par exemple un atelier sur la prévention de l'alcool, un atelier de gestion du stress, une conférence sur les habitudes de vie et une activité solidaire. Les données de démonstration doivent être fictives et clairement identifiées comme telles. L'assistant ne crée aucun événement par lui-même. Les dates SQL de démonstration des anciens événements peuvent être passées.

- Écrire « Je cherche des ateliers sur l'alcool. » Observer les véritables billets et l'explication du classement.
- Écrire « Je préfère les ateliers pratiques. », « Cette semaine », « en ligne » : les critères restent en mémoire et sont combinés.
- Écrire « Montre-moi d'autres événements. » : résultats suivants, sans répéter les billets déjà montrés pour le même contexte.
- Écrire « Je veux quelque chose autour du stress. » : changer le thème et observer le classement. Les critères de date, ville, activité et format restent actifs ; écrire « tous les événements » ou cliquer Recommencer pour les effacer.
- Tester « لماذا هذه الفعاليات؟ », « I want stress management », « Nheb des événements 3al stress ».
- Tester « Pas pour moi » ; le billet est masqué dans cette session et la sélection est recalculée.
- Facultatif : ouvrir les préférences et autoriser l'utilisation des inscriptions précédentes et des campagnes soutenues / la catégorie générale de Smart Orientation. Désactiver l'autorisation pour arrêter cet usage. Aucune note clinique, score ou réponse n'est lue.
- Cliquer sur Voir et s'inscrire pour ouvrir la vraie fiche, puis confirmer avec le formulaire existant. Les contrôles de capacité, de doublon et de date restent ceux du module M6.
- Descendre au catalogue : recherche titre/description/ville/campagne, filtres et tri par date ou nombre d'inscrits. Le catalogue n'est jamais filtré par l'IA ; on peut y consulter également les événements passés/toutes dates avec les filtres existants.

## Architecture

Navigateur → route PHP MVC `index.php?action=event_assistant` (POST, session + CSRF) → PDO/MySQL → service Python FastAPI local → moteur NLP / classement → PHP vérifie les IDs et construit les cartes depuis les données MySQL → navigateur.

- MySQL : `events`, `campaigns` (jointure), `event_registrations` (éviter les doubles suggestions et historique autorisé), `campaign_supports`, `users.ville`, `assessments.categorie` (uniquement après consentement distinct).
- PHP transmet les événements publiés, dont l'heure n'est pas passée, avec des places et où l'utilisateur n'est pas déjà inscrit. Jusqu'à 500 candidats les plus proches, puis maximum trois billets par réponse. Le catalogue complet reste paginé sans cette limite.
- Python : `engine.py` détecte les intentions et la langue, extrait les thèmes avec des alias multilingues, gère un état conversationnel borné, applique les critères de disponibilité/préférences, calcule la similarité et renvoie les IDs ainsi que des explications. `server.py` valide les paramètres Pydantic, contrôle le jeton local et orchestre le moteur.
- Modèle sémantique : Sentence Transformers, `sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2` sur CPU ; vecteurs normalisés, produit scalaire (cosinus). C'est une IA de recherche sémantique, pas un LLM génératif. Les réponses conversationnelles sont des modèles de phrases multilingues selon l'intention et les résultats calculés, pas des recommandations prédéfinies.
- Mode de secours : scikit-learn TF-IDF n-grammes mots (72 %) et caractères (28 %), similarité cosinus, enrichissement par marqueurs de thèmes et alias FR/EN/AR/Arabizi, NumPy. Le mode exact s'affiche sur l'interface. Le dialecte est pris en charge partiellement, pas une traduction universelle.
- Si un thème est saisi et du contexte consenti est disponible : pertinence = 85 % similarité du thème + 15 % similarité du contexte. Sans thème, le contexte autorisé prime. Le score final = 90 % pertinence + 5 % proportion d'inscriptions + 3 % proximité temporelle + 2 % ville du profil si autorisée. Sans thème/contexte : 55 % participation + 43 % proximité temporelle + 2 % ville autorisée. La proximité vaut 1/(1+jours/14). Les poids sont un choix d'ingénierie documenté, non entraînés ; la similarité est calculée sur le texte effectif. Un seuil élimine les événements hors sujet (0,25 sémantique, 0,035 TF-IDF ; contrôle supplémentaire des thèmes explicites en mode TF-IDF).
- Un filtre de format, ville, type d'activité ou période est appliqué avant le classement. « Cette semaine » correspond aux sept jours à venir, aujourd'hui compris. Les types d'activités sont reconnus dans le titre/description ; les catégories affichées correspondent aux campagnes existantes.
- L'historique réel est constitué des **inscriptions**, pas d'une preuve de présence. Il n'existe pas de données fiables "vus/sauvegardés/présent" dans les tables inspectées ; le système n'en invente pas.

## API

- PHP `POST index.php?action=event_assistant` : `csrf_token`, `operation` (initial, chat, more, all, why, hide, reset), `message` (500 caractères), `interface` (en/fr/ar), `use_history` et `use_orientation` (0/1), `event_id` uniquement pour masquer un billet déjà recommandé.
- Python `GET http://127.0.0.1:8767/health` et `POST /api/chat`. Les deux exigent l'en-tête serveur `X-Khotwa-Event-Token`, créé localement au premier démarrage. Le POST reçoit un tableau d'événements autorisés, le message, les critères précédents, thèmes de contexte autorisés et la date de référence PHP. Renvoie `state`, `message`, `items[{id,reason}]`, `language`, `mode`, `has_more`. Le navigateur ne reçoit jamais le jeton, le contexte issu de la base ou le score clinique.
- Le service est lié à 127.0.0.1. Le répertoire du service et le stockage sont protégés par .htaccess. Les requêtes privées ne persistent pas dans les journaux du nouveau service. Les messages ne sont pas mis en cache Python ; seuls les vecteurs des descriptions publiques le sont. L'état utile (dernier sujet, filtres et IDs) est gardé dans la session PHP, l'utilisateur peut le supprimer via Recommencer. Pas d'identifiant utilisateur passé au service Python. Le code reçoit l'identité de la session, jamais d'un paramètre du navigateur.

## Fichiers

Créés :
- `controllers/EventAssistantController.php`
- `views/frontoffice/community/_event_assistant.php`
- `css/event-assistant.css`, `js/event-assistant.js`
- `event_service/engine.py`, `server.py`, `requirements.txt`, `requirements-semantic.txt`, `start_event_ai.bat`, `.htaccess`
- `tests/test_event_assistant.py`
- `docs/M6_EVENT_ASSISTANT.md`

Modifiés : `index.php` (route), `config/config.php` (chargement du contrôleur), `controllers/EventController.php` (recherche et tri du catalogue), `views/frontoffice/community/events.php` (inclusion de l'assistant et filtres), `lang/fr.php`, `lang/ar.php` (libellés), `.gitignore` (exclusions runtime), `README_INTEGRATION.md` (lien documentaire). Aucun fichier SQL modifié, aucun module M1–M5 fonctionnel modifié.

## Vérifications effectuées

- 12 tests unitaires sur un jeu de données **fictif** : alcool/stress, changement d'intérêts, suivi conversationnel, langue FR/EN/AR/TN, nouveau profil, consentement/contexte, tout afficher, masque, sujet sans résultat, données vides. Tous passent en mode TF-IDF.
- Appel HTTP réel FastAPI local : démarrage, health, refus sans jeton, classement personnalisé, changement de sujet, rejet de paramètre inattendu user_id. Tous passent en TF-IDF (fixtures).
- Compilation Python, syntaxe JavaScript (node --check) : réussies.
- Les quatre tests JavaScript M2 existants réussissent.
- À vérifier sur XAMPP : rendu final de la page réelle, exécution PHP/PDO avec MySQL réel, contrôle d'accès de bout en bout entre deux vrais comptes, chargement et comportement du modèle sémantique sur la machine de démo. PHP et les poids du modèle ne sont pas disponibles dans l'environnement de développement utilisé ici. Le navigateur de test local ne disposait pas de l'exécutable requis. Ne pas confondre ces tests isolés avec une validation de bout en bout.

Commandes reproductibles depuis la racine (venv activé) :
```powershell
.\event_service\.venv\Scripts\python.exe -m unittest discover -s tests -p test_event_assistant.py -v
node --check js/event-assistant.js
node tests/m2_front_unit.cjs
C:\xampp\php\php.exe -l controllers/EventAssistantController.php
C:\xampp\php\php.exe -l controllers/EventController.php
```

Limites connues : l'assistant est spécialisé dans les événements, non un thérapeute ni un chatbot généraliste. L'apprentissage persistant des réactions positives et l'analytics admin ne sont pas ajoutés : feedback négatif session par session seulement. Le mode sémantique nécessite la première installation et son téléchargement. La démo utilise des événements réellement présents et ouverts aux inscriptions. Aucun diagnostic n'est généré.
