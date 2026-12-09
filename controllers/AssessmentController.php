<?php
declare(strict_types=1);

// Smart Orientation for the user: questionnaire, result, history, PDF...
class AssessmentController extends OrientationBase
{
    // Start page of Smart Orientation
    public function intro(): void
    {
        $last = null;
        $run = null;

        $isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
        if (UserController::isAuthenticated() && !$isAdmin) {
            // last assessment of the user
            $stmt = $this->db->prepare('SELECT * FROM assessments WHERE user_id = :u ORDER BY id DESC LIMIT 1');
            $stmt->execute(['u' => $this->me()]);
            $row = $stmt->fetch();
            if ($row) {
                $last = AssessmentModel::fromArray($row);
            }
            // questionnaire not finished
            if (isset($_SESSION['so_run'])) {
                $run = $_SESSION['so_run'];
            }
        }

        // number of active questions in each category
        $counts = $this->db->query('SELECT categorie, COUNT(*) n FROM questions WHERE actif = 1 GROUP BY categorie')->fetchAll(PDO::FETCH_KEY_PAIR);

        $this->render('frontoffice/smart-orientation/intro', ['last' => $last, 'run' => $run, 'counts' => $counts]);
    }

    // Start a new questionnaire (saved in the session until the end)
    public function start(): void
    {
        $this->requireMember();
        $this->requirePost('so_intro');

        $mode = $this->post('mode');
        if (!array_key_exists($mode, SO_MODES)) {
            flash('error', 'Choisis un type d\'évaluation valide.');
            redirect('so_intro');
        }
        if (count(QuestionController::loadPool($this->db, $mode)) == 0) {
            flash('error', 'Ce questionnaire n\'est pas disponible pour le moment.');
            redirect('so_intro');
        }

        $_SESSION['so_run'] = [
            'token' => bin2hex(random_bytes(16)),
            'mode' => $mode,
            'answers' => [],
            'raisons' => [],
            'started' => time(),
        ];
        redirect('so_quiz');
    }

    // Shows the next question
    public function quiz(): void
    {
        $this->requireMember();
        $run = $this->currentRun();
        $engine = $this->engine($run['mode']);
        $next = $engine->next($run['answers']);

        // remember which question is shown (to check the answer later)
        if ($next) {
            $_SESSION['so_run']['pending'] = $next['question']->getId();
            $progress = $engine->progress($run['answers']);
        } else {
            $_SESSION['so_run']['pending'] = null;
            $progress = 100;
        }

        $this->render('frontoffice/smart-orientation/questionnaire', [
            'run' => $run,
            'next' => $next,
            'progress' => $progress,
            'status' => $engine->categoryStatus($run['answers']),
            'count' => count($run['answers']),
            'max' => (int) OrientationConfig::get('max_questions'),
        ]);
    }

    // Saves the answer to the current question
    public function answer(): void
    {
        $this->requireMember();
        $this->requirePost('so_quiz');
        $run = $this->currentRun();

        $questionId = $this->intParam('question_id', true);
        $raw = $this->post('valeur');
        $engine = $this->engine($run['mode']);
        $next = $engine->next($run['answers']);

        $pending = null;
        if (isset($_SESSION['so_run']['pending'])) {
            $pending = $_SESSION['so_run']['pending'];
        }

        // the answer must be for the question that was shown
        if (!$next || $next['question']->getId() !== $questionId || $pending !== $questionId) {
            flash('warning', 'Cette question n\'est plus d\'actualité : le questionnaire a été actualisé.');
            redirect('so_quiz');
        }

        // the answer must be one of the options
        if (!preg_match('/^\d{1,2}$/', $raw) || $next['question']->findOption((int) $raw) === null) {
            flash('error', 'Choisis une des réponses proposées.');
            redirect('so_quiz');
        }

        $_SESSION['so_run']['answers'][$questionId] = (int) $raw;
        $_SESSION['so_run']['raisons'][$questionId] = $next['raison'];
        redirect('so_quiz');
    }

    // Go back: remove the last answer
    public function back(): void
    {
        $this->requireMember();
        $this->requirePost('so_quiz');
        $this->currentRun();

        if (count($_SESSION['so_run']['answers']) > 0) {
            $ids = array_keys($_SESSION['so_run']['answers']);
            $lastId = $ids[count($ids) - 1];
            unset($_SESSION['so_run']['answers'][$lastId]);
            unset($_SESSION['so_run']['raisons'][$lastId]);
        }
        redirect('so_quiz');
    }

    // Stop the questionnaire without saving
    public function cancel(): void
    {
        $this->requireMember();
        $this->requirePost('so_intro');
        unset($_SESSION['so_run']);
        flash('success', 'Évaluation abandonnée : rien n\'a été enregistré.');
        redirect('so_intro');
    }

