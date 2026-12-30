<?php
declare(strict_types=1);

// Back office of Smart Orientation: the patterns it recognises and the suggestions shown with a result
class OrientationContentController extends OrientationBase
{
    private const LEVELS = ['faible' => 'Everyone', 'modere' => 'From moderate', 'eleve' => 'High only'];
    // where a suggestion can lead (same list as the front office accepts)
    private const PLACES = ['' => 'No link', 'info&page=emotional-support' => 'Emotional & Social Support', 'info&page=recovery-journey' => 'Recovery Journey', 'info&page=prevention' => 'Prevention & Education',
        'info&page=community' => 'Awareness & Community', 'info&page=medical-network' => 'Medical Network', 'info&page=contact' => 'Contact', 'info&page=explore' => 'Explore', 'so_intro' => 'Smart Orientation'];

    public function __construct() { UserController::requireRole('admin'); parent::__construct(); }
    private function rows(string $sql, array $p = []): array { $s = $this->db->prepare($sql); $s->execute($p); return $s->fetchAll(); }
    private function minimum(): int { return (int) OrientationConfig::get('stat_seuil_anonymat'); }

    // ---------- Patterns ----------
    public function patterns(): void
    {
        $rows = $this->rows('SELECT b.*, (SELECT COUNT(DISTINCT a.user_id) FROM assessment_patterns ap JOIN assessments a ON a.id = ap.assessment_id WHERE ap.pattern_id = b.id) seen FROM behavioral_patterns b ORDER BY b.id');
        $this->render('backoffice/smart-orientation/patterns', ['rows' => $rows, 'k' => $this->minimum()]);
    }

    public function patternForm(): void
    {
        $id = $this->intParam('id'); $p = $this->rows('SELECT * FROM behavioral_patterns WHERE id = ?', [$id])[0] ?? null;
        if (!$p) { flash('error', 'Pattern not found.'); redirect('admin_so_patterns'); }
        $errors = []; $f = $p;
        if ($this->isPost()) {
            foreach (['nom', 'description', 'conseil', 'seuil'] as $k) { $f[$k] = $this->post($k); }
            $f['actif'] = empty($_POST['actif']) ? 0 : 1;
            if (!$this->csrfOk()) { $errors[] = 'This page expired. Please send the form again.'; }
            if (mb_strlen($f['nom']) < 3 || mb_strlen($f['nom']) > 120) { $errors[] = 'Name: 3 to 120 characters.'; }
            if (mb_strlen($f['description']) < 10 || mb_strlen($f['description']) > 500) { $errors[] = 'Description: 10 to 500 characters.'; }
            if (mb_strlen($f['conseil']) > 500) { $errors[] = 'Advice: 500 characters at most.'; }
            if (!is_numeric($f['seuil']) || (float) $f['seuil'] < 30 || (float) $f['seuil'] > 100) { $errors[] = 'Match needed: between 30 and 100.'; }
            if (!$errors) {
                $this->db->prepare('UPDATE behavioral_patterns SET nom = ?, description = ?, conseil = ?, seuil = ?, actif = ? WHERE id = ?')->execute([$f['nom'], $f['description'], $f['conseil'] === '' ? null : $f['conseil'], round((float) $f['seuil'], 2), $f['actif'], $id]);
                $this->log($this->me(), 'so_pattern_save', '#' . $id . ' ' . $f['nom']);
                flash('success', 'Pattern saved. It applies to the next self-assessments.'); redirect('admin_so_patterns');
            }
        }
        $this->render('backoffice/smart-orientation/pattern_form', ['p' => $p, 'f' => $f, 'errors' => $errors]);
    }

    public function patternToggle(): void
    {
        $this->requirePost('admin_so_patterns'); $id = $this->intParam('id', true);
        $s = $this->db->prepare('UPDATE behavioral_patterns SET actif = 1 - actif WHERE id = ?'); $s->execute([$id]);
        if ($s->rowCount()) { $this->log($this->me(), 'so_pattern_toggle', '#' . $id); flash('success', 'Pattern updated. Past results do not change.'); } else { flash('error', 'Pattern not found.'); }
        redirect('admin_so_patterns');
    }

