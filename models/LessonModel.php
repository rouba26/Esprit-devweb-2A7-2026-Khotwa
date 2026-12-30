<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class LessonModel
{
    private PDO $db;
    public function __construct() { $this->db = Database::getConnexion(); }

    public function published(string $q = '', string $category = '', string $level = ''): array
    {
        $sql = "SELECT l.*, u.username AS auteur FROM lessons l JOIN users u ON u.id=l.auteur_id WHERE l.statut='publie'";
        $params = [];
        // Intégration : un paramètre nommé ne peut pas être réutilisé avec EMULATE_PREPARES=false (HY093)
        if ($q !== '') { $sql .= " AND (l.titre LIKE :q1 OR l.resume LIKE :q2 OR l.contenu LIKE :q3)"; $params['q1'] = $params['q2'] = $params['q3'] = "%$q%"; }
        if (in_array($category, ['alcool','drogues','tabac','sante_mentale','proches'], true)) { $sql .= " AND l.categorie=:cat"; $params['cat']=$category; }
        if (in_array($level, ['debutant','intermediaire','avance'], true)) { $sql .= " AND l.niveau=:lvl"; $params['lvl']=$level; }
        $sql .= " ORDER BY l.created_at DESC";
        $st=$this->db->prepare($sql); $st->execute($params); return $st->fetchAll();
    }

    public function all(): array
    {
        return $this->db->query("SELECT l.*,u.username AS auteur FROM lessons l JOIN users u ON u.id=l.auteur_id ORDER BY l.created_at DESC")->fetchAll();
    }
    public function mine(int $authorId): array
    {
        $st=$this->db->prepare("SELECT l.*,q.id AS quiz_id FROM lessons l LEFT JOIN quizzes q ON q.lesson_id=l.id WHERE l.auteur_id=:id ORDER BY l.created_at DESC");
        $st->execute(['id'=>$authorId]); return $st->fetchAll();
    }
    public function find(int $id): ?array
    {
        $st=$this->db->prepare("SELECT l.*,u.username AS auteur FROM lessons l JOIN users u ON u.id=l.auteur_id WHERE l.id=:id LIMIT 1");
        $st->execute(['id'=>$id]); return $st->fetch() ?: null;
    }
    public function create(array $d, int $authorId): int
    {
        $st=$this->db->prepare("INSERT INTO lessons(titre,resume,contenu,niveau,categorie,video_url,image,auteur_id,statut) VALUES(:titre,:resume,:contenu,:niveau,:categorie,:video,:image,:author,'brouillon')");
        $st->execute(['titre'=>$d['titre'],'resume'=>$d['resume'],'contenu'=>$d['contenu'],'niveau'=>$d['niveau'],'categorie'=>$d['categorie'],'video'=>$d['video_url'] ?: null,'image'=>$d['image'] ?: null,'author'=>$authorId]);
        return (int)$this->db->lastInsertId();
    }
    public function update(int $id, array $d): void
    {
        $st=$this->db->prepare("UPDATE lessons SET titre=:titre,resume=:resume,contenu=:contenu,niveau=:niveau,categorie=:categorie,video_url=:video,image=:image,statut='brouillon' WHERE id=:id");
        $st->execute(['titre'=>$d['titre'],'resume'=>$d['resume'],'contenu'=>$d['contenu'],'niveau'=>$d['niveau'],'categorie'=>$d['categorie'],'video'=>$d['video_url'] ?: null,'image'=>$d['image'] ?: null,'id'=>$id]);
    }
    public function setStatus(int $id, string $status): void
    {
        $st=$this->db->prepare("UPDATE lessons SET statut=:s WHERE id=:id"); $st->execute(['s'=>$status,'id'=>$id]);
    }
    public function delete(int $id): void
    {
        $st=$this->db->prepare("DELETE FROM lessons WHERE id=:id"); $st->execute(['id'=>$id]);
    }

    public function stats(): array
    {
        $total=(int)$this->db->query("SELECT COUNT(*) FROM lessons")->fetchColumn();
        $published=(int)$this->db->query("SELECT COUNT(*) FROM lessons WHERE statut='publie'")->fetchColumn();
        $views=(int)$this->db->query("SELECT COALESCE(SUM(vues),0) FROM lessons")->fetchColumn();
        $categories=$this->db->query("SELECT categorie,COUNT(*) AS total FROM lessons GROUP BY categorie")->fetchAll();
        $top=$this->db->query("SELECT titre,vues FROM lessons WHERE statut='publie' ORDER BY vues DESC LIMIT 5")->fetchAll();
        $quizzes=(int)$this->db->query("SELECT COUNT(*) FROM quizzes")->fetchColumn();
        return ['total'=>$total,'published'=>$published,'views'=>$views,'categories'=>$categories,'top'=>$top,'quizzes'=>$quizzes];
    }

    public function incrementViews(int $id): void
    {
        $st=$this->db->prepare("UPDATE lessons SET vues=vues+1 WHERE id=:id AND statut='publie'"); $st->execute(['id'=>$id]);
    }
}
