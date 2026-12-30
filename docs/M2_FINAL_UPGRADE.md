# KHOTWA — Medical Network : validation finale M2

## Installer sans perdre le travail de l'équipe

1. Arrêter Apache (précaution), faire une copie du dossier actuel dans htdocs, ou le renommer en `khotwa-integration-backup`. Exporter la base actuelle depuis phpMyAdmin.
2. Extraire l'archive : le dossier `khotwa-integration` doit se trouver dans `C:\xampp\htdocs\khotwa-integration`.
3. **Si la base existante (par exemple `khotwa` ou `khotwa_integration`) fonctionne déjà avec le précédent projet intégré, ne rien supprimer et ne rien réimporter.** Vérifier le nom de base réellement utilisé dans la configuration locale du PC. Les fichiers SQL restent identiques. Pour une installation vierge seulement, importer `database/khotwa_integration.sql`.
4. Si le PC utilisait des paramètres MySQL personnalisés, recopier uniquement son propre `config/local.php` depuis sa sauvegarde. En XAMPP standard, l'absence de ce fichier utilise root sans mot de passe. Restaurer sa propre configuration mail si nécessaire, sans la partager sur Git. L'archive ne contient pas les identifiants locaux, les anciens logs de mails ou les états temporaires de compagnons.
5. Démarrer Apache/MySQL et ouvrir http://localhost/khotwa-integration/.
6. Garder la sauvegarde de l'ancien dossier et de la base. Ne pas remplacer des fichiers de collègues plus récents sur Git sans vérifier le diff.

## M2 — changements et scénario de validation

| Fonction | Comment tester |
|---|---|
| Annuaire / recommandation | Patient → Medical network → Professionals. Choisir spécialité et ville. Le classement privilégie la correspondance (spécialité = 2 points, ville = 1 point), puis le vrai prochain créneau (date **et** heure), puis le nom. Pas de fausses étoiles : les avis sur les professionnels ne sont pas modélisés. |
| Créneaux et congés | Pro → My agenda → Days off → Block the day. Le jour apparaît dans le calendrier et aucun créneau n'est proposé au patient. Un jour avec une demande en attente ou confirmée n'est pas bloquable. Reopen rétablit les créneaux selon les horaires habituels. |
| Rappels | Avec un RDV confirmé à moins de 24 h, ouvrir une page M2 côté patient puis pro. La cloche du menu Medical network affiche le compteur et un rappel apparaît (24 h / 1 h / 10 min / heure du RDV). Ouvrir Notifications et Mark as read. Le compteur baisse. Un rappel ignoré ne se répète pas à chaque rafraîchissement; Remind me in 5 min permet de le différer. Les lectures sont mémorisées dans la session, les popups dans le navigateur. Pas d'envoi d'e-mail, SMS, notification hors ligne ni tâche système. |
| Règle consultation | Pro → My consultations → New report : seuls ses rendez-vous terminés et sans rapport sont proposés. En édition, le rendez-vous d'origine ne peut pas être remplacé. Les quatre champs sont obligatoires, dates et longueurs vérifiées en JS et PHP, et la relation UNIQUE en base empêche un doublon même avec deux requêtes concurrentes. Le patient n'accède pas aux rapports. Admin peut créer/modifier/supprimer les rapports. |
| Statistiques | Admin → Medical Network → Overview. Choisir une année et le mode (tous/en cabinet/en ligne). Totaux, statuts, rapports et graphe mensuel utilisent la même période. Les professionnels sont classés par nombre de RDV, pas par avis. Export CSV : uniquement agrégats (aucun nom de patient ni détail clinique). |
| Traçabilité | Admin → Activity → Activity log. Voir les événements M2 après réservation, modification, annulation, changement de statut, création/modification/suppression de rapport, blocage de journée, localisation ou export. Les logs ne contiennent pas le motif/diagnostic/traitement. |
| Carte et visioconférence | Conservées : Leaflet/OSM et Jitsi. Internet nécessaire. La salle n'est ouverte qu'aux deux comptes liés au rendez-vous en ligne confirmé, de 10 min avant à 40 min après le début. C'est une intégration de démonstration et non une garantie de confidentialité clinique. |

## Nouveau métier avancé : Voice-to-Consultation (Python + IA locale)

### Une fois sur le PC de la démonstration