    // End of the questionnaire: save the assessment
    public function finish(): void
    {
        $this->requireMember();
        $this->requirePost('so_quiz');
        $token = $this->post('submit_token');

        $run = null;
        if (isset($_SESSION['so_run'])) {
            $run = $_SESSION['so_run'];
        }

        // no questionnaire in the session, or another token
        if (!$run || !hash_equals((string) $run['token'], $token)) {
            // maybe the form was sent two times: show the saved result
            $existing = $this->findByToken($token);
            if ($existing) {
                flash('warning', 'Cette évaluation a déjà été enregistrée.');
                redirect('so_result', ['id' => $existing]);
            }
            flash('error', 'Passation introuvable ou expirée. Recommence l\'évaluation.');
            redirect('so_intro');
        }

        // check again all the answers
        $engine = $this->engine($run['mode']);
        $replay = $engine->replay($run['answers']);
        if (!$replay['complete']) {
            $_SESSION['so_run']['answers'] = $replay['answers'];
            flash('warning', 'Le questionnaire n\'est pas terminé ou a été modifié entre-temps : continue là où tu en étais.');
            redirect('so_quiz');
        }

        try {
            $id = $this->persist($this->me(), $run, $engine, $replay);
        } catch (PDOException $e) {
            // 23000 = the same token is already in the database (double click)
            if ($e->getCode() === '23000') {
                $duplicate = $this->findByToken($run['token']);
                if ($duplicate) {
                    unset($_SESSION['so_run']);
                    redirect('so_result', ['id' => $duplicate]);
                }
            }
            error_log($e->getMessage());
            flash('error', 'Ton évaluation n\'a pas pu être enregistrée. Aucune donnée partielle n\'a été conservée, réessaie.');
            redirect('so_quiz');
        }

        unset($_SESSION['so_run']);
        $this->log($this->me(), 'so_assessment', 'évaluation #' . $id);
        redirect('so_result', ['id' => $id]);
    }

