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
    public function reminders(int $id): array {
        $now=time(); $out=[];
        $rows=$this->rows("SELECT id,date_rdv,heure,mode,meeting_url FROM appointments WHERE user_id=? AND statut='confirme' AND date_rdv BETWEEN ? AND ? ORDER BY date_rdv,heure",[$id,date('Y-m-d',$now-2400),date('Y-m-d',$now+86400)]);
        foreach($rows as $r){
            $start=strtotime($r['date_rdv'].' '.$r['heure']); $left=$start-$now;
            if($left>86400 || $left< -2400) continue;
            $stage=$left<=0?'now':($left<=600?'10m':($left<=3600?'1h':'24h'));
            $key='rem-'.$r['id'].'-'.$start.'-'.$stage;
            $join=$left<=600 && $r['mode']==='en_ligne' && preg_match('~^https://meet\.jit\.si/Khotwa-[a-f0-9]{48}$~D',$r['meeting_url']??'');
            $message=$left<=0?'Votre consultation est en cours.':('Votre consultation commence dans '.max(1,(int)ceil($left/60)).' min.');
            $out[$key]=['key'=>$key,'id'=>(int)$r['id'],'stage'=>$stage,'message'=>$message,'when'=>date('d/m/Y H:i',$start),'join'=>(bool)$join];
        }
        return $out;
    }
    public function notices(int $id,string $role): array {
        $col=$role==='professional'?'professional_id':'user_id';
        $a=$this->rows("SELECT id,statut,date_rdv,heure FROM appointments WHERE $col=? ORDER BY id DESC LIMIT 40",[$id]); $out=[];
        foreach($a as $r){$out['a'.$r['id'].'-'.$r['statut']]='Rendez-vous #'.$r['id'].' : '.$r['statut'].' · '.$r['date_rdv'].' '.substr($r['heure'],0,5); if($r['statut']==='confirme' && $r['date_rdv']===date('Y-m-d',strtotime('+1 day'))) $out['r'.$r['id'].'-'.$r['date_rdv']]='Rappel : consultation demain à '.substr($r['heure'],0,5);}
        if($role==='user') foreach($this->reminders($id) as $key=>$r) $out[$key]=$r['message'].' · '.$r['when'];
        return $out;
    }
}
