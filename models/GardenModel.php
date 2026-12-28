<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

/** M3 · Suggested goals (goal_templates), managed in the back office, and the number of private reflections. */
class GardenModel
{
    private PDO $db;
    public function __construct(?PDO $db = null) { $this->db = $db ?? Database::getConnexion(); }

    // ---- suggested goals
    public function findTemplate(int $id, bool $activeOnly = true): ?array
    {
        $st = $this->db->prepare('SELECT * FROM goal_templates WHERE id = :id' . ($activeOnly ? ' AND actif = 1' : ''));
        $st->execute(['id' => $id]);
        $r = $st->fetch();
        return $r ?: null;
    }
    // ---- back office
    public function allTemplatesWithUse(): array
    {
        return $this->db->query("SELECT t.*, COUNT(g.id) adoptions, SUM(g.statut = 'atteint') reached
            FROM goal_templates t LEFT JOIN goals g ON g.template_id = t.id GROUP BY t.id
            ORDER BY FIELD(t.categorie,'tabac','alcool','drogues','autre'), t.ordre, t.id")->fetchAll();
    }
    public function saveTemplate(?int $id, array $d): void
    {
        $cols = 'titre = :titre, description = :description, type = :type, categorie = :categorie, valeur_depart = :depart, valeur_cible = :cible, unite = :unite, duree_jours = :duree, ordre = :ordre, actif = :actif';
        $st = $this->db->prepare($id ? "UPDATE goal_templates SET $cols WHERE id = :id" : "INSERT INTO goal_templates SET $cols");
        $p = ['titre' => $d['titre'], 'description' => $d['description'], 'type' => $d['type'], 'categorie' => $d['categorie'], 'depart' => $d['valeur_depart'], 'cible' => $d['valeur_cible'], 'unite' => $d['unite'], 'duree' => $d['duree_jours'], 'ordre' => $d['ordre'], 'actif' => $d['actif']];
        if ($id) { $p['id'] = $id; }
        $st->execute($p);
    }
    public function toggleTemplate(int $id): void
    {
        $this->db->prepare('UPDATE goal_templates SET actif = 1 - actif WHERE id = :id')->execute(['id' => $id]);
    }
    /** Members keep their goals: the link is simply cleared (ON DELETE SET NULL). */
    public function deleteTemplate(int $id): void
    {
        $this->db->prepare('DELETE FROM goal_templates WHERE id = :id')->execute(['id' => $id]);
    }
    public function reflectionStats(): array
    {
        $r = $this->db->query('SELECT COUNT(*) total, COUNT(DISTINCT user_id) members FROM reflections')->fetch();
        return ['total' => (int) $r['total'], 'members' => (int) $r['members']];
    }
}
