<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/LessonModel.php';
require_once __DIR__ . '/../models/QuizModel.php';
require_once __DIR__ . '/UserController.php';

class LessonController
{
    private LessonModel $lessons;
    private QuizModel $quizzes;
    public function __construct() { $this->lessons=new LessonModel(); $this->quizzes=new QuizModel(); }

    private function requireTeacherOrAdmin(): void
    {
        UserController::requireRole('professional','admin');
        if (($_SESSION['role'] ?? '') === 'professional') {
            $st=Database::getConnexion()->prepare("SELECT valide FROM users WHERE id=:id");
            $st->execute(['id'=>(int)$_SESSION['user_id']]);
            if (!(int)$st->fetchColumn()) {
                http_response_code(403); require __DIR__.'/../views/errors/403.php'; exit;
            }
        }
    }
    private function render(string $view, array $data=[]): void
    {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../views/' . $view . '.php';
    }
    private function csrf(): bool
    {
        $t=$_POST['csrf_token'] ?? '';
        return is_string($t) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'],$t);
    }
    private function validData(): array
    {
        $d=[
            'titre'=>trim((string)($_POST['titre']??'')),
            'resume'=>trim((string)($_POST['resume']??'')),
            'contenu'=>trim((string)($_POST['contenu']??'')),
            'niveau'=>(string)($_POST['niveau']??'debutant'),
            'categorie'=>(string)($_POST['categorie']??''),
            'video_url'=>trim((string)($_POST['video_url']??'')),
            'image'=>'',
        ];
        $errors=[];
        if(mb_strlen($d['titre'])<3 || mb_strlen($d['titre'])>150) $errors[]='The title must be between 3 and 150 characters.';
        if(mb_strlen($d['resume'])>300) $errors[]='The summary must not exceed 300 characters.';
        if($d['contenu']==='' || mb_strlen($d['contenu'])>50000) $errors[]='Content is required (50,000 characters maximum).';
        if(!in_array($d['niveau'],['debutant','intermediaire','avance'],true)) $errors[]='Invalid level.';
        if(!in_array($d['categorie'],['alcool','drogues','tabac','sante_mentale','proches'],true)) $errors[]='Invalid category.';
        if($d['video_url']!==''){
            $host=parse_url($d['video_url'],PHP_URL_HOST);
            if(!filter_var($d['video_url'],FILTER_VALIDATE_URL) || !in_array(strtolower((string)$host),['youtube.com','www.youtube.com','youtu.be','www.youtube-nocookie.com'],true)) $errors[]='The video must be a valid YouTube URL.';
        }
        return [$d,$errors];
    }