    // ---------- Suggestions ----------
    public function advice(): void
    {
        $type = $this->get('type'); $state = $this->get('state');
        $rows = $this->rows("SELECT r.*, (SELECT COUNT(*) FROM recommendation_history h WHERE h.recommendation_id = r.id) shown,
                (SELECT COUNT(DISTINCT h.user_id) FROM recommendation_history h WHERE h.recommendation_id = r.id AND h.feedback IS NOT NULL) voters,
                (SELECT COUNT(DISTINCT h.user_id) FROM recommendation_history h WHERE h.recommendation_id = r.id AND h.feedback = 'utile') useful
            FROM recommendations r ORDER BY r.priorite DESC, r.titre");
        $rows = array_values(array_filter($rows, static fn($r) => (!isset(SO_RECO_TYPES[$type]) || $r['type'] === $type) && (!in_array($state, ['on', 'off'], true) || (int) $r['actif'] === ($state === 'on' ? 1 : 0))));
        $rows = ad_search($rows, $this->get('q'), static fn($r) => $r['titre'] . ' ' . $r['description']);
        $this->render('backoffice/smart-orientation/advice', ['rows' => $rows, 'levels' => self::LEVELS, 'k' => $this->minimum()]);
    }

    public function adviceForm(): void
    {
        $id = $this->intParam('id'); $r = $id ? ($this->rows('SELECT * FROM recommendations WHERE id = ?', [$id])[0] ?? null) : null;
        if ($id && !$r) { flash('error', 'Suggestion not found.'); redirect('admin_so_advice'); }
        $f = $r ?? ['titre' => '', 'description' => '', 'action_concrete' => '', 'type' => 'activite', 'categorie' => '', 'niveau_min' => 'faible', 'priorite' => 3, 'lien' => '', 'actif' => 1];
        $places = self::PLACES; $f['lien'] = str_replace('index.php?action=', '', (string) $f['lien']); if (!isset($places[$f['lien']])) { $places[$f['lien']] = 'Current link: ' . $f['lien']; }
        $patterns = array_column($this->rows('SELECT code, nom FROM behavioral_patterns ORDER BY id'), 'nom', 'code');
        $targets = ['dimension' => array_diff_key(SO_DIMENSIONS, ['motivation' => 1]), 'pattern' => $patterns, 'motivation' => SO_MOTIVATIONS];
        $links = ['dimension' => [], 'pattern' => [], 'motivation' => []];
        foreach ($id ? $this->rows('SELECT cible_type, cible_code FROM recommendation_links WHERE recommendation_id = ?', [$id]) : [] as $l) { $links[$l['cible_type']][] = $l['cible_code']; }
        $errors = [];
        if ($this->isPost()) {
            foreach (['titre', 'description', 'action_concrete', 'type', 'categorie', 'niveau_min', 'priorite', 'lien'] as $k) { $f[$k] = $this->post($k); }
            $f['actif'] = empty($_POST['actif']) ? 0 : 1;
            foreach ($targets as $t => $list) { $in = is_array($_POST[$t] ?? null) ? $_POST[$t] : []; $links[$t] = array_values(array_intersect(array_map('strval', array_keys($list)), $in)); }
            if (!$this->csrfOk()) { $errors[] = 'This page expired. Please send the form again.'; }
            if (mb_strlen($f['titre']) < 3 || mb_strlen($f['titre']) > 150) { $errors[] = 'Title: 3 to 150 characters.'; }
            if (mb_strlen($f['description']) < 10 || mb_strlen($f['description']) > 500) { $errors[] = 'Description: 10 to 500 characters.'; }
            if (mb_strlen($f['action_concrete']) < 5 || mb_strlen($f['action_concrete']) > 300) { $errors[] = 'First thing to do: 5 to 300 characters.'; }
            if (!isset(SO_RECO_TYPES[$f['type']]) || !isset(self::LEVELS[$f['niveau_min']]) || !isset($places[$f['lien']]) || ($f['categorie'] !== '' && !isset(SO_CATEGORIES[$f['categorie']]))) { $errors[] = 'Choose one of the options in each list.'; }
            if (!in_array($f['priorite'], ['1', '2', '3', '4', '5'], true)) { $errors[] = 'Priority: 1 to 5.'; }
            if (!array_merge(...array_values($links)) && $f['categorie'] === '' && $f['type'] !== 'professionnel') { $errors[] = 'Choose at least one situation, pattern or wish. Otherwise this suggestion would never be shown.'; }
            if (!$errors) { $this->saveAdvice($id, $f, $links); flash('success', $id ? 'Suggestion saved.' : 'Suggestion added.'); redirect('admin_so_advice'); }
        }
        $this->render('backoffice/smart-orientation/advice_form', ['r' => $r, 'f' => $f, 'links' => $links, 'targets' => $targets, 'places' => $places, 'levels' => self::LEVELS, 'errors' => $errors]);
    }

    private function saveAdvice(int $id, array $f, array $links): void
    {
        $v = [$f['titre'], $f['description'], $f['action_concrete'], $f['type'], $f['categorie'] ?: null, $f['niveau_min'], (int) $f['priorite'], $f['lien'] === '' ? null : 'index.php?action=' . $f['lien'], $f['actif']];
        $this->db->beginTransaction();
        try {
            if ($id) { $this->db->prepare('UPDATE recommendations SET titre=?, description=?, action_concrete=?, type=?, categorie=?, niveau_min=?, priorite=?, lien=?, actif=? WHERE id=?')->execute([...$v, $id]); }
            else { $this->db->prepare('INSERT INTO recommendations (titre, description, action_concrete, type, categorie, niveau_min, priorite, lien, actif, code) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([...$v, 'own_' . bin2hex(random_bytes(6))]); $id = (int) $this->db->lastInsertId(); }
            $this->db->prepare('DELETE FROM recommendation_links WHERE recommendation_id = ?')->execute([$id]);
            $s = $this->db->prepare('INSERT INTO recommendation_links (recommendation_id, cible_type, cible_code) VALUES (?,?,?)');
            foreach ($links as $t => $codes) { foreach ($codes as $c) { $s->execute([$id, $t, $c]); } }
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
        $this->log($this->me(), 'so_suggestion_save', '#' . $id . ' ' . $f['titre']);
    }

    public function adviceToggle(): void
    {
        $this->requirePost('admin_so_advice'); $id = $this->intParam('id', true);
        $s = $this->db->prepare('UPDATE recommendations SET actif = 1 - actif WHERE id = ?'); $s->execute([$id]);
        if ($s->rowCount()) { $this->log($this->me(), 'so_suggestion_toggle', '#' . $id); flash('success', 'Suggestion updated.'); } else { flash('error', 'Suggestion not found.'); }
        redirect('admin_so_advice');
    }

    // A suggestion already shown to someone stays in their result: it can only be turned off
    public function adviceDelete(): void
    {
        $this->requirePost('admin_so_advice'); $id = $this->intParam('id', true);
        if ($this->rows('SELECT 1 FROM recommendation_history WHERE recommendation_id = ? LIMIT 1', [$id])) { flash('error', 'This suggestion is part of past results. Turn it off instead.'); redirect('admin_so_advice'); }
        $s = $this->db->prepare('DELETE FROM recommendations WHERE id = ?'); $s->execute([$id]);
        if ($s->rowCount()) { $this->log($this->me(), 'so_suggestion_delete', '#' . $id); flash('success', 'Suggestion deleted.'); } else { flash('error', 'Suggestion not found.'); }
        redirect('admin_so_advice');
    }
}
