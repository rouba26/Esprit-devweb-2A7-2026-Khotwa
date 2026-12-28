<?php
declare(strict_types=1);

/** M6: only the authenticated PHP session can call the local ranking service. */
final class EventAssistantController
{
    private const SERVICE = 'http://127.0.0.1:8767/api/chat';
    private const SESSION = 'm6_event_assistant';
    private function respond(array $body, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
    private function clip($value, int $max): string {
        return is_string($value) ? mb_substr(trim($value), 0, $max, 'UTF-8') : '';
    }
    private function initial(string $language): array {
        return ['query'=>'','format'=>'','city'=>'','window'=>'','type'=>'','language'=>$language,'shown'=>[],'hidden'=>[]];
    }
    private function state($value, string $language): array {
        $s=$this->initial($language);
        if (!is_array($value)) return $s;
        foreach (['query'=>500,'city'=>100] as $key=>$limit) $s[$key]=$this->clip($value[$key]??'', $limit);
        foreach (['format'=>['','in_person','online'],'window'=>['','today','tomorrow','week'],'type'=>['','workshop','talk','walk'],'language'=>['en','fr','ar','tn']] as $key=>$allowed) {
            if (in_array($value[$key]??null,$allowed,true)) $s[$key]=$value[$key];
        }
        foreach (['shown','hidden'] as $key) {
            if (is_array($value[$key]??null)) $s[$key]=array_slice(array_values(array_unique(array_filter($value[$key],fn($id)=>is_int($id)&&$id>0))),-500);
        }
        return $s;
    }
    public function handle(): void {
        if ($_SERVER['REQUEST_METHOD']!=='POST') { $this->respond(['error'=>'method'],405); return; }
        if (empty($_SESSION['user_id'])) { $this->respond(['error'=>'auth'],401); return; }
        if (!UserController::checkCsrf()) { $this->respond(['error'=>'csrf'],403); return; }
        $user=(int)$_SESSION['user_id'];
        $language=$this->clip($_POST['interface']??'',2);
        if (!in_array($language,['en','fr','ar'],true)) $language='en';
        $op=$this->clip($_POST['operation']??'chat',15);
        if (!in_array($op,['chat','initial','more','all','why','hide','reset'],true)) { $this->respond(['error'=>'invalid'],400); return; }
        $message=$this->clip($_POST['message']??'',500);
        if ($op==='chat' && $message==='') { $this->respond(['error'=>'invalid'],400); return; }
        if ($op==='reset') { unset($_SESSION[self::SESSION]); $op='initial'; }
        $saved=$_SESSION[self::SESSION]??[];
        $state=$this->state($saved['state']??null,$language);
        if ($op==='hide') {
            $id=filter_var($_POST['event_id']??null,FILTER_VALIDATE_INT);
            if (!$id || !in_array($id,$state['shown'],true)) { $this->respond(['error'=>'invalid'],400); return; }
            $state['hidden']=array_slice(array_values(array_unique(array_merge($state['hidden'],[$id]))),-500);
        }
        $history=($_POST['use_history']??'')==='1';
        $orientation=($_POST['use_orientation']??'')==='1';
        if ($history!==($saved['history']??false) || $orientation!==($saved['orientation']??false)) {
            $state['shown']=[];
            if (in_array($op,['more','why','hide'],true)) $op='initial';
        }
        // Consent is valid only for the current request/session, never stored in the database.
        // Do not read private assessment details, clinical scores, answers or notes.
        $db=Database::getConnexion();
        try {
            $context=[]; $city='';
            if ($history) {
                $q=$db->prepare('SELECT ville FROM users WHERE id=:u'); $q->execute(['u'=>$user]);
                $city=$this->clip($q->fetchColumn(),100);
                $q=$db->prepare('SELECT e.titre,e.description FROM event_registrations r JOIN events e ON e.id=r.event_id WHERE r.user_id=:u ORDER BY r.created_at DESC LIMIT 5');
                $q->execute(['u'=>$user]);
                foreach ($q->fetchAll() as $r) $context[]=$this->clip($r['titre'].' '.($r['description']??''),500);
                $q=$db->prepare('SELECT c.titre,c.description FROM campaign_supports s JOIN campaigns c ON c.id=s.campaign_id WHERE s.user_id=:u ORDER BY s.created_at DESC LIMIT 5');
                $q->execute(['u'=>$user]);
                foreach ($q->fetchAll() as $r) $context[]=$this->clip($r['titre'].' '.($r['description']??''),500);
            }
            if ($orientation) {
                $q=$db->prepare('SELECT categorie FROM assessments WHERE user_id=:u ORDER BY created_at DESC,id DESC LIMIT 1');
                $q->execute(['u'=>$user]);
                $theme=['alcool'=>'alcohol awareness prevention','drogues'=>'substance awareness prevention','general'=>'mental wellbeing healthy habits'][$q->fetchColumn()]??'';
                if ($theme!=='') $context[]=$theme;
            }
            $q=$db->prepare("SELECT e.id,e.titre,e.description,e.date_event,e.heure,e.format,e.lieu,e.ville,e.capacite,e.nb_inscrits,c.titre AS campaign,c.description AS campaign_description
               FROM events e JOIN campaigns c ON c.id=e.campaign_id
               WHERE e.statut='publie' AND TIMESTAMP(e.date_event,e.heure)>=:now AND e.capacite>0 AND e.nb_inscrits<e.capacite
               AND NOT EXISTS (SELECT 1 FROM event_registrations r WHERE r.event_id=e.id AND r.user_id=:u)
               ORDER BY e.date_event,e.heure,e.id LIMIT 500");
            $q->execute(['now'=>date('Y-m-d H:i:s'),'u'=>$user]);
            $events=[]; $byId=[];
            foreach ($q->fetchAll() as $r) {
                $id=(int)$r['id'];
                $e=['id'=>$id,'title'=>$this->clip($r['titre'],150),'description'=>$this->clip($r['description'],1800),
                    'campaign'=>$this->clip($r['campaign'],150),'campaign_description'=>$this->clip($r['campaign_description'],600),
                    'date'=>$r['date_event'],'time'=>substr($r['heure'],0,8),'format'=>$r['format'],'city'=>$this->clip($r['ville'],100),
                    'capacity'=>(int)$r['capacite'],'registrations'=>max(0,(int)$r['nb_inscrits']),'available'=>max(0,(int)$r['capacite']-(int)$r['nb_inscrits'])];
                $events[]=$e;
                // Only PHP builds client cards from actual rows, not generated events.
                $byId[$id]=array_intersect_key($e,array_flip(['id','title','description','campaign','date','time','format','city','capacity','available']));
                // Do not expose private online meeting links through the recommendation payload.
                $byId[$id]['place']=$r['format']==='online'?'':$this->clip($r['lieu'],150);
            }
            $path=__DIR__.'/../storage/event_ai_token.txt';
            $token=is_file($path)?trim((string)file_get_contents($path)):'';
            if (!preg_match('/^[a-f0-9]{64}$/D',$token)||!function_exists('curl_init')) { $this->respond(['error'=>'offline'],503); return; }
            $payload=['events'=>$events,'message'=>$message,'state'=>$state,'context'=>$context,'profile_city'=>$city,'prefs'=>(object)[],'interface'=>$language,'operation'=>$op,'today'=>date('Y-m-d')];
            $ch=curl_init(self::SERVICE);
            curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload,JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_UNICODE),
                CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-Khotwa-Event-Token: '.$token],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>45,CURLOPT_PROXY=>'']);
            $raw=curl_exec($ch); $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
            $result=is_string($raw)?json_decode($raw,true):null;
            if ($status!==200||!is_array($result)||!in_array($result['mode']??'', ['semantic','tfidf'],true)) { $this->respond(['error'=>'offline'],503); return; }
            $cards=[];
            foreach (array_slice($result['items']??[],0,3) as $item) {
                $id=(int)($item['id']??0);
                if (isset($byId[$id])) $cards[]=$byId[$id]+['reason'=>$this->clip($item['reason']??'',500)];
            }
            $_SESSION[self::SESSION]=['state'=>$this->state($result['state']??null,$language),'history'=>$history,'orientation'=>$orientation];
            $this->respond(['message'=>$this->clip($result['message']??'',600),'items'=>$cards,'mode'=>$result['mode'],'language'=>$result['language']??$language,'has_more'=>!empty($result['has_more'])]);
        } catch (Throwable $e) {
            error_log('M6 event assistant request failed.');
            $this->respond(['error'=>'offline'],503);
        }
    }
}
