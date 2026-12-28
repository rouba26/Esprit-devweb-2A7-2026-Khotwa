<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/LocalAiClient.php';
require_once __DIR__ . '/../models/CrisisGuard.php';

/**
 * Optional first step of Smart Orientation: the person writes freely, themes are suggested,
 * the person confirms them, then the usual questionnaire starts. The text is never saved in the database.
 */
class TalkController extends OrientationBase
{
    public const THEMES = ['frequence' => 'How often it happens', 'controle' => 'Feeling of losing control', 'stress' => 'Stress and difficult emotions',
        'isolement' => 'Feeling alone', 'social' => 'Pressure from people around you', 'pression' => 'Exams or busy periods',
        'consequences' => 'Consequences on your life', 'ennui' => 'Boredom', 'activite' => 'Little physical activity', 'maintien' => 'Trying to keep a change'];
    public const TOPICS = ['alcool' => 'Alcohol', 'drogues' => 'Cannabis or another substance', 'tabac' => 'Tobacco'];
    private const MAX = 1500;

    private function state(): array
    {
        return ($_SESSION['so_talk'] ?? []) + ['said' => [], 'themes' => [], 'topics' => [], 'langs' => [], 'crisis' => false, 'offline' => false];
    }

    public function show(): void
    {
        $this->requireMember();
        $this->render('frontoffice/smart-orientation/talk', ['talk' => $this->state()]);
    }

    public function send(): void
    {
        $this->requireMember();
        $this->requirePost('so_talk');
        $text = $this->post('message');
        if ($text === '' || mb_strlen($text) > self::MAX) {
            flash('error', 'Write a few sentences (1500 characters at most).');
            redirect('so_talk');
        }
        $s = $this->state();
        $s['said'] = array_slice([...$s['said'], $text], -3);
        if (CrisisGuard::check($text)) {
            $s['crisis'] = true;   // help first: this message is not analysed
        } else {
            $r = LocalAiClient::post('/themes', ['text' => $text], 3.0);
            $s['offline'] = $r === null;
            foreach (['themes' => self::THEMES, 'topics' => self::TOPICS + ['smoke' => 1, 'usage' => 1]] as $key => $known) {
                $s[$key] = array_values(array_unique(array_merge($s[$key], array_intersect((array) ($r[$key] ?? []), array_keys($known)))));
            }
            $s['langs'] = array_values(array_unique(array_merge($s['langs'], array_intersect((array) ($r['languages'] ?? []), ['fr', 'ar', 'en', 'tn']))));
        }
        $_SESSION['so_talk'] = $s;
        redirect('so_talk');
    }

    public function confirm(): void
    {
        $this->requireMember();
        $this->requirePost('so_talk');
        $pick = static fn(string $k, array $known) => array_values(array_intersect(array_keys($known), array_filter((array) ($_POST[$k] ?? []), 'is_string')));
        $themes = $pick('themes', self::THEMES);
        $topics = $pick('topics', self::TOPICS);
        $mode = $this->post('mode') ?: 'complet';
        if (!array_key_exists($mode, SO_MODES) || !QuestionController::loadPool($this->db, $mode)) {
            flash('error', 'Choose a valid assessment type.');
            redirect('so_talk');
        }
        $_SESSION['so_run'] = ['token' => bin2hex(random_bytes(16)), 'mode' => $mode, 'answers' => [], 'raisons' => [], 'started' => time(),
            'focus' => $themes, 'talk' => ['themes' => $themes, 'topics' => $topics, 'langs' => $this->state()['langs']]];
        unset($_SESSION['so_talk']);   // the written text is forgotten here
        redirect('so_quiz');
    }

    public function clear(): void
    {
        $this->requireMember();
        $this->requirePost('so_talk');
        unset($_SESSION['so_talk']);
        redirect('so_talk');
    }
}
