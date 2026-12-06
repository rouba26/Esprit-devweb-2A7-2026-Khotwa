<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/UserController.php';

class AppointmentController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function getProfessionals(): array
    {
        $sql = "SELECT id, username, specialite, ville,
                       description, photo,
                       horaire_debut, horaire_fin
                FROM users
                WHERE role = 'professional'
                AND valide = 1
                AND actif = 1
                ORDER BY username ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findProfessional(int $id): ?array
    {
        $sql = "SELECT id, username, specialite, ville,
                       description, photo,
                       horaire_debut, horaire_fin
                FROM users
                WHERE id = :id
                AND role = 'professional'
                AND valide = 1
                AND actif = 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function getMyAppointments(): array
    {
        UserController::requireRole('user');

        $sql = "SELECT a.*,
                       u.username AS professional_name,
                       u.specialite,
                       u.ville
                FROM appointments a
                INNER JOIN users u
                    ON a.professional_id = u.id
                WHERE a.user_id = :user_id
                ORDER BY a.date_rdv DESC, a.heure DESC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'user_id' => (int) $_SESSION['user_id']
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function isSlotAvailable(
        int $professionalId,
        string $date,
        string $heure
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM appointments
                WHERE professional_id = :professional_id
                AND date_rdv = :date_rdv
                AND heure = :heure
                AND statut IN ('en_attente', 'confirme')";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'professional_id' => $professionalId,
            'date_rdv' => $date,
            'heure' => $heure
        ]);

        return (int) $stmt->fetchColumn() === 0;
    }
    public function createAppointment(): void
    {
        UserController::requireRole('user');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('medical_network');
            return;
        }

        if (!UserController::checkCsrf()) {
            flash('error', 'Jeton de sécurité invalide.');
            redirect('medical_network');
            return;
        }

        $userId = (int) $_SESSION['user_id'];

        $professionalId = filter_var(
            $_POST['professional_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $date = trim((string) ($_POST['date_rdv'] ?? ''));
        $heure = trim((string) ($_POST['heure'] ?? ''));
        $motif = trim((string) ($_POST['motif'] ?? ''));
        $mode = $_POST['mode'] ?? '';

        $errors = [];

        if (!$professionalId || $professionalId < 1) {
            $errors[] = 'Professionnel invalide.';
        }

        $dateObj = DateTime::createFromFormat('!Y-m-d', $date);

        if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
            $errors[] = 'Date invalide.';
        }

        if (!preg_match('/^(?:[01]\d|2[0-3]):(?:00|30)$/D', $heure)) {
            $errors[] = 'Créneau horaire invalide.';
        }

        if (!in_array($mode, ['presentiel', 'en_ligne'], true)) {
            $errors[] = 'Mode de consultation invalide.';
        }

        if (mb_strlen($motif) > 500) {
            $errors[] = 'Le motif ne doit pas dépasser 500 caractères.';
        }

        if (!$errors) {
            $rdv = new DateTime($date . ' ' . $heure);

            if ($rdv <= new DateTime()) {
                $errors[] = 'Le rendez-vous doit être dans le futur.';
            }
        }

        if ($errors) {
            flash('error', implode(' ', $errors));
            redirect('medical_network');
            return;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT id, horaire_debut, horaire_fin
                 FROM users
                 WHERE id = :id
                 AND role = 'professional'
                 AND valide = 1
                 AND actif = 1
                 FOR UPDATE"
            );

            $stmt->execute(['id' => $professionalId]);

            $professional = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$professional) {
                throw new DomainException(
                    'Professionnel indisponible.'
                );
            }

            $off = $this->db->prepare('SELECT 1 FROM medical_days_off WHERE professional_id=? AND day_off=?');
            $off->execute([$professionalId,$date]);
            if ($off->fetchColumn()) throw new DomainException('Le professionnel est absent ce jour.');

            $debut = new DateTime(
                $date . ' ' . $professional['horaire_debut']
            );

            $fin = new DateTime(
                $date . ' ' . $professional['horaire_fin']
            );

            $finRdv = (clone $rdv)->modify('+30 minutes');

            if ($rdv < $debut || $finRdv > $fin) {
                throw new DomainException(
                    'Créneau en dehors des horaires du professionnel.'
                );
            }

            if (!$this->isSlotAvailable(
                $professionalId,
                $date,
                $heure
            )) {
                throw new DomainException(
                    'Ce créneau est déjà réservé.'
                );
            }

            $appointment = new AppointmentModel();

            $appointment->setUserId($userId);
            $appointment->setProfessionalId($professionalId);
            $appointment->setDateRdv($date);
            $appointment->setHeure($heure);
            $appointment->setMotif($motif);
            $appointment->setMode($mode);
            $appointment->setStatut('en_attente');

            $stmt = $this->db->prepare(
                "INSERT INTO appointments
                (user_id, professional_id, date_rdv,
                 heure, motif, mode, statut)
                VALUES
                (:user_id, :professional_id, :date_rdv,
                 :heure, :motif, :mode, :statut)"
            );

            $stmt->execute([
                'user_id' => $appointment->getUserId(),
                'professional_id' => $appointment->getProfessionalId(),
                'date_rdv' => $appointment->getDateRdv(),
                'heure' => $appointment->getHeure(),
                'motif' => $appointment->getMotif(),
                'mode' => $appointment->getMode(),
                'statut' => $appointment->getStatut()
            ]);

            $this->db->commit();

            flash('success', 'Rendez-vous réservé avec succès.');

        } catch (DomainException $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            flash('error', $e->getMessage());

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            flash('error', 'Impossible de réserver le rendez-vous.');
        }

        redirect('medical_network');
    }
    public function updateAppointment(): void
    {
        UserController::requireRole('user');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !UserController::checkCsrf()) {
            flash('error', 'Requête invalide.');
            redirect('my_appointments');
            return;
        }

        $id = filter_var(
            $_POST['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $userId = (int) $_SESSION['user_id'];

        $date = is_string($_POST['date_rdv'] ?? null)
            ? trim($_POST['date_rdv']) : '';

        $heure = is_string($_POST['heure'] ?? null)
            ? trim($_POST['heure']) : '';

        $motif = is_string($_POST['motif'] ?? null)
            ? trim($_POST['motif']) : '';

        $mode = $_POST['mode'] ?? '';

        $dateObj = DateTime::createFromFormat('!Y-m-d', $date);

        if (!$id || $id < 1
            || !$dateObj
            || $dateObj->format('Y-m-d') !== $date
            || !preg_match('/^(?:[01]\d|2[0-3]):(?:00|30)$/D', $heure)
            || !in_array($mode, ['presentiel', 'en_ligne'], true)
            || mb_strlen($motif) > 500) {

            flash('error', 'Veuillez vérifier les informations saisies.');
            redirect('my_appointments');
            return;
        }

        $newRdv = new DateTime($date . ' ' . $heure);

        if ($newRdv <= new DateTime()) {
            flash('error', 'La date doit être dans le futur.');
            redirect('my_appointments');
            return;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT professional_id
                 FROM appointments
                 WHERE id = :id
                 AND user_id = :user_id"
            );

            $stmt->execute([
                'id' => $id,
                'user_id' => $userId
            ]);

            $professionalId = $stmt->fetchColumn();

            if (!$professionalId) {
                throw new DomainException(
                    'Rendez-vous introuvable.'
                );
            }

            $stmt = $this->db->prepare(
                "SELECT id, horaire_debut, horaire_fin
                 FROM users
                 WHERE id = :id
                 AND role = 'professional'
                 AND actif = 1
                 AND valide = 1
                 FOR UPDATE"
            );

            $stmt->execute([
                'id' => $professionalId
            ]);

            $professional = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$professional) {
                throw new DomainException(
                    'Professionnel indisponible.'
                );
            }

            $stmt = $this->db->prepare(
                "SELECT *
                 FROM appointments
                 WHERE id = :id
                 AND user_id = :user_id
                 FOR UPDATE"
            );

            $stmt->execute([
                'id' => $id,
                'user_id' => $userId
            ]);

            $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$appointment
                || $appointment['statut'] !== 'en_attente') {
                throw new DomainException(
                    'Ce rendez-vous ne peut pas être modifié.'
                );
            }

            $oldRdv = new DateTime(
                $appointment['date_rdv'] . ' ' .
                $appointment['heure']
            );

            $limit = new DateTime('+24 hours');

            if ($oldRdv < $limit) {
                throw new DomainException(
                    'Modification impossible moins de 24 heures avant le rendez-vous.'
                );
            }

            $off = $this->db->prepare('SELECT 1 FROM medical_days_off WHERE professional_id=? AND day_off=?');
            $off->execute([$professionalId,$date]);
            if ($off->fetchColumn()) throw new DomainException('Le professionnel est absent ce jour.');

            $debut = new DateTime(
                $date . ' ' . $professional['horaire_debut']
            );

            $fin = new DateTime(
                $date . ' ' . $professional['horaire_fin']
            );

            $finRdv = (clone $newRdv)->modify('+30 minutes');

            if ($newRdv < $debut || $finRdv > $fin) {
                throw new DomainException(
                    'Créneau en dehors des horaires du professionnel.'
                );
            }

            $stmt = $this->db->prepare(
                "SELECT id
                 FROM appointments
                 WHERE professional_id = :professional_id
                 AND date_rdv = :date_rdv
                 AND heure = :heure
                 AND id != :id
                 AND statut IN ('en_attente', 'confirme')
                 FOR UPDATE"
            );

            $stmt->execute([
                'professional_id' => $professionalId,
                'date_rdv' => $date,
                'heure' => $heure,
                'id' => $id
            ]);

            if ($stmt->fetchColumn()) {
                throw new DomainException(
                    'Ce créneau est déjà réservé.'
                );
            }

            $stmt = $this->db->prepare(
                "UPDATE appointments
                 SET date_rdv = :date_rdv,
                     heure = :heure,
                     motif = :motif,
                     mode = :mode,
                     meeting_url = NULL
                 WHERE id = :id
                 AND user_id = :user_id"
            );

            $stmt->execute([
                'date_rdv' => $date,
                'heure' => $heure,
                'motif' => $motif,
                'mode' => $mode,
                'id' => $id,
                'user_id' => $userId
            ]);

            $this->db->commit();

            flash('success', 'Rendez-vous modifié avec succès.');

        } catch (DomainException $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            flash('error', $e->getMessage());

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            flash('error', 'Impossible de modifier le rendez-vous.');
        }

        redirect('my_appointments');
    }    public function cancelAppointment(): void
    {
        UserController::requireRole('user');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !UserController::checkCsrf()) {
            flash('error', 'Requête invalide.');
            redirect('my_appointments');
            return;
        }

        $id = filter_var(
            $_POST['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $userId = (int) $_SESSION['user_id'];

        if (!$id || $id < 1) {
            flash('error', 'Identifiant invalide.');
            redirect('my_appointments');
            return;
        }

        $stmt = $this->db->prepare(
            "UPDATE appointments
             SET statut = 'annule',
                 meeting_url = NULL
             WHERE id = :id
             AND user_id = :user_id
             AND statut IN ('en_attente', 'confirme')
             AND TIMESTAMP(date_rdv, heure) > :now"
        );

        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
            'now' => date('Y-m-d H:i:s')
        ]);

        if ($stmt->rowCount() > 0) {
            flash('success', 'Rendez-vous annulé avec succès.');
        } else {
            flash('error', 'Ce rendez-vous ne peut pas être annulé.');
        }

        redirect('my_appointments');
    }    public function deleteAppointment(): void
    {
        UserController::requireRole('user');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !UserController::checkCsrf()) {
            flash('error', 'Requête invalide.');
            redirect('my_appointments');
            return;
        }

        $id = filter_var(
            $_POST['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $userId = (int) $_SESSION['user_id'];

        if (!$id || $id < 1) {
            flash('error', 'Identifiant invalide.');
            redirect('my_appointments');
            return;
        }

        $stmt = $this->db->prepare(
            "DELETE FROM appointments
             WHERE id = :id
             AND user_id = :user_id
             AND statut IN ('annule', 'refuse')"
        );

        $stmt->execute([
            'id' => $id,
            'user_id' => $userId
        ]);

        if ($stmt->rowCount() > 0) {
            flash('success', 'Rendez-vous supprimé avec succès.');
        } else {
            flash('error', 'Suppression non autorisée.');
        }

        redirect('my_appointments');
    }
    public function getProfessionalAppointments(): array
    {
        UserController::requireRole('professional');

        $sql = "SELECT a.*,
                       u.username AS patient_name
                FROM appointments a
                INNER JOIN users u
                    ON a.user_id = u.id
                WHERE a.professional_id = :professional_id
                ORDER BY a.date_rdv ASC, a.heure ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'professional_id' => (int) $_SESSION['user_id']
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }    public function updateAppointmentStatus(): void
    {
        UserController::requireRole('professional');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !UserController::checkCsrf()) {
            flash('error', 'Requête invalide.');
            redirect('professional_appointments');
            return;
        }

        $id = filter_var(
            $_POST['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $statut = $_POST['statut'] ?? '';

        $professionalId = (int) $_SESSION['user_id'];

        if (!$id || $id < 1
            || !in_array(
                $statut,
                ['confirme', 'refuse', 'termine'],
                true
            )) {
            flash('error', 'Informations invalides.');
            redirect('professional_appointments');
            return;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT id FROM users
                 WHERE id = :id
                 AND role = 'professional'
                 AND actif = 1
                 AND valide = 1
                 FOR UPDATE"
            );

            $stmt->execute([
                'id' => $professionalId
            ]);

            if (!$stmt->fetchColumn()) {
                throw new DomainException(
                    'Compte professionnel indisponible.'
                );
            }

            $stmt = $this->db->prepare(
                "SELECT *
                 FROM appointments
                 WHERE id = :id
                 AND professional_id = :professional_id
                 FOR UPDATE"
            );

            $stmt->execute([
                'id' => $id,
                'professional_id' => $professionalId
            ]);

            $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$appointment) {
                throw new DomainException(
                    'Rendez-vous introuvable.'
                );
            }

            $transitions = [
                'en_attente' => ['confirme', 'refuse'],
                'confirme' => ['termine'],
                'refuse' => [],
                'annule' => [],
                'termine' => []
            ];

            if (!in_array(
                $statut,
                $transitions[$appointment['statut']] ?? [],
                true
            )) {
                throw new DomainException(
                    'Changement de statut non autorisé.'
                );
            }

            $rdv = new DateTime(
                $appointment['date_rdv'] . ' ' .
                $appointment['heure']
            );

            $now = new DateTime();

            if ($statut === 'confirme' && $rdv <= $now) {
                throw new DomainException(
                    'Impossible de confirmer un rendez-vous passé.'
                );
            }

            $finRdv = (clone $rdv)->modify('+30 minutes');

            if ($statut === 'termine' && $finRdv > $now) {
                throw new DomainException(
                    'La consultation ne peut pas encore être terminée.'
                );
            }

            $stmt = $this->db->prepare(
                "UPDATE appointments
                 SET statut = :statut, meeting_url = :meeting_url
                 WHERE id = :id
                 AND professional_id = :professional_id"
            );

            $stmt->execute([
                'statut' => $statut,
                'meeting_url' => $statut === 'confirme' && $appointment['mode'] === 'en_ligne' ? 'https://meet.jit.si/Khotwa-' . bin2hex(random_bytes(24)) : null,
                'id' => $id,
                'professional_id' => $professionalId
            ]);

            $this->db->commit();

            flash('success', 'Statut modifié avec succès.');

        } catch (DomainException $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            flash('error', $e->getMessage());

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            flash('error', 'Impossible de modifier le statut.');
        }

        redirect('professional_appointments');
    }    public function getProfessionalAgenda(): array
    {
        UserController::requireRole('professional');

        $sql = "SELECT a.id,
                       a.date_rdv,
                       a.heure,
                       a.mode,
                       a.statut,
                       u.username AS patient_name
                FROM appointments a
                INNER JOIN users u
                    ON a.user_id = u.id
                WHERE a.professional_id = :professional_id
                AND a.statut = 'confirme'
                ORDER BY a.date_rdv ASC, a.heure ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'professional_id' => (int) $_SESSION['user_id']
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getAdminAppointments(): array
    {
        UserController::requireRole('admin');

        $search = is_string($_GET['search'] ?? null)
            ? trim($_GET['search']) : '';

        $statut = $_GET['statut'] ?? '';
        $mode = $_GET['mode'] ?? '';

        $sql = "SELECT a.id,
                       a.date_rdv,
                       a.heure,
                       a.mode,
                       a.statut,
                       a.created_at,
                       p.username AS patient_name,
                       u.username AS professional_name,
                       u.specialite
                FROM appointments a
                INNER JOIN users p ON a.user_id = p.id
                INNER JOIN users u ON a.professional_id = u.id
                WHERE 1 = 1";

        $params = [];

        if ($search !== '') {
            $sql .= " AND (
                p.username LIKE :patient
                OR u.username LIKE :professional
                OR u.specialite LIKE :specialite
            )";

            $params['patient'] = '%' . $search . '%';
            $params['professional'] = '%' . $search . '%';
            $params['specialite'] = '%' . $search . '%';
        }

        if (in_array($statut, [
            'en_attente',
            'confirme',
            'refuse',
            'annule',
            'termine'
        ], true)) {
            $sql .= " AND a.statut = :statut";
            $params['statut'] = $statut;
        }

        if (in_array($mode, [
            'presentiel',
            'en_ligne'
        ], true)) {
            $sql .= " AND a.mode = :mode";
            $params['mode'] = $mode;
        }

        $sql .= " ORDER BY a.date_rdv DESC, a.heure DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }    public function adminCancelAppointment(): void
    {
        UserController::requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !UserController::checkCsrf()) {
            flash('error', 'Requête invalide.');
            redirect('admin_appointments');
            return;
        }

        $id = filter_var(
            $_POST['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            flash('error', 'Identifiant invalide.');
            redirect('admin_appointments');
            return;
        }

        $stmt = $this->db->prepare(
            "UPDATE appointments
             SET statut = 'annule',
                 meeting_url = NULL
             WHERE id = :id
             AND statut IN ('en_attente', 'confirme')
             AND TIMESTAMP(date_rdv, heure) > :now"
        );

        $stmt->execute([
            'id' => $id,
            'now' => date('Y-m-d H:i:s')
        ]);

        if ($stmt->rowCount() > 0) {
            flash('success', 'Rendez-vous annulé.');
        } else {
            flash('error', 'Annulation impossible.');
        }

        redirect('admin_appointments');
    }    public function adminDeleteAppointment(): void
    {
        UserController::requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !UserController::checkCsrf()) {
            flash('error', 'Requête invalide.');
            redirect('admin_appointments');
            return;
        }

        $id = filter_var(
            $_POST['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            flash('error', 'Identifiant invalide.');
            redirect('admin_appointments');
            return;
        }

        $stmt = $this->db->prepare(
            "DELETE FROM appointments
             WHERE id = :id
             AND statut IN ('annule', 'refuse')"
        );

        $stmt->execute(['id' => $id]);

        if ($stmt->rowCount() > 0) {
            flash('success', 'Rendez-vous supprimé.');
        } else {
            flash('error', 'Suppression non autorisée.');
        }

        redirect('admin_appointments');
    }    public function getAppointmentStats(): array
    {
        UserController::requireRole('admin');

        $sql = "SELECT
                    COUNT(*) AS total,
                    COUNT(CASE WHEN statut = 'en_attente'
                        THEN 1 END) AS en_attente,
                    COUNT(CASE WHEN statut = 'confirme'
                        THEN 1 END) AS confirme,
                    COUNT(CASE WHEN statut = 'refuse'
                        THEN 1 END) AS refuse,
                    COUNT(CASE WHEN statut = 'annule'
                        THEN 1 END) AS annule,
                    COUNT(CASE WHEN statut = 'termine'
                        THEN 1 END) AS termine,
                    COUNT(CASE WHEN mode = 'presentiel'
                        THEN 1 END) AS presentiel,
                    COUNT(CASE WHEN mode = 'en_ligne'
                        THEN 1 END) AS en_ligne
                FROM appointments";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        $total = (int) $stats['total'];

        $stats['taux_annulation'] = $total > 0
            ? round(($stats['annule'] / $total) * 100, 2)
            : 0;

        $stats['taux_completion'] = $total > 0
            ? round(($stats['termine'] / $total) * 100, 2)
            : 0;

        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
             FROM users
             WHERE role = 'professional'
             AND actif = 1
             AND valide = 1"
        );

        $stmt->execute();

        $stats['professionnels'] = (int) $stmt->fetchColumn();

        $stats['note_moyenne'] = 0; // Les avis ne font pas partie du périmètre M2.

        $stmt->execute();

        $stats['satisfaction'] = round(
            (float) $stmt->fetchColumn(),
            2
        );

        return $stats;
    }    public function getMonthlyStats(): array
    {
        UserController::requireRole('admin');

        $sql = "SELECT
                    DATE_FORMAT(date_rdv, '%Y-%m') AS mois,
                    COUNT(*) AS total,
                    COUNT(CASE WHEN statut = 'termine'
                        THEN 1 END) AS termine,
                    COUNT(CASE WHEN statut = 'annule'
                        THEN 1 END) AS annule
                FROM appointments
                WHERE date_rdv >= :debut
                AND date_rdv < :fin
                GROUP BY DATE_FORMAT(date_rdv, '%Y-%m')
                ORDER BY mois ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'debut' => date('Y-01-01'),
            'fin' => ((int) date('Y') + 1) . '-01-01'
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
 
