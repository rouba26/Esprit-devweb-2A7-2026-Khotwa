<?php
declare(strict_types=1);
class MedicalToolsController
{
    private PDO $db;
    public function __construct()
    {
        $this->db = Database::getConnexion();
    }
    public function show(): void
    {
        $locations = $this->db->query("SELECT u.id, u.username, u.ville, u.specialite, l.latitude, l.longitude FROM professional_locations l JOIN users u ON u.id=l.professional_id WHERE u.role='professional' AND u.actif=1 AND u.valide=1")->fetchAll(PDO::FETCH_ASSOC);
        $role = $_SESSION['role'] ?? '';
        $appointments = [];
        if (in_array($role, ['user','professional'], true)) {
            UserController::requireRole($role);
            $column = $role === 'user' ? 'user_id' : 'professional_id';
            $stmt = $this->db->prepare("SELECT id,date_rdv,heure,mode,statut FROM appointments WHERE $column=:id AND statut IN ('en_attente','confirme') ORDER BY date_rdv,heure");
            $stmt->execute(['id'=>$_SESSION['user_id']]);
            $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        require __DIR__ . '/../views/frontoffice/medical-network/tools.php';
    }
    public function saveLocation(): void
    {
        UserController::requireRole('professional');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !UserController::checkCsrf()) { http_response_code(403); return; }
        $lat = filter_var($_POST['latitude'] ?? '', FILTER_VALIDATE_FLOAT);
        $lon = filter_var($_POST['longitude'] ?? '', FILTER_VALIDATE_FLOAT);
        if ($lat === false || $lon === false || abs($lat)>90 || abs($lon)>180) { flash('error','Invalid coordinates.'); redirect('medical_tools'); return; }
        $stmt = $this->db->prepare('INSERT INTO professional_locations (professional_id,latitude,longitude) VALUES (:id,:lat,:lon) ON DUPLICATE KEY UPDATE latitude=VALUES(latitude),longitude=VALUES(longitude)');
        $stmt->execute(['id'=>$_SESSION['user_id'],'lat'=>$lat,'lon'=>$lon]);
        require_once __DIR__ . '/MedicalAudit.php';
        MedicalAudit::record('M2_LOCATION_UPDATE','professional',(int)$_SESSION['user_id']);
        flash('success','Practice location saved.');
        redirect('medical_tools');
    }
    public function video(): void
    {
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role,['user','professional'],true)) { http_response_code(403); return; }
        UserController::requireRole($role);
        $column = $role === 'user' ? 'user_id' : 'professional_id';
        $stmt = $this->db->prepare("SELECT * FROM appointments WHERE id=:id AND $column=:owner AND mode='en_ligne' AND statut='confirme'");
        $stmt->execute(['id'=>filter_var($_GET['id'] ?? '',FILTER_VALIDATE_INT) ?: 0,'owner'=>$_SESSION['user_id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $start = $row ? strtotime($row['date_rdv'].' '.$row['heure']) : 0;
        if (!$row || time() < $start-600 || time() > $start+2400 || !preg_match('~^https://meet\.jit\.si/Khotwa-[a-f0-9]{48}$~D',$row['meeting_url'] ?? '')) { flash('error','The room is only available during the confirmed time slot.'); redirect($role==='user'?'my_appointments':'professional_agenda'); return; }
        header('Referrer-Policy: no-referrer');
        header('Location: '.$row['meeting_url']);
        exit;
    }
    public function chat(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !UserController::checkCsrf() || !in_array($_SESSION['role'] ?? '', ['user','professional'], true)) { http_response_code(403); echo json_encode(['answer'=>'Access denied.']); return; }
        UserController::requireRole($_SESSION['role']);
        if (($_POST['reset'] ?? '') === '1') { unset($_SESSION['medical_chat_history']); echo json_encode(['answer'=>'Conversation cleared.']); return; }
        $question = is_string($_POST['question'] ?? null) ? trim($_POST['question']) : '';
        if ($question === '' || mb_strlen($question)>500 || ($_POST['demo_consent'] ?? '') !== '1') { http_response_code(400); echo json_encode(['answer'=>'Enter a fictional question of 500 characters maximum and confirm test mode.']); return; }
        if (time() - (int)($_SESSION['medical_chat_last'] ?? 0)<5) { http_response_code(429); echo json_encode(['answer'=>'Please wait a few seconds.']); return; }
        $_SESSION['medical_chat_last']=time();
        require_once __DIR__.'/../services/ChatService.php';
        try {
            $history=$_SESSION['medical_chat_history'] ?? [];
            $answer=(new ChatService())->reply($question,$history);
            $history[]=['role'=>'user','content'=>$question];
            $history[]=['role'=>'assistant','content'=>$answer];
            $_SESSION['medical_chat_history']=array_slice($history,-8);
            echo json_encode(['answer'=>$answer,'source'=>'IA'],JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) { http_response_code(503); echo json_encode(['answer'=>$e instanceof RuntimeException ? $e->getMessage() : 'The assistant is not available right now.'],JSON_UNESCAPED_UNICODE); }
    }
}
