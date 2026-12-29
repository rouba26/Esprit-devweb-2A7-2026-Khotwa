<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/SupportLetterModel.php';
require_once __DIR__ . '/../services/SupportSafetyService.php';
require_once __DIR__ . '/../services/LocalNlpEngine.php';
require_once __DIR__ . '/UserController.php';

/**
 * Mes Mots controller: guided interview and letter drafting.
 * Answers are not stored; only the user's saved final letter is persisted.
 */
class MesMotsController
{
    public const MIN_QUESTIONS = 4;
    public const MAX_QUESTIONS = 6;
    private const MAX_ANSWER_LEN = 600;
    private const MAX_LETTER_LEN = 5000;
    private const MIN_LETTER_LEN = 10;

    /** Fixed guiding questions used both for the fallback plain form and as interview anchors. */
    public const FALLBACK_QUESTIONS = [
        'What has been weighing on you most lately?',
        'When do you notice it the most in your daily life?',
        'How does this make you feel inside?',
        'What is the hardest part about telling this person?',
        'What would help you most from them right now?',
        'Is there one small thing you want them to know or remember?',
    ];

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

    private function requireJsonPost(): void
    {
        if (!$this->isPost() || !UserController::checkCsrf()) {
            $this->json(['ok' => false, 'message' => t('Invalid request or expired security token.')], 403);
        }
    }

    private function aiConfig(): array
    {
        $cfg = require __DIR__ . '/../config/ai.php';
        return is_array($cfg) ? $cfg : [];
    }

    public function isAiAvailable(): bool
    {
        return true;
    }

    public function isCloudAiAvailable(): bool
    {
        return AiClient::isAvailable();
    }

    private function userLanguageName(): string
    {
        return match (lang()) {
            'fr' => 'French',
            'ar' => 'Arabic (warm, clear Modern Standard Arabic)',
            default => 'English',
        };
    }

    /** Calls the configured AI provider (Gemini or OpenAI) via AiClient. */
    private function callAi(array $messages, int $maxTokens = 550): string
    {
        return AiClient::chat($messages, $maxTokens, 0.4);
    }

    private function cleanHistory(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach (array_slice($raw, 0, self::MAX_QUESTIONS) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $q = is_string($item['q'] ?? null) ? mb_substr(trim(strip_tags($item['q'])), 0, 260) : '';
            $a = is_string($item['a'] ?? null) ? mb_substr(trim(strip_tags($item['a'])), 0, self::MAX_ANSWER_LEN) : '';
            if ($q !== '') {
                $out[] = ['q' => $q, 'a' => $a];
            }
        }
        return $out;
    }

    private function validRecipient(string $r): string
    {
        return isset(SupportLetterModel::RECIPIENTS[$r]) ? $r : 'parent';
    }

    private function validGoal(string $g): string
    {
        return isset(SupportLetterModel::GOALS[$g]) ? $g : 'listen';
    }

