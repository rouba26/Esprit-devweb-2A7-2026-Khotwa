# M3 – AZIZ | RECOVERY JOURNEY — Progress Dashboard

- **Module :** M3 – Recovery Journey (« Mon parcours »)
- **Responsable :** Aziz (`azizfarhani9404-commits`)
- **Branche GitHub :** `aziz`
- **Dernière mise à jour :** 2026-12-29

---

## Tableau de suivi général

| Catégorie | Total | Done | In Progress | Todo |
|---|---:|---:|---:|---:|
| Recovery Goals Management | 3 | 2 | 0 | 1 |
| Progress Tracking | 3 | 2 | 0 | 1 |
| AI Recovery Assistant | 3 | 1 | 0 | 2 |
| AI Progress Analysis | 3 | 2 | 0 | 1 |
| Smart Recommendations | 3 | 2 | 0 | 1 |
| Recovery Roadmap | 2 | 1 | 0 | 1 |
| Mood Tracking | 2 | 1 | 0 | 1 |
| Gamification & Achievements | 3 | 2 | 0 | 1 |
| Advanced Analytics Dashboard | 3 | 2 | 0 | 1 |
| Recovery Reports | 2 | 1 | 0 | 1 |
| Front Office | 5 | 3 | 0 | 2 |
| Back Office | 4 | 3 | 0 | 1 |
| Database & SQL | 4 | 3 | 0 | 1 |
| Security & Validation | 3 | 2 | 0 | 1 |
| Testing & Integration | 5 | 1 | 0 | 4 |
| **TOTAL** | **48** | **28** | **0** | **20** |

---

## Pourcentage de progression M3

- **Tâches terminées (Done) :** `28 / 48` = **58.3 %**
- **Tâches en cours (In Progress) :** `0 / 48` = **0.0 %**
- **Tâches restantes (Todo) :** `20 / 48` = **41.7 %**

> Calcul exact basé uniquement sur les tâches recensées dans [M3_AZIZ_DONE.md](M3_AZIZ_DONE.md) (`M3-DONE-001` à `M3-DONE-028`) et [M3_AZIZ_TODO.md](M3_AZIZ_TODO.md) (`M3-TODO-001` à `M3-TODO-020`).  
> Les tâches nécessitant une exécution réelle sur MySQL/XAMPP, navigateur ou service Python local restent volontairement en `TODO` tant qu'elles n'ont pas été exécutées et prouvées.

---

## Tâches prioritaires restantes

### Critical
- **`M3-TODO-015`** — Test d'import SQL sur base MySQL vierge (XAMPP) et vérification d'idempotence des migrations M3.
- **`M3-TODO-016`** — Test de sécurité croisée en conditions réelles (CSRF, 403, isolation inter-utilisateurs).
- **`M3-TODO-019`** — Vérification point par point avec le document officiel `Validation_finale.pdf`.

### High
- **`M3-TODO-001`** — Validation fonctionnelle de la synchronisation `goals` ↔ `journey_steps`.
- **`M3-TODO-002`** — Vérification end-to-end du suivi quotidien et anti-doublon (`uq_mark_slot`).
- **`M3-TODO-003`** — Validation bout en bout du service Python `ai_service` (port `8001`).
- **`M3-TODO-008`** — Contrôle fonctionnel de la saisie d'humeur et des jours difficiles.
- **`M3-TODO-010`** — Vérification interactive des graphiques et simulations du *Recovery Lab*.
- **`M3-TODO-012`** — Vérification visuelle Arabe (RTL) et responsive mobile (375 px).
- **`M3-TODO-014`** — Test complet du Back Office M3 sur XAMPP (seuil d'anonymat & CRUD).
- **`M3-TODO-017`** — Création d'une suite de tests automatisés dédiée à M3.

---

## Problèmes bloquants actuels

1. **Document de référence `Validation_finale.pdf` manquant** : non présent dans le dossier local ni dans le dépôt GitHub, bloquant la vérification mot à mot de `M3-TODO-019`.
2. **MySQL / XAMPP inaccessible dans l'environnement automatisé** : l'import SQL sur base vierge (`M3-TODO-015`) et les tests E2E navigateur (`M3-TODO-001`, `002`, `008`, `010`, `012`, `014`, `016`) doivent être exécutés localement sur XAMPP.
3. **Service Python `ai_service` non démarré localement** : la validation réelle de `LocalAiClient` vers `http://127.0.0.1:8001` (`M3-TODO-003`) nécessite un `.venv` Python local propre.

---

## Liens rapides

- 📋 [M3_AZIZ_TODO.md](M3_AZIZ_TODO.md) — Toutes les tâches restantes
- ✅ [M3_AZIZ_DONE.md](M3_AZIZ_DONE.md) — Toutes les réalisations vérifiées
- 📘 [M3_RECOVERY_JOURNEY.md](../M3_RECOVERY_JOURNEY.md) — Documentation technique complète M3