    private function handleImage(?array $file, ?string $current = null): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [$current, null];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return [$current, "The image upload failed."];
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) return [$current, 'Image too large (2 MB at most).'];
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
        if(!$ext || !@getimagesize($file['tmp_name'])) return [$current,'Invalid image (JPG, PNG or WEBP only).'];
        $name=bin2hex(random_bytes(16)).'.'.$ext;
        if(!move_uploaded_file($file['tmp_name'],__DIR__.'/../img/uploads/'.$name)) return [$current,'The image could not be saved.'];
        return [$name,null];
    }
    private function removeImage(?string $name): void
    {
        if($name){$path=__DIR__.'/../img/uploads/'.basename($name);if(is_file($path))@unlink($path);}
    }

    public function catalogue(): void
    {
        $q=trim((string)($_GET['q']??'')); $cat=(string)($_GET['categorie']??''); $level=(string)($_GET['niveau']??'');
        $items=$this->lessons->published($q,$cat,$level);
        // M5 new: reading time on each lesson, and a filter on it (short / medium / long)
        $length=(string)($_GET['duree']??'');
        foreach($items as &$it){ $it['minutes']=LearningModel::readingMinutes((string)$it['contenu']); } unset($it);
        $ranges=['short'=>[0,3],'medium'=>[4,8],'long'=>[9,PHP_INT_MAX]];
        if(isset($ranges[$length])){ [$lo,$hi]=$ranges[$length]; $items=array_values(array_filter($items,fn($it)=>$it['minutes']>=$lo&&$it['minutes']<=$hi)); } else { $length=''; }
        $uid=(int)($_SESSION['user_id']??0);
        $learning=new LearningModel();
        $this->render('frontoffice/education/catalogue',['lessons'=>$items,'q'=>$q,'category'=>$cat,'level'=>$level,'length'=>$length,
            'finishedIds'=>$learning->finishedIds($uid),'savedIds'=>$learning->savedIds($uid),'summary'=>$learning->summary($uid),
            'myth'=>$learning->mythOfDay($uid),'quizLessons'=>$this->quizzes->lessonIdsWithQuiz()]);
    }
    public function show(): void
    {
        $id=(int)($_GET['id']??0); $lesson=$this->lessons->find($id);
        if(!$lesson || ($lesson['statut']!=='publie' && (empty($_SESSION['user_id']) || ((int)$_SESSION['user_id']!==(int)$lesson['auteur_id'] && ($_SESSION['role']??'')!=='admin')))){
            http_response_code(404); require __DIR__.'/../views/errors/404.php'; return;
        }
        if($lesson['statut']==='publie') $this->lessons->incrementViews($id);
        $quiz=$this->quizzes->forLesson($id);
        $uid=(int)($_SESSION['user_id']??0); $learning=new LearningModel();
        $best=$quiz ? ($learning->bestScores($uid)[(int)$quiz['id']] ?? null) : null;
        $this->render('frontoffice/education/lesson',['lesson'=>$lesson,'quiz'=>$quiz,'minutes'=>LearningModel::readingMinutes((string)$lesson['contenu']),
            'isFinished'=>in_array($id,$learning->finishedIds($uid),true),'isSaved'=>in_array($id,$learning->savedIds($uid),true),'best'=>$best,
            // next books on the same shelf
            'related'=>array_slice(array_values(array_filter($this->lessons->published('',(string)$lesson['categorie'],''),fn($l)=>(int)$l['id']!==$id)),0,3)]);
    }
    public function mine(): void
    {
        $this->requireTeacherOrAdmin();
        $items=$this->lessons->mine((int)$_SESSION['user_id']);
        $this->render('frontoffice/education/my_lessons',['lessons'=>$items]);
    }
    /** $back = opened from the back office: the team can publish directly. */
    public function form(bool $back = false): void
    {
        if($back) UserController::requireRole('admin'); else $this->requireTeacherOrAdmin();
        $id=(int)($_GET['id']??0); $lesson=$id ? $this->lessons->find($id) : null;
        if($id && (!$lesson || ((int)$lesson['auteur_id']!==(int)$_SESSION['user_id'] && ($_SESSION['role']??'')!=='admin'))){ http_response_code(403); require __DIR__.'/../views/errors/403.php'; return; }
        $errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST'){
            if(!$this->csrf()) $errors[]='Invalid CSRF token.';
            [$d,$validation]=$this->validData(); $errors=array_merge($errors,$validation);
            $image=$lesson['image']??null;
            if(!$errors) {
                [$image,$imageError]=$this->handleImage($_FILES['image']??null,$image);
                if($imageError) $errors[]=$imageError;
            }
            $d['image']=$image;
            if(!$errors){
                $oldImage=$lesson['image']??null;
                if($id) $this->lessons->update($id,$d); else $id=$this->lessons->create($d,(int)$_SESSION['user_id']);
                if($oldImage && $image!==$oldImage) $this->removeImage($oldImage);
                if($back){
                    if(!empty($_POST['publish'])) $this->lessons->setStatus($id,'publie');
                    flash('success',!empty($_POST['publish'])?'Lesson saved and published.':'Lesson saved as a draft.');
                    redirect('admin_lessons');
                }
                flash('success','Lesson saved as a draft. It will be visible once the administrator publishes it.');
                redirect('lesson_mine');
            }
        }
        $this->render(($back?'backoffice':'frontoffice').'/education/lesson_form',['lesson'=>$lesson,'errors'=>$errors]);
    }
    public function deleteMine(): void
    {
        $this->requireTeacherOrAdmin();
        if($_SERVER['REQUEST_METHOD']!=='POST' || !$this->csrf()){ flash('error','Invalid request.'); redirect('lesson_mine'); }
        $id=(int)($_POST['id']??0); $lesson=$this->lessons->find($id);
        if($lesson && ((int)$lesson['auteur_id']===(int)$_SESSION['user_id'] || ($_SESSION['role']??'')==='admin')) {
            $this->lessons->delete($id); $this->removeImage($lesson['image']??null);
            flash('success','Lesson deleted.');
        } else { flash('error','You can only delete your own lessons.'); }
        redirect('lesson_mine');
    }
    public function adminList(): void
    {
        UserController::requireRole('admin');
        $this->render('backoffice/education/lessons',['lessons'=>$this->lessons->all(),'quizLessons'=>$this->quizzes->lessonIdsWithQuiz()]);
    }
    public function adminStatus(): void
    {
        UserController::requireRole('admin');
        if($_SERVER['REQUEST_METHOD']!=='POST' || !$this->csrf()){ flash('error','Invalid request.'); redirect('admin_lessons'); }
        $id=(int)($_POST['id']??0); $status=(string)($_POST['statut']??'');
        if(in_array($status,['brouillon','publie'],true) && $this->lessons->find($id)) $this->lessons->setStatus($id,$status);
        flash('success','Lesson status updated.'); redirect('admin_lessons');
    }
    public function adminDelete(): void
    {
        UserController::requireRole('admin');
        if($_SERVER['REQUEST_METHOD']!=='POST' || !$this->csrf()){ flash('error','Invalid request.'); redirect('admin_lessons'); }
        $id=(int)($_POST['id']??0); $lesson=$this->lessons->find($id);
        if($lesson){$this->lessons->delete($id);$this->removeImage($lesson['image']??null);}
        flash('success','Lesson deleted.'); redirect('admin_lessons');
    }
}
