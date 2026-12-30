# KHOTWA : intégration M2 (Medical Network) + Recovery Journey

## 1. Modifications
- Les 39 fichiers de M2_changes.patch (Rouba Ghanmi) sont intégrés : 37 repris ou ajoutés tels quels, 2 fusionnés à la main :
  - lang/fr.php : traductions M2 et Recovery conservées (aucune clé en double entre les deux blocs) ;
  - views/frontoffice/includes/public_nav.php : compteur de rappels M2 + menu plus récent (classe is-guest).
- Conservés car plus récents que la base de Rouba : css/khotwa-v2.css, css/rtl/khotwa-v2.css, includes/head.php, includes/public_account.php, views/frontoffice/index.php, views/frontoffice/info.php.
- Recovery Journey conservé : ai_service/, SmartModel.php, _progress.php, migration_journey_smart.sql.
- Aucune modification SQL venant de M2.

Fichiers M2 :
- .gitignore
- .htaccess
- README_INTEGRATION.md
- config/helpers_admin.php
- controllers/AppointmentController.php
- controllers/ConsultationController.php
- controllers/MedicalAudit.php
- controllers/MedicalStatsController.php
- controllers/MedicalToolsController.php
- controllers/SmartHealthController.php
- controllers/VoiceConsultationController.php
- css/medical-tools.css
- css/pro-pages.css
- css/reminders.css
- docs/M2_FINAL_UPGRADE.md
- index.php
- js/lang/ar.js
- js/lang/fr.js
- js/m2-report-validation.js
- js/medical-tools.js
- js/reminders.js
- js/voice-consultation.js
- lang/ar.php
- lang/fr.php
- models/SmartHealthModel.php
- tests/m2_front_unit.cjs
- tests/m2_php_lint.bat
- views/backoffice/appointments/stats.php
- views/backoffice/consultations/form.php
- views/backoffice/consultations/list.php
- views/frontoffice/includes/public_nav.php
- views/frontoffice/medical-network/annuaire.php
- views/frontoffice/medical-network/calendar_panel.php
- views/frontoffice/medical-network/consultation_form.php
- views/frontoffice/medical-network/voice_panel.php
- voice_service/.htaccess
- voice_service/requirements.txt
- voice_service/server.py
- voice_service/start_voice.bat

## 2. Tests réellement exécutés (Linux, PHP, MariaDB, base neuve)
- 59 vérifications réussies : pages visiteur / patient / professionnel / administrateur (24, 45, 58, 110), autorisations, rendez-vous, congés, rappels, comptes rendus, statistiques et CSV, traçabilité, Recovery Journey, questionnaire M1, publication M4, quiz M5, inscription M6.
- tests/backoffice_e2e.py : 95/95. tests/m2_front_unit.cjs : 4 groupes réussis. Syntaxe PHP, JavaScript et Python contrôlée.
- Voice-to-Consultation avec Python 3.11 : navigateur simulé -> PHP -> serveur Python réel, mais modèle Whisper SIMULÉ.

## 3. Problèmes et points restants
- Whisper réel non testé (téléchargement du modèle impossible dans l'environnement de test), ni le micro, ni start_voice.bat sous Windows.
- Aucun test dans un vrai navigateur : design, mobile, arabe (RTL), calendrier au clic, carte, Jitsi à deux appareils. XAMPP non testé.
- tests/m1_e2e.py et tests/integration_e2e.py échouent, avec les mêmes échecs observés avant la fusion. Ils attendent visiblement d'anciens libellés et formulaires ; à mettre à jour.
- Contributions des autres membres développées séparément : non fournies, donc non fusionnées.
- Aucun dépôt .git dans les ZIP : l'historique doit être conservé sur le GitHub de l'équipe.
- Traductions FR et AR de Recovery Journey ajoutées (lang/ar.php, lang/fr.php, js/lang/) ; texte des pages vérifié, rendu visuel RTL non testé.

## 4. Installation sur XAMPP
1. Sauvegarder le dossier actuel et exporter la base. Ne rien réimporter si la base existe déjà.
2. Si pas encore fait : exécuter database/migration_journey_smart.sql.
3. config/local.php et config/mail.php : garder ceux de votre PC, ne pas les publier sur Git.
4. Vérifier les extensions PHP curl et mbstring ; upload_max_filesize >= 8M, post_max_size >= 10M.
5. Voix : lancer voice_service/start_voice.bat (Python 3.11 ; Internet au premier lancement).
6. Recommandations : dans ai_service/, py -m pip install -r requirements.txt puis py -m uvicorn main:app --port 8001.

## 5. Évolution suivante : Smart Orientation + Recovery Intelligence
Voir docs/M1_RECOVERY_INTELLIGENCE.pdf (fonctionnalités, installation, tests, limites). Redémarrer le service ai_service.

## 6. Intégration M4 (Emotional & Social Support)
- Ajouts : Mes Mots, Les Échos ; fusion à trois versions de index.php, config, helpers_admin et traductions.
- Conflit résolu : deux classes AiClient. Celle du service Python s'appelle maintenant LocalAiClient ; services/AiClient.php (M4) est inchangé.
- Corrections : un écho modifié repasse en modération ; détection de détresse tolérante aux accents et aux variantes arabes  ; traductions FR/AR et styles RTL ajoutés.
- Base : exécuter database/migration_m4_mes_mots.sql puis migration_m4_echoes.sql.
- IA : variable d'environnement GEMINI_API_KEY ou OPENAI_API_KEY (jamais dans le code). Réponses IA réelles et embeddings NON testés.
- Tests : 59/59 intégration, 33/33 M1, 95/95 back office.
- NON réalisé : « La Lettre de ton meilleur jour » (fonctionnalité 1 du cahier des charges M4). Mes Mots est une autre fonctionnalité.
- Le chatbot public « Ask Khotwa » (fonctionnalité 3) a ensuite été retiré à la demande de l’équipe.
