<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/PostModel.php';
require_once __DIR__ . '/../models/SupportGroupModel.php';
require_once __DIR__ . '/UserController.php';
require_once __DIR__ . '/SupportGroupController.php';

/**
 * M4 · Emotional & Social Support : posts.
 * Posts publics (+ réponses), signalement, modération, capsule du futur, « Mon futur moi ».
 * Règle : user_id vient toujours de la session ; statut, signalements et épinglage sont décidés ici.
 */
class PostController
{
    private const MIN_LEN          = 5;
    private const MAX_LEN          = 1000;
    private const CAPSULE_MAX      = 2000;
    private const CAPSULE_LIMIT    = 20;
    private const REPORT_THRESHOLD = 3;      // 3e signalement => masquage automatique
    private const SPAM_MAX         = 5;      // 5 posts maximum ...
    private const SPAM_MINUTES     = 10;     // ... par 10 minutes
    private const PER_PAGE         = 10;
    private const MOD_PER_PAGE     = 15;
    private const MAX_STEPS        = 6;

    /** Mots interdits : un post qui en contient un passe en « signalé » d'office (liste à adapter). */
    private const BANNED = ['idiot', 'imbécile', 'connard', 'débile', 'ferme-la', 'salope', 'crève', 'nul à chier'];
    /** Détection de détresse : bannière d'aide + 190 (liste à adapter). */
    private const DISTRESS = ['suicide', 'suicider', 'me suicider', 'me tuer', 'envie de mourir', 'en finir avec la vie',
                              'plus envie de vivre', 'me faire du mal', 'mettre fin à mes jours', 'overdose'];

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
            flash('error', 'Requête invalide ou jeton de sécurité expiré.');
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

    private function log(?int $userId, string $action, string $details = ''): void
    {
        $stmt = $this->db->prepare('INSERT INTO logs (user_id, action, details, ip) VALUES (:u, :a, :d, :ip)');
        $stmt->execute(['u' => $userId, 'a' => $action, 'd' => mb_substr($details, 0, 255), 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
    }

    private function matchesAny(string $text, array $words): bool
    {
        foreach ($words as $w) {
            if (preg_match('/(?<!\pL)' . preg_quote($w, '/') . '(?!\pL)/iu', $text) === 1) { return true; }
        }
        return false;
    }

    private function checkContent(string $c): array
    {
        $len = mb_strlen($c);
        if ($len < self::MIN_LEN || $len > self::MAX_LEN) { return ['Message : entre 5 et 1000 caractères.']; }
        if (strip_tags($c) !== $c) { return ["Le HTML n'est pas accepté dans les messages."]; }
        return [];
    }

    private function isSpam(int $userId): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM posts WHERE user_id = :u AND type = 'public'
                                    AND created_at >= DATE_SUB(NOW(), INTERVAL " . self::SPAM_MINUTES . " MINUTE)");
        $stmt->execute(['u' => $userId]);
        return (int) $stmt->fetchColumn() >= self::SPAM_MAX;
    }

    private function canReplyTo(int $parentId, int $groupId): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM posts WHERE id = :p AND group_id = :g AND type = 'public'
                                    AND parent_id IS NULL AND statut <> 'masque'");
        $stmt->execute(['p' => $parentId, 'g' => $groupId]);
        return (bool) $stmt->fetch();
    }

    /** Ownership : le post doit appartenir à l'utilisateur connecté. */
    private function findOwn(int $id, ?string $type): ?PostModel
    {
        $sql = 'SELECT * FROM posts WHERE id = :id AND user_id = :u' . ($type !== null ? ' AND type = :t' : '') . ' LIMIT 1';
        $params = ['id' => $id, 'u' => $this->me()];
        if ($type !== null) { $params['t'] = $type; }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ? PostModel::fromArray($row) : null;
    }

    private function goBack(string $back, int $groupId): void
    {
        if ($back === 'group' && $groupId > 0) { redirect('support_group', ['id' => $groupId]); }
        if ($back === 'capsules') { redirect('support_capsules'); }
        if ($back === 'futur') { redirect('support_futur'); }
        redirect('support_mine');
    }

