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
        if(!is_array($texts)||count($texts)<3||count($texts)>30) return [[],['A quiz has between 3 and 30 questions.']];
        foreach($texts as $i=>$text){
            $text=trim((string)$text); $opts=isset($options[$i])&&is_array($options[$i])?$options[$i]:[];
            $opts=array_values(array_filter(array_map(fn($v)=>trim((string)$v),$opts),fn($v)=>$v!==''));
            $c=filter_var($correct[$i]??null,FILTER_VALIDATE_INT);
            if(mb_strlen($text)<5||mb_strlen($text)>500) $errors[]='Question '.($i+1).': invalid text.';
            if(count($opts)<2||count($opts)>6) $errors[]='Question '.($i+1).': between 2 and 6 options.';
            foreach($opts as $op) if(mb_strlen($op)>200) $errors[]='One option is too long.';
            if($c===false||$c===null||$c<0||$c>=count($opts)) $errors[]='Question '.($i+1).': invalid correct answer.';
            $exp=trim((string)($explanations[$i]??''));
            if(mb_strlen($exp)>1000) $errors[]='One explanation is too long.';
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
            if(!$this->csrf()) $errors[]='Invalid CSRF token.';
            $answers=$_POST['answer']??[];
            if(!is_array($answers)||count($answers)!==count($questions)) $errors[]='Answer all the questions.';
            foreach($questions as $i=>$q) if(!isset($answers[$i])||filter_var($answers[$i],FILTER_VALIDATE_INT)===false||(int)$answers[$i]<0||(int)$answers[$i]>=count($q['options'])) $errors[]='Some answers are invalid or missing.';
            if(!$errors){
                $score=0;$correction=[];
                foreach($questions as $i=>$q){
                    $choice=(int)$answers[$i];$ok=$choice===(int)$q['bonne'];if($ok)$score++;
                    $correction[]=['question'=>$q['texte'],'options'=>$q['options'],'chosen'=>$choice,'correct'=>(int)$q['bonne'],'ok'=>$ok,'explication'=>$q['explication']??''];
                }
                // M5 new: keep every attempt (progress and badges); passing the quiz also marks its lesson as finished
                $passed=$score>=(int)$quiz['score_passage'];
                $learning=new LearningModel();
                $learning->recordAttempt((int)$_SESSION['user_id'],$id,$score,count($questions),$passed);
                if($passed && $quiz['lesson_status']==='publie') $learning->markFinished((int)$_SESSION['user_id'],(int)$quiz['lesson_id']);
                $_SESSION['quiz_result']=['quiz_id'=>$id,'lesson_id'=>(int)$quiz['lesson_id'],'title'=>$quiz['titre'],'score'=>$score,'max'=>count($questions),'pass'=>(int)$quiz['score_passage'],'correction'=>$correction];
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
    /** $back = opened from the back office. */
    public function form(bool $back=false):void
    {
        if($back) UserController::requireRole('admin'); else $this->requireTeacherOrAdmin();
        $id=(int)($_GET['id']??0);$quiz=$id?$this->quizzes->find($id):null;
        if(!$id && !empty($_GET['lesson_id'])) {
            $existing=$this->quizzes->forLesson((int)$_GET['lesson_id']);
            $id=(int)($existing['id']??0);
            $quiz=$id?$this->quizzes->find($id):null;
        }
        if($id&&(!$quiz||((int)$quiz['auteur_id']!==(int)$_SESSION['user_id']&&($_SESSION['role']??'')!=='admin'))){http_response_code(403);require __DIR__.'/../views/errors/403.php';return;}
        $lessonId=(int)($_GET['lesson_id']??($quiz['lesson_id']??0));$lesson=$lessonId?$this->lessons->find($lessonId):null;
        if(!$lesson||((int)$lesson['auteur_id']!==(int)$_SESSION['user_id']&&($_SESSION['role']??'')!=='admin')){
            if($back){ $with=$this->quizzes->lessonIdsWithQuiz(); $this->render('backoffice/education/quiz_pick',['lessons'=>array_values(array_filter($this->lessons->all(),fn($l)=>!in_array((int)$l['id'],$with,true)))]); return; }
            flash('error','Choose one of your lessons.');redirect('lesson_mine');}
        $errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST'){
            if(!$this->csrf())$errors[]='Invalid CSRF token.';
            $title=trim((string)($_POST['titre']??''));
            $gameType=(string)($_POST['game_type']??'questions');
            if(!in_array($gameType,['questions','chess','memory','connect4'],true)) $errors[]='Invalid content type.';
            if($gameType==='questions'){[$questions,$qe]=$this->parseQuestions();$errors=array_merge($errors,$qe);}else{$questions=[];}
            $pass=filter_var($_POST['score_passage']??null,FILTER_VALIDATE_INT);
            if(mb_strlen($title)<3||mb_strlen($title)>150)$errors[]='Invalid quiz title.';
            if($gameType==='questions' && ($pass===false||$pass<1||$pass>count($questions)))$errors[]='The pass mark must be between 1 and the number of questions.';
            if(!$errors){
                if($id)$this->quizzes->update($id,$title,$questions,$pass===false?1:$pass,$gameType);else $this->quizzes->create($lessonId,$title,$questions,$pass===false?1:$pass,$gameType);
                if($back){flash('success',$gameType==='questions'?'Quiz saved.':'Game saved.');redirect('admin_quizzes');}
                flash('success', $gameType==='questions' ? 'Quiz saved.' : 'Game saved. You can preview it from your lesson or publish it for your learners.');redirect('lesson_mine');
            }
        }
        $questions=$quiz?$this->quizzes->decode($quiz):[];
        $this->render(($back?'backoffice':'frontoffice').'/education/quiz_form',['lesson'=>$lesson,'quiz'=>$quiz,'questions'=>$questions,'errors'=>$errors]);
    }
    public function deleteMine():void
    {
        $this->requireTeacherOrAdmin();
        if($_SERVER['REQUEST_METHOD']!=='POST'||!$this->csrf()){flash('error','Invalid request.');redirect('lesson_mine');}
        $id=(int)($_POST['id']??0);$quiz=$this->quizzes->find($id);
        if($quiz && ((int)$quiz['auteur_id']===(int)$_SESSION['user_id'] || ($_SESSION['role']??'')==='admin')) {
            $this->quizzes->delete($id); flash('success','Quiz deleted.');
        } else { flash('error','You can only delete your own quizzes.'); }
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
        if($_SERVER['REQUEST_METHOD']!=='POST'||!$this->csrf()){flash('error','Invalid request.');redirect('admin_quizzes');}
        $this->quizzes->delete((int)($_POST['id']??0));flash('success','Quiz deleted.');redirect('admin_quizzes');
    }
}
