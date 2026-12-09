<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

/** M3 entity 1/2: Goal. All user-facing reads are ownership-scoped. */
class GoalModel
{
    private PDO $db;
    public function __construct(?PDO $db = null) { $this->db = $db ?? Database::getConnexion(); }

    public function allForUser(int $userId, string $status = '', string $category = ''): array
    {
        $sql = 'SELECT g.*, (SELECT COUNT(*) FROM progress p WHERE p.goal_id=g.id) AS entries,
                (SELECT MAX(date_saisie) FROM progress p WHERE p.goal_id=g.id) AS last_entry
                FROM goals g WHERE g.user_id=:uid';
        $params = ['uid'=>$userId];
        if (in_array($status, ['en_cours','en_pause','atteint','abandonne'], true)) { $sql .= ' AND g.statut=:status'; $params['status']=$status; }
        if (in_array($category, ['alcool','drogues','tabac','autre'], true)) { $sql .= ' AND g.categorie=:category'; $params['category']=$category; }
        $sql .= ' ORDER BY FIELD(g.statut,"en_cours","en_pause","atteint","abandonne"), g.date_cible ASC, g.created_at DESC';
        $st=$this->db->prepare($sql); $st->execute($params); return $st->fetchAll();
    }
    public function findOwned(int $id, int $userId): ?array
    {
        $st=$this->db->prepare('SELECT * FROM goals WHERE id=:id AND user_id=:uid LIMIT 1');
        $st->execute(['id'=>$id,'uid'=>$userId]); $r=$st->fetch(); return $r ?: null;
    }
    public function create(int $userId, array $d): int
    {
        $st=$this->db->prepare('INSERT INTO goals (user_id,titre,description,type,categorie,valeur_depart,valeur_cible,unite,date_debut,date_cible,statut) VALUES (:uid,:titre,:description,:type,:categorie,:depart,:cible,:unite,:debut,:fin,"en_cours")');
        $st->execute(['uid'=>$userId,'titre'=>$d['titre'],'description'=>$d['description'],'type'=>$d['type'],'categorie'=>$d['categorie'],'depart'=>$d['valeur_depart'],'cible'=>$d['valeur_cible'],'unite'=>$d['unite'],'debut'=>$d['date_debut'],'fin'=>$d['date_cible']]); return (int)$this->db->lastInsertId();
    }
    public function updateOwned(int $id,int $userId,array $d): bool
    {
        $st=$this->db->prepare('UPDATE goals SET titre=:titre, description=:description, type=:type, categorie=:categorie, valeur_depart=:depart, valeur_cible=:cible, unite=:unite, date_debut=:debut, date_cible=:fin WHERE id=:id AND user_id=:uid AND statut IN ("en_cours","en_pause")');
        $st->execute(['titre'=>$d['titre'],'description'=>$d['description'],'type'=>$d['type'],'categorie'=>$d['categorie'],'depart'=>$d['valeur_depart'],'cible'=>$d['valeur_cible'],'unite'=>$d['unite'],'debut'=>$d['date_debut'],'fin'=>$d['date_cible'],'id'=>$id,'uid'=>$userId]); return $st->rowCount()>0;
    }
    public function changeStatus(int $id,int $userId,string $status): bool
    {
        $st=$this->db->prepare('UPDATE goals SET statut=:status WHERE id=:id AND user_id=:uid'); $st->execute(['status'=>$status,'id'=>$id,'uid'=>$userId]); return $st->rowCount()>0;
    }
    public function deleteOwned(int $id,int $userId): bool
    { $st=$this->db->prepare('DELETE FROM goals WHERE id=:id AND user_id=:uid'); $st->execute(['id'=>$id,'uid'=>$userId]); return $st->rowCount()>0; }

    /** Admin-safe aggregate only: never selects descriptions, notes or mood entries. */
    public function adminStats(): array
    {
        $status=$this->db->query('SELECT statut, COUNT(*) total FROM goals GROUP BY statut')->fetchAll();
        $cats=$this->db->query('SELECT categorie, COUNT(*) total FROM goals GROUP BY categorie')->fetchAll();
        $monthly=$this->db->query('SELECT DATE_FORMAT(created_at,"%Y-%m") mois, COUNT(*) total FROM goals WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) GROUP BY mois ORDER BY mois')->fetchAll();
        $total=(int)$this->db->query('SELECT COUNT(*) FROM goals')->fetchColumn();
        $done=(int)$this->db->query('SELECT COUNT(*) FROM goals WHERE statut="atteint"')->fetchColumn();
        $mood=$this->db->query('SELECT AVG(d.moyenne) FROM (SELECT p.date_saisie, AVG(p.humeur) moyenne FROM progress p GROUP BY p.date_saisie) d')->fetchColumn();
        $late=(int)$this->db->query('SELECT COUNT(*) FROM goals WHERE statut="en_cours" AND date_cible<CURDATE()')->fetchColumn();
        return ['status'=>$status,'categories'=>$cats,'monthly'=>$monthly,'total'=>$total,'success_rate'=>$total ? round($done*100/$total,1):0,'average_mood'=>$mood===null?null:round((float)$mood,1),'late'=>$late];
    }
    public function aggregateExport(): array
    { return $this->db->query('SELECT categorie, statut, COUNT(*) AS total FROM goals GROUP BY categorie, statut ORDER BY categorie, statut')->fetchAll(); }
}
