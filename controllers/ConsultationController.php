<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/ConsultationModel.php';
require_once __DIR__ . '/UserController.php';

class ConsultationController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function back(bool $admin = false): void
    {
        redirect($admin ? 'admin_consultations' : 'my_consultations');
    }

    private function validPost(bool $admin = false): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !UserController::checkCsrf()) {
            flash('error', 'Requête invalide ou jeton expiré.');
            $this->back($admin);
            return false;
        }
        return true;
    }

    public function index(bool $admin = false): void
    {
        UserController::requireRole($admin ? 'admin' : 'professional');
        $sql = "SELECT c.*, a.date_rdv, a.heure, a.motif AS appointment_motif,
                       p.username AS patient_name, d.username AS professional_name
                FROM consultations c
                JOIN appointments a ON a.id=c.appointment_id
                JOIN users p ON p.id=a.user_id
                JOIN users d ON d.id=a.professional_id";
        if (!$admin) $sql .= " WHERE a.professional_id=:professional_id";
        $sql .= " ORDER BY c.date_consultation DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($admin ? [] : ['professional_id'=>(int)$_SESSION['user_id']]);
        $consultations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        require __DIR__ . '/../views/' . ($admin ? 'backoffice/consultations/list.php' : 'frontoffice/medical-network/consultations.php');
    }

    public function form(bool $admin = false): void
    {
        UserController::requireRole($admin ? 'admin' : 'professional');
        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        $consultation = null;
        if ($id) {
            $sql = "SELECT c.*, a.user_id, a.professional_id FROM consultations c
                    JOIN appointments a ON a.id=c.appointment_id WHERE c.id=:id";
            $stmt=$this->db->prepare($sql); $stmt->execute(['id'=>$id]);
            $consultation=$stmt->fetch(PDO::FETCH_ASSOC);
            if (!$consultation || (!$admin && (int)$consultation['professional_id'] !== (int)$_SESSION['user_id'])) {
                http_response_code(404); exit('Consultation introuvable.');
            }
        }
        $sql = "SELECT a.id,a.date_rdv,a.heure,a.motif,u.username AS patient_name,d.username AS professional_name
                FROM appointments a JOIN users u ON u.id=a.user_id JOIN users d ON d.id=a.professional_id
                WHERE a.statut='termine'";
        if (!$admin) $sql .= " AND a.professional_id=:professional_id";
        $sql .= " ORDER BY a.date_rdv DESC,a.heure DESC";
        $stmt=$this->db->prepare($sql);
        $stmt->execute($admin ? [] : ['professional_id'=>(int)$_SESSION['user_id']]);
        $eligibleAppointments=$stmt->fetchAll(PDO::FETCH_ASSOC);
        require __DIR__ . '/../views/' . ($admin ? 'backoffice/consultations/form.php' : 'frontoffice/medical-network/consultation_form.php');
    }

    public function save(bool $admin = false): void
    {
        UserController::requireRole($admin ? 'admin' : 'professional');
        if (!$this->validPost($admin)) return;
        $id=(int)($_POST['id'] ?? 0);
        $appointmentId=filter_var($_POST['appointment_id'] ?? '', FILTER_VALIDATE_INT);
        $motif=trim((string)($_POST['motif'] ?? ''));
        $symptomes=trim((string)($_POST['symptomes'] ?? ''));
        $diagnostic=trim((string)($_POST['diagnostic'] ?? ''));
        $traitement=trim((string)($_POST['traitement'] ?? ''));
        $date=trim((string)($_POST['date_consultation'] ?? ''));
        $back=$admin ? 'admin_consultations' : 'my_consultations';

        $dt=DateTime::createFromFormat('!Y-m-d\TH:i', $date);
        if (!$appointmentId || !$dt || $dt->format('Y-m-d\TH:i') !== $date ||
            $motif==='' || mb_strlen($motif)>255 || $symptomes==='' ||
            $diagnostic==='' || $traitement==='' ||
            mb_strlen($symptomes)>10000 || mb_strlen($diagnostic)>10000 || mb_strlen($traitement)>10000) {
            flash('error','Vérifiez les champs obligatoires et les formats.');
            redirect($id ? ($admin?'admin_consultation_edit&id='.$id:'consultation_edit&id='.$id) : ($admin?'admin_consultation_new':'consultation_new'));
            return;
        }

        $sql="SELECT id,professional_id FROM appointments WHERE id=:id AND statut='termine'";
        if (!$admin) $sql.=" AND professional_id=:professional_id";
        $stmt=$this->db->prepare($sql);
        $params=['id'=>$appointmentId];
        if (!$admin) $params['professional_id']=(int)$_SESSION['user_id'];
        $stmt->execute($params);
        if (!$stmt->fetch()) { flash('error','Le rendez-vous doit être terminé et vous appartenir.'); $this->back($admin); return; }

        try {
            if ($id) {
                $sql="UPDATE consultations c JOIN appointments a ON a.id=c.appointment_id
                      SET c.appointment_id=:appointment_id,c.motif=:motif,c.symptomes=:symptomes,
                          c.diagnostic=:diagnostic,c.traitement=:traitement,c.date_consultation=:date
                      WHERE c.id=:id";
                if (!$admin) $sql.=" AND a.professional_id=:professional_id";
                $st=$this->db->prepare($sql);
                $params=['appointment_id'=>$appointmentId,'motif'=>$motif,'symptomes'=>$symptomes,'diagnostic'=>$diagnostic,'traitement'=>$traitement,'date'=>$dt->format('Y-m-d H:i:s'),'id'=>$id];
                if (!$admin) $params['professional_id']=(int)$_SESSION['user_id'];
                $st->execute($params);
            } else {
                $st=$this->db->prepare("INSERT INTO consultations(appointment_id,motif,symptomes,diagnostic,traitement,date_consultation) VALUES(:a,:m,:s,:d,:t,:date)");
                $st->execute(['a'=>$appointmentId,'m'=>$motif,'s'=>$symptomes,'d'=>$diagnostic,'t'=>$traitement,'date'=>$dt->format('Y-m-d H:i:s')]);
            }
            flash('success','Compte rendu enregistré.');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            flash('error', $e->getCode()==='23000' ? 'Une consultation existe déjà pour ce rendez-vous.' : 'Enregistrement impossible.');
        }
        $this->back($admin);
    }

    public function delete(bool $admin = false): void
    {
        UserController::requireRole($admin ? 'admin' : 'professional');
        if (!$this->validPost($admin)) return;
        $id=filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        if (!$id) { flash('error','Identifiant invalide.'); $this->back($admin); return; }
        $sql="DELETE c FROM consultations c JOIN appointments a ON a.id=c.appointment_id WHERE c.id=:id";
        if (!$admin) $sql.=" AND a.professional_id=:professional_id";
        $st=$this->db->prepare($sql);
        $params=['id'=>$id];
        if (!$admin) $params['professional_id']=(int)$_SESSION['user_id'];
        $st->execute($params);
        flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Consultation supprimée.' : 'Suppression impossible.');
        $this->back($admin);
    }
}