    // Saves the assessment, its answers, patterns, signal and recommendations
    // Everything is in one transaction: all is saved, or nothing
    public function persist(int $uid, array $run, AdaptiveEngine $engine, array $replay): int
    {
        $answers = $replay['answers'];
        $profile = ScoringEngine::compute($engine->items($answers));
        $seuilM = (float) OrientationConfig::get('seuil_modere');
        $seuilE = (float) OrientationConfig::get('seuil_eleve');
        $niveau = ScoringEngine::level($profile['pct'], $seuilM, $seuilE);

        // motivations chosen by the user
        $motivations = [];
        foreach ($answers as $questionId => $value) {
            $question = $engine->getQuestion($questionId);
            if ($question->getDimension() === 'motivation') {
                $option = $question->findOption($value);
                if (isset($option['code']) && $option['code']) {
                    $motivations[] = $option['code'];
                }
            }
        }

        $categories = array_keys($profile['categories']);
        $profil = [
            'categories' => $profile['categories'],
            'dimensions' => $profile['dimensions'],
            'motivations' => $motivations,
            'mode' => $run['mode'],
        ];

        $alerte = 0;
        if ($niveau === 'eleve') {
            $alerte = 1;
        }

        $duree = time() - (int) $run['started'];
        if ($duree < 0) {
            $duree = 0;
        }

        $this->db->beginTransaction();
        try {
            // 1) the assessment
            $stmt = $this->db->prepare('INSERT INTO assessments (user_id, categorie, score, score_max, pourcentage, niveau, alerte, recommandation, profil,
                                nb_questions, seuil_modere, seuil_eleve, duree_secondes, submit_token)
                                VALUES (:u, :c, :s, :m, :p, :n, :al, :r, :pr, :nb, :sm, :se, :d, :t)');
            $stmt->execute([
                'u' => $uid,
                'c' => $run['mode'],
                's' => $profile['score'],
                'm' => $profile['score_max'],
                'p' => $profile['pct'],
                'n' => $niveau,
                'al' => $alerte,
                'r' => ScoringEngine::orientationText($niveau),
                'pr' => json_encode($profil, JSON_UNESCAPED_UNICODE),
                'nb' => count($answers),
                'sm' => $seuilM,
                'se' => $seuilE,
                'd' => $duree,
                't' => $run['token'],
            ]);
            $assessmentId = (int) $this->db->lastInsertId();

            // 2) the answers (with a copy of the question, in case it changes later)
            $insertAnswer = $this->db->prepare('INSERT INTO assessment_answers (assessment_id, question_id, ordre_presentation, question_texte, categorie, dimension,
                                       coefficient, options_snapshot, reponse_label, reponse_code, valeur, valeur_max, points, raison_selection)
                                       VALUES (:a, :q, :o, :t, :c, :d, :co, :os, :rl, :rc, :v, :vm, :p, :rs)');
            $position = 1;
            foreach ($answers as $questionId => $value) {
                $question = $engine->getQuestion($questionId);
                $option = $question->findOption($value);

                $code = null;
                if (isset($option['code'])) {
                    $code = $option['code'];
                }
                $reason = '';
                if (isset($replay['raisons'][$questionId])) {
                    $reason = $replay['raisons'][$questionId];
                }

                $insertAnswer->execute([
                    'a' => $assessmentId,
                    'q' => $questionId,
                    'o' => $position,
                    't' => $question->getTexte(),
                    'c' => $question->getCategorie(),
                    'd' => $question->getDimension(),
                    'co' => $question->getCoefficient(),
                    'os' => json_encode($question->getOptions(), JSON_UNESCAPED_UNICODE),
                    'rl' => $option['label'],
                    'rc' => $code,
                    'v' => $value,
                    'vm' => $question->getMaxValeur(),
                    'p' => $value * $question->getCoefficient(),
                    'rs' => mb_substr($reason, 0, 255),
                ]);
                $position++;
            }

            // 3) the patterns found
            $patternEngine = new PatternEngine($this->db);
            $patterns = $patternEngine->detect($profile, $answers, $categories);
            $insertPattern = $this->db->prepare('INSERT INTO assessment_patterns (assessment_id, pattern_id, pattern_nom, score_correspondance, explication) VALUES (:a, :p, :n, :s, :e)');
            $patternsForReco = [];
            foreach ($patterns as $found) {
                $insertPattern->execute([
                    'a' => $assessmentId,
                    'p' => $found['pattern']['id'],
                    'n' => $found['pattern']['nom'],
                    's' => $found['score'],
                    'e' => $found['explication'],
                ]);
                $patternsForReco[$found['pattern']['code']] = ['score' => $found['score'], 'nom' => $found['pattern']['nom']];
            }

            // 4) the signal (comparison with the previous assessments)
            $current = [
                'pourcentage' => $profile['pct'],
                'niveau' => $niveau,
                'profil' => $profil,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            $warningEngine = new EarlyWarningEngine($this->db);
            $signal = $warningEngine->run($uid, $assessmentId, $current, $run['mode']);

            // 5) the recommendations
            $context = [
                'user_id' => $uid,
                'niveau' => $niveau,
                'profile' => $profile,
                'categories' => $categories,
                'patterns' => $patternsForReco,
                'motivations' => $motivations,
                'preoccupant' => $signal['type'] === 'preoccupant',
            ];
            $recoEngine = new RecommendationEngine($this->db);
            $recos = $recoEngine->recommend($context);
            $recoEngine->persist($uid, $assessmentId, $recos);

            $this->db->commit();
            return $assessmentId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            if ($e instanceof PDOException) {
                throw $e;
            }
            throw new PDOException($e->getMessage(), 0, $e);
        }
    }

    // Result page of one assessment
    public function result(): void
    {
        $this->requireMember();
        $a = $this->loadOwn($this->intParam('id'));
        $prev = $this->previousOf($a);

        $cmp = null;
        if ($prev) {
            $cmp = $this->compare($prev, $a);
        }

        $this->render('frontoffice/smart-orientation/resultat', [
            'a' => $a,
            'patterns' => $this->patternsOf($a->getId()),
            'recos' => $this->recosOf($a->getId()),
            'signal' => $this->signalOf($a->getId()),
            'prev' => $prev,
            'cmp' => $cmp,
            'all' => $this->allOwn(),
            'isLast' => $this->lastId() === $a->getId(),
        ]);
    }

    // Go to the result of the last assessment
    public function resultLast(): void
    {
        $this->requireMember();
        $id = $this->lastId();
        if (!$id) {
            flash('warning', 'Tu n\'as pas encore d\'évaluation : commence par celle-ci.');
            redirect('so_intro');
        }
        redirect('so_result', ['id' => (int) $id]);
    }

    // Personal space: summary of all the assessments
    public function overview(): void
    {
        $this->requireMember();
        $all = $this->allOwn();

        $last = null;
        $prev = null;
        $delta = null;
        $patterns = [];
        $signal = null;
        $pending = [];

        if (count($all) > 0) {
            $last = $all[count($all) - 1];
            $prev = $this->previousOf($last);
            $patterns = $this->patternsOf($last->getId());
            $signal = $this->signalOf($last->getId());

            // recommendations without feedback yet (maximum 3)
            foreach ($this->recosOf($last->getId()) as $reco) {
                if (!$reco['est_alternative'] && $reco['feedback'] === null && count($pending) < 3) {
                    $pending[] = $reco;
                }
            }
        }
        if ($last && $prev) {
            $delta = round($last->getPourcentage() - $prev->getPourcentage(), 1);
        }

        // statistics about the feedback on the recommendations
        $stmt = $this->db->prepare('SELECT COUNT(*) total, SUM(feedback IS NOT NULL) retours, SUM(feedback = \'utile\') utiles FROM recommendation_history WHERE user_id = :u');
        $stmt->execute(['u' => $this->me()]);
        $recoStats = $stmt->fetch();
        if (!$recoStats) {
            $recoStats = ['total' => 0, 'retours' => 0, 'utiles' => 0];
        }

        $run = null;
        if (isset($_SESSION['so_run'])) {
            $run = $_SESSION['so_run'];
        }

        $seuilM = (float) OrientationConfig::get('seuil_modere');
        $seuilE = (float) OrientationConfig::get('seuil_eleve');

        $this->render('frontoffice/smart-orientation/espace', [
            'all' => $all,
            'last' => $last,
            'prev' => $prev,
            'delta' => $delta,
            'patterns' => $patterns,
            'signal' => $signal,
            'evolution' => EvolutionTracker::build($all, $seuilM, $seuilE),
            'pending' => $pending,
            'recoStats' => $recoStats,
            'run' => $run,
        ]);
    }

    // Compare two assessments of the user
    public function compareView(): void
    {
        $this->requireMember();
        $a = $this->loadOwn($this->intParam('a'));
        $b = $this->loadOwn($this->intParam('b'));

        if ($a->getId() === $b->getId()) {
            flash('warning', 'Choisis deux évaluations différentes.');
            redirect('so_result', ['id' => $b->getId()]);
        }

        // $a must be the oldest one
        $aIsNewer = strtotime($a->getCreatedAt()) > strtotime($b->getCreatedAt());
        $sameDateBiggerId = $a->getCreatedAt() === $b->getCreatedAt() && $a->getId() > $b->getId();
        if ($aIsNewer || $sameDateBiggerId) {
            $temp = $a;
            $a = $b;
            $b = $temp;
        }

        $this->render('frontoffice/smart-orientation/comparaison', ['a' => $a, 'b' => $b, 'cmp' => $this->compare($a, $b)]);
    }

    // Delete one assessment of the user
    public function delete(): void
    {
        $this->requireMember();
        $this->requirePost('so_result_last');
        $a = $this->loadOwn($this->intParam('id', true));

        $stmt = $this->db->prepare('DELETE FROM assessments WHERE id = :id AND user_id = :u');
        $stmt->execute(['id' => $a->getId(), 'u' => $this->me()]);
        $this->log($this->me(), 'so_assessment_delete', 'évaluation #' . $a->getId());
        flash('success', 'Évaluation supprimée avec ses réponses, tendances, signal et recommandations.');

        if (!$this->lastId()) {
            redirect('so_intro');
        }
        redirect('so_result_last');
    }

    // Form to change the answers of an assessment
    public function edit(): void
    {
        $this->requireMember();
        $a = $this->loadOwn($this->intParam('id'));
        $this->render('frontoffice/smart-orientation/edit', ['a' => $a, 'errors' => [], 'posted' => []]);
    }

    // Saves the new answers and calculates the result again
    public function update(): void
    {
        $this->requireMember();
        $this->requirePost('so_result_last');
        $a = $this->loadOwn($this->intParam('id', true));

        $values = [];
        if (isset($_POST['answers']) && is_array($_POST['answers'])) {
            $values = $_POST['answers'];
        }

        $errors = $this->applyAnswerChanges($a, $values);
        if (count($errors) > 0) {
            $this->render('frontoffice/smart-orientation/edit', ['a' => $a, 'errors' => $errors, 'posted' => $values]);
            return;
        }

        $this->log($this->me(), 'so_assessment_update', 'évaluation #' . $a->getId());
        flash('success', 'Réponses modifiées : ton score, ton niveau, tes tendances et tes recommandations ont été recalculés.');
        redirect('so_result', ['id' => $a->getId()]);
    }

    // Loads an assessment of ANY user (only for the back office)
    public function loadById(int $id): ?AssessmentModel
    {
        $stmt = $this->db->prepare('SELECT * FROM assessments WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $a = AssessmentModel::fromArray($row);
        $a->setAnswers($this->answersOf($a->getId()));
        return $a;
    }

    // Changes the answers of an assessment and calculates again the score, level,
    // patterns and recommendations. The questions stay the same; we use the copy
    // of the options and coefficient saved with each answer.
    // Returns the list of errors (empty = saved)
    public function applyAnswerChanges(AssessmentModel $a, array $values): array
    {
        $errors = [];
        $answers = [];
        $items = [];
        $rows = [];
        $changed = 0;
        $motivations = [];

        foreach ($a->getAnswers() as $answer) {
            $questionId = (int) $answer['question_id'];

            $raw = null;
            if (isset($values[$questionId])) {
                $raw = $values[$questionId];
            }
            if (!is_string($raw) || !preg_match('/^-?\d+$/', $raw)) {
                $errors[] = 'Choisis une réponse pour : « ' . $answer['question_texte'] . ' ».';
                continue;
            }
            $value = (int) $raw;

            // find the option with this value
            $options = json_decode((string) $answer['options_snapshot'], true);
            if (!$options) {
                $options = [];
            }
            $option = null;
            foreach ($options as $o) {
                if (isset($o['valeur']) && (int) $o['valeur'] === $value) {
                    $option = $o;
                    break;
                }
            }
            if ($option === null) {
                $errors[] = 'Réponse invalide pour : « ' . $answer['question_texte'] . ' ».';
                continue;
            }

            if ($value !== (int) $answer['valeur']) {
                $changed++;
            }

            $code = null;
            if (isset($option['code'])) {
                $code = $option['code'];
            }

            $answers[$questionId] = $value;
            $items[] = [
                'categorie' => $answer['categorie'],
                'dimension' => $answer['dimension'],
                'coefficient' => $answer['coefficient'],
                'valeur' => $value,
                'valeur_max' => $answer['valeur_max'],
            ];
            $rows[] = [
                'q' => $questionId,
                'v' => $value,
                'rl' => mb_substr((string) $option['label'], 0, 150),
                'rc' => $code,
                'p' => $value * (float) $answer['coefficient'],
            ];
            if ($answer['dimension'] === 'motivation' && !empty($option['code'])) {
                $motivations[] = $option['code'];
            }
        }

        if (count($errors) > 0) {
            return $errors;
        }
        if ($changed === 0) {
            return ['Aucune réponse n\'a été modifiée.'];
        }

        $profile = ScoringEngine::compute($items);
        $niveau = ScoringEngine::level($profile['pct'], $a->getSeuilModere(), $a->getSeuilEleve());
        $categories = array_keys($profile['categories']);
        $profil = [
            'categories' => $profile['categories'],
            'dimensions' => $profile['dimensions'],
            'motivations' => $motivations,
            'mode' => $a->getCategorie(),
        ];
        $assessmentId = $a->getId();
        $userId = $a->getUserId();

        $alerte = 0;
        if ($niveau === 'eleve') {
            $alerte = 1;
        }

        $this->db->beginTransaction();
        try {
            // 1) the assessment
            $stmt = $this->db->prepare('UPDATE assessments SET score = :s, score_max = :m, pourcentage = :p, niveau = :n, alerte = :al,
                                recommandation = :r, profil = :pr WHERE id = :id');
            $stmt->execute([
                's' => $profile['score'],
                'm' => $profile['score_max'],
                'p' => $profile['pct'],
                'n' => $niveau,
                'al' => $alerte,
                'r' => ScoringEngine::orientationText($niveau),
                'pr' => json_encode($profil, JSON_UNESCAPED_UNICODE),
                'id' => $assessmentId,
            ]);

            // 2) the answers
            $updateAnswer = $this->db->prepare('UPDATE assessment_answers SET valeur = :v, reponse_label = :rl, reponse_code = :rc, points = :p
                                       WHERE assessment_id = :a AND question_id = :q');
            foreach ($rows as $row) {
                $row['a'] = $assessmentId;
                $updateAnswer->execute($row);
            }

            // 3) the patterns (delete the old ones, then find them again)
            $this->db->prepare('DELETE FROM assessment_patterns WHERE assessment_id = :a')->execute(['a' => $assessmentId]);
            $insertPattern = $this->db->prepare('INSERT INTO assessment_patterns (assessment_id, pattern_id, pattern_nom, score_correspondance, explication) VALUES (:a, :p, :n, :s, :e)');
            $patternsForReco = [];
            $patternEngine = new PatternEngine($this->db);
            foreach ($patternEngine->detect($profile, $answers, $categories) as $found) {
                $insertPattern->execute([
                    'a' => $assessmentId,
                    'p' => $found['pattern']['id'],
                    'n' => $found['pattern']['nom'],
                    's' => $found['score'],
                    'e' => $found['explication'],
                ]);
                $patternsForReco[$found['pattern']['code']] = ['score' => $found['score'], 'nom' => $found['pattern']['nom']];
            }

            // 4) the recommendations (the signal does not change)
            $sig = $this->db->prepare('SELECT type_signal FROM orientation_signals WHERE assessment_id = :a');
            $sig->execute(['a' => $assessmentId]);
            $preoccupant = $sig->fetchColumn() === 'preoccupant';

            $this->db->prepare('DELETE FROM recommendation_history WHERE assessment_id = :a')->execute(['a' => $assessmentId]);
            $recoEngine = new RecommendationEngine($this->db);
            $recos = $recoEngine->recommend([
                'user_id' => $userId,
                'niveau' => $niveau,
                'profile' => $profile,
                'categories' => $categories,
                'patterns' => $patternsForReco,
                'motivations' => $motivations,
                'preoccupant' => $preoccupant,
            ]);
            $recoEngine->persist($userId, $assessmentId, $recos);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            error_log($e->getMessage());
            return ['La modification n\'a pas pu être enregistrée. Aucune donnée n\'a été changée.'];
        }
        return [];
    }

    // For each key: value before, value after and the difference
    private function diffValues(array $before, array $after): array
    {
        // all the keys of the two arrays, without duplicates
        $keys = array_keys($before);
        foreach (array_keys($after) as $key) {
            if (!in_array($key, $keys, true)) {
                $keys[] = $key;
            }
        }

        $result = [];
        foreach ($keys as $key) {
            $valueBefore = null;
            if (isset($before[$key])) {
                $valueBefore = $before[$key];
            }
            $valueAfter = null;
            if (isset($after[$key])) {
                $valueAfter = $after[$key];
            }
            $delta = null;
            if (isset($before[$key]) && isset($after[$key])) {
                $delta = round($after[$key] - $before[$key], 1);
            }
            $result[$key] = ['avant' => $valueBefore, 'apres' => $valueAfter, 'delta' => $delta];
        }
        return $result;
    }

    // Compares two assessments ($a = old, $b = new)
    public function compare(AssessmentModel $a, AssessmentModel $b): array
    {
        // names of the patterns of each assessment
        $patternsA = [];
        foreach ($this->patternsOf($a->getId()) as $p) {
            $patternsA[] = $p['pattern_nom'];
        }
        $patternsB = [];
        foreach ($this->patternsOf($b->getId()) as $p) {
            $patternsB[] = $p['pattern_nom'];
        }

        // answers that changed
        $stmt = $this->db->prepare('SELECT x.question_texte, x.reponse_label avant, y.reponse_label apres, x.valeur va, y.valeur vb, y.coefficient
                                    FROM assessment_answers x JOIN assessment_answers y ON y.question_id = x.question_id
                                    WHERE x.assessment_id = :a AND y.assessment_id = :b AND x.valeur <> y.valeur ORDER BY y.ordre_presentation');
        $stmt->execute(['a' => $a->getId(), 'b' => $b->getId()]);
        $changes = $stmt->fetchAll();

        // dimensions that stay high (50 % or more) in both assessments
        $dimensions = $this->diffValues($a->getDimensionPercents(), $b->getDimensionPercents());
        $stillHigh = [];
        foreach ($dimensions as $dimension => $values) {
            if ($values['avant'] !== null && $values['apres'] !== null && $values['avant'] >= 50 && $values['apres'] >= 50) {
                $stillHigh[] = $dimension;
            }
        }

        $days = (int) round((strtotime($b->getCreatedAt()) - strtotime($a->getCreatedAt())) / 86400);

        return [
            'global' => round($b->getPourcentage() - $a->getPourcentage(), 1),
            'niveau' => [$a->getNiveau(), $b->getNiveau()],
            'categories' => $this->diffValues($a->getCategoryPercents(), $b->getCategoryPercents()),
            'dimensions' => $dimensions,
            'patterns' => [
                'nouveaux' => array_values(array_diff($patternsB, $patternsA)),
                'disparus' => array_values(array_diff($patternsA, $patternsB)),
                'persistants' => array_values(array_intersect($patternsB, $patternsA)),
            ],
            'changes' => $changes,
            'persistants' => $stillHigh,
            'jours' => $days,
        ];
    }

    // Download the PDF report
    public function pdf(): void
    {
        $this->requireMember();
        $a = $this->loadOwn($this->intParam('id'));
        $prev = $this->previousOf($a);

        $cmp = null;
        if ($prev) {
            $cmp = $this->compare($prev, $a);
        }

        $bytes = ReportBuilder::build($a, [
            'patterns' => $this->patternsOf($a->getId()),
            'recos' => $this->recosOf($a->getId()),
            'prev' => $prev,
            'cmp' => $cmp,
            'signal' => $this->signalOf($a->getId()),
        ]);
        $this->log($this->me(), 'so_pdf', 'évaluation #' . $a->getId());

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="khotwa-orientation-' . date('Ymd', strtotime($a->getCreatedAt())) . '.pdf"');
        header('Cache-Control: private, no-store, max-age=0');
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        exit;
    }

    // The user says if a recommendation was useful
    public function feedback(): void
    {
        $this->requireMember();
        $this->requirePost('so_result_last');
        $id = $this->intParam('id', true);
        $feedback = $this->post('feedback');
        $comment = $this->post('commentaire');

        // the recommendation must belong to the user
        $stmt = $this->db->prepare('SELECT assessment_id FROM recommendation_history WHERE id = :id AND user_id = :u');
        $stmt->execute(['id' => $id, 'u' => $this->me()]);
        $assessmentId = (int) $stmt->fetchColumn();
        if (!$assessmentId) {
            flash('error', 'Recommandation introuvable.');
            redirect('so_result_last');
        }

        if (!in_array($feedback, ['utile', 'pas_pour_moi', 'deja_fait'], true) || mb_strlen($comment) > 300) {
            flash('error', 'Retour invalide (commentaire : 300 caractères maximum).');
            redirect('so_result', ['id' => $assessmentId]);
        }

        $commentToSave = null;
        if ($comment) {
            $commentToSave = $comment;
        }
        $stmt = $this->db->prepare('UPDATE recommendation_history SET feedback = :f, commentaire = :c, date_feedback = NOW() WHERE id = :id AND user_id = :u');
        $stmt->execute(['f' => $feedback, 'c' => $commentToSave, 'id' => $id, 'u' => $this->me()]);

        if ($feedback === 'pas_pour_moi') {
            flash('success', 'Merci : cette recommandation ne te sera plus proposée.');
        } else {
            flash('success', 'Merci pour ton retour : il est pris en compte pour les prochaines propositions.');
        }
        redirect('so_result', ['id' => $assessmentId]);
    }

    // Look for new recommendations for the last assessment
    public function recosRefresh(): void
    {
        $this->requireMember();
        $this->requirePost('so_result_last');
        $assessmentId = $this->lastId();
        if (!$assessmentId) {
            redirect('so_intro');
        }

        $added = $this->refreshRecommendations($this->loadOwn($assessmentId));
        if ($added) {
            flash('success', "$added nouvelle(s) recommandation(s) ajoutée(s) en tenant compte de tes retours.");
        } else {
            flash('success', 'Aucune nouvelle recommandation : tu as déjà toutes celles qui correspondent à ton profil.');
        }
        redirect('so_result', ['id' => $assessmentId]);
    }

    // Returns the number of recommendations added
    private function refreshRecommendations(AssessmentModel $last): int
    {
        $profil = $last->getProfil();

        $patterns = [];
        foreach ($this->patternsOf($last->getId()) as $p) {
            $patterns[$p['code']] = ['score' => (float) $p['score_correspondance'], 'nom' => $p['pattern_nom']];
        }

        $categories = [];
        if (isset($profil['categories'])) {
            $categories = array_keys($profil['categories']);
        }

        $signal = $this->signalOf($last->getId());
        $preoccupant = false;
        if (isset($signal['type_signal']) && $signal['type_signal'] === 'preoccupant') {
            $preoccupant = true;
        }

        $context = [
            'user_id' => $this->me(),
            'niveau' => $last->getNiveau(),
            'profile' => $profil,
            'categories' => $categories,
            'patterns' => $patterns,
            'motivations' => $last->getMotivations(),
            'preoccupant' => $preoccupant,
        ];
        $recoEngine = new RecommendationEngine($this->db);
        $result = $recoEngine->recommend($context);

        // the new ones go after the existing ones
        $stmt = $this->db->prepare('SELECT COALESCE(MAX(rang), 0) FROM recommendation_history WHERE assessment_id = :a');
        $stmt->execute(['a' => $last->getId()]);
        $rang = (int) $stmt->fetchColumn();

        // INSERT IGNORE: a recommendation already proposed is not added again
        $insert = $this->db->prepare('INSERT IGNORE INTO recommendation_history (user_id, assessment_id, recommendation_id, rang, est_alternative, score_pertinence, raisons)
                                   VALUES (:u, :a, :r, :rg, :alt, :s, :ra)');
        $added = 0;
        foreach ($result['principales'] as $item) {
            $rang++;
            $insert->execute([
                'u' => $this->me(),
                'a' => $last->getId(),
                'r' => $item['reco']['id'],
                'rg' => $rang,
                'alt' => 0,
                's' => $item['score'],
                'ra' => json_encode($item['raisons'], JSON_UNESCAPED_UNICODE),
            ]);
            $added = $added + $insert->rowCount();
        }
        return $added;
    }

    // Tabs that are not available yet
    public function disabledTab(): void
    {
        UserController::requireAuth();
        flash('warning', 'Cette section est temporairement désactivée. Seuls « Vue d\'ensemble » et « Mon résultat » sont disponibles pour le moment.');
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
            redirect('admin_so');
        }
        redirect('so_result_last');
    }

    // The questionnaire in progress (or go back to the start page)
    private function currentRun(): array
    {
        if (empty($_SESSION['so_run'])) {
            flash('warning', 'Commence une évaluation pour accéder au questionnaire.');
            redirect('so_intro');
        }
        return $_SESSION['so_run'];
    }

    private function engine(string $mode): AdaptiveEngine
    {
        return new AdaptiveEngine($mode, QuestionController::loadPool($this->db, $mode));
    }

    // Id of the assessment saved with this token (or null)
    private function findByToken(string $token): ?int
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT id FROM assessments WHERE submit_token = :t AND user_id = :u');
        $stmt->execute(['t' => $token, 'u' => $this->me()]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        return null;
    }

    // Loads an assessment of the connected user (404 page if it is not his)
    public function loadOwn(int $id): AssessmentModel
    {
        $stmt = $this->db->prepare('SELECT * FROM assessments WHERE id = :id AND user_id = :u');
        $stmt->execute(['id' => $id, 'u' => $this->me()]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            $this->render('errors/404');
            exit;
        }
        $a = AssessmentModel::fromArray($row);
        $a->setAnswers($this->answersOf($a->getId()));
        return $a;
    }

    // All the assessments of the connected user (oldest first)
    public function allOwn(): array
    {
        $stmt = $this->db->prepare('SELECT * FROM assessments WHERE user_id = :u ORDER BY created_at, id');
        $stmt->execute(['u' => $this->me()]);
        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[] = AssessmentModel::fromArray($row);
        }
        return $list;
    }

    // Previous assessment of the same type (or null)
    private function previousOf(AssessmentModel $a): ?AssessmentModel
    {
        $stmt = $this->db->prepare('SELECT * FROM assessments WHERE user_id = :u AND categorie = :c AND id < :id ORDER BY id DESC LIMIT 1');
        $stmt->execute(['u' => $this->me(), 'c' => $a->getCategorie(), 'id' => $a->getId()]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return AssessmentModel::fromArray($row);
    }

    private function answersOf(int $assessmentId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM assessment_answers WHERE assessment_id = :a ORDER BY ordre_presentation');
        $stmt->execute(['a' => $assessmentId]);
        return $stmt->fetchAll();
    }

    private function patternsOf(int $assessmentId): array
    {
        $stmt = $this->db->prepare('SELECT ap.*, bp.description, bp.conseil, bp.code FROM assessment_patterns ap JOIN behavioral_patterns bp ON bp.id = ap.pattern_id
                                    WHERE ap.assessment_id = :a ORDER BY ap.score_correspondance DESC');
        $stmt->execute(['a' => $assessmentId]);
        return $stmt->fetchAll();
    }

    private function recosOf(int $assessmentId): array
    {
        $stmt = $this->db->prepare('SELECT h.*, r.titre, r.description, r.action_concrete, r.type, r.lien FROM recommendation_history h
                                    JOIN recommendations r ON r.id = h.recommendation_id WHERE h.assessment_id = :a AND h.user_id = :u ORDER BY h.rang');
        $stmt->execute(['a' => $assessmentId, 'u' => $this->me()]);

        $recos = [];
        foreach ($stmt->fetchAll() as $row) {
            // the reasons are saved as JSON text
            $reasons = json_decode((string) $row['raisons'], true);
            if (!$reasons) {
                $reasons = [];
            }
            $row['raisons'] = $reasons;
            $recos[] = $row;
        }
        return $recos;
    }

    private function signalOf(int $assessmentId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orientation_signals WHERE assessment_id = :a AND user_id = :u');
        $stmt->execute(['a' => $assessmentId, 'u' => $this->me()]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return $row;
    }

    // Id of the last assessment of the user (0 if none)
    private function lastId(): int
    {
        $stmt = $this->db->prepare('SELECT id FROM assessments WHERE user_id = :u ORDER BY id DESC LIMIT 1');
        $stmt->execute(['u' => $this->me()]);
        return (int) $stmt->fetchColumn();
    }
}
