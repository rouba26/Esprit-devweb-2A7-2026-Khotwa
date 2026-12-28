<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/SupportGroupModel.php';
require_once __DIR__ . '/UserController.php';
require_once __DIR__ . '/PostController.php';

/**
 * M4 · Emotional & Social Support : groupes de soutien.
 * Front : liste publique (teaser) + page d'un groupe (connecté).
 * Back  : CRUD groupes, archivage, statistiques.
 */
class SupportGroupController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ---------- outils ----------
    private function isPost(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
    private function get(string $k): string { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
    private function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
    private function me(): int { return (int) $_SESSION['user_id']; }

    private function requirePost(string $backTo): void
    {
        if (!$this->isPost() || !UserController::checkCsrf()) {
            flash('error', 'Invalid request or expired security token.');
            redirect($backTo);
        }
    }

    private function render(string $view, array $data = []): void
    {
        if (str_starts_with($view, 'backoffice/')) {
            $data['pendingPros'] = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'professional' AND valide = 0")->fetchColumn();
        }
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../views/' . $view . '.php';
    }

    private function log(string $action, string $details = ''): void
    {
        $stmt = $this->db->prepare('INSERT INTO logs (user_id, action, details, ip) VALUES (:u, :a, :d, :ip)');
        $stmt->execute(['u' => $this->me(), 'a' => $action, 'd' => mb_substr($details, 0, 255), 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
    }

    public function findById(int $id): ?SupportGroupModel
    {
        $stmt = $this->db->prepare('SELECT g.*, u.username AS animateur_nom FROM support_groups g
                                    LEFT JOIN users u ON u.id = g.animateur_id WHERE g.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? SupportGroupModel::fromArray($row) : null;
    }

    // ---------- FRONT ----------

    /** Liste publique : nom, thème, description. Aucun message n'est chargé ici. */
    public function index(): void
    {
        $rows = $this->db->query("SELECT g.*, u.username AS animateur_nom FROM support_groups g
                                  LEFT JOIN users u ON u.id = g.animateur_id
                                  ORDER BY (g.statut = 'actif') DESC, g.nom ASC")->fetchAll();
        $groups = array_map(fn(array $r) => SupportGroupModel::fromArray($r), $rows);
        // life of each circle: messages, last one, first messages nobody answered yet
        $life = [];
        foreach ($this->db->query("SELECT p.group_id, COUNT(*) n, MAX(p.created_at) last,
              SUM(p.parent_id IS NULL AND p.epingle = 0 AND NOT EXISTS (SELECT 1 FROM posts r WHERE r.parent_id = p.id AND r.statut = 'visible')) waiting
              FROM posts p WHERE p.type = 'public' AND p.statut = 'visible' GROUP BY p.group_id")->fetchAll() as $r) { $life[(int) $r['group_id']] = $r; }
        $this->render('frontoffice/support/groups', compact('groups', 'life'));
    }

    /** Page d'un groupe : réservée aux connectés (le visiteur ne reçoit aucun message). */
    public function show(): void
    {
        UserController::requireAuth();
        $group = $this->findById((int) $this->get('id'));
        if (!$group) { flash('error', 'Group not found.'); redirect('support_groups'); }
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
        $feed = (new PostController())->feedFor($group->getId(), max(1, (int) $this->get('page')), $isAdmin);
        $old = $_SESSION['old_post'] ?? null;
        unset($_SESSION['old_post']);
        // supportive reactions (I relate / Sending strength / Proud of you) on messages and replies
        $ids = array_map(fn(PostModel $p) => $p->getId(), $feed['posts']);
        foreach ($feed['replies'] as $list) { foreach ($list as $r) { $ids[] = $r->getId(); } }
        $reactions = (new WellbeingModel())->reactionsFor($ids, $this->me());
        $this->render('frontoffice/support/group', [
            'group' => $group, 'posts' => $feed['posts'], 'replies' => $feed['replies'],
            'total' => $feed['total'], 'pages' => $feed['pages'], 'page' => $feed['page'],
            'isAdmin' => $isAdmin, 'me' => $this->me(), 'old' => $old, 'reactions' => $reactions,
        ]);
    }

    // ---------- BACK : CRUD groupes ----------

    public function adminList(): void
    {
        UserController::requireRole('admin');
        $f = [
            'q'      => $this->get('q'),
            'theme'  => isset(SupportGroupModel::THEMES[$this->get('theme')]) ? $this->get('theme') : '',
            'statut' => in_array($this->get('statut'), ['actif', 'archive'], true) ? $this->get('statut') : '',
        ];
        $where = []; $params = [];
        if ($f['q'] !== '') { $where[] = 'g.nom LIKE :q'; $params['q'] = '%' . addcslashes($f['q'], '%_\\') . '%'; }
        if ($f['theme'] !== '') { $where[] = 'g.theme = :theme'; $params['theme'] = $f['theme']; }
        if ($f['statut'] !== '') { $where[] = 'g.statut = :statut'; $params['statut'] = $f['statut']; }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->db->prepare("SELECT g.*, u.username AS animateur_nom,
                (SELECT COUNT(*) FROM posts p WHERE p.group_id = g.id AND p.type = 'public') AS nb_posts
            FROM support_groups g LEFT JOIN users u ON u.id = g.animateur_id $sqlWhere ORDER BY g.id DESC");
        $stmt->execute($params);
        $groups = array_map(fn(array $r) => SupportGroupModel::fromArray($r), $stmt->fetchAll());
        $this->render('backoffice/support/groups_list', compact('groups', 'f'));
    }

    public function adminCreate(): void
    {
        UserController::requireRole('admin');
        $errors = [];
        if ($this->isPost()) {
            $errors = $this->processSave(null);
            if (!$errors) { flash('success', 'Group created.'); redirect('admin_support_groups'); }
        }
        $this->render('backoffice/support/group_form', ['group' => null, 'errors' => $errors, 'animateurs' => $this->animateurs()]);
    }

    public function adminEdit(): void
    {
        UserController::requireRole('admin');
        $group = $this->findById((int) $this->get('id'));
        if (!$group) { flash('error', 'Group not found.'); redirect('admin_support_groups'); }
        $errors = [];
        if ($this->isPost()) {
            $errors = $this->processSave($group);
            if (!$errors) { flash('success', 'Group updated.'); redirect('admin_support_groups'); }
        }
        $this->render('backoffice/support/group_form', ['group' => $group, 'errors' => $errors, 'animateurs' => $this->animateurs()]);
    }

    /** Professionnels validés et actifs : seuls candidats possibles pour animer un groupe. */
    private function animateurs(): array
    {
        return $this->db->query("SELECT id, username, specialite FROM users
                                 WHERE role = 'professional' AND valide = 1 AND actif = 1 ORDER BY username")->fetchAll();
    }

    private function isValidAnimator(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE id = :id AND role = 'professional' AND valide = 1 AND actif = 1");
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetch();
    }

    private function processSave(?SupportGroupModel $existing): array
    {
        if (!UserController::checkCsrf()) { return ['Invalid security token.']; }
        $nom = $this->post('nom'); $desc = $this->post('description'); $regles = $this->post('regles');
        $theme = $this->post('theme'); $statut = $this->post('statut'); $anim = (int) $this->post('animateur_id');

        $err = [];
        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 100) { $err[] = 'Name: 3 to 100 characters.'; }
        if (mb_strlen($desc) < 10 || mb_strlen($desc) > 1000) { $err[] = 'Description: 10 to 1000 characters.'; }
        if (mb_strlen($regles) > 1000) { $err[] = 'Rules: 1000 characters maximum.'; }
        if (!isset(SupportGroupModel::THEMES[$theme])) { $err[] = 'Invalid theme.'; }
        if (!in_array($statut, ['actif', 'archive'], true)) { $err[] = 'Invalid status.'; }
        foreach ([$nom, $desc, $regles] as $txt) {
            if (strip_tags($txt) !== $txt) { $err[] = "HTML is not allowed."; break; }
        }
        if ($anim > 0 && !$this->isValidAnimator($anim)) { $err[] = 'Invalid facilitator: must be a verified, active professional.'; }
        if ($err) { return $err; }

        $params = [
            'nom' => $nom, 'description' => $desc, 'theme' => $theme, 'regles' => $regles !== '' ? $regles : null,
            'statut' => $statut, 'anim' => $anim > 0 ? $anim : null,
        ];
        if ($existing) {
            $params['id'] = $existing->getId();
            $this->db->prepare('UPDATE support_groups SET nom = :nom, description = :description, theme = :theme, regles = :regles,
                                statut = :statut, animateur_id = :anim WHERE id = :id')->execute($params);
            $this->log('admin_group_update', '#' . $existing->getId() . ' ' . $nom);
        } else {
            $this->db->prepare('INSERT INTO support_groups (nom, description, theme, regles, statut, animateur_id)
                                VALUES (:nom, :description, :theme, :regles, :statut, :anim)')->execute($params);
            $this->log('admin_group_create', '#' . $this->db->lastInsertId() . ' ' . $nom);
        }
        return [];
    }

    /** Archiver / réactiver (un groupe archivé passe en lecture seule). */
    public function adminToggle(): void
    {
        UserController::requireRole('admin');
        $this->requirePost('admin_support_groups');
        $id = (int) $this->post('id');
        $this->db->prepare("UPDATE support_groups SET statut = IF(statut = 'actif', 'archive', 'actif') WHERE id = :id")->execute(['id' => $id]);
        $this->log('admin_group_toggle', '#' . $id);
        flash('success', "Status of group #$id updated.");
        redirect('admin_support_groups');
    }

    public function adminDelete(): void
    {
        UserController::requireRole('admin');
        $this->requirePost('admin_support_groups');
        $g = $this->findById((int) $this->post('id'));
        if ($g) {
            $this->db->prepare('DELETE FROM support_groups WHERE id = :id')->execute(['id' => $g->getId()]);   // posts supprimés en cascade
            $this->log('admin_group_delete', '#' . $g->getId() . ' ' . $g->getNom());
            flash('success', 'Group and its messages deleted.');
        }
        redirect('admin_support_groups');
    }

    // ---------- BACK : statistiques (agrégées, contenus privés exclus) ----------

    public function adminStats(): void
    {
        UserController::requireRole('admin');
        $one = fn(string $sql): int => (int) $this->db->query($sql)->fetchColumn();

        $byGroup = $this->db->query("SELECT g.id, g.nom, COUNT(p.id) AS c FROM support_groups g
                                     LEFT JOIN posts p ON p.group_id = g.id AND p.type = 'public'
                                     GROUP BY g.id, g.nom ORDER BY c DESC, g.nom ASC")->fetchAll();

        $weeks = [];
        for ($i = 7; $i >= 0; $i--) { $weeks[(int) date('oW', strtotime("-$i week"))] = 0; }
        $q = $this->db->query("SELECT YEARWEEK(created_at, 1) AS yw, SUM(nb_signalements) AS c FROM posts
                               WHERE type = 'public' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 8 WEEK) GROUP BY yw");
        foreach ($q as $r) { if (isset($weeks[(int) $r['yw']])) { $weeks[(int) $r['yw']] = (int) $r['c']; } }

        $totalPublic = $one("SELECT COUNT(*) FROM posts WHERE type = 'public'");
        $anon = $one("SELECT COUNT(*) FROM posts WHERE type = 'public' AND anonyme = 1");
        $stats = [
            'groupesActifs' => $one("SELECT COUNT(*) FROM support_groups WHERE statut = 'actif'"),
            'posts'         => $totalPublic,
            'signales'      => $one("SELECT COUNT(*) FROM posts WHERE type = 'public' AND statut = 'signale'"),
            'masques'       => $one("SELECT COUNT(*) FROM posts WHERE type = 'public' AND statut = 'masque'"),
            'partAnonymes'  => $totalPublic > 0 ? (int) round($anon / $totalPublic * 100) : 0,
            'byGroup'       => $byGroup,
            'weeks'         => $weeks,
        ];
        $this->render('backoffice/support/stats', compact('stats'));
    }
}
