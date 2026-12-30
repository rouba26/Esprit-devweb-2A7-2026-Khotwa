# Khotwa M2 – plan de validation

## Entités principales
- `appointments` : réservation et suivi des rendez-vous.
- `consultations` : compte rendu rattaché à un rendez-vous terminé.
- Jointure : `consultations.appointment_id` -> `appointments.id` (UNIQUE, relation 1 vers 0..1).

## CRUD
- Front Office professionnel : `my_consultations`, `consultation_new`, `consultation_edit`, `consultation_save`, `consultation_delete`.
- Back Office administrateur : `admin_consultations`, `admin_consultation_new`, `admin_consultation_edit`, `admin_consultation_save`, `admin_consultation_delete`.
- Patient : réservation, consultation de ses rendez-vous, annulation autorisée selon le statut et les règles existantes.
- Le professionnel confirme/refuse les demandes et termine les rendez-vous.

## Validation / règles métiers
- CSRF requis pour les actions POST.
- Validation PHP côté serveur des champs de compte rendu.
- Consultation autorisée uniquement pour un rendez-vous `termine`.
- Le professionnel ne peut gérer que les rendez-vous de son compte.
- Une seule consultation par rendez-vous grâce à UNIQUE(appointment_id).
- Les formulaires utilisent les contrôles HTML requis (`required`, `maxlength`, `datetime-local`).

## Exigences techniques de l'enseignante
MVC, POO, PDO, jointure SQL, Front Office + Back Office, validation JavaScript/PHP, règles métiers, Git et Project Board restent à démontrer et tester pendant la validation.