    /** Anonymat et masquage appliqués côté serveur : le contenu masqué ne quitte pas la base pour un membre. */
    private function prepareForViewer(PostModel $p, bool $isAdmin): PostModel
    {
        if ($p->getAnonyme() && !$isAdmin) { $p->setAuthorName(null); $p->setAuthorRole(null); }
        if ($p->getStatut() === 'masque' && !$isAdmin) { $p->setContenu(null); }
        $p->setSignaleurs(null);
        return $p;
    }

    // ================= FRONT : fil du groupe =================

    /** Fil paginé d'un groupe (messages racines épinglés d'abord, puis récents) + leurs réponses. */
    public function feedFor(int $groupId, int $page, bool $isAdmin): array
    {
        $c = $this->db->prepare("SELECT COUNT(*) FROM posts WHERE group_id = :g AND type = 'public' AND parent_id IS NULL");
        $c->execute(['g' => $groupId]);
        $total = (int) $c->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);

        $stmt = $this->db->prepare("SELECT p.*, u.username AS author_name, u.role AS author_role, u.valide AS author_valide
            FROM posts p JOIN users u ON u.id = p.user_id
            WHERE p.group_id = :g AND p.type = 'public' AND p.parent_id IS NULL
            ORDER BY p.epingle DESC, p.created_at DESC, p.id DESC LIMIT :lim OFFSET :off");
        $stmt->bindValue('g', $groupId, PDO::PARAM_INT);
        $stmt->bindValue('lim', self::PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue('off', ($page - 1) * self::PER_PAGE, PDO::PARAM_INT);
        $stmt->execute();
        $posts = array_map(fn(array $r) => $this->prepareForViewer(PostModel::fromArray($r), $isAdmin), $stmt->fetchAll());

        $replies = [];
        if ($posts) {
            $ids = array_map(fn(PostModel $p) => $p->getId(), $posts);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $r = $this->db->prepare("SELECT p.*, u.username AS author_name, u.role AS author_role, u.valide AS author_valide
                FROM posts p JOIN users u ON u.id = p.user_id
                WHERE p.parent_id IN ($in) AND p.type = 'public' ORDER BY p.created_at ASC, p.id ASC");
            $r->execute($ids);
            foreach ($r->fetchAll() as $row) {
                $m = $this->prepareForViewer(PostModel::fromArray($row), $isAdmin);
                $replies[$m->getParentId()][] = $m;
            }
        }
        return ['posts' => $posts, 'replies' => $replies, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public function create(): void
    {
        UserController::requireAuth();
        $this->requirePost('support_groups');
        $me = $this->me();
        $groupId = (int) $this->post('group_id');
        $parentId = (int) $this->post('parent_id');
        $group = (new SupportGroupController())->findById($groupId);
        if (!$group || !$group->isActive()) {
            flash('error', 'Ce groupe est introuvable ou en lecture seule.');
            redirect('support_groups');
        }
        $contenu = $this->post('contenu');
        $anonyme = empty($_POST['anonyme']) ? 0 : 1;

        $err = $this->checkContent($contenu);
        if ($parentId > 0 && !$this->canReplyTo($parentId, $groupId)) { $err[] = 'Tu ne peux pas répondre à ce message.'; }
        if (!$err && $this->isSpam($me)) {
            $err[] = 'Tu publies très vite (5 messages maximum toutes les 10 minutes). Prends une pause, puis réessaie.';
        }
        if ($err) {
            foreach ($err as $msg) { flash('error', $msg); }
            if ($parentId === 0) { $_SESSION['old_post'] = ['contenu' => $contenu, 'anonyme' => $anonyme]; }
            redirect('support_group', ['id' => $groupId]);
        }

        $statut = $this->matchesAny($contenu, self::BANNED) ? 'signale' : 'visible';   // mots interdits
        $stmt = $this->db->prepare("INSERT INTO posts (group_id, parent_id, user_id, type, contenu, anonyme, statut)
                                    VALUES (:g, :par, :u, 'public', :c, :a, :s)");
        $stmt->execute(['g' => $groupId, 'par' => $parentId > 0 ? $parentId : null, 'u' => $me, 'c' => $contenu, 'a' => $anonyme, 's' => $statut]);
        $this->log($me, 'post_create', '#' . $this->db->lastInsertId() . ' groupe #' . $groupId);

        if ($this->matchesAny($contenu, self::DISTRESS)) {
            flash('warning', "Ce que tu écris est important et on le prend au sérieux. Si tu es en danger ou si tu penses à te faire du mal, "
                . "appelle le 190 maintenant ou parle à une personne de confiance. Tu n'es pas seul(e).");
        } elseif ($statut === 'signale') {
            flash('warning', "Ton message est publié, mais il contient des termes qui seront relus par l'équipe. Merci de rester bienveillant(e).");
        } else {
            flash('success', 'Message publié.');
        }
        redirect('support_group', ['id' => $groupId]);
    }

    public function edit(): void
    {
        UserController::requireAuth();
        $post = $this->findOwn((int) $this->get('id'), 'public');
        if (!$post) { flash('error', 'Message introuvable.'); redirect('support_mine'); }
        $group = (new SupportGroupController())->findById($post->getGroupId() ?? 0);
        if (!$group || !$group->isActive() || $post->getStatut() === 'masque') {
            flash('error', 'Ce message ne peut plus être modifié (groupe archivé ou message masqué).');
            redirect('support_mine');
        }
        $errors = [];
        if ($this->isPost()) {
            $errors = $this->processEdit($post);
            if (!$errors) { flash('success', 'Message modifié.'); redirect('support_group', ['id' => $group->getId()]); }
        }
        $this->render('frontoffice/support/post_edit', compact('post', 'group', 'errors'));
    }

    private function processEdit(PostModel $post): array
    {
        if (!UserController::checkCsrf()) { return ['Jeton de sécurité invalide.']; }
        $contenu = $this->post('contenu');
        $anonyme = empty($_POST['anonyme']) ? 0 : 1;
        $err = $this->checkContent($contenu);
        if ($err) { return $err; }
        $statut = ($post->getStatut() === 'visible' && $this->matchesAny($contenu, self::BANNED)) ? 'signale' : $post->getStatut();
        $this->db->prepare('UPDATE posts SET contenu = :c, anonyme = :a, statut = :s WHERE id = :id AND user_id = :u')
            ->execute(['c' => $contenu, 'a' => $anonyme, 's' => $statut, 'id' => $post->getId(), 'u' => $this->me()]);
        $this->log($this->me(), 'post_update', '#' . $post->getId());
        return [];
    }

    public function delete(): void
    {
        UserController::requireAuth();
        $this->requirePost('support_mine');
        $back = $this->post('back');
        $gid = (int) $this->post('group_id');
        $post = $this->findOwn((int) $this->post('id'), null);
        if (!$post) { flash('error', 'Élément introuvable.'); $this->goBack($back, $gid); }
        if ($post->getGroupId() !== null) {
            $g = (new SupportGroupController())->findById($post->getGroupId());
            if ($g && !$g->isActive()) { flash('error', 'Groupe archivé : lecture seule.'); $this->goBack($back, $gid); }
        }
        $this->db->prepare('DELETE FROM posts WHERE id = :id AND user_id = :u')->execute(['id' => $post->getId(), 'u' => $this->me()]);
        $this->log($this->me(), 'post_delete', '#' . $post->getId() . ' (' . $post->getType() . ')');
        flash('success', 'Supprimé.');
        $this->goBack($back, $gid);
    }

    /** Signalement : un par utilisateur, pas sur son propre message ; 3e signalement => masquage auto. */
    public function report(): void
    {
        UserController::requireAuth();
        $this->requirePost('support_groups');
        $id = (int) $this->post('id');
        $me = $this->me();
        $groupId = 0;
        $outcome = 'missing';

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT id, group_id, user_id, statut, nb_signalements, signaleurs FROM posts
                                        WHERE id = :id AND type = 'public' FOR UPDATE");
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if ($row) {
                $groupId = (int) $row['group_id'];
                $list = json_decode((string) $row['signaleurs'], true);
                if (!is_array($list)) { $list = []; }
                if ((int) $row['user_id'] === $me) {
                    $outcome = 'own';
                } elseif (in_array($me, $list, true)) {
                    $outcome = 'dup';
                } else {
                    $list[] = $me;
                    $n = (int) $row['nb_signalements'] + 1;
                    $statut = (string) $row['statut'];
                    if ($n >= self::REPORT_THRESHOLD) { $statut = 'masque'; }
                    elseif ($statut === 'visible') { $statut = 'signale'; }
                    $this->db->prepare('UPDATE posts SET nb_signalements = :n, signaleurs = :s, statut = :st WHERE id = :id')
                        ->execute(['n' => $n, 's' => json_encode($list), 'st' => $statut, 'id' => $id]);
                    $outcome = 'ok';
                }
            }
            $this->db->commit();
        } catch (Throwable $ex) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            throw $ex;
        }

        if ($outcome === 'ok') { $this->log($me, 'post_report', '#' . $id); flash('success', "Merci, le message a été signalé à l'équipe."); }
        elseif ($outcome === 'dup') { flash('warning', 'Tu as déjà signalé ce message.'); }
        elseif ($outcome === 'own') { flash('warning', 'Tu ne peux pas signaler ton propre message.'); }
        else { flash('error', 'Message introuvable.'); }
        $groupId > 0 ? redirect('support_group', ['id' => $groupId]) : redirect('support_groups');
    }

    public function mine(): void
    {
        UserController::requireAuth();
        $stmt = $this->db->prepare("SELECT p.*, g.nom AS group_name, g.statut AS group_statut FROM posts p
            JOIN support_groups g ON g.id = p.group_id WHERE p.user_id = :u AND p.type = 'public'
            ORDER BY p.created_at DESC, p.id DESC LIMIT 100");
        $stmt->execute(['u' => $this->me()]);
        $posts = array_map(fn(array $r) => PostModel::fromArray($r), $stmt->fetchAll());
        $this->render('frontoffice/support/mine', compact('posts'));
    }

    // ================= FRONT : capsule du futur (privé) =================

    public function capsules(): void
    {
        UserController::requireAuth();
        $errors = [];
        if ($this->isPost()) {
            $errors = $this->processCapsule();
            if (!$errors) { flash('success', 'Ta capsule est scellée. Elle ne pourra être lue qu\'à la date choisie.'); redirect('support_capsules'); }
        }
        // La lettre n'est lue de la base qu'une fois la date atteinte : une capsule scellée ne quitte jamais le serveur.
        $stmt = $this->db->prepare("SELECT id, user_id, type, date_cible, created_at,
                CASE WHEN date_cible <= CURDATE() THEN contenu ELSE NULL END AS contenu
            FROM posts WHERE user_id = :u AND type = 'capsule' ORDER BY date_cible ASC, id ASC");
        $stmt->execute(['u' => $this->me()]);
        $capsules = array_map(fn(array $r) => PostModel::fromArray($r), $stmt->fetchAll());
        $this->render('frontoffice/support/capsules', ['capsules' => $capsules, 'errors' => $errors, 'minDate' => date('Y-m-d', strtotime('+1 day'))]);
    }

    private function processCapsule(): array
    {
        if (!UserController::checkCsrf()) { return ['Jeton de sécurité invalide.']; }
        $lettre = $this->post('lettre');
        $date = $this->post('date_cible');
        $err = [];
        $len = mb_strlen($lettre);
        if ($len < self::MIN_LEN || $len > self::CAPSULE_MAX) { $err[] = 'Lettre : entre 5 et 2000 caractères.'; }
        elseif (strip_tags($lettre) !== $lettre) { $err[] = "Le HTML n'est pas accepté."; }
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) { $err[] = 'Date de réouverture invalide.'; }
        elseif ($date <= date('Y-m-d')) { $err[] = 'La date de réouverture doit être dans le futur.'; }
        elseif ($date > date('Y-m-d', strtotime('+10 years'))) { $err[] = 'Date trop lointaine (10 ans maximum).'; }
        $c = $this->db->prepare("SELECT COUNT(*) FROM posts WHERE user_id = :u AND type = 'capsule'");
        $c->execute(['u' => $this->me()]);
        if ((int) $c->fetchColumn() >= self::CAPSULE_LIMIT) { $err[] = 'Tu as atteint la limite de ' . self::CAPSULE_LIMIT . ' capsules.'; }
        if ($err) { return $err; }

        $this->db->prepare("INSERT INTO posts (group_id, user_id, type, contenu, date_cible) VALUES (NULL, :u, 'capsule', :c, :d)")
            ->execute(['u' => $this->me(), 'c' => $lettre, 'd' => $date]);
        $this->log($this->me(), 'capsule_create', '#' . $this->db->lastInsertId());   // jamais le contenu
        return [];
    }

    // ================= FRONT : Mon futur moi (privé) =================

    private function findFutur(): ?PostModel
    {
        $stmt = $this->db->prepare("SELECT * FROM posts WHERE user_id = :u AND type = 'futur' ORDER BY id ASC LIMIT 1");
        $stmt->execute(['u' => $this->me()]);
        $row = $stmt->fetch();
        return $row ? PostModel::fromArray($row) : null;
    }

    public function futur(): void
    {
        UserController::requireAuth();
        $futur = $this->findFutur();
        $errors = [];
        if ($this->isPost()) {
            $errors = $this->processFutur($futur);
            if (!$errors) { flash('success', 'Ton futur moi est enregistré. Chaque étape compte.'); redirect('support_futur'); }
        }
        $this->render('frontoffice/support/futur', ['futur' => $futur, 'errors' => $errors, 'minDate' => date('Y-m-d'), 'maxSteps' => self::MAX_STEPS]);
    }

    private function processFutur(?PostModel $existing): array
    {
        if (!UserController::checkCsrf()) { return ['Jeton de sécurité invalide.']; }
        $vision = $this->post('vision');
        $lettre = $this->post('lettre');
        $date = $this->post('date_cible');
        $labels = is_array($_POST['etape_label'] ?? null) ? $_POST['etape_label'] : [];
        $done = is_array($_POST['etape_done'] ?? null) ? $_POST['etape_done'] : [];

        $err = [];
        if (mb_strlen($vision) < 5 || mb_strlen($vision) > 500) { $err[] = 'Vision : entre 5 et 500 caractères.'; }
        if ($lettre !== '' && (mb_strlen($lettre) < 5 || mb_strlen($lettre) > self::MAX_LEN)) { $err[] = 'Lettre : entre 5 et 1000 caractères (ou laisse vide).'; }
        if (strip_tags($vision . $lettre) !== $vision . $lettre) { $err[] = "Le HTML n'est pas accepté."; }
        if ($date !== '') {
            $d = DateTime::createFromFormat('!Y-m-d', $date);
            if (!$d || $d->format('Y-m-d') !== $date || $date < date('Y-m-d')) { $err[] = 'Date visée invalide (aujourd\'hui ou plus tard).'; }
        }
        $steps = [];
        for ($i = 0; $i < self::MAX_STEPS; $i++) {
            $l = isset($labels[$i]) && is_string($labels[$i]) ? trim($labels[$i]) : '';
            if ($l === '') { continue; }
            if (mb_strlen($l) > 100 || strip_tags($l) !== $l) { $err[] = 'Étape ' . ($i + 1) . ' : 100 caractères maximum, sans HTML.'; continue; }
            $steps[] = ['label' => $l, 'done' => !empty($done[$i])];
        }
        if (!$steps && !$err) { $err[] = 'Ajoute au moins une étape.'; }
        if ($err) { return $err; }

        $params = ['v' => $vision, 'l' => $lettre !== '' ? $lettre : null, 'e' => json_encode($steps, JSON_UNESCAPED_UNICODE),
                   'd' => $date !== '' ? $date : null, 'u' => $this->me()];
        if ($existing) {
            $params['id'] = $existing->getId();
            $this->db->prepare("UPDATE posts SET vision = :v, lettre = :l, etapes = :e, date_cible = :d
                                WHERE id = :id AND user_id = :u AND type = 'futur'")->execute($params);
        } else {
            $this->db->prepare("INSERT INTO posts (group_id, user_id, type, vision, lettre, etapes, date_cible)
                                VALUES (NULL, :u, 'futur', :v, :l, :e, :d)")->execute($params);
        }
        $this->log($this->me(), 'futur_save');   // jamais le contenu
        return [];
    }

    // ================= BACK : modération =================

    /** File de modération : posts publics signalés ou masqués, avec l'auteur réel. Capsules et futur moi : jamais lus. */
    public function adminModeration(): void
    {
        UserController::requireRole('admin');
        $statut = in_array($this->get('statut'), ['signale', 'masque'], true) ? $this->get('statut') : '';
        $page = max(1, (int) $this->get('page'));
        $where = "p.type = 'public' AND p.statut " . ($statut !== '' ? '= :s' : "IN ('signale','masque')");
        $params = $statut !== '' ? ['s' => $statut] : [];

        $c = $this->db->prepare("SELECT COUNT(*) FROM posts p WHERE $where");
        $c->execute($params);
        $total = (int) $c->fetchColumn();
        $pages = max(1, (int) ceil($total / self::MOD_PER_PAGE));
        $page = min($page, $pages);

        $stmt = $this->db->prepare("SELECT p.*, u.username AS author_name, u.role AS author_role, u.valide AS author_valide,
                g.nom AS group_name, g.statut AS group_statut
            FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN support_groups g ON g.id = p.group_id
            WHERE $where ORDER BY p.nb_signalements DESC, p.created_at DESC LIMIT :lim OFFSET :off");
        foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
        $stmt->bindValue('lim', self::MOD_PER_PAGE, PDO::PARAM_INT);
        $stmt->bindValue('off', ($page - 1) * self::MOD_PER_PAGE, PDO::PARAM_INT);
        $stmt->execute();
        $posts = array_map(fn(array $r) => PostModel::fromArray($r), $stmt->fetchAll());
        $this->render('backoffice/support/moderation', compact('posts', 'total', 'pages', 'page', 'statut'));
    }

    /** Décisions admin : masquer, rétablir, supprimer, bloquer l'auteur, épingler. POST + CSRF. */
    public function adminDecision(): void
    {
        UserController::requireRole('admin');
        $this->requirePost('admin_support_moderation');
        $id = (int) $this->post('id');
        $decision = $this->post('decision');
        $back = $this->post('back');
        $gid = (int) $this->post('group_id');

        $stmt = $this->db->prepare("SELECT * FROM posts WHERE id = :id AND type = 'public'");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) { flash('error', 'Message introuvable.'); redirect('admin_support_moderation'); }
        $post = PostModel::fromArray($row);

        switch ($decision) {
            case 'masquer':
                $this->db->prepare("UPDATE posts SET statut = 'masque' WHERE id = :id")->execute(['id' => $id]);
                flash('success', 'Message masqué.');
                break;
            case 'retablir':   // on repart de zéro : sinon le message serait re-masqué au signalement suivant
                $this->db->prepare("UPDATE posts SET statut = 'visible', nb_signalements = 0, signaleurs = '[]' WHERE id = :id")->execute(['id' => $id]);
                flash('success', 'Message rétabli.');
                break;
            case 'supprimer':
                $this->db->prepare('DELETE FROM posts WHERE id = :id')->execute(['id' => $id]);
                flash('success', 'Message supprimé.');
                break;
            case 'bloquer':
                $u = $this->db->prepare('SELECT role FROM users WHERE id = :id');
                $u->execute(['id' => $post->getUserId()]);
                $role = $u->fetchColumn();
                if ($role === false || $role === 'admin' || $post->getUserId() === $this->me()) {
                    flash('error', 'Impossible de bloquer cet auteur.');
                    break;
                }
                $this->db->prepare('UPDATE users SET actif = 0 WHERE id = :id')->execute(['id' => $post->getUserId()]);
                $this->db->prepare("UPDATE posts SET statut = 'masque' WHERE id = :id")->execute(['id' => $id]);
                flash('success', 'Auteur bloqué et message masqué.');
                break;
            case 'epingler':
                if ($post->isReply()) { flash('error', 'Seuls les messages principaux peuvent être épinglés.'); break; }
                $this->db->prepare('UPDATE posts SET epingle = 1 - epingle WHERE id = :id')->execute(['id' => $id]);
                flash('success', 'Épinglage modifié.');
                break;
            default:
                flash('error', 'Décision inconnue.');
                redirect('admin_support_moderation');
        }
        $this->log($this->me(), 'admin_post_' . $decision, '#' . $id);
        if ($back === 'group' && $gid > 0) { redirect('support_group', ['id' => $gid]); }
        redirect('admin_support_moderation');
    }
}
