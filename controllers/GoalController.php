<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/GoalModel.php';

class GoalController
{
    private PDO $db; private GoalModel $goals;
    public function __construct() { $this->db=Database::getConnexion(); $this->goals=new GoalModel($this->db); }
    private function uid(): int { return (int)$_SESSION['user_id']; }
    private function postOnly(string $back, array $params=[]): void { if($_SERVER['REQUEST_METHOD']!=='POST' || !UserController::checkCsrf()){ flash('error','Invalid request or expired security token.'); redirect($back,$params); } }
    private function render(string $view,array $data=[]): void { extract($data,EXTR_SKIP); require __DIR__.'/../views/'.$view.'.php'; }
    public function adminList(): void { UserController::requireRole('admin');$items=$this->db->query('SELECT id,titre,categorie,statut,created_at,(SELECT COUNT(*) FROM progress p WHERE p.goal_id=goals.id) entries FROM goals ORDER BY created_at DESC LIMIT 300')->fetchAll();$this->render('backoffice/recovery/list',['items'=>$items,'stats'=>$this->goals->adminStats(),'reflections'=>(new GardenModel($this->db))->reflectionStats()]); }
    public function adminDelete(): void { UserController::requireRole('admin');$this->postOnly('m3_admin_list');$id=(int)($_POST['id']??0);$st=$this->db->prepare('DELETE FROM goals WHERE id=:id');$st->execute(['id'=>$id]);flash('success','Goal deleted. No private notes were viewed.');redirect('m3_admin_list'); }
    public function adminChangeCategory(): void { UserController::requireRole('admin');$this->postOnly('m3_admin_list');$id=(int)($_POST['id']??0);$category=(string)($_POST['categorie']??'');if(!in_array($category,['alcool','drogues','tabac','autre'],true)){flash('error','Invalid category.');redirect('m3_admin_list');}$st=$this->db->prepare('UPDATE goals SET categorie=:c WHERE id=:id');$st->execute(['c'=>$category,'id'=>$id]);flash('success','Goal category updated.');redirect('m3_admin_list'); }
    public function adminExport(): void { UserController::requireRole('admin');$rows=$this->goals->aggregateExport();header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="khotwa-m3-statistiques-agregees.csv"');$o=fopen('php://output','w');fwrite($o,"\xEF\xBB\xBF");fputcsv($o,['Categorie','Statut','Nombre']);foreach($rows as $r)fputcsv($o,$r);fclose($o);exit; }
    private function log(string $action,string $details): void { try{$st=$this->db->prepare('INSERT INTO logs(user_id,action,details,ip) VALUES(:u,:a,:d,:ip)');$st->execute(['u'=>$this->uid(),'a'=>$action,'d'=>$details,'ip'=>$_SERVER['REMOTE_ADDR']??'']);}catch(Throwable $e){error_log($e->getMessage());} }
}