    private function listOwnLetters(int $userId): array
    {
        try {
            $stmt = $this->db->prepare('SELECT id, user_id, recipient_type, body, created_at
                FROM support_letters WHERE user_id = :u ORDER BY created_at DESC, id DESC LIMIT 50');
            $stmt->execute(['u' => $userId]);
            return array_map(static fn(array $r) => SupportLetterModel::fromArray($r), $stmt->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException) {
            return [];
        }
    }

    private function findOwnLetter(int $id, int $userId): ?SupportLetterModel
    {
        $stmt = $this->db->prepare('SELECT id, user_id, recipient_type, body, created_at
            FROM support_letters WHERE id = :id AND user_id = :u LIMIT 1');
        $stmt->execute(['id' => $id, 'u' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? SupportLetterModel::fromArray($row) : null;
    }

    // ---------- FRONT: main page ----------

    public function index(): void
    {
        UserController::requireAuth();
        $letters = $this->listOwnLetters($this->me());
        $aiAvailable = $this->isAiAvailable();
        $cloudAiAvailable = $this->isCloudAiAvailable();
        $recipients = SupportLetterModel::RECIPIENTS;
        $goals = SupportLetterModel::GOALS;
        $fallbackQuestions = self::FALLBACK_QUESTIONS;
        $minQuestions = self::MIN_QUESTIONS;
        $maxQuestions = self::MAX_QUESTIONS;
        require __DIR__ . '/../views/frontoffice/support/mes_mots.php';
    }

    // ---------- AJAX: next interview question ----------

    public function step(): void
    {
        UserController::requireAuth();
        $this->requireJsonPost();

        $consent = ($_POST['consent'] ?? '') === '1';
        if (!$consent) {
            $this->json(['ok' => false, 'message' => t('Please tick the consent box before starting with AI.')], 400);
        }

        $recipient = $this->validRecipient((string) ($_POST['recipient'] ?? 'parent'));
        $goal = $this->validGoal((string) ($_POST['goal'] ?? 'listen'));
        $rawAnswer = is_string($_POST['answer'] ?? null) ? trim($_POST['answer']) : '';
        $skip = ($_POST['skip'] ?? '') === '1';

        if (!$skip && mb_strlen($rawAnswer) > self::MAX_ANSWER_LEN) {
            $this->json(['ok' => false, 'message' => t('Please keep your answer under 600 characters.')], 400);
        }

        // Fixed distress check BEFORE any AI call.
        if (!$skip && $rawAnswer !== '' && SupportSafetyService::hasDistress($rawAnswer)) {
            $this->json([
                'ok' => false,
                'distress' => true,
                'message' => t(SupportSafetyService::distressMessage()),
            ], 200);
        }

        $history = $this->cleanHistory(json_decode((string) ($_POST['history'] ?? '[]'), true));
        foreach ($history as $item) {
            if ($item['a'] !== '' && SupportSafetyService::hasDistress($item['a'])) {
                $this->json([
                    'ok' => false,
                    'distress' => true,
                    'message' => t(SupportSafetyService::distressMessage()),
                ], 200);
            }
        }

        $answeredCount = count($history);
        if ($answeredCount >= self::MAX_QUESTIONS) {
            $this->json(['ok' => true, 'done' => true, 'question' => '']);
        }

        if (!$this->isCloudAiAvailable()) {
            $nextNumber = $answeredCount + 1;
            $question = LocalNlpEngine::nextQuestion($history, $recipient, $goal, self::FALLBACK_QUESTIONS);
            $combined = implode(' ', array_map(static fn($h) => (string) ($h['a'] ?? ''), $history));
            $this->json([
                'ok' => true,
                'done' => false,
                'mode' => 'local_nlp',
                'step' => $nextNumber,
                'question' => t($question),
                'emotion' => LocalNlpEngine::analyze($combined),
                'canDraft' => $answeredCount >= self::MIN_QUESTIONS,
            ]);
        }

        $username = is_string($_SESSION['username'] ?? null) ? $_SESSION['username'] : null;
        $safeHistory = [];
        foreach ($history as $item) {
            $safeHistory[] = [
                'q' => $item['q'],
                'a' => $item['a'] === '' ? '(skipped)' : SupportSafetyService::scrubPii($item['a'], $username),
            ];
        }

        $recipientLabel = SupportLetterModel::RECIPIENTS[$recipient];
        $goalLabel = SupportLetterModel::GOALS[$goal];
        $langName = $this->userLanguageName();
        $nextNumber = $answeredCount + 1;

        $system = "You are a gentle, non-judging writing helper on Khotwa (an addiction prevention and support platform). "
            . "Your job is to ask ONE short, simple, empathetic question to help the user explain what they are going through in a letter to a {$recipientLabel} so the reader will {$goalLabel}. "
            . "Rules: write in {$langName}; ask ONLY ONE question (maximum 25 words); follow naturally from the previous answers; "
            . "do not diagnose, do not give medical advice, do not mention doses or ways to use any substance; "
            . "never ask for names, addresses, or phone numbers; do not write the letter yet. "
            . "This is question {$nextNumber} of " . self::MAX_QUESTIONS . '.';

        $transcript = '';
        foreach ($safeHistory as $i => $h) {
            $transcript .= 'Q' . ($i + 1) . ': ' . $h['q'] . "\nA" . ($i + 1) . ': ' . $h['a'] . "\n";
        }
        $userPrompt = $transcript === ''
            ? 'Start with a warm, simple first question.'
            : "Here is the conversation so far:\n{$transcript}\nAsk the next single short question.";

        try {
            $question = $this->callAi([
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $userPrompt],
            ], 120);
            $question = trim(str_replace(['"', '«', '»'], '', $question));
            $combined = implode(' ', array_map(static fn($h) => (string) ($h['a'] ?? ''), $history));
            $this->json([
                'ok' => true,
                'done' => false,
                'mode' => AiClient::provider(),
                'step' => $nextNumber,
                'question' => $question,
                'emotion' => LocalNlpEngine::analyze($combined),
                'canDraft' => $answeredCount >= self::MIN_QUESTIONS,
            ]);
        } catch (Throwable) {
            $question = LocalNlpEngine::nextQuestion($history, $recipient, $goal, self::FALLBACK_QUESTIONS);
            $combined = implode(' ', array_map(static fn($h) => (string) ($h['a'] ?? ''), $history));
            $this->json([
                'ok' => true,
                'done' => false,
                'mode' => 'local_nlp',
                'step' => $nextNumber,
                'question' => t($question),
                'emotion' => LocalNlpEngine::analyze($combined),
                'canDraft' => $answeredCount >= self::MIN_QUESTIONS,
            ]);
        }
    }

    // ---------- AJAX: draft or rewrite letter ----------

    public function draft(): void
    {
        UserController::requireAuth();
        $this->requireJsonPost();

        $consent = ($_POST['consent'] ?? '') === '1';
        if (!$consent) {
            $this->json(['ok' => false, 'message' => t('Please tick the consent box before using the AI helper.')], 400);
        }

        $recipient = $this->validRecipient((string) ($_POST['recipient'] ?? 'parent'));
        $goal = $this->validGoal((string) ($_POST['goal'] ?? 'listen'));
        $rewrite = is_string($_POST['rewrite'] ?? null) ? trim($_POST['rewrite']) : '';
        $currentBody = is_string($_POST['body'] ?? null) ? trim(strip_tags($_POST['body'])) : '';
        $history = $this->cleanHistory(json_decode((string) ($_POST['history'] ?? '[]'), true));

        // Distress rules run BEFORE any AI call.
        if ($currentBody !== '' && SupportSafetyService::hasDistress($currentBody)) {
            $this->json(['ok' => false, 'distress' => true, 'message' => t(SupportSafetyService::distressMessage())], 200);
        }
        foreach ($history as $item) {
            if ($item['a'] !== '' && SupportSafetyService::hasDistress($item['a'])) {
                $this->json(['ok' => false, 'distress' => true, 'message' => t(SupportSafetyService::distressMessage())], 200);
            }
        }

        if (!$this->isCloudAiAvailable()) {
            if ($rewrite !== '' && in_array($rewrite, ['shorter', 'softer', 'direct'], true) && $currentBody !== '') {
                $oldLen = mb_strlen($currentBody);
                $body = LocalNlpEngine::rewriteLetter(mb_substr($currentBody, 0, self::MAX_LETTER_LEN), $rewrite, lang());
                $newLen = mb_strlen($body);
                $emotion = LocalNlpEngine::analyze($body);
                $this->json([
                    'ok' => true,
                    'mode' => 'local_nlp',
                    'body' => $body,
                    'emotion' => $emotion,
                    'status' => 'Tone adjusted: ' . ucfirst($rewrite) . ' (' . $oldLen . ' → ' . $newLen . ' chars).',
                ]);
            }
            $nonEmpty = array_filter($history, static fn($i) => trim((string) ($i['a'] ?? '')) !== '');
            if (!$nonEmpty) {
                $this->json(['ok' => false, 'message' => t('Please answer at least one question before drafting your letter.')], 400);
            }
            $body = LocalNlpEngine::draftLetter($history, $recipient, $goal, lang());
            $combined = implode(' ', array_map(static fn($h) => (string) ($h['a'] ?? ''), $history));
            $emotion = LocalNlpEngine::analyze($combined);
            $this->json([
                'ok' => true,
                'mode' => 'local_nlp',
                'body' => $body,
                'emotion' => $emotion,
                'status' => 'Draft ready (local mode).',
            ]);
        }

        $username = is_string($_SESSION['username'] ?? null) ? $_SESSION['username'] : null;
        $recipientLabel = SupportLetterModel::RECIPIENTS[$recipient];
        $goalLabel = SupportLetterModel::GOALS[$goal];
        $langName = $this->userLanguageName();

        $rewriteRules = [
            'shorter' => 'Rewrite the letter below to be noticeably shorter and simpler, keeping every real fact intact.',
            'softer'  => 'Rewrite the letter below in a gentler, softer, warmer tone, keeping every real fact intact.',
            'direct'  => 'Rewrite the letter below in a clearer, more direct and honest tone, keeping every real fact intact.',
        ];

        $system = "You help a person write a personal letter in the FIRST PERSON ('I') to a {$recipientLabel}, asking them to {$goalLabel}. "
            . "Write strictly in {$langName}. "
            . "Rules: use ONLY what the user actually said; DO NOT invent facts, dates, events, or diagnoses; "
            . "never diagnose, never recommend medications, doses, or ways to use any substance; "
            . "keep the tone respectful, honest, and suited to the reader; return only the letter text with no extra commentary.";

        if ($rewrite !== '' && isset($rewriteRules[$rewrite]) && $currentBody !== '') {
            $safeBody = SupportSafetyService::scrubPii(mb_substr($currentBody, 0, self::MAX_LETTER_LEN), $username);
            $userPrompt = $rewriteRules[$rewrite] . "\n\nLetter:\n" . $safeBody;
        } else {
            $lines = [];
            foreach ($history as $item) {
                if ($item['a'] === '') {
                    continue;
                }
                $lines[] = 'Question: ' . $item['q'] . "\nAnswer: " . SupportSafetyService::scrubPii($item['a'], $username);
            }
            if (!$lines) {
                $this->json(['ok' => false, 'message' => t('Please answer at least one question before drafting your letter.')], 400);
            }
            $userPrompt = "Draft the letter using ONLY these answers:\n\n" . implode("\n\n", $lines);
        }

        try {
            $body = $this->callAi([
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $userPrompt],
            ], 700);
            $combined = $rewrite !== '' ? $body : implode(' ', array_map(static fn($h) => (string) ($h['a'] ?? ''), $history));
            $this->json([
                'ok' => true,
                'mode' => AiClient::provider(),
                'body' => $body,
                'emotion' => LocalNlpEngine::analyze($combined),
                'status' => $rewrite !== ''
                    ? 'Tone adjusted: ' . ucfirst($rewrite) . '.'
                    : 'Draft ready.',
            ]);
        } catch (Throwable) {
            if ($rewrite !== '' && in_array($rewrite, ['shorter', 'softer', 'direct'], true) && $currentBody !== '') {
                $oldLen = mb_strlen($currentBody);
                $body = LocalNlpEngine::rewriteLetter(mb_substr($currentBody, 0, self::MAX_LETTER_LEN), $rewrite, lang());
                $newLen = mb_strlen($body);
                $this->json([
                    'ok' => true,
                    'mode' => 'local_nlp',
                    'body' => $body,
                    'emotion' => LocalNlpEngine::analyze($body),
                    'status' => 'Tone adjusted: ' . ucfirst($rewrite) . ' (' . $oldLen . ' → ' . $newLen . ' chars).',
                ]);
            }
            $body = LocalNlpEngine::draftLetter($history, $recipient, $goal, lang());
            $combined = implode(' ', array_map(static fn($h) => (string) ($h['a'] ?? ''), $history));
            $this->json([
                'ok' => true,
                'mode' => 'local_nlp',
                'body' => $body,
                'emotion' => LocalNlpEngine::analyze($combined),
                'status' => 'Draft ready (local fallback).',
            ]);
        }
    }

    // ---------- POST: save final letter ----------

    public function save(): void
    {
        UserController::requireAuth();
        if (!$this->isPost() || !UserController::checkCsrf()) {
            flash('error', 'Invalid request or expired security token.');
            redirect('mes_mots');
        }
        $recipient = $this->postString('recipient_type');
        $body = $this->postString('body');
        if (!isset(SupportLetterModel::RECIPIENTS[$recipient])) {
            flash('error', 'Choose who this letter is for.');
            redirect('mes_mots');
        }
        $len = mb_strlen($body);
        if ($len < self::MIN_LETTER_LEN || $len > self::MAX_LETTER_LEN) {
            flash('error', 'Letter: between 10 and 5000 characters.');
            redirect('mes_mots');
        }
        if (strip_tags($body) !== $body) {
            flash('error', 'HTML is not allowed.');
            redirect('mes_mots');
        }

        $stmt = $this->db->prepare('INSERT INTO support_letters (user_id, recipient_type, body) VALUES (:u, :r, :b)');
        $stmt->execute(['u' => $this->me(), 'r' => $recipient, 'b' => $body]);
        $id = (int) $this->db->lastInsertId();
        flash('success', 'Your letter is saved privately. Nothing was sent to anyone.');
        redirect('mes_mots_view', ['id' => $id]);
    }

    // ---------- GET: view own saved letter ----------

    public function view(): void
    {
        UserController::requireAuth();
        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            flash('error', 'Letter not found.');
            redirect('mes_mots');
        }
        $letter = $this->findOwnLetter($id, $this->me());
        if (!$letter) {
            http_response_code(404);
            flash('error', 'Letter not found.');
            redirect('mes_mots');
        }
        require __DIR__ . '/../views/frontoffice/support/mes_mots_view.php';
    }

    // ---------- GET: download own saved letter ----------

    public function download(): void
    {
        UserController::requireAuth();
        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            http_response_code(404);
            exit;
        }
        $letter = $this->findOwnLetter($id, $this->me());
        if (!$letter) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="mes-mots-letter-' . $letter->getId() . '.txt"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        echo $letter->getBody() . "\n";
        exit;
    }

    // ---------- POST: delete own saved letter ----------

    public function delete(): void
    {
        UserController::requireAuth();
        if (!$this->isPost() || !UserController::checkCsrf()) {
            flash('error', 'Invalid request or expired security token.');
            redirect('mes_mots');
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $this->db->prepare('DELETE FROM support_letters WHERE id = :id AND user_id = :u');
            $stmt->execute(['id' => $id, 'u' => $this->me()]);
            if ($stmt->rowCount() > 0) {
                flash('success', 'Letter deleted.');
            } else {
                flash('error', 'Letter not found.');
            }
        }
        redirect('mes_mots');
    }

    private function postString(string $k): string
    {
        return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    }
}
