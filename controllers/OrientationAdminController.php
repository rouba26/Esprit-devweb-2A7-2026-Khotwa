<?php
declare(strict_types=1);

// Back office of Smart Orientation: statistics, settings, list of assessments
class OrientationAdminController extends OrientationBase
{
    // Only the admin can see these pages
    private function guard(): void
    {
        UserController::requireRole('admin');
    }

    // Runs a SELECT and returns all the rows
    private function selectAll(string $sql): array
    {
        return $this->db->query($sql)->fetchAll();
    }

    // Statistics page
    public function stats(): void
    {
        $this->guard();
        // a statistic is shown only if there are at least $k answers (anonymity)
        $k = (int) OrientationConfig::get('stat_seuil_anonymat');
        $total = (int) $this->db->query('SELECT COUNT(*) FROM assessments')->fetchColumn();

        // assessments of the last 6 months
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $months[date('Y-m', strtotime("first day of -$i month"))] = 0;
        }
        $rows = $this->selectAll("SELECT DATE_FORMAT(created_at, '%Y-%m') m, COUNT(*) n FROM assessments WHERE created_at >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY m");
        foreach ($rows as $row) {
            if (isset($months[$row['m']])) {
                $months[$row['m']] = (int) $row['n'];
            }
        }

        // number of assessments for each level
        $niveaux = [];
        foreach (SO_NIVEAUX as $niveau => $label) {
            $niveaux[$niveau] = 0;
        }
        foreach ($this->selectAll('SELECT niveau, COUNT(*) n FROM assessments GROUP BY niveau') as $row) {
            $niveaux[$row['niveau']] = (int) $row['n'];
        }

        // average score of each category
        $cats = $this->selectAll('SELECT categorie, ROUND(AVG(pct), 1) moyenne, COUNT(*) n FROM (
                      SELECT assessment_id, categorie, SUM(points) / NULLIF(SUM(valeur_max * coefficient), 0) * 100 pct
                      FROM assessment_answers WHERE coefficient > 0 GROUP BY assessment_id, categorie) t GROUP BY categorie');

