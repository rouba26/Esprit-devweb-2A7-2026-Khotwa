<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/EchoModel.php';
require_once __DIR__ . '/../services/SupportSafetyService.php';
require_once __DIR__ . '/../services/LocalNlpEngine.php';
require_once __DIR__ . '/UserController.php';

/**
 * Les Echos controller: matches anonymous, author-consented, moderator-approved messages.
 */
class EchoController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function me(): int { return (int) $_SESSION['user_id']; }
    private function isPost(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }

    private function json(array $payload, int $status = 200): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function aiConfig(): array
    {
        $cfg = require __DIR__ . '/../config/ai.php';
        return is_array($cfg) ? $cfg : [];
    }

    public function isAiAvailable(): bool
    {
        return AiClient::isAvailable();
    }

    /** Calls configured AI embeddings endpoint (Gemini or OpenAI) and returns a float vector, or null. */
    private function fetchEmbedding(string $text): ?array
    {
        $clean = SupportSafetyService::scrubPii($text);
        if ($clean === '') {
            return null;
        }
        return AiClient::embed($clean);
    }

    /** Records author consent on a newly created public visible post (always pending moderator review). */
    public static function recordInitialConsent(int $postId, bool $consented): void
    {
        if (!$consented || $postId < 1) {
            return;
        }
        $db = Database::getConnexion();
        $stmt = $db->prepare("INSERT INTO echo_consents (post_id, author_consent, status)
            SELECT id, 1, 'pending' FROM posts WHERE id = :id AND type = 'public' AND statut = 'visible'
            ON DUPLICATE KEY UPDATE author_consent = 1, status = IF(status = 'approved', 'approved', 'pending')");
        $stmt->execute(['id' => $postId]);
    }

    /** After an edit: an approved echo returns to the moderator queue. */
    public static function reviewAgain(int $postId): void
    {
        try {
            Database::getConnexion()->prepare("UPDATE echo_consents SET status = 'pending', embedding = NULL WHERE post_id = ? AND status = 'approved'")->execute([$postId]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '42S02') { throw $e; }   // migration not run yet
        }
    }

    /** Returns echo statuses and helpful totals for the logged-in author's messages. */
    public static function statusMapForPosts(array $postIds): array
    {
        $postIds = array_values(array_unique(array_filter(array_map('intval', $postIds), static fn($v) => $v > 0)));
        if (!$postIds) {
            return [];
        }
        $db = Database::getConnexion();
        $in = implode(',', array_fill(0, count($postIds), '?'));
        $out = [];
        try {
            $st = $db->prepare("SELECT post_id, author_consent, status FROM echo_consents WHERE post_id IN ($in)");
            $st->execute($postIds);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $out[(int) $r['post_id']] = [
                    'consent' => (int) $r['author_consent'] === 1,
                    'status' => (string) $r['status'],
                    'helpful' => 0,
                ];
            }
            $h = $db->prepare("SELECT post_id, COUNT(*) AS n FROM echo_helpful WHERE post_id IN ($in) GROUP BY post_id");
            $h->execute($postIds);
            foreach ($h->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $pid = (int) $r['post_id'];
                if (!isset($out[$pid])) {
                    $out[$pid] = ['consent' => false, 'status' => 'none', 'helpful' => 0];
                }
                $out[$pid]['helpful'] = (int) $r['n'];
            }
        } catch (PDOException) {
            return [];
        }
        return $out;
    }

    // ---------- AJAX: match up to 3 anonymous approved echoes ----------

    public function match(): void
    {
        UserController::requireAuth();
        if (!$this->isPost() || !UserController::checkCsrf()) {
            $this->json(['ok' => false, 'message' => t('Invalid request or expired security token.')], 403);
        }

        $text = is_string($_POST['text'] ?? null) ? trim(strip_tags($_POST['text'])) : '';
        $theme = is_string($_POST['theme'] ?? null) ? trim($_POST['theme']) : '';
        if (mb_strlen($text, 'UTF-8') < 12) {
            $this->json(['ok' => true, 'echoes' => [], 'mode' => 'none']);
        }
        $text = mb_substr($text, 0, 1000);

        // Distress rules run BEFORE any AI call.
        if (SupportSafetyService::hasDistress($text)) {
            $this->json([
                'ok' => false,
                'distress' => true,
                'message' => t(SupportSafetyService::distressMessage()),
                'echoes' => [],
            ]);
        }

        $me = $this->me();
        // STRICT eligibility: public, visible, active group, author consented AND moderator approved, not written by viewer.
        $stmt = $this->db->prepare("SELECT p.id, p.contenu, g.theme, ec.embedding,
                (SELECT COUNT(*) FROM echo_helpful eh WHERE eh.post_id = p.id) AS helpful_count,
                (SELECT COUNT(*) FROM echo_helpful eh2 WHERE eh2.post_id = p.id AND eh2.user_id = :me1) AS helped_by_me
            FROM posts p
            JOIN echo_consents ec ON ec.post_id = p.id
            JOIN support_groups g ON g.id = p.group_id
            WHERE p.type = 'public'
              AND p.statut = 'visible'
              AND g.statut = 'actif'
              AND ec.author_consent = 1
              AND ec.status = 'approved'
              AND p.user_id <> :me2
            LIMIT 200");
        $stmt->execute(['me1' => $me, 'me2' => $me]);
        $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$candidates) {
            $this->json(['ok' => true, 'echoes' => [], 'mode' => 'none']);
        }

        $scored = [];
        $mode = 'keyword';

        // Deduplicate candidates by normalized message body so identical posts are never suggested twice.
        $uniqueCandidates = [];
        $seenBodies = [];
        foreach ($candidates as $c) {
            $norm = LocalNlpEngine::fold((string) ($c['contenu'] ?? ''));
            if ($norm === '' || isset($seenBodies[$norm])) {
                continue;
            }
            $seenBodies[$norm] = true;
            $uniqueCandidates[] = $c;
        }
        $candidates = $uniqueCandidates;

        // Optional exclusion list when the user clicks "Show other messages"
        $excludeRaw = is_string($_POST['exclude'] ?? null) ? $_POST['exclude'] : '';
        $excludeIds = [];
        if ($excludeRaw !== '') {
            foreach (explode(',', $excludeRaw) as $part) {
                $eid = (int) trim($part);
                if ($eid > 0) {
                    $excludeIds[$eid] = true;
                }
            }
        }
        $pool = array_values(array_filter($candidates, static fn($c) => !isset($excludeIds[(int) $c['id']])));
        $resetCycle = false;
        if (!$pool) {
            $pool = $candidates;
            $resetCycle = true;
        }

        // Try AI embedding matching when configured.
        $queryVec = $this->isAiAvailable() ? $this->fetchEmbedding($text) : null;
        if ($queryVec !== null) {
            $mode = 'embedding';
            foreach ($pool as $c) {
                $vec = is_string($c['embedding'] ?? null) ? json_decode($c['embedding'], true) : null;
                if (!is_array($vec) || !$vec || count($vec) !== count($queryVec)) {   // also when the model changed
                    $vec = $this->fetchEmbedding((string) $c['contenu']);
                    if ($vec !== null) {
                        $up = $this->db->prepare('UPDATE echo_consents SET embedding = :e WHERE post_id = :id');
                        $up->execute(['e' => json_encode($vec), 'id' => (int) $c['id']]);
                    }
                }
                if (is_array($vec) && $vec) {
                    $sim = EchoModel::cosineSimilarity($queryVec, $vec);
                    if ($sim >= (AiClient::provider() === 'local' ? EchoModel::MIN_LOCAL_SCORE : EchoModel::MIN_EMBEDDING_SCORE)) {
                        $scored[] = ['score' => $sim, 'row' => $c];
                    }
                }
            }
        } else {
            $mode = 'local_tfidf';
            $scored = LocalNlpEngine::matchEchoes($text, $theme, $pool, EchoModel::MAX_RESULTS, 0.08);
        }

        // If the user asked for other messages or matches are sparse, include other distinct approved echoes.
        $usedIds = [];
        foreach ($scored as $item) {
            $usedIds[(int) $item['row']['id']] = true;
        }
        if ($excludeIds || count($scored) < min(EchoModel::MAX_RESULTS, count($pool))) {
            $extras = array_values(array_filter($pool, static fn($c) => !isset($usedIds[(int) $c['id']])));
            usort($extras, static function (array $a, array $b) use ($theme): int {
                $at = ((string) ($a['theme'] ?? '') === $theme && $theme !== '') ? 1 : 0;
                $bt = ((string) ($b['theme'] ?? '') === $theme && $theme !== '') ? 1 : 0;
                return $bt <=> $at ?: ((int) $b['helpful_count'] <=> (int) $a['helpful_count']);
            });
            foreach ($extras as $extraRow) {
                if (count($scored) >= EchoModel::MAX_RESULTS) {
                    break;
                }
                $scored[] = ['score' => 0.1, 'row' => $extraRow];
            }
        }

        usort($scored, static fn($a, $b) => $b['score'] <=> $a['score']);
        $top = array_slice($scored, 0, EchoModel::MAX_RESULTS);

        // Return anonymous payload ONLY: no name, avatar, date, or group.
        $echoes = array_map(static function (array $item): array {
            $r = $item['row'];
            return [
                'id' => (int) $r['id'],
                'body' => (string) $r['contenu'],
                'score' => (int) min(99, max(10, round(((float) $item['score']) * 100))),
                'helpful' => (int) $r['helpful_count'],
                'helped' => ((int) $r['helped_by_me']) > 0,
            ];
        }, $top);

        $this->json([
            'ok' => true,
            'echoes' => $echoes,
            'mode' => $mode,
            'hasMore' => count($candidates) > count($top),
            'resetCycle' => $resetCycle,
            'emotion' => LocalNlpEngine::analyze($text),
        ]);
    }

    // ---------- POST: author grants consent or withdraws ----------

    public function toggleConsent(): void
    {
        UserController::requireAuth();
        if (!$this->isPost() || !UserController::checkCsrf()) {
            flash('error', 'Invalid request or expired security token.');
            redirect('support_mine');
        }
        $postId = (int) ($_POST['id'] ?? 0);
        $action = is_string($_POST['echo_action'] ?? null) ? $_POST['echo_action'] : '';

        $stmt = $this->db->prepare("SELECT id, statut FROM posts WHERE id = :id AND user_id = :u AND type = 'public' LIMIT 1");
        $stmt->execute(['id' => $postId, 'u' => $this->me()]);
        $post = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$post) {
            flash('error', 'Message not found.');
            redirect('support_mine');
        }

        if ($action === 'withdraw') {
            $up = $this->db->prepare("INSERT INTO echo_consents (post_id, author_consent, status) VALUES (:id, 0, 'withdrawn')
                ON DUPLICATE KEY UPDATE author_consent = 0, status = 'withdrawn'");
            $up->execute(['id' => $postId]);
            flash('success', 'Your message was withdrawn from Les Échos.');
        } elseif ($action === 'offer') {
            if ((string) $post['statut'] !== 'visible') {
                flash('error', 'Only visible group messages can be offered for Les Échos.');
                redirect('support_mine');
            }
            $up = $this->db->prepare("INSERT INTO echo_consents (post_id, author_consent, status) VALUES (:id, 1, 'pending')
                ON DUPLICATE KEY UPDATE author_consent = 1, status = 'pending'");
            $up->execute(['id' => $postId]);
            flash('success', 'Thank you. A moderator will review your message before it can appear in Les Échos.');
        }
        redirect('support_mine');
    }

    // ---------- AJAX: "This helped me" (counts once per user) ----------

    public function helpful(): void
    {
        UserController::requireAuth();
        if (!$this->isPost() || !UserController::checkCsrf()) {
            $this->json(['ok' => false, 'message' => t('Invalid request or expired security token.')], 403);
        }
        $postId = (int) ($_POST['id'] ?? 0);
        $me = $this->me();

        $chk = $this->db->prepare("SELECT p.id FROM posts p
            JOIN echo_consents ec ON ec.post_id = p.id
            JOIN support_groups g ON g.id = p.group_id
            WHERE p.id = :id AND p.type = 'public' AND p.statut = 'visible'
              AND g.statut = 'actif' AND ec.author_consent = 1 AND ec.status = 'approved'
              AND p.user_id <> :me LIMIT 1");
        $chk->execute(['id' => $postId, 'me' => $me]);
        if (!$chk->fetchColumn()) {
            $this->json(['ok' => false, 'message' => t('This echo is no longer available.')], 404);
        }

        $ins = $this->db->prepare('INSERT IGNORE INTO echo_helpful (post_id, user_id) VALUES (:p, :u)');
        $ins->execute(['p' => $postId, 'u' => $me]);

        $cnt = $this->db->prepare('SELECT COUNT(*) FROM echo_helpful WHERE post_id = :p');
        $cnt->execute(['p' => $postId]);

        $this->json(['ok' => true, 'helpful' => (int) $cnt->fetchColumn(), 'helped' => true]);
    }

    // ---------- BACK OFFICE: moderator approval queue ----------

    public function adminQueue(): void
    {
        UserController::requireRole('admin');
        $rows = $this->db->query("SELECT p.id, p.contenu, p.statut AS post_statut, g.nom AS group_name,
                ec.author_consent, ec.status, ec.updated_at,
                (ec.embedding IS NOT NULL AND ec.embedding <> '') AS has_embedding,
                (SELECT COUNT(*) FROM echo_helpful eh WHERE eh.post_id = p.id) AS helpful_count
            FROM echo_consents ec
            JOIN posts p ON p.id = ec.post_id
            JOIN support_groups g ON g.id = p.group_id
            WHERE p.type = 'public' AND p.statut = 'visible' AND ec.status IN ('pending','approved')
            ORDER BY (ec.status = 'pending') DESC, ec.updated_at DESC
            LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        $pendingPros = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'professional' AND valide = 0")->fetchColumn();
        require __DIR__ . '/../views/backoffice/support/echoes.php';
    }

    public function adminDecision(): void
    {
        UserController::requireRole('admin');
        if (!$this->isPost() || !UserController::checkCsrf()) {
            flash('error', 'Invalid request or expired security token.');
            redirect('admin_echoes');
        }
        $postId = (int) ($_POST['id'] ?? 0);
        $decision = is_string($_POST['decision'] ?? null) ? $_POST['decision'] : '';

        $st = $this->db->prepare("SELECT p.id, p.contenu, ec.author_consent
            FROM echo_consents ec JOIN posts p ON p.id = ec.post_id
            WHERE ec.post_id = :id AND p.type = 'public' AND p.statut = 'visible' LIMIT 1");
        $st->execute(['id' => $postId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            flash('error', 'Echo candidate not found.');
            redirect('admin_echoes');
        }

        if ($decision === 'approve') {
            if ((int) $row['author_consent'] !== 1) {
                flash('error', 'Author consent is required before approving an echo.');
                redirect('admin_echoes');
            }
            $vec = $this->isAiAvailable() ? $this->fetchEmbedding((string) $row['contenu']) : null;
            $up = $this->db->prepare("UPDATE echo_consents SET status = 'approved', embedding = :e WHERE post_id = :id");
            $up->execute(['e' => $vec !== null ? json_encode($vec) : null, 'id' => $postId]);
            flash('success', 'Echo approved for anonymous matching.');
        } elseif ($decision === 'withdraw') {
            $up = $this->db->prepare("UPDATE echo_consents SET status = 'withdrawn' WHERE post_id = :id");
            $up->execute(['id' => $postId]);
            flash('success', 'Echo removed from matching.');
        }
        redirect('admin_echoes');
    }
}
