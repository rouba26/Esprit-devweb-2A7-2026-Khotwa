# Écoutant Qwen 2.5 (module M1) sous Windows

## Ce qu'il faut
- Docker Desktop (avec WSL 2), XAMPP, environ 10 Go libres, 8 Go de RAM au minimum.

## Installation
1. Installer Docker Desktop : https://www.docker.com/products/docker-desktop/ puis redémarrer et l'ouvrir (attendre « Engine running »).
2. Fermer l'ancienne fenêtre Python (uvicorn) : elle utilise le même port 8001.
3. Démarrer Apache et MySQL dans XAMPP.
4. Ouvrir le dossier du projet dans C:\xampp\htdocs, taper `cmd` dans la barre d'adresse, Entrée.
5. Lancer : `docker compose up -d --build`
6. Suivre le téléchargement du modèle : `docker compose logs -f model` (attendre « success », puis Ctrl+C).
7. Ouvrir le site, se connecter comme membre, Smart Orientation > « Parler avec l'écoutant ».

## Carte graphique NVIDIA (réponses beaucoup plus rapides)
Vérifier avec `nvidia-smi`, puis :
`docker compose -f docker-compose.yml -f docker-compose.gpu.yml up -d --build`

## PC peu puissant
Créer un fichier `.env` à côté de docker-compose.yml avec la ligne `QWEN_MODEL=qwen2.5:1.5b`, puis relancer la commande du point 5.

## Commandes utiles
- État : `docker compose ps`
- Modèles installés : `docker compose exec ollama ollama list`
- Erreurs : `docker compose logs ai` et `docker compose logs ollama`
- Arrêt : `docker compose down`

## Problèmes fréquents
- « port is already allocated » : une fenêtre uvicorn est encore ouverte.
- « L'écoutant ne peut pas répondre » : modèle pas encore téléchargé, conteneur arrêté, ou première réponse trop lente (réessayer).
- `403` dans `docker compose logs ai` : Docker n'a pas été lancé depuis le même dossier que celui servi par XAMPP.

## Limites
L'écoutant n'est pas un psychiatre. Ses réponses (surtout en arabe et en tunisien) peuvent être fausses ou maladroites ; les tester avec des exemples inventés et les faire relire avant toute utilisation réelle.
