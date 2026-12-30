<?php
declare(strict_types=1);

/** Back office of Recovery Journey: totals of My world, and the goals suggested to members. */
class JourneyAdminController
{
    private IdeaModel $ideas;
    public function __construct() { UserController::requireRole('admin'); $this->ideas = new IdeaModel(); }
    private function view(string $v, array $d): void { extract($d, EXTR_SKIP); require __DIR__ . '/../views/backoffice/recovery/' . $v . '.php'; }
    private function min(): int { return (int) OrientationConfig::get('stat_seuil_anonymat'); }

    public function overview(): void { $k = $this->min(); $this->view('overview', ['s' => $this->ideas->overview($k), 'k' => $k, 'themes' => WorldModel::catalogue()['themes'], 'focuses' => WorldModel::catalogue()['focuses']]); }

    public function ideas(): void
    {
        $cat = WorldModel::catalogue(); $rows = array_values($this->ideas->all()); $theme = ad_get('theme', array_keys($cat['themes'])); $state = ad_get('state', ['shown', 'hidden', 'edited', 'own']);
        $rows = array_values(array_filter($rows, static fn($r) => ($theme === '' || $r['theme'] === $theme) && ($state === '' || ($state === 'shown' && $r['active']) || ($state === 'hidden' && !$r['active']) || $r['state'] === $state)));
        $rows = ad_search($rows, ad_get('q'), static fn($r) => $r['title'] . ' ' . $r['why']);
        [$list, $page, $pages, $total] = ad_slice($rows);
        $worlds = $this->ideas->overview($this->min())['worlds'];
        $this->view('ideas', ['list' => $list, 'page' => $page, 'pages' => $pages, 'total' => $total, 'themes' => $cat['themes'], 'focuses' => $cat['focuses'], 'use' => $worlds >= $this->min() ? $this->ideas->use() : null]);
    }

    public function form(): void
    {
        $code = ad_get('code'); $idea = $code === '' ? null : $this->ideas->find($code);
        if ($code !== '' && !$idea) { flash('error', 'This goal was not found.'); redirect('m3_admin_ideas'); }
        $cat = WorldModel::catalogue(); $errors = [];
        $f = $idea ?? ['title' => '', 'why' => '', 'theme' => '', 'focus' => '', 'size' => 'small', 'rhythm' => 'once', 'times' => 1, 'ask' => 'simple', 'question' => '', 'dims' => '', 'active' => 1];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach (['title', 'why', 'theme', 'focus', 'size', 'rhythm', 'ask', 'question'] as $k) { $f[$k] = preg_replace('/\s+/u', ' ', post_str($k)); }
            $f['times'] = $f['rhythm'] === 'once' ? 1 : (int) post_str('times'); $f['active'] = empty($_POST['active']) ? 0 : 1;
            $dims = array_diff_key(SO_DIMENSIONS, ['motivation' => 1]); $in = is_array($_POST['dims'] ?? null) ? $_POST['dims'] : []; $f['dims'] = implode(',', array_values(array_intersect(array_keys($dims), $in)));
            $errors = $this->check($f, $cat);
            if (!$errors) {
                $new = $idea === null; if ($new) { $f['code'] = 'own_' . bin2hex(random_bytes(6)); }
                $this->ideas->save($f); app_log((int) $_SESSION['user_id'], 'journey_idea_save', $f['title']);
                flash('success', $new ? 'Goal added.' : 'Goal saved.'); redirect('m3_admin_ideas');
            }
        }
        $this->view('idea_form', ['idea' => $idea, 'f' => $f, 'errors' => $errors, 'themes' => $cat['themes'], 'focuses' => $cat['focuses']]);
    }

    private function check(array $f, array $cat): array
    {
        $e = [];
        if (!UserController::checkCsrf()) { return ['This page expired. Please send the form again.']; }
        if (mb_strlen($f['title']) < 5 || mb_strlen($f['title']) > 120) { $e[] = 'Goal: 5 to 120 characters.'; }
        if (mb_strlen($f['why']) < 5 || mb_strlen($f['why']) > 400) { $e[] = 'Reason: 5 to 400 characters.'; }
        if (!isset($cat['themes'][$f['theme']])) { $e[] = 'Choose what this goal is about.'; }
        if ($f['focus'] !== '' && ($f['focus'] === 'none' || !isset($cat['focuses'][$f['focus']]))) { $e[] = 'Choose who sees this goal.'; }
        if (!in_array($f['size'], ['small', 'medium', 'big'], true) || !in_array($f['rhythm'], ['once', 'daily', 'weekly'], true) || !in_array($f['ask'], ['simple', 'question', 'feeling', 'note'], true)) { $e[] = 'Choose one of the options in each list.'; }
        $max = $f['rhythm'] === 'weekly' ? 12 : 60;
        if ($f['rhythm'] !== 'once' && ($f['times'] < 2 || $f['times'] > $max)) { $e[] = 'How many times: between 2 and ' . $max . '.'; }
        if (mb_strlen($f['question']) > 200) { $e[] = 'Question: 200 characters at most.'; }
        if (in_array($f['ask'], ['question', 'note'], true) && $f['question'] === '') { $e[] = 'Write the question asked at the end.'; }
        // the module never tells anyone to stop alcohol or a substance alone: it can be dangerous without medical help
        if (StepModel::risky($f['title'] . ' ' . $f['why'] . ' ' . $f['question'], $f['focus'])) { $e[] = 'This goal seems to ask someone to stop alcohol or a substance alone. That can be dangerous and is planned with a professional. Suggest a smaller goal, or an appointment.'; }
        return $e;
    }

    private function posted(): array
    {
        require_csrf_post('m3_admin_ideas'); $i = $this->ideas->find(post_str('code'));
        if (!$i) { flash('error', 'This goal was not found.'); redirect('m3_admin_ideas'); }
        return $i;
    }
    public function toggle(): void
    {
        $i = $this->posted(); $i['active'] = 1 - (int) $i['active'];
        if ($i['active'] && $i['state'] === 'original') { $this->ideas->drop($i['code']); } else { $this->ideas->save($i); }
        app_log((int) $_SESSION['user_id'], 'journey_idea_toggle', $i['title']); flash('success', $i['active'] ? 'Members can be offered this goal again.' : 'This goal is no longer suggested. Members who already have it keep it.'); redirect('m3_admin_ideas');
    }
    public function delete(): void
    {
        $i = $this->posted(); if ($i['state'] === 'original') { flash('error', 'This goal is already as first written. You can hide it instead.'); redirect('m3_admin_ideas'); }
        $this->ideas->drop($i['code']); app_log((int) $_SESSION['user_id'], 'journey_idea_delete', $i['title']);
        flash('success', $i['state'] === 'own' ? 'Goal deleted. Members who already have it keep it.' : 'The original text is back.'); redirect('m3_admin_ideas');
    }
}
