<?php
require_once __DIR__.'/../models/SmartHealthModel.php';
class SmartHealthController {
    public function handle(string $action): void {
        UserController::requireRole('user','professional');
        $m=new SmartHealthModel(); $uid=(int)$_SESSION['user_id']; $role=$_SESSION['role'];
        $date=is_string($_REQUEST['date']??null)?$_REQUEST['date']:'';
        $valid=preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)&&date('Y-m-d',strtotime($date))===$date&&$date>=date('Y-m-d');
        $pid=filter_var($_REQUEST['professional_id']??0,FILTER_VALIDATE_INT)?:0;
        if($action==='smart_slots'){header('Content-Type: application/json'); echo json_encode($valid?$m->slots($pid,$date):[]);return;}
        if($action==='smart_reminders'){
            header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
            $notices=$m->notices($uid,$role);
            $reminders=$role==='user'?array_values(array_intersect_key($m->reminders($uid),$notices)):[];
            echo json_encode(['count'=>count($notices),'reminders'=>$reminders,'scope'=>hash('sha256',session_id())],JSON_UNESCAPED_UNICODE); return;
        }
        if($action==='smart_notice_count'){header('Content-Type: application/json');echo json_encode(count($m->notices($uid,$role)));return;}
        if($_SERVER['REQUEST_METHOD']==='POST'){
            if(!UserController::checkCsrf()){http_response_code(403);return;}
            
            if($role==='professional'&&$valid&&in_array($action,['smart_off','smart_on'],true)){
                $db=Database::getConnexion();$db->beginTransaction();try{$m->rows('SELECT id FROM users WHERE id=? FOR UPDATE',[$uid]);if($action==='smart_on')$m->run('DELETE FROM medical_days_off WHERE professional_id=? AND day_off=?',[$uid,$date]);elseif(!$m->rows("SELECT id FROM appointments WHERE professional_id=? AND date_rdv=? AND statut IN ('en_attente','confirme')",[$uid,$date]))$m->run('INSERT IGNORE INTO medical_days_off VALUES (?,?)',[$uid,$date]);else flash('error','Des rendez-vous existent déjà ce jour.');$db->commit();}catch(Throwable $e){$db->rollBack();throw $e;}}

            redirect(in_array($action,['smart_off','smart_on'],true)?'professional_agenda':($role==='user'?'my_appointments':'professional_agenda'));
        }
        $notices=$m->notices($uid,$role);
        $pros=$m->rows("SELECT u.id,u.username,u.specialite,u.ville,u.photo,0 AS rating FROM users u WHERE u.role='professional' AND u.actif=1 AND u.valide=1");
        $city=trim((string)($_GET['city']??''));$spec=trim((string)($_GET['spec']??''));
        foreach($pros as &$p){$p['score']=($city!==''&&strcasecmp($city,$p['ville']??'')===0?30:0)+($spec!==''&&stripos($p['specialite']??'',$spec)!==false?50:0)+($p['rating']*4);}unset($p);usort($pros,fn($a,$b)=>$b['score']<=>$a['score']);
        $wait=[];
        $off=$role==='professional'?$m->rows('SELECT day_off FROM medical_days_off WHERE professional_id=? AND day_off>=CURDATE() ORDER BY day_off',[$uid]):[];
        $tickets=$m->rows("SELECT a.id,a.date_rdv,a.heure,a.mode,u.username FROM appointments a JOIN users u ON u.id=a.professional_id WHERE a.user_id=? AND a.statut='confirme' ORDER BY a.date_rdv",[$uid]);
        if ($action === 'medical_network') { $professionals=(new AppointmentController())->getProfessionals(); $role=$_SESSION['role']??''; $locations=Database::getConnexion()->query("SELECT u.id,u.username,u.specialite,u.ville,l.latitude,l.longitude FROM professional_locations l JOIN users u ON u.id=l.professional_id WHERE u.role='professional' AND u.actif=1 AND u.valide=1")->fetchAll(PDO::FETCH_ASSOC); require __DIR__.'/../views/frontoffice/medical-network/annuaire.php'; } elseif ($action === 'my_appointments') { $appointments=(new AppointmentController())->getMyAppointments(); require __DIR__.'/../views/frontoffice/medical-network/mes_rdv.php'; } elseif ($action === 'professional_agenda') { $appointments=(new AppointmentController())->getProfessionalAgenda(); require __DIR__.'/../views/frontoffice/medical-network/agenda.php'; } else { require __DIR__.'/../views/frontoffice/medical-network/smart.php'; }
    }
}
