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
        if(mb_strlen($d['titre'])<3 || mb_strlen($d['titre'])>150) $errors[]='Le titre doit contenir entre 3 et 150 caractères.';
        if(mb_strlen($d['resume'])>300) $errors[]='Le résumé ne doit pas dépasser 300 caractères.';
        if($d['contenu']==='' || mb_strlen($d['contenu'])>50000) $errors[]='Le contenu est obligatoire (50 000 caractères maximum).';
        if(!in_array($d['niveau'],['debutant','intermediaire','avance'],true)) $errors[]='Niveau invalide.';
        if(!in_array($d['categorie'],['alcool','drogues','tabac','sante_mentale','proches'],true)) $errors[]='Catégorie invalide.';
        if($d['video_url']!==''){
            $host=parse_url($d['video_url'],PHP_URL_HOST);
            if(!filter_var($d['video_url'],FILTER_VALIDATE_URL) || !in_array(strtolower((string)$host),['youtube.com','www.youtube.com','youtu.be','www.youtube-nocookie.com'],true)) $errors[]='La vidéo doit être une URL YouTube valide.';
        }
        return [$d,$errors];
    }

    private function handleImage(?array $file, ?string $current = null): array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [$current, null];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return [$current, "Échec de l'envoi de l'image."];
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) return [$current, 'Image trop lourde (2 Mo maximum).'];
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
        if(!$ext || !@getimagesize($file['tmp_name'])) return [$current,'Image invalide (JPG, PNG ou WEBP uniquement).'];
        $name=bin2hex(random_bytes(16)).'.'.$ext;
        if(!move_uploaded_file($file['tmp_name'],__DIR__.'/../img/uploads/'.$name)) return [$current,"Impossible d'enregistrer l'image."];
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
        $this->render('frontoffice/education/catalogue',['lessons'=>$items,'q'=>$q,'category'=>$cat,'level'=>$level]);
    }
    public function show(): void
    {
        $id=(int)($_GET['id']??0); $lesson=$this->lessons->find($id);
        if(!$lesson || ($lesson['statut']!=='publie' && (empty($_SESSION['user_id']) || ((int)$_SESSION['user_id']!==(int)$lesson['auteur_id'] && ($_SESSION['role']??'')!=='admin')))){
            http_response_code(404); require __DIR__.'/../views/errors/404.php'; return;
        }
        if($lesson['statut']==='publie') $this->lessons->incrementViews($id);
        $quiz=$this->quizzes->forLesson($id);
        $this->render('frontoffice/education/lesson',['lesson'=>$lesson,'quiz'=>$quiz]);
    }
    public function mine(): void
    {
        $this->requireTeacherOrAdmin();
        $items=$this->lessons->mine((int)$_SESSION['user_id']);
        $this->render('frontoffice/education/my_lessons',['lessons'=>$items]);
    }
    public function form(): void
    {
        $this->requireTeacherOrAdmin();
        $id=(int)($_GET['id']??0); $lesson=$id ? $this->lessons->find($id) : null;
        if($id && (!$lesson || ((int)$lesson['auteur_id']!==(int)$_SESSION['user_id'] && ($_SESSION['role']??'')!=='admin'))){ http_response_code(403); require __DIR__.'/../views/errors/403.php'; return; }
        $errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST'){
            if(!$this->csrf()) $errors[]='Jeton CSRF invalide.';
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
                flash('success','Leçon enregistrée en brouillon. Elle sera visible après publication par l’administrateur.');
                redirect('lesson_mine');
            }
        }
        $this->render('frontoffice/education/lesson_form',['lesson'=>$lesson,'errors'=>$errors]);
    }
    public function deleteMine(): void
    {
        $this->requireTeacherOrAdmin();
        if($_SERVER['REQUEST_METHOD']!=='POST' || !$this->csrf()){ flash('error','Requête invalide.'); redirect('lesson_mine'); }
        $id=(int)($_POST['id']??0); $lesson=$this->lessons->find($id);
        if($lesson && ((int)$lesson['auteur_id']===(int)$_SESSION['user_id'] || ($_SESSION['role']??'')==='admin')) {
            $this->lessons->delete($id); $this->removeImage($lesson['image']??null);
            flash('success','Leçon supprimée.');
        } else { flash('error','Tu ne peux supprimer que tes propres leçons.'); }
        redirect('lesson_mine');
    }
    public function adminList(): void
    {
        UserController::requireRole('admin');
        $this->render('backoffice/education/lessons',['lessons'=>$this->lessons->all(),'stats'=>$this->lessons->stats()]);
    }
    public function adminStatus(): void
    {
        UserController::requireRole('admin');
        if($_SERVER['REQUEST_METHOD']!=='POST' || !$this->csrf()){ flash('error','Requête invalide.'); redirect('admin_lessons'); }
        $id=(int)($_POST['id']??0); $status=(string)($_POST['statut']??'');
        if(in_array($status,['brouillon','publie'],true) && $this->lessons->find($id)) $this->lessons->setStatus($id,$status);
        flash('success','Statut de la leçon mis à jour.'); redirect('admin_lessons');
    }
    public function adminDelete(): void
    {
        UserController::requireRole('admin');
        if($_SERVER['REQUEST_METHOD']!=='POST' || !$this->csrf()){ flash('error','Requête invalide.'); redirect('admin_lessons'); }
        $id=(int)($_POST['id']??0); $lesson=$this->lessons->find($id);
        if($lesson){$this->lessons->delete($id);$this->removeImage($lesson['image']??null);}
        flash('success','Leçon supprimée.'); redirect('admin_lessons');
    }
}