        // how many times each answer was chosen, for each question
        $dist = [];
        $rows = $this->selectAll('SELECT q.id, q.texte, q.categorie, a.valeur, a.reponse_label, COUNT(*) n FROM assessment_answers a
                     JOIN questions q ON q.id = a.question_id GROUP BY q.id, q.texte, q.categorie, a.valeur, a.reponse_label ORDER BY q.categorie, q.ordre, a.valeur');
        foreach ($rows as $row) {
            $id = $row['id'];
            if (!isset($dist[$id])) {
                $dist[$id] = ['texte' => $row['texte'], 'categorie' => $row['categorie'], 'rep' => [], 'total' => 0];
            }
            $dist[$id]['rep'][] = $row;
            $dist[$id]['total'] = $dist[$id]['total'] + (int) $row['n'];
        }

        $patterns = $this->selectAll('SELECT bp.nom, COUNT(ap.id) n, ROUND(AVG(ap.score_correspondance), 1) moy FROM behavioral_patterns bp
                        LEFT JOIN assessment_patterns ap ON ap.pattern_id = bp.id GROUP BY bp.id, bp.nom ORDER BY n DESC');
        $modes = $this->selectAll('SELECT categorie, COUNT(*) n, ROUND(AVG(nb_questions), 1) q_moy FROM assessments GROUP BY categorie');

        $this->render('backoffice/smart-orientation/stats', [
            'total' => $total,
            'months' => $months,
            'niveaux' => $niveaux,
            'cats' => $cats,
            'dist' => $dist,
            'patterns' => $patterns,
            'modes' => $modes,
            'k' => $k,
        ]);
    }

    // Settings page (thresholds, number of questions...)
    public function settings(): void
    {
        $this->guard();
        $errors = [];

        if ($this->isPost()) {
            if ($this->csrfOk()) {
                $errors = OrientationConfig::save($_POST);
            } else {
                $errors = ['This page expired. Please send the form again.'];
            }
            if (count($errors) == 0) {
                $this->log($this->me(), 'so_settings');
                flash('success', 'Settings saved. They apply to the next self-assessments; past results do not change.');
                redirect('admin_so_settings');
            }
        }

        // after an error we show what the admin typed
        if ($this->isPost()) {
            $values = $_POST;
        } else {
            $values = OrientationConfig::all();
        }
        $this->render('backoffice/smart-orientation/settings', ['values' => $values, 'errors' => $errors]);
    }

    // List of all the assessments (with the user and the number of answers)
    public function assessments(): void
    {
        $this->guard();
        $category = $this->get('categorie');
        $niveau = $this->get('niveau');
        $search = $this->get('q');

        $sql = 'SELECT a.id, a.categorie, a.pourcentage, a.niveau, a.alerte, a.nb_questions, a.created_at,
                       u.id AS user_id, u.username, u.email, COUNT(aa.id) AS nb_reponses
                FROM assessments a
                JOIN users u ON u.id = a.user_id
                LEFT JOIN assessment_answers aa ON aa.assessment_id = a.id
                WHERE 1 = 1';
        $params = [];
        if (isset(SO_MODES[$category])) {
            $sql = $sql . ' AND a.categorie = :c';
            $params['c'] = $category;
        }
        if (isset(SO_NIVEAUX[$niveau])) {
            $sql = $sql . ' AND a.niveau = :n';
            $params['n'] = $niveau;
        }
        if ($search !== '') {
            $sql = $sql . ' AND (u.username LIKE :q OR u.email LIKE :q2)';
            $params['q'] = '%' . $search . '%';
            $params['q2'] = '%' . $search . '%';
        }
        $sql = $sql . ' GROUP BY a.id, a.categorie, a.pourcentage, a.niveau, a.alerte, a.nb_questions, a.created_at, u.id, u.username, u.email
                  ORDER BY a.created_at DESC, a.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $this->render('backoffice/smart-orientation/assessments', [
            'rows' => $stmt->fetchAll(),
            'cat' => $category,
            'niv' => $niveau,
            'q' => $search,
        ]);
    }

    // Details of one assessment, with its answers (read only)
    public function assessmentView(): void
    {
        $this->guard();

        // the id comes from the URL, or from the form
        $id = $this->intParam('id');
        if (!$id) {
            $id = $this->intParam('id', true);
        }

        $stmt = $this->db->prepare('SELECT a.*, u.username, u.email FROM assessments a JOIN users u ON u.id = a.user_id WHERE a.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            flash('error', 'Self-assessment not found.');
            redirect('admin_so_assessments');
        }

        $answers = $this->db->prepare('SELECT aa.*, q.code AS question_code, q.texte AS question_texte_actuel, q.actif AS question_active
                                       FROM assessment_answers aa
                                       JOIN questions q ON q.id = aa.question_id
                                       WHERE aa.assessment_id = :id ORDER BY aa.ordre_presentation');
        $answers->execute(['id' => $id]);

        $this->render('backoffice/smart-orientation/assessment_view', [
            'a' => $row,
            'answers' => $answers->fetchAll(),
            'patterns' => $this->assessmentPatterns($id),
        ]);
    }

    // Delete an assessment (its answers, patterns, signal and recommendations are deleted too)
    public function assessmentDelete(): void
    {
        $this->guard();
        $this->requirePost('admin_so_assessments');
        $id = $this->intParam('id', true);

        $stmt = $this->db->prepare('DELETE FROM assessments WHERE id = :id');
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() > 0) {
            $this->log($this->me(), 'so_admin_assessment_delete', 'self-assessment #' . $id);
            flash('success', 'Self-assessment #' . $id . ' deleted with its answers.');
        } else {
            flash('error', 'Self-assessment not found.');
        }
        redirect('admin_so_assessments');
    }

    private function assessmentPatterns(int $id): array
    {
        $stmt = $this->db->prepare('SELECT ap.pattern_nom, ap.score_correspondance FROM assessment_patterns ap WHERE ap.assessment_id = :id ORDER BY ap.score_correspondance DESC');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }
}
