<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/ConsultationModel.php';
require_once __DIR__ . '/UserController.php';
require_once __DIR__ . '/MedicalAudit.php';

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
            flash('error', 'Invalid request or expired token.');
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
        if (!$id && in_array($_GET['action'] ?? '', ['admin_consultation_edit','consultation_edit'], true)) { flash('error', 'Choose the report to edit.'); $this->back($admin); return; }
        if ($id) {
            $sql = "SELECT c.*, a.user_id, a.professional_id FROM consultations c
                    JOIN appointments a ON a.id=c.appointment_id WHERE c.id=:id";
            $stmt=$this->db->prepare($sql); $stmt->execute(['id'=>$id]);
            $consultation=$stmt->fetch(PDO::FETCH_ASSOC);
            if (!$consultation || (!$admin && (int)$consultation['professional_id'] !== (int)$_SESSION['user_id'])) {
                if ($admin) { flash('error', 'Report not found.'); $this->back(true); return; }
                http_response_code(404); exit('Consultation not found.');
            }
        }
        $sql = "SELECT a.id,a.date_rdv,a.heure,a.motif,u.username AS patient_name,d.username AS professional_name
                FROM appointments a JOIN users u ON u.id=a.user_id JOIN users d ON d.id=a.professional_id
                WHERE a.statut='termine'";
        $params = [];
        if (!$admin) { $sql .= " AND a.professional_id=:professional_id"; $params['professional_id'] = (int)$_SESSION['user_id']; }
        if ($consultation) { $sql .= " AND a.id=:appointment"; $params['appointment'] = (int)$consultation['appointment_id']; }
        else { $sql .= " AND NOT EXISTS (SELECT 1 FROM consultations c WHERE c.appointment_id=a.id)"; }
        $sql .= " ORDER BY a.date_rdv DESC,a.heure DESC";
        $stmt=$this->db->prepare($sql);
        $stmt->execute($params);
        $eligibleAppointments=$stmt->fetchAll(PDO::FETCH_ASSOC);
        require __DIR__ . '/../views/' . ($admin ? 'backoffice/consultations/form.php' : 'frontoffice/medical-network/consultation_form.php');
    }

    public function save(bool $admin = false): void
    {
        UserController::requireRole($admin ? 'admin' : 'professional');
        if (!$this->validPost($admin)) return;
        $id=filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        if ($id === false || $id < 0) { flash('error','Invalid ID.'); $this->back($admin); return; }
        $appointmentId=filter_var($_POST['appointment_id'] ?? '', FILTER_VALIDATE_INT);
        $motif=trim(is_string($_POST['motif'] ?? null) ? $_POST['motif'] : '');
        $symptomes=trim(is_string($_POST['symptomes'] ?? null) ? $_POST['symptomes'] : '');
        $diagnostic=trim(is_string($_POST['diagnostic'] ?? null) ? $_POST['diagnostic'] : '');
        $traitement=trim(is_string($_POST['traitement'] ?? null) ? $_POST['traitement'] : '');
        $date=trim(is_string($_POST['date_consultation'] ?? null) ? $_POST['date_consultation'] : '');
        $back=$admin ? 'admin_consultations' : 'my_consultations';

        $dt=preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D',$date)?DateTime::createFromFormat('!Y-m-d\TH:i', $date):false;
        if (!$appointmentId || !$dt || $dt->format('Y-m-d\TH:i') !== $date ||
            $motif==='' || mb_strlen($motif)>255 || $symptomes==='' ||
            $diagnostic==='' || $traitement==='' ||
            mb_strlen($symptomes)>10000 || mb_strlen($diagnostic)>10000 || mb_strlen($traitement)>10000) {
            flash('error','Check the required fields and formats.');
            redirect($id ? ($admin?'admin_consultation_edit&id='.$id:'consultation_edit&id='.$id) : ($admin?'admin_consultation_new':'consultation_new'));
            return;
        }

        $sql="SELECT id,professional_id,date_rdv,heure FROM appointments WHERE id=:id AND statut='termine'";
        if (!$admin) $sql.=" AND professional_id=:professional_id";
        $stmt=$this->db->prepare($sql);
        $params=['id'=>$appointmentId];
        if (!$admin) $params['professional_id']=(int)$_SESSION['user_id'];
        $stmt->execute($params);
        $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$appointment) { flash('error','The appointment must be completed and belong to you.'); $this->back($admin); return; }
        if ($dt->getTimestamp() < strtotime($appointment['date_rdv'].' '.$appointment['heure']) || $dt->getTimestamp() > time()) {
            flash('error','The report date must be between the appointment and now.');
            redirect($id ? ($admin?'admin_consultation_edit&id='.$id:'consultation_edit&id='.$id) : ($admin?'admin_consultation_new':'consultation_new')); return;
        }
        if ($id) {
            $check = $this->db->prepare("SELECT c.appointment_id FROM consultations c JOIN appointments a ON a.id=c.appointment_id WHERE c.id=?".($admin?'':' AND a.professional_id=?'));
            $check->execute($admin ? [$id] : [$id,(int)$_SESSION['user_id']]);
            if ((int)$check->fetchColumn() !== $appointmentId) { flash('error','The linked appointment cannot be changed.'); $this->back($admin); return; }
        }

        try {
            if ($id) {
                $sql="UPDATE consultations c JOIN appointments a ON a.id=c.appointment_id
                      SET c.motif=:motif,c.symptomes=:symptomes,
                          c.diagnostic=:diagnostic,c.traitement=:traitement,c.date_consultation=:date
                      WHERE c.id=:id AND c.appointment_id=:appointment_id";
                if (!$admin) $sql.=" AND a.professional_id=:professional_id";
                $st=$this->db->prepare($sql);
                $params=['appointment_id'=>$appointmentId,'motif'=>$motif,'symptomes'=>$symptomes,'diagnostic'=>$diagnostic,'traitement'=>$traitement,'date'=>$dt->format('Y-m-d H:i:s'),'id'=>$id];
                if (!$admin) $params['professional_id']=(int)$_SESSION['user_id'];
                $st->execute($params);
            } else {
                $st=$this->db->prepare("INSERT INTO consultations(appointment_id,motif,symptomes,diagnostic,traitement,date_consultation) VALUES(:a,:m,:s,:d,:t,:date)");
                $st->execute(['a'=>$appointmentId,'m'=>$motif,'s'=>$symptomes,'d'=>$diagnostic,'t'=>$traitement,'date'=>$dt->format('Y-m-d H:i:s')]);
            }
            MedicalAudit::record($id ? 'M2_CONSULTATION_UPDATE' : 'M2_CONSULTATION_CREATE', 'consultation', $id ?: (int)$this->db->lastInsertId());
            flash('success','Report saved.');
        } catch (PDOException $e) {
            error_log('M2 consultation save failed: '.$e->getCode());
            flash('error', $e->getCode()==='23000' ? 'A consultation already exists for this appointment.' : 'Could not save.');
        }
        $this->back($admin);
    }

    public function delete(bool $admin = false): void
    {
        UserController::requireRole($admin ? 'admin' : 'professional');
        if (!$this->validPost($admin)) return;
        $id=filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        if (!$id) { flash('error','Invalid ID.'); $this->back($admin); return; }
        $sql="DELETE c FROM consultations c JOIN appointments a ON a.id=c.appointment_id WHERE c.id=:id";
        if (!$admin) $sql.=" AND a.professional_id=:professional_id";
        $st=$this->db->prepare($sql);
        $params=['id'=>$id];
        if (!$admin) $params['professional_id']=(int)$_SESSION['user_id'];
        $st->execute($params);
        if ($st->rowCount()) MedicalAudit::record('M2_CONSULTATION_DELETE','consultation',(int)$id);
        flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Consultation deleted.' : 'Could not delete.');
        $this->back($admin);
    }
}
