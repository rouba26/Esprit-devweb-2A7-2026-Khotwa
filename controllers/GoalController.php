<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/GoalModel.php';
require_once __DIR__ . '/../models/ProgressModel.php';

class GoalController
{
    private PDO $db; private GoalModel $goals; private ProgressModel $progress;
    public function __construct() { $this->db=Database::getConnexion(); $this->goals=new GoalModel($this->db); $this->progress=new ProgressModel($this->db); }
    private function uid(): int { return (int)$_SESSION['user_id']; }
    private function postOnly(string $back, array $params=[]): void { if($_SERVER['REQUEST_METHOD']!=='POST' || !UserController::checkCsrf()){ flash('error','Requête invalide ou jeton de sécurité expiré.'); redirect($back,$params); } }
    private function render(string $view,array $data=[]): void { extract($data,EXTR_SKIP); require __DIR__.'/../views/'.$view.'.php'; }
    private function owned(int $id): array { $g=$this->goals->findOwned($id,$this->uid()); if(!$g){ http_response_code(404); $this->render('errors/404'); exit; } return $g; }
    private function validGoal(array $p): array
    {
        $d=['titre'=>trim((string)($p['titre']??'')),'description'=>trim((string)($p['description']??'')),'type'=>(string)($p['type']??''),'categorie'=>(string)($p['categorie']??''),'valeur_depart'=>(string)($p['valeur_depart']??''),'valeur_cible'=>(string)($p['valeur_cible']??''),'unite'=>trim((string)($p['unite']??'')),'date_debut'=>(string)($p['date_debut']??''),'date_cible'=>(string)($p['date_cible']??'')];
        $e=[]; if($d['titre']===''||mb_strlen($d['titre'])>120)$e[]='Le titre est obligatoire (120 caractères maximum).';
        if(!in_array($d['type'],['reduire','arreter','maintenir'],true))$e[]='Type d’objectif invalide.';
        if(!in_array($d['categorie'],['alcool','drogues','tabac','autre'],true))$e[]='Catégorie invalide.';
        if(!is_numeric($d['valeur_depart'])||!is_numeric($d['valeur_cible'])||(float)$d['valeur_depart']<0||(float)$d['valeur_cible']<0)$e[]='Les valeurs doivent être numériques et positives.';
        elseif($d['type']==='reduire' && (float)$d['valeur_cible']>=(float)$d['valeur_depart'])$e[]='Pour « réduire », la cible doit être inférieure au départ.';
        elseif($d['type']==='arreter' && (float)$d['valeur_cible']!==0.0)$e[]='Pour « arrêter », la cible doit être égale à zéro.';
        if($d['unite']===''||mb_strlen($d['unite'])>30)$e[]='Précise une unité (30 caractères maximum).';
        $a=DateTime::createFromFormat('Y-m-d',$d['date_debut']); $b=DateTime::createFromFormat('Y-m-d',$d['date_cible']);
        if(!$a||$a->format('Y-m-d')!==$d['date_debut']||!$b||$b->format('Y-m-d')!==$d['date_cible']||$b<=$a)$e[]='La date cible doit être postérieure à la date de début.';
        if(mb_strlen($d['description'])>2000)$e[]='Description trop longue (2000 caractères maximum).';
        return [$d,$e];
    }
    public function index(): void
    {
        UserController::requireAuth(); $status=is_string($_GET['statut']??null)?$_GET['statut']:''; $cat=is_string($_GET['categorie']??null)?$_GET['categorie']:'';
        $items=$this->goals->allForUser($this->uid(),$status,$cat); $cards=[]; foreach($items as $g){$rows=$this->progress->forGoal((int)$g['id'],$this->uid());$g['percent']=$this->percent($g,$rows);$g['streak']=$this->streak($rows);$cards[]=$g;}
        $this->render('frontoffice/recovery/index',['pageTitle'=>'Mon parcours de récupération','goals'=>$cards,'filterStatus'=>$status,'filterCategory'=>$cat]);
    }
    public function create(): void
    {
        UserController::requireAuth(); $errors=[]; $data=[];
        if($_SERVER['REQUEST_METHOD']==='POST'){ if(!UserController::checkCsrf())$errors[]='Jeton de sécurité invalide.'; [$data,$v]=$this->validGoal($_POST);$errors=array_merge($errors,$v); if(!$errors){$id=$this->goals->create($this->uid(),$data);$this->log('goal_created','Création objectif #'.$id);flash('success','Ton objectif a été créé. Chaque petit pas compte.');redirect('m3_show',['id'=>$id]);}}
        $this->render('frontoffice/recovery/form',['pageTitle'=>'Créer un objectif','goal'=>$data,'errors'=>$errors,'formAction'=>'m3_create']);
    }
    public function edit(): void
    {
        UserController::requireAuth();$id=$this->getId();$g=$this->owned($id);$errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST'){$this->postOnly('m3_edit',['id'=>$id]);[$d,$errors]=$this->validGoal($_POST);if(!$errors){$this->goals->updateOwned($id,$this->uid(),$d);flash('success','Objectif mis à jour.');redirect('m3_show',['id'=>$id]);}$g=array_merge($g,$d);}
        if(!in_array($g['statut'],['en_cours','en_pause'],true)){flash('warning','Cet objectif clôturé ne peut plus être modifié.');redirect('m3_show',['id'=>$id]);}
        $this->render('frontoffice/recovery/form',['pageTitle'=>'Modifier un objectif','goal'=>$g,'errors'=>$errors,'formAction'=>'m3_edit','id'=>$id]);
    }
    public function show(): void
    {
        UserController::requireAuth();$id=$this->getId();$g=$this->owned($id);$rows=$this->progress->forGoal($id,$this->uid());$g['percent']=$this->percent($g,$rows);$g['streak']=$this->streak($rows);$g['badges']=$this->badges($g,$rows);$g['prediction']=$this->prediction($g,$rows);$g['recommendations']=$this->recommendations($g,$rows);
        $this->render('frontoffice/recovery/show',['pageTitle'=>$g['titre'],'goal'=>$g,'entries'=>$rows,'moodAlert'=>$this->progress->recentMoodLowDays($this->uid())===3]);
    }
    public function status(): void
    {
        UserController::requireAuth();$this->postOnly('m3_index');$id=(int)($_POST['id']??0);$g=$this->owned($id);$next=(string)($_POST['statut']??'');$allowed=['en_pause'=>['en_cours','abandonne'],'en_cours'=>['en_pause','atteint','abandonne']];
        if(!in_array($next,$allowed[$g['statut']]??[],true)){flash('error','Transition de statut non autorisée.');redirect('m3_show',['id'=>$id]);}
        if($next==='atteint'){$rows=$this->progress->forGoal($id,$this->uid());if(!$rows){flash('warning','Ajoute au moins une progression avant de clôturer cet objectif.');redirect('m3_show',['id'=>$id]);}}
        $this->goals->changeStatus($id,$this->uid(),$next);$this->log('goal_status','Objectif #'.$id.' : '.$next);flash('success',$next==='atteint'?'Bravo pour le chemin parcouru !':'Statut mis à jour.');redirect('m3_show',['id'=>$id]);
    }
    public function delete(): void { UserController::requireAuth();$this->postOnly('m3_index');$id=(int)($_POST['id']??0);$this->owned($id);$this->goals->deleteOwned($id,$this->uid());$this->log('goal_deleted','Suppression objectif #'.$id);flash('success','Objectif supprimé.');redirect('m3_index'); }
    public function addProgress(): void
    {
        UserController::requireAuth();$this->postOnly('m3_show',['id'=>(int)($_POST['goal_id']??0)]);$id=(int)($_POST['goal_id']??0);$g=$this->owned($id);$date=(string)($_POST['date_saisie']??date('Y-m-d'));$value=(string)($_POST['valeur']??'');$mood=(int)($_POST['humeur']??0);$note=trim((string)($_POST['note']??''));$errors=[];
        $parsedDate=DateTime::createFromFormat('Y-m-d',$date); if(!$parsedDate || $parsedDate->format('Y-m-d')!==$date || $date>date('Y-m-d') || $date<$g['date_debut'])$errors[]='La date doit être comprise entre le début de l’objectif et aujourd’hui (aucune date future).';
        if(!is_numeric($value)||(float)$value<0)$errors[]='La valeur doit être un nombre positif ou nul.';
        if($mood<1||$mood>5)$errors[]='Choisis une humeur entre 1 et 5.';if(mb_strlen($note)>500)$errors[]='La note est limitée à 500 caractères.';
        if($g['statut']!=='en_cours')$errors[]='Cet objectif doit être en cours pour recevoir une saisie.';
        if($errors){flash('error',implode(' ',$errors));redirect('m3_show',['id'=>$id]);}
        $this->progress->save($id,$this->uid(),$date,(float)$value,$mood,$note);$this->log('progress_saved','Saisie quotidienne objectif #'.$id);flash('success','Progression enregistrée. Une journée difficile n’annule pas tes efforts.');redirect('m3_show',['id'=>$id]);
    }
    public function analytics(): void
    {
        UserController::requireAuth();$goals=$this->goals->allForUser($this->uid());$series=[];$total=0;$completed=0;$rowsAll=[];
        foreach($goals as $g){$r=$this->progress->forGoal((int)$g['id'],$this->uid());$total+=count($r);$rowsAll=array_merge($rowsAll,$r);if($g['statut']==='atteint')$completed++;$series[]=['goal'=>$g,'rows'=>$r,'percent'=>$this->percent($g,$r)];}
        usort($rowsAll,fn($a,$b)=>strcmp($a['date_saisie'],$b['date_saisie']));$mood=$this->progress->moodSummary($this->uid());$calendar=$this->progress->allMoodForUser($this->uid(),90);
        $today=date('Y-m-d');$weekCount=count(array_filter($rowsAll,fn($r)=>$r['date_saisie']>=date('Y-m-d',strtotime('-6 days')) && $r['date_saisie']<=$today));$previousWeek=count(array_filter($rowsAll,fn($r)=>$r['date_saisie']>=date('Y-m-d',strtotime('-13 days')) && $r['date_saisie']<date('Y-m-d',strtotime('-6 days'))));$monthCount=count(array_filter($rowsAll,fn($r)=>substr($r['date_saisie'],0,7)===date('Y-m')));$previousMonth=count(array_filter($rowsAll,fn($r)=>substr($r['date_saisie'],0,7)===date('Y-m',strtotime('first day of previous month'))));
        $this->render('frontoffice/recovery/analytics',['pageTitle'=>'Intelligence de récupération','series'=>$series,'totalEntries'=>$total,'totalGoals'=>count($goals),'completed'=>$completed,'mood'=>$mood,'calendar'=>$calendar,'streak'=>$this->overallStreak($rowsAll),'weekCount'=>$weekCount,'previousWeek'=>$previousWeek,'monthCount'=>$monthCount,'previousMonth'=>$previousMonth]);
    }
    public function assistant(): void
    {
        UserController::requireAuth();$answer='';$question='';if($_SERVER['REQUEST_METHOD']==='POST'){$this->postOnly('m3_assistant');$question=mb_substr(trim((string)($_POST['question']??'')),0,500);$context=$this->goals->allForUser($this->uid());$answer=$this->assistantReply($question,$context);}
        $this->render('frontoffice/recovery/assistant',['pageTitle'=>'AI Recovery Assistant','question'=>$question,'answer'=>$answer]);
    }
    public function report(): void
    {
        UserController::requireAuth();$goals=$this->goals->allForUser($this->uid());$report=[];foreach($goals as $g){$r=$this->progress->forGoal((int)$g['id'],$this->uid());$g['percent']=$this->percent($g,$r);$g['entries']=count($r);$g['streak']=$this->streak($r);$report[]=$g;}
        $this->render('frontoffice/recovery/report',['pageTitle'=>'Rapport privé M3','goals'=>$report,'mood'=>$this->progress->moodSummary($this->uid()),'generatedAt'=>date('d/m/Y H:i')]);
    }
    public function export(): void
    {
        UserController::requireAuth();$goals=$this->goals->allForUser($this->uid());header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="khotwa-m3-journal.csv"');$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,['Objectif','Type','Categorie','Date','Valeur','Humeur','Note']);foreach($goals as $g){foreach($this->progress->forGoal((int)$g['id'],$this->uid()) as $p)fputcsv($out,[$g['titre'],$g['type'],$g['categorie'],$p['date_saisie'],$p['valeur'],$p['humeur'],$p['note']]);}fclose($out);exit;
    }
    public function admin(): void { UserController::requireRole('admin');$stats=$this->goals->adminStats();$this->render('backoffice/recovery/stats',['pageTitle'=>'M3 · Statistiques agrégées','stats'=>$stats]); }
    public function adminList(): void { UserController::requireRole('admin');$st=$this->db->query('SELECT id,titre,categorie,statut,created_at,(SELECT COUNT(*) FROM progress p WHERE p.goal_id=goals.id) entries FROM goals ORDER BY created_at DESC LIMIT 300');$this->render('backoffice/recovery/list',['pageTitle'=>'M3 · Modération des objectifs','items'=>$st->fetchAll()]); }
    public function adminDelete(): void { UserController::requireRole('admin');$this->postOnly('m3_admin_list');$id=(int)($_POST['id']??0);$st=$this->db->prepare('DELETE FROM goals WHERE id=:id');$st->execute(['id'=>$id]);flash('success','Objectif supprimé. Aucune note privée n’a été consultée.');redirect('m3_admin_list'); }
    public function adminChangeCategory(): void { UserController::requireRole('admin');$this->postOnly('m3_admin_list');$id=(int)($_POST['id']??0);$category=(string)($_POST['categorie']??'');if(!in_array($category,['alcool','drogues','tabac','autre'],true)){flash('error','Catégorie invalide.');redirect('m3_admin_list');}$st=$this->db->prepare('UPDATE goals SET categorie=:c WHERE id=:id');$st->execute(['c'=>$category,'id'=>$id]);flash('success','Catégorie de l’objectif mise à jour.');redirect('m3_admin_list'); }
    public function adminExport(): void { UserController::requireRole('admin');$rows=$this->goals->aggregateExport();header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="khotwa-m3-statistiques-agregees.csv"');$o=fopen('php://output','w');fwrite($o,"\xEF\xBB\xBF");fputcsv($o,['Categorie','Statut','Nombre']);foreach($rows as $r)fputcsv($o,$r);fclose($o);exit; }
    private function getId(): int { return max(0,(int)($_GET['id']??0)); }
    private function percent(array $g,array $rows): int
    {
        if(!$rows)return 0;$latest=(float)$rows[count($rows)-1]['valeur'];$start=(float)$g['valeur_depart'];$target=(float)$g['valeur_cible'];if($g['type']==='maintenir'){$range=max(1,abs($start-$target));$distance=abs($latest-$target);$p=100-($distance/$range*100);}else{$den=$start-$target;$p=$den>0?(($start-$latest)/$den*100):0;}return (int)max(0,min(100,round($p)));
    }
    private function streak(array $rows): int { if(!$rows)return 0;$dates=array_column($rows,'date_saisie');$set=array_fill_keys($dates,true);$day=new DateTimeImmutable('today');if(!isset($set[$day->format('Y-m-d')]))$day=$day->modify('-1 day');$n=0;while(isset($set[$day->format('Y-m-d')])){$n++;$day=$day->modify('-1 day');}return $n; }
    private function overallStreak(array $rows): int { $by=[];foreach($rows as $r)$by[$r['date_saisie']]=true;$d=new DateTimeImmutable('today');if(!isset($by[$d->format('Y-m-d')]))$d=$d->modify('-1 day');$n=0;while(isset($by[$d->format('Y-m-d')])){$n++;$d=$d->modify('-1 day');}return $n; }
    private function badges(array $g,array $rows): array { $p=$this->percent($g,$rows);$b=[];foreach([25,50,75,100] as $v)if($p>=$v)$b[]=['label'=>$v.' %','icon'=>'🏅'];$s=$this->streak($rows);if($s>=7)$b[]=['label'=>'7 jours de suivi','icon'=>'🔥'];if(count($rows)>=30)$b[]=['label'=>'30 saisies','icon'=>'🌟'];return $b; }
    private function prediction(array $g,array $rows): array { if(count($rows)<3)return ['available'=>false,'message'=>'Ajoute au moins trois saisies pour obtenir une tendance indicative.'];$first=(float)$rows[0]['valeur'];$last=(float)$rows[count($rows)-1]['valeur'];$days=max(1,(strtotime($rows[count($rows)-1]['date_saisie'])-strtotime($rows[0]['date_saisie']))/86400);$rate=($last-$first)/$days;$remaining=abs($last-(float)$g['valeur_cible']);if(abs($rate)<0.0001)return ['available'=>false,'message'=>'La tendance est stable pour le moment. Continue le suivi sans te mettre de pression.'];$toward=($g['type']==='reduire'||$g['type']==='arreter')?$rate<0:abs($last-(float)$g['valeur_cible'])<abs($first-(float)$g['valeur_cible']);if(!$toward)return ['available'=>true,'message'=>'La tendance récente ne se dirige pas clairement vers la cible. Ce n’est pas un échec : un professionnel peut aider à ajuster le plan.','days'=>null];$daysEst=(int)ceil($remaining/max(0.0001,abs($rate)));return ['available'=>true,'message'=>'À rythme constant, la tendance pourrait atteindre la cible dans environ '.$daysEst.' jours. Cette estimation est indicative et non médicale.','days'=>$daysEst]; }
    private function recommendations(array $g,array $rows): array { $r=[];$p=$this->percent($g,$rows);if(!$rows)$r[]='Commence par une petite saisie quotidienne, même très simple.';if($p>=75)$r[]='Tu approches de ton jalon : reconnais les progrès déjà accomplis.';if($this->streak($rows)>=7)$r[]='Tu as construit une belle régularité. Garde un rythme réaliste.';if($g['date_cible']<date('Y-m-d')&&$g['statut']==='en_cours')$r[]='Cet objectif arrive à échéance : tu peux revoir sa date ou demander conseil.';if(!$r)$r[]='Choisis une action positive et réaliste pour aujourd’hui. La régularité compte plus que la perfection.';return $r; }
    private function assistantReply(string $q,array $goals=[]): string { if($q==='')return 'Écris une question pour commencer.';$active=count(array_filter($goals,fn($g)=>$g['statut']==='en_cours'));$context=$active?'

Pour personnaliser ce conseil, ton espace contient actuellement '.$active.' objectif(s) en cours.':'

Tu peux commencer par créer un objectif simple dans ton parcours.';$s=mb_strtolower($q);if(preg_match('/rechute|recommenc|raté|rate|échec|echec/',$s))return 'Une difficulté ou une rechute n’efface pas les efforts précédents. Essaie de repérer ce qui t’a manqué aujourd’hui, sans te juger. Tu peux reprendre ton suivi, choisir une activité positive et réaliste (marche douce, lecture ou échange avec une personne de confiance), puis demander un accompagnement via M2 ou M4.'.$context;if(preg_match('/triste|humeur|stress|angoiss|seul|mal-être|mal etre/',$s))return 'Merci de partager ce ressenti. Prends un moment pour identifier une personne de confiance à qui parler. Si cette difficulté dure ou devient lourde, contacte un professionnel via M2 ou un groupe de soutien M4. Cet assistant ne réalise aucun diagnostic.'.$context;if(preg_match('/objectif|motivé|motivation|progrès|progres/',$s))return 'Découpe ton objectif en une étape concrète et réaliste pour aujourd’hui. Note tes progrès sans chercher la perfection. Si la cible semble trop difficile, tu peux la revoir avec un professionnel.'.$context;return 'Je peux t’aider à réfléchir à tes objectifs, à ta motivation et à des activités positives. Pour un conseil adapté à ta situation, échange avec un professionnel (M2). Je ne pose pas de diagnostic et ne remplace pas un suivi médical.'.$context; }
    private function log(string $action,string $details): void { try{$st=$this->db->prepare('INSERT INTO logs(user_id,action,details,ip) VALUES(:u,:a,:d,:ip)');$st->execute(['u'=>$this->uid(),'a'=>$action,'d'=>$details,'ip'=>$_SERVER['REMOTE_ADDR']??'']);}catch(Throwable $e){error_log($e->getMessage());} }
}
