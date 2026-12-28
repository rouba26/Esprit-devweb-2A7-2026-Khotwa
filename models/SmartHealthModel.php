<?php
class SmartHealthModel {
    private PDO $db;
    public function __construct(){ $this->db=Database::getConnexion(); }
    public function rows(string $sql,array $args=[]): array { $s=$this->db->prepare($sql); $s->execute($args); return $s->fetchAll(); }
    public function run(string $sql,array $args=[]): void { $s=$this->db->prepare($sql); $s->execute($args); }
    public function slots(int $id,string $date): array {
        $p=$this->rows("SELECT horaire_debut,horaire_fin FROM users WHERE id=? AND role='professional' AND actif=1 AND valide=1",[$id]);
        if(!$p || $this->rows('SELECT 1 FROM medical_days_off WHERE professional_id=? AND day_off=?',[$id,$date])) return [];
        $busy=array_column($this->rows("SELECT heure FROM appointments WHERE professional_id=? AND date_rdv=? AND statut IN ('en_attente','confirme')",[$id,$date]),'heure');
        $start=strtotime($date.' '.$p[0]['horaire_debut']); $end=strtotime($date.' '.$p[0]['horaire_fin']); $out=[];
        if(!$start || !$end) return [];
        for($t=(int)(ceil($start/1800)*1800);$t+1800<=$end;$t+=1800){$h=date('H:i',$t);$out[]=['time'=>$h,'available'=>$t>time()&&!in_array($h.':00',$busy,true)];} return $out;
    }
    // Free slots of the next days: ['2026-12-28' => ['free' => 12, 'first' => '09:00', 'off' => false], ...]
    public function days(int $id, int $count = 21): array {
        $p=$this->rows("SELECT horaire_debut,horaire_fin FROM users WHERE id=? AND role='professional' AND actif=1 AND valide=1",[$id]);
        if(!$p || !$p[0]['horaire_debut'] || !$p[0]['horaire_fin']) return [];
        $from=date('Y-m-d'); $to=date('Y-m-d',strtotime('+'.$count.' days'));
        $off=array_flip(array_column($this->rows('SELECT day_off FROM medical_days_off WHERE professional_id=? AND day_off BETWEEN ? AND ?',[$id,$from,$to]),'day_off'));
        $busy=[]; foreach($this->rows("SELECT date_rdv,heure FROM appointments WHERE professional_id=? AND date_rdv BETWEEN ? AND ? AND statut IN ('en_attente','confirme')",[$id,$from,$to]) as $r) $busy[$r['date_rdv'].' '.$r['heure']]=true;
        $out=[];
        for($i=0;$i<$count;$i++){
            $day=date('Y-m-d',strtotime('+'.$i.' days')); $free=0; $first=null;
            if(!isset($off[$day])){
                $start=strtotime($day.' '.$p[0]['horaire_debut']); $end=strtotime($day.' '.$p[0]['horaire_fin']);
                for($t=(int)(ceil($start/1800)*1800);$t+1800<=$end;$t+=1800) if($t>time() && !isset($busy[$day.' '.date('H:i:s',$t)])){ $free++; $first=$first??date('H:i',$t); }
            }
            $out[$day]=['free'=>$free,'first'=>$first,'off'=>isset($off[$day])];
        }
        return $out;
    }
    // Directory: next free slot of each professional, best matches first
    public function directory(array $professionals, string $spec = '', string $city = ''): array {
        $same=fn($a,$b)=>mb_strtolower(trim((string)$a))===mb_strtolower(trim((string)$b));
        foreach($professionals as &$p){
            $p['next']=null; foreach($this->days((int)$p['id']) as $day=>$d) if($d['free']){ $p['next']=[$day,$d['first']]; break; }
            $p['match']=($spec!=='' && $same($p['specialite'],$spec)?2:0)+($city!=='' && $same($p['ville'],$city)?1:0);
        } unset($p);
        usort($professionals,fn($a,$b)=>[-$a['match'],$a['next'][0]??'9999',$a['next'][1]??'99:99',mb_strtolower($a['username']??''),(int)$a['id']] <=> [-$b['match'],$b['next'][0]??'9999',$b['next'][1]??'99:99',mb_strtolower($b['username']??''),(int)$b['id']]);
        return $professionals;
    }
    public function reminders(int $id, string $role='user'): array {
        $col=$role==='professional'?'professional_id':'user_id';
        $now=time(); $out=[];
        $rows=$this->rows("SELECT id,date_rdv,heure,mode,meeting_url FROM appointments WHERE $col=? AND statut='confirme' AND date_rdv BETWEEN ? AND ? ORDER BY date_rdv,heure",[$id,date('Y-m-d',$now-2400),date('Y-m-d',$now+86400)]);
        foreach($rows as $r){
            $start=strtotime($r['date_rdv'].' '.$r['heure']); $left=$start-$now;
            if($left>86400 || $left< -2400) continue;
            $stage=$left<=0?'now':($left<=600?'10m':($left<=3600?'1h':'24h'));
            $key='rem-'.$r['id'].'-'.$start.'-'.$stage;
            $join=$left<=600 && $r['mode']==='en_ligne' && preg_match('~^https://meet\.jit\.si/Khotwa-[a-f0-9]{48}$~D',$r['meeting_url']??'');
            $message=t(['now'=>'Your appointment time has started.','10m'=>'Your consultation starts within ten minutes.','1h'=>'Your consultation starts within one hour.','24h'=>'Your consultation is within 24 hours.'][$stage]);
            $out[$key]=['key'=>$key,'id'=>(int)$r['id'],'stage'=>$stage,'message'=>$message,'minutes'=>max(0,(int)ceil($left/60)),'when'=>date('d/m/Y H:i',$start),'join'=>(bool)$join];
        }
        return $out;
    }
    public function notices(int $id,string $role): array {
        $col=$role==='professional'?'professional_id':'user_id';
        $a=$this->rows("SELECT id,statut,date_rdv,heure FROM appointments WHERE $col=? ORDER BY id DESC LIMIT 40",[$id]);
        $out=[];
        foreach($a as $r) {
            $key='a'.$r['id'].'-'.$r['statut'].'-'.$r['date_rdv'].'-'.$r['heure'];
            $out[$key]=t('Appointment').' #'.$r['id'].': '.t(rdv_status_label($r['statut'])).' · '.$r['date_rdv'].' '.substr($r['heure'],0,5);
        }
        foreach($this->reminders($id,$role) as $key=>$r) $out[$key]=$r['message'].' · '.$r['when'];
        return $out;
    }
}