- Installer Python 3.11 64 bits si nécessaire (le lanceur utilise `py -3.11`).
- Vérifier que PHP cURL est actif dans XAMPP, ainsi que mbstring. Autoriser un upload de 8 Mo (post_max_size >= 10M, upload_max_filesize >= 8M). Redémarrer Apache après modification de php.ini uniquement si nécessaire.
- Double-cliquer sur `voice_service/start_voice.bat`. Le premier lancement nécessite Internet pour installer les dépendances et télécharger les poids du modèle Whisper multilingue base. Attendre le message « Khotwa Voice prêt sur 127.0.0.1:8765 ». Garder la fenêtre Python ouverte.
- Le port 8765 est local au PC, il n'est pas destiné à être publié sur Internet. Flask + Waitress + faster-whisper CPU, token local généré automatiquement, fichiers temporaires effacés. Le service n'envoie pas l'audio vers un fournisseur cloud.
- Démontrer dans Chrome/Edge sur `localhost` avec un micro autorisé. Ne pas enregistrer un vrai patient : utiliser uniquement un texte fictif.

### Démonstration

1. Connexion avec un professionnel **validé**, disposant d'un rendez-vous terminé. Ne pas changer un rendez-vous futur en terminé : la règle métier l'interdit.
2. My consultations → New report → sélectionner le rendez-vous.
3. Ouvrir Voice-to-Consultation, vérifier Service ready, sélectionner le champ et la langue (FR/EN/AR), confirmer la dictée autorisée.
4. Record → dicter par exemple « Ceci est un exemple fictif de motif de suivi pour la démonstration » → Stop.
5. Le navigateur envoie un fichier audio temporaire à PHP; PHP valide rôle, rendez-vous, consentement et CSRF puis transmet sur localhost au service Python. Whisper transcrit. Le texte n'est pas enregistré en base à cette étape.
6. Relire/corriger → Insert into field → compléter les autres champs manuellement → Save the report.
7. Le rapport enregistré apparaît dans My consultations et dans le Back Office. Si le service est arrêté, la saisie manuelle reste possible.
8. Limites : dictée courte (~90 s), 8 Mo, résultats à vérifier par le professionnel; l'IA ne pose pas de diagnostic et ne propose pas de traitement. La précision notamment sur dialectes et termes médicaux doit être vérifiée.

## Contrôles effectués dans le workspace de préparation

- 41 fichiers JavaScript sous js/ : syntaxe Node OK.
- Syntaxe Python de voice_service/server.py : analyse AST OK.
- tests/m2_front_unit.cjs : tests unitaires avec DOM/réseau simulés (validation formulaire, rappels, congés, indisponibilité vocale).
- 215 routes PHP distinctes; contrôle des nouvelles routes et des fichiers référencés.
- Les fichiers de database/, assets/ et img/ sont inchangés par rapport au ZIP fourni.
- **Non exécutés en conditions réelles ici** : PHP/MySQL/XAMPP, rendu navigateur complet, téléchargements de modèles et reconnaissance d'une voix, salle Jitsi à deux appareils. Les anciens rapports E2E du ZIP sont historiques et ne constituent pas une validation de cette nouvelle version.
- Sur le PC XAMPP : double-cliquer sur `tests/m2_php_lint.bat`, puis effectuer le scénario ci-dessus avec des comptes/données fictifs. Si Node est installé, `node tests/m2_front_unit.cjs` refait les tests simulés.

## Restant / décisions conservées

- L'assistant conversationnel IA existant n'a pas été retravaillé ni activé. La dictée est indépendante.
- Les évaluations spécifiques aux professionnels ne font pas partie des entités existantes. Le classement n'est pas une mesure de qualité clinique.
- Politique de rôles préservée : le patient réserve et modifie sa demande; le pro change le statut; l'admin consulte, annule ou supprime les rendez-vous éligibles. Le CRUD des comptes et les autres modules restent ceux de l'équipe.
- La suppression des données liées à des rapports (FK RESTRICT) reste protégée par la base. Ne pas supprimer des rapports ou patients pour contourner cette contrainte sans décision d'équipe.
- Avant le dépôt final, intégrer ces changements dans la branche Git de l'équipe, vérifier les autres modules sur une machine commune, et faire un commit correspondant à la contribution M2.

## Complément — transmission à l'équipe
- Correction du routeur : le cas `medical_network` doit afficher l'annuaire pour le patient, sans redirection vers les rappels. La route distincte `my_appointments` conserve sa logique.
- La membre M2 a indiqué avoir réussi la dictée vocale sur sa machine XAMPP avec Python 3.11 et un rendez-vous de test terminé. L'intégration avec les futures modifications des autres membres reste à vérifier.
- Le dossier complet est une référence M2 basée sur le ZIP d'intégration initial ; il ne contient pas les nouveaux métiers des autres membres développés après ce point de départ. Utiliser le guide et le patch fournis à côté du dossier, sans remplacer aveuglément les fichiers communs.
