<?php
declare(strict_types=1);
class VoiceConsultationController {
    private function reply(array $data,int $status=200): void {
        http_response_code($status);
        if(isset($data['error']) && is_string($data['error'])) $data['error']=t($data['error']);
        echo json_encode($data,JSON_UNESCAPED_UNICODE);
    }
    private function callLocal(string $path, string $token, ?array $body=null): array {
        $ch=curl_init('http://127.0.0.1:8765'.$path);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>$body===null?3:115,
            CURLOPT_HTTPHEADER=>['X-Khotwa-Voice-Token: '.$token],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'']);
        if($body!==null) curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body]);
        $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        $data=is_string($raw)?json_decode($raw,true):null;
        return [$status,is_array($data)?$data:null];
    }
    public function handle(string $action): void {
        header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
        UserController::requireRole('professional');
        $approved=Database::getConnexion()->prepare("SELECT id FROM users WHERE id=? AND role='professional' AND actif=1 AND valide=1");
        $approved->execute([(int)$_SESSION['user_id']]);
        if(!$approved->fetchColumn()){$this->reply(['error'=>'Access denied.'],403);return;}
        $file=__DIR__.'/../storage/voice_token.txt';
        $token=is_file($file)?trim((string)file_get_contents($file)):'';
        if($action==='voice_status'){
            if(!function_exists('curl_init')||!preg_match('/^[a-f0-9]{64}$/D',$token)){ $this->reply(['ready'=>false]);return; }
            [$status,$data]=$this->callLocal('/health',$token);
            $this->reply(['ready'=>$status===200&&!empty($data['ready'])]);return;
        }
        if($_SERVER['REQUEST_METHOD']!=='POST'||!UserController::checkCsrf()){
            $this->reply(['error'=>'Unauthorized request.'],403);return;
        }
        $appointmentId=filter_var($_POST['appointment_id']??null,FILTER_VALIDATE_INT);
        $language=$_POST['language']??'fr';
        if(!$appointmentId||!in_array($language,['fr','ar','en'],true)||($_POST['consent']??'')!=='1'){
            $this->reply(['error'=>'Choose an appointment and language, then confirm dictation.'],400);return;
        }
        $db=Database::getConnexion();
        $s=$db->prepare("SELECT a.id FROM appointments a JOIN users u ON u.id=a.professional_id WHERE a.id=? AND a.professional_id=? AND a.statut='termine' AND u.actif=1 AND u.valide=1 AND u.role='professional'");
        $s->execute([$appointmentId,(int)$_SESSION['user_id']]);
        if(!$s->fetchColumn()){$this->reply(['error'=>'Appointment not authorized.'],403);return;}
        $audio=$_FILES['audio']??[];
        if(!isset($audio['error'],$audio['tmp_name'],$audio['size'])||$audio['error']!==UPLOAD_ERR_OK||!is_string($audio['tmp_name'])||!is_uploaded_file($audio['tmp_name'])||$audio['size']<1||$audio['size']>8*1024*1024){
            $this->reply(['error'=>'Missing audio or file too large (8 MB maximum).'],400);return;
        }
        if(!function_exists('curl_init')||!preg_match('/^[a-f0-9]{64}$/D',$token)){
            $this->reply(['error'=>'Local voice service offline. Manual input remains available.'],503);return;
        }
        if(time()-(int)($_SESSION['voice_last']??0)<3){$this->reply(['error'=>'Wait a few seconds.'],429);return;}
        $_SESSION['voice_last']=time();
        session_write_close();
        set_time_limit(130);
        [$status,$data]=$this->callLocal('/transcribe',$token,['audio'=>new CURLFile($audio['tmp_name'],'application/octet-stream','recording'),'language'=>$language]);
        if($status===200&&isset($data['text'])&&is_string($data['text'])&&trim($data['text'])!==''){
            $this->reply(['text'=>mb_substr($data['text'],0,10000),'duration'=>$data['duration']??null]);return;
        }
        $this->reply(['error'=>is_string($data['error']??null)?$data['error']:'Voice service unavailable or timed out. Check the Python server.'],in_array($status,[400,413,422,429],true)?$status:503);
    }
}
