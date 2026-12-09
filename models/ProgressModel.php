<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

/** M3 entity 2/2: Progress. A progress row is accessible only through its owner's goal. */
class ProgressModel
{
    private PDO $db;
    public function __construct(?PDO $db = null) { $this->db = $db ?? Database::getConnexion(); }
    public function forGoal(int $goalId,int $userId): array
    { $st=$this->db->prepare('SELECT p.* FROM progress p INNER JOIN goals g ON g.id=p.goal_id WHERE p.goal_id=:gid AND g.user_id=:uid ORDER BY p.date_saisie ASC'); $st->execute(['gid'=>$goalId,'uid'=>$userId]); return $st->fetchAll(); }
    public function findForDate(int $goalId,int $userId,string $date): ?array
    { $st=$this->db->prepare('SELECT p.* FROM progress p JOIN goals g ON g.id=p.goal_id WHERE p.goal_id=:gid AND g.user_id=:uid AND p.date_saisie=:d'); $st->execute(['gid'=>$goalId,'uid'=>$userId,'d'=>$date]); $r=$st->fetch(); return $r ?: null; }
    public function save(int $goalId,int $userId,string $date,float $value,int $mood,string $note): void
    {
        $sql='INSERT INTO progress (goal_id,date_saisie,valeur,humeur,note) SELECT g.id,:d,:v,:m,:n FROM goals g WHERE g.id=:gid AND g.user_id=:uid AND g.statut = "en_cours" ON DUPLICATE KEY UPDATE valeur=VALUES(valeur), humeur=VALUES(humeur), note=VALUES(note)';
        $st=$this->db->prepare($sql); $st->execute(['d'=>$date,'v'=>$value,'m'=>$mood,'n'=>$note,'gid'=>$goalId,'uid'=>$userId]);
        if ($st->rowCount()===0 && !$this->findForDate($goalId,$userId,$date)) throw new RuntimeException('Objectif inaccessible ou clôturé.');
    }
    public function delete(int $progressId,int $userId): bool
    { $st=$this->db->prepare('DELETE p FROM progress p JOIN goals g ON g.id=p.goal_id WHERE p.id=:pid AND g.user_id=:uid AND p.date_saisie=CURDATE()'); $st->execute(['pid'=>$progressId,'uid'=>$userId]); return $st->rowCount()>0; }
    public function allMoodForUser(int $userId,int $days=90): array
    { $days=max(1,min(365,$days)); $st=$this->db->prepare("SELECT p.date_saisie, ROUND(AVG(p.humeur)) humeur FROM progress p JOIN goals g ON g.id=p.goal_id WHERE g.user_id=:uid AND p.date_saisie>=DATE_SUB(CURDATE(), INTERVAL {$days} DAY) GROUP BY p.date_saisie ORDER BY p.date_saisie"); $st->execute(['uid'=>$userId]); return $st->fetchAll(); }
    public function moodSummary(int $userId): array
    { $st=$this->db->prepare('SELECT COUNT(*) n, AVG(d.humeur) moyenne, SUM(d.humeur<=1) tres_bas, MAX(d.date_saisie) derniere_saisie FROM (SELECT p.date_saisie, AVG(p.humeur) humeur FROM progress p JOIN goals g ON g.id=p.goal_id WHERE g.user_id=:uid AND p.date_saisie>=DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY p.date_saisie) d'); $st->execute(['uid'=>$userId]); return $st->fetch() ?: ['n'=>0,'moyenne'=>null,'tres_bas'=>0,'derniere_saisie'=>null]; }
    public function recentMoodLowDays(int $userId,int $limit=3): int
    { $st=$this->db->prepare('SELECT p.date_saisie, ROUND(AVG(p.humeur)) humeur FROM progress p JOIN goals g ON g.id=p.goal_id WHERE g.user_id=:uid AND p.date_saisie>=DATE_SUB(CURDATE(), INTERVAL 2 DAY) AND p.date_saisie<=CURDATE() GROUP BY p.date_saisie ORDER BY p.date_saisie'); $st->execute(['uid'=>$userId]); $rows=$st->fetchAll(); if(count($rows)!==3)return 0; foreach($rows as $r) if((int)$r['humeur']>1)return 0; return 3; }
}
