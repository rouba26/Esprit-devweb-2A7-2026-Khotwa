<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/LessonModel.php';
require_once __DIR__ . '/../models/QuizModel.php';
require_once __DIR__ . '/UserController.php';

class QuizController
{
    private LessonModel $lessons;
    private QuizModel $quizzes;
    public function __construct(){ $this->lessons=new LessonModel(); $this->quizzes=new QuizModel(); }
    private function requireTeacherOrAdmin():void
    {
        UserController::requireRole('professional','admin');
        if (($_SESSION['role'] ?? '') === 'professional') {
            $st=Database::getConnexion()->prepare("SELECT valide FROM users WHERE id=:id");
            $st->execute(['id'=>(int)$_SESSION['user_id']]);
            if (!(int)$st->fetchColumn()) { http_response_code(403); require __DIR__.'/../views/errors/403.php'; exit; }
        }
    }
    private function render(string $view,array $data=[]):void{extract($data,EXTR_SKIP);require __DIR__.'/../views/'.$view.'.php';}
    private function csrf():bool{$t=$_POST['csrf_token']??'';return is_string($t)&&!empty($_SESSION['csrf_token'])&&hash_equals($_SESSION['csrf_token'],$t);}

    private function parseQuestions():array
    {
        $texts=$_POST['question']??[]; $options=$_POST['options']??[]; $correct=$_POST['correct']??[]; $explanations=$_POST['explanation']??[];
        $out=[];$errors=[];
        if(!is_array($texts)||count($texts)<3||count($texts)>30) return [[],['Un quiz doit contenir entre 3 et 30 questions.']];
        foreach($texts as $i=>$text){
            $text=trim((string)$text); $opts=isset($options[$i])&&is_array($options[$i])?$options[$i]:[];
            $opts=array_values(array_filter(array_map(fn($v)=>trim((string)$v),$opts),fn($v)=>$v!==''));
            $c=filter_var($correct[$i]??null,FILTER_VALIDATE_INT);
            if(mb_strlen($text)<5||mb_strlen($text)>500) $errors[]='Question '.($i+1).' : texte invalide.';
            if(count($opts)<2||count($opts)>6) $errors[]='Question '.($i+1).' : entre 2 et 6 options.';
            foreach($opts as $op) if(mb_strlen($op)>200) $errors[]='Une option est trop longue.';
            if($c===false||$c===null||$c<0||$c>=count($opts)) $errors[]='Question '.($i+1).' : réponse correcte invalide.';
            $exp=trim((string)($explanations[$i]??''));
            if(mb_strlen($exp)>1000) $errors[]='Explication trop longue.';
            $out[]=['texte'=>$text,'options'=>$opts,'bonne'=>(int)$c,'explication'=>$exp];
        }
        return [$out,$errors];
    }
    public function take():void
    {
        UserController::requireAuth();
        $id=(int)($_GET['id']??0); $quiz=$this->quizzes->find($id);
        if(!$quiz || ($quiz['lesson_status']!=='publie' && (int)$quiz['auteur_id']!==(int)($_SESSION['user_id']??0) && ($_SESSION['role']??'')!=='admin')){http_response_code(404);require __DIR__.'/../views/errors/404.php';return;}
        $questions=$this->quizzes->decode($quiz);
        if (($quiz['game_type'] ?? 'questions') !== 'questions') {
            $this->render('frontoffice/education/game',['quiz'=>$quiz,'gameType'=>$quiz['game_type']]);
            return;
        }
        $errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST'){
            if(!$this->csrf()) $errors[]='Jeton CSRF invalide.';
            $answers=$_POST['answer']??[];
            if(!is_array($answers)||count($answers)!==count($questions)) $errors[]='Réponds à toutes les questions.';
            foreach($questions as $i=>$q) if(!isset($answers[$i])||filter_var($answers[$i],FILTER_VALIDATE_INT)===false||(int)$answers[$i]<0||(int)$answers[$i]>=count($q['options'])) $errors[]='Certaines réponses sont invalides ou manquantes.';
            if(!$errors){
                $score=0;$correction=[];
                foreach($questions as $i=>$q){
                    $choice=(int)$answers[$i];$ok=$choice===(int)$q['bonne'];if($ok)$score++;
                    $correction[]=['question'=>$q['texte'],'options'=>$q['options'],'chosen'=>$choice,'correct'=>(int)$q['bonne'],'ok'=>$ok,'explication'=>$q['explication']??''];
                }
                $_SESSION['quiz_result']=['quiz_id'=>$id,'score'=>$score,'max'=>count($questions),'pass'=>(int)$quiz['score_passage'],'correction'=>$correction];
                redirect('quiz_result');
            }
        }
        // The correct answer and explanations are deliberately not sent to the form.
        $safeQuestions=array_map(fn($q)=>['texte'=>$q['texte'],'options'=>$q['options']],$questions);
        $this->render('frontoffice/education/quiz',['quiz'=>$quiz,'questions'=>$safeQuestions,'errors'=>$errors]);
    }
    public function result():void
    {
        UserController::requireAuth();
        $result=$_SESSION['quiz_result']??null;
        if(!$result){redirect('academy');}
        unset($_SESSION['quiz_result']);
        $this->render('frontoffice/education/result',['result'=>$result]);
    }
    public function form():void
    {
        $this->requireTeacherOrAdmin();
        $id=(int)($_GET['id']??0);$quiz=$id?$this->quizzes->find($id):null;
        if(!$id && !empty($_GET['lesson_id'])) {
            $existing=$this->quizzes->forLesson((int)$_GET['lesson_id']);
            $id=(int)($existing['id']??0);
            $quiz=$id?$this->quizzes->find($id):null;
        }
        if($id&&(!$quiz||((int)$quiz['auteur_id']!==(int)$_SESSION['user_id']&&($_SESSION['role']??'')!=='admin'))){http_response_code(403);require __DIR__.'/../views/errors/403.php';return;}
        $lessonId=(int)($_GET['lesson_id']??($quiz['lesson_id']??0));$lesson=$lessonId?$this->lessons->find($lessonId):null;
        if(!$lesson||((int)$lesson['auteur_id']!==(int)$_SESSION['user_id']&&($_SESSION['role']??'')!=='admin')){flash('error','Choisis une de tes leçons.');redirect('lesson_mine');}
        $errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST'){
            if(!$this->csrf())$errors[]='Jeton CSRF invalide.';
            $title=trim((string)($_POST['titre']??''));
            $gameType=(string)($_POST['game_type']??'questions');
            if(!in_array($gameType,['questions','chess','memory','connect4'],true)) $errors[]='Type de contenu invalide.';
            if($gameType==='questions'){[$questions,$qe]=$this->parseQuestions();$errors=array_merge($errors,$qe);}else{$questions=[];}
            $pass=filter_var($_POST['score_passage']??null,FILTER_VALIDATE_INT);
            if(mb_strlen($title)<3||mb_strlen($title)>150)$errors[]='Titre du quiz invalide.';
            if($gameType==='questions' && ($pass===false||$pass<1||$pass>count($questions)))$errors[]='Le seuil doit être compris entre 1 et le nombre de questions.';
            if(!$errors){
                if($id)$this->quizzes->update($id,$title,$questions,$pass===false?1:$pass,$gameType);else $this->quizzes->create($lessonId,$title,$questions,$pass===false?1:$pass,$gameType);
                flash('success', $gameType==='questions' ? 'Quiz enregistré.' : 'Jeu enregistré. Tu peux le prévisualiser depuis ta leçon ou le publier pour tes apprenants.');redirect('lesson_mine');
            }
        }
        $questions=$quiz?$this->quizzes->decode($quiz):[];
        $this->render('frontoffice/education/quiz_form',['lesson'=>$lesson,'quiz'=>$quiz,'questions'=>$questions,'errors'=>$errors]);
    }
    public function deleteMine():void
    {
        $this->requireTeacherOrAdmin();
        if($_SERVER['REQUEST_METHOD']!=='POST'||!$this->csrf()){flash('error','Requête invalide.');redirect('lesson_mine');}
        $id=(int)($_POST['id']??0);$quiz=$this->quizzes->find($id);
        if($quiz && ((int)$quiz['auteur_id']===(int)$_SESSION['user_id'] || ($_SESSION['role']??'')==='admin')) {
            $this->quizzes->delete($id); flash('success','Quiz supprimé.');
        } else { flash('error','Tu ne peux supprimer que tes propres quiz.'); }
        redirect('lesson_mine');
    }
    public function adminList():void
    {
        UserController::requireRole('admin');
        $this->render('backoffice/education/quizzes',['quizzes'=>$this->quizzes->all()]);
    }
    public function adminDelete():void
    {
        UserController::requireRole('admin');
        if($_SERVER['REQUEST_METHOD']!=='POST'||!$this->csrf()){flash('error','Requête invalide.');redirect('admin_quizzes');}
        $this->quizzes->delete((int)($_POST['id']??0));flash('success','Quiz supprimé.');redirect('admin_quizzes');
    }
}
