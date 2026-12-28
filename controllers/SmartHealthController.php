<?php
require_once __DIR__.'/../models/SmartHealthModel.php';
require_once __DIR__.'/MedicalAudit.php';
class SmartHealthController {
    private function unread(array $notices): array {
        return array_diff_key($notices, $_SESSION['m2_read_notices'] ?? []);
    }
    public function handle(string $action): void {
        UserController::requireRole('user','professional');
        $m=new SmartHealthModel(); $uid=(int)$_SESSION['user_id']; $role=$_SESSION['role'];
        $date=is_string($_REQUEST['date']??null)?$_REQUEST['date']:'';
        $valid=preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)&&date('Y-m-d',strtotime($date))===$date&&$date>=date('Y-m-d');
        $pid=filter_var($_REQUEST['professional_id']??0,FILTER_VALIDATE_INT)?:0;
        if($action==='smart_slots'){
            header('Content-Type: application/json'); header('Cache-Control: no-store');
            echo json_encode($valid?$m->slots($pid,$date):[]); return;
        }
        if(in_array($action,['smart_reminders','smart_notice_count'],true)){
            header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
            $notices=$this->unread($m->notices($uid,$role));
            echo json_encode($action==='smart_notice_count'?count($notices):[
                'count'=>count($notices),'reminders'=>array_values(array_intersect_key($m->reminders($uid,$role),$notices)),
                'scope'=>hash('sha256',session_id()),'role'=>$role
            ], JSON_UNESCAPED_UNICODE); return;
        }
        if(in_array($action,['smart_read','smart_off','smart_on','smart_wait','smart_leave'],true)){
            if($_SERVER['REQUEST_METHOD']!=='POST'||!UserController::checkCsrf()){http_response_code(403);return;}
            if($action==='smart_read'){
                $read=($_SESSION['m2_read_notices']??[])+array_fill_keys(array_keys($m->notices($uid,$role)),true);
                $_SESSION['m2_read_notices']=array_slice($read,-240,null,true);
                flash('success','Notifications marked as read.'); redirect('smart_health'); return;
            }
            if(!in_array($action,['smart_off','smart_on'],true)||$role!=='professional'){http_response_code(403);return;}
            if(!$valid){flash('error','Choose a valid future date.');redirect('professional_agenda');return;}
            $db=Database::getConnexion(); $db->beginTransaction(); $event='';
            try {
                $m->rows('SELECT id FROM users WHERE id=? FOR UPDATE',[$uid]);
                if($action==='smart_on'){
                    $m->run('DELETE FROM medical_days_off WHERE professional_id=? AND day_off=?',[$uid,$date]); $event='M2_DAY_REOPEN';
                }elseif(!$m->rows("SELECT id FROM appointments WHERE professional_id=? AND date_rdv=? AND statut IN ('en_attente','confirme')",[$uid,$date])){
                    $m->run('INSERT IGNORE INTO medical_days_off VALUES (?,?)',[$uid,$date]); $event='M2_DAY_BLOCK';
                }else flash('error','There are already appointments on this day.');
                $db->commit();
                if($event){MedicalAudit::record($event,'professional',$uid,$date);flash('success',$action==='smart_on'?'Day reopened.':'Day blocked.');}
            } catch(Throwable $e){if($db->inTransaction())$db->rollBack();flash('error','Could not update this day.');}
            redirect('professional_agenda');return;
        }
        if($action==='my_appointments'){
            UserController::requireRole('user');$appointments=(new AppointmentController())->getMyAppointments();
            require __DIR__.'/../views/frontoffice/medical-network/mes_rdv.php';return;
        }
        if($action==='professional_agenda'){
            UserController::requireRole('professional');$appointments=(new AppointmentController())->getProfessionalAgenda();
            $off=$m->rows('SELECT day_off FROM medical_days_off WHERE professional_id=? AND day_off>=CURDATE() ORDER BY day_off',[$uid]);
            require __DIR__.'/../views/frontoffice/medical-network/agenda.php';return;
        }
        $notices=$this->unread($m->notices($uid,$role));
        require __DIR__.'/../views/frontoffice/medical-network/smart.php';
    }
}
