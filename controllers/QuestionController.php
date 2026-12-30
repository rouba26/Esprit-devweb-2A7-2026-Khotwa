<?php
declare(strict_types=1);

// Back office: manage the questions of Smart Orientation
class QuestionController extends OrientationBase
{
    public const TYPES = ['choix' => 'Single choice', 'oui_non' => 'Yes / No', 'echelle' => 'Scale'];
    public const NIVEAUX_Q = ['depistage' => 'Always asked', 'approfondissement' => 'Asked only when it helps (deeper)'];

    // Active questions of a questionnaire (+ the motivation questions)
    public static function loadPool(PDO $db, string $mode): array
    {
        if ($mode === 'complet') {
            $categories = array_keys(SO_CATEGORIES);
        } else {
            $categories = [$mode];
        }

        // one "?" for each category: IN (?, ?, ?)
        $marks = [];
        foreach ($categories as $category) {
            $marks[] = '?';
        }
        $in = implode(',', $marks);

        $stmt = $db->prepare("SELECT * FROM questions WHERE actif = 1 AND (categorie IN ($in) OR dimension = 'motivation') ORDER BY categorie, ordre, id");
        $stmt->execute($categories);

        $questions = [];
        foreach ($stmt->fetchAll() as $row) {
            $questions[] = QuestionModel::fromArray($row);
        }
        return $questions;
    }

    // One question with the number of times it was answered
    public function findById(int $id): ?QuestionModel
    {
        $stmt = $this->db->prepare('SELECT q.*, (SELECT COUNT(*) FROM assessment_answers a WHERE a.question_id = q.id) usage_count FROM questions q WHERE q.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return QuestionModel::fromArray($row);
    }

    // List of questions with filters (category, active or not)
    private function listQuestions(string $category, string $etat): array
    {
        $sql = 'SELECT q.*, COUNT(a.id) usage_count, c.texte condition_texte
                FROM questions q
                LEFT JOIN assessment_answers a ON a.question_id = q.id
                LEFT JOIN questions c ON c.id = q.condition_question_id
                WHERE 1 = 1';
        $params = [];
        if (isset(SO_CATEGORIES[$category])) {
            $sql = $sql . ' AND q.categorie = :c';
            $params['c'] = $category;
        }
        if ($etat === 'actif') {
            $sql = $sql . ' AND q.actif = 1';
        } elseif ($etat === 'inactif') {
            $sql = $sql . ' AND q.actif = 0';
        }
        $sql = $sql . ' GROUP BY q.id ORDER BY q.categorie, q.ordre, q.id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[] = ['q' => QuestionModel::fromArray($row), 'condition_texte' => $row['condition_texte']];
        }
        return $list;
    }

    // Questions that depend on this question (condition)
    private function dependents(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM questions WHERE condition_question_id = :id');
        $stmt->execute(['id' => $id]);
        $questions = [];
        foreach ($stmt->fetchAll() as $row) {
            $questions[] = QuestionModel::fromArray($row);
        }
        return $questions;
    }

    // Page: list of questions
    public function adminList(): void
    {
        UserController::requireRole('admin');
        $category = $this->get('categorie');
        $etat = $this->get('etat');
        $this->render('backoffice/smart-orientation/questions', [
            'rows' => $this->listQuestions($category, $etat),
            'fCat' => $category,
            'fEtat' => $etat,
        ]);
    }

    // Page: add or edit a question
    public function adminForm(): void
    {
        UserController::requireRole('admin');
        $id = $this->intParam('id');

        $existing = null;
        if ($id) {
            $existing = $this->findById($id);
            if (!$existing) {
                flash('error', 'Question not found.');
                redirect('admin_so_questions');
            }
        }

        // we work on a copy, so $existing keeps the old values
        if ($existing) {
            $q = clone $existing;
        } else {
            $q = new QuestionModel();
        }

        $errors = [];
        if ($this->isPost()) {
            if (!$this->csrfOk()) {
                $errors[] = 'This page expired. Please send the form again.';
            } else {
                $this->hydrateFromPost($q);
                $errors = $this->validate($q, $existing);
                if (count($errors) == 0) {
                    try {
                        if ($existing) {
                            $this->update($q);
                        } else {
                            $this->insert($q);
                        }
                        $this->log($this->me(), 'so_question_save', 'question #' . $q->getId());
                        if ($existing) {
                            flash('success', 'Question saved.');
                        } else {
                            flash('success', 'Question added.');
                        }
                        redirect('admin_so_questions', ['categorie' => $q->getCategorie()]);
                    } catch (PDOException $e) {
                        error_log($e->getMessage());
                        $errors[] = 'The question could not be saved. Its code may already be used by another question.';
                    }
                }
            }
        }

        // the other questions (for the "condition" list)
        $allQuestions = [];
        foreach ($this->listQuestions('', '') as $key => $row) {
            if ($row['q']->getId() !== $q->getId()) {
                $allQuestions[$key] = $row['q'];
            }
        }

        $dependents = [];
        if ($existing) {
            $dependents = $this->dependents($existing->getId());
        }

        $this->render('backoffice/smart-orientation/question_form', [
            'q' => $q,
            'existing' => $existing,
            'errors' => $errors,
            'allQuestions' => $allQuestions,
            'dependents' => $dependents,
        ]);
    }

    // Activate / deactivate a question
    public function adminToggle(): void
    {
        UserController::requireRole('admin');
        $this->requirePost('admin_so_questions');
        $q = $this->findById($this->intParam('id', true));
        if (!$q) {
            flash('error', 'Question not found.');
            redirect('admin_so_questions');
        }

        $this->db->prepare('UPDATE questions SET actif = 1 - actif WHERE id = :id')->execute(['id' => $q->getId()]);

        if ($q->getActif()) {
            $message = 'Question turned off. It is no longer asked; past answers are kept.';
            $dependents = $this->dependents($q->getId());
            if (count($dependents) > 0) {
                $message = $message . ' Questions that depend on it and can no longer appear: ' . count($dependents) . '.';
            }
        } else {
            $message = 'Question turned on.';
        }
        flash('success', $message);
        redirect('admin_so_questions', ['categorie' => $q->getCategorie()]);
    }

    // Delete a question (only if it was never used)
    public function adminDelete(): void
    {
        UserController::requireRole('admin');
        $this->requirePost('admin_so_questions');
        $q = $this->findById($this->intParam('id', true));
        if (!$q) {
            flash('error', 'Question not found.');
            redirect('admin_so_questions');
        }

        if ($q->getUsage() > 0) {
            flash('error', 'This question has ' . $q->getUsage() . ' saved answers, so it cannot be deleted. Turn it off instead.');
            redirect('admin_so_questions');
        }

        $dependents = $this->dependents($q->getId());
        if (count($dependents) > 0) {
            flash('error', 'Other questions depend on this one (' . count($dependents) . '). Change them first.');
            redirect('admin_so_questions');
        }

        // is the question used in the rules of a pattern?
        $stmt = $this->db->prepare("SELECT nom FROM behavioral_patterns WHERE JSON_SEARCH(regles, 'one', :id, NULL, '$[*].cle') IS NOT NULL");
        $stmt->execute(['id' => (string) $q->getId()]);
        $patternName = $stmt->fetchColumn();
        if ($patternName) {
            flash('error', "The pattern “{$patternName}” uses this question, so it cannot be deleted.");
            redirect('admin_so_questions');
        }

        try {
            $this->db->prepare('DELETE FROM questions WHERE id = :id')->execute(['id' => $q->getId()]);
            $this->log($this->me(), 'so_question_delete', 'question #' . $q->getId());
            flash('success', 'Question deleted.');
        } catch (PDOException $e) {
            flash('error', 'This question is linked to past results, so it cannot be deleted.');
        }
        redirect('admin_so_questions');
    }

    // Value of an array of the form (or empty array)
    private function postArray(string $key): array
    {
        if (isset($_POST[$key]) && is_array($_POST[$key])) {
            return $_POST[$key];
        }
        return [];
    }

    // Value of an array as a trimmed string (or '')
    private function stringAt(array $list, $key): string
    {
        if (isset($list[$key]) && is_string($list[$key])) {
            return trim($list[$key]);
        }
        return '';
    }

    // Fill the question with the values of the form
    private function hydrateFromPost(QuestionModel $q): void
    {
        $q->setTexte($this->post('texte'));

        if ($this->post('aide') !== '') {
            $q->setAide($this->post('aide'));
        } else {
            $q->setAide(null);
        }

        // keep the old code if the field is empty
        if ($this->post('code') !== '') {
            $q->setCode(strtoupper($this->post('code')));
        }

        // the category can change only if the question was never answered
        if ($q->getUsage() === 0) {
            $q->setCategorie($this->post('categorie'));
        }

        $q->setType($this->post('type'));
        $q->setDimension($this->post('dimension'));
        $q->setNiveau($this->post('niveau'));

        if ($this->post('groupe') !== '') {
            $q->setGroupe($this->post('groupe'));
        } else {
            $q->setGroupe(null);
        }

        // -1 / 0 = wrong value, the validation will show an error
        if (is_numeric($this->post('coefficient'))) {
            $q->setCoefficient((float) $this->post('coefficient'));
        } else {
            $q->setCoefficient(-1);
        }

        if (ctype_digit($this->post('ordre'))) {
            $q->setOrdre((int) $this->post('ordre'));
        } else {
            $q->setOrdre(0);
        }

        if (isset($_POST['actif'])) {
            $q->setActif(1);
        } else {
            $q->setActif(0);
        }

        // the answer options (3 lists: labels, values, codes)
        $labels = $this->postArray('opt_label');
        $values = $this->postArray('opt_valeur');
        $codes = $this->postArray('opt_code');
        $options = [];
        foreach ($labels as $i => $label) {
            if (is_string($label)) {
                $label = trim($label);
            } else {
                $label = '';
            }
            $value = $this->stringAt($values, $i);

            // empty line: skip it
            if ($label === '' && $value === '') {
                continue;
            }

            $option = ['label' => $label, 'valeur' => -1];
            if (preg_match('/^\d{1,2}$/', $value)) {
                $option['valeur'] = (int) $value;
            }

            $code = $this->stringAt($codes, $i);
            if ($code !== '') {
                $option['code'] = $code;
            }
            $options[] = $option;
        }
        $q->setOptions($options);

        // condition: "show this question only if the answer to question X is >= / <= / = N"
        $conditionId = $this->intParam('condition_question_id', true);
        if ($conditionId) {
            $q->setConditionQuestionId($conditionId);
            $q->setConditionOperateur($this->post('condition_operateur'));
            if (preg_match('/^\d{1,2}$/', $this->post('condition_valeur'))) {
                $q->setConditionValeur((int) $this->post('condition_valeur'));
            } else {
                $q->setConditionValeur(null);
            }
        } else {
            $q->setConditionQuestionId(null);
            $q->setConditionOperateur(null);
            $q->setConditionValeur(null);
        }
    }

    // Checks a question before saving it. Returns the list of errors.
    public function validate(QuestionModel $q, ?QuestionModel $existing): array
    {
        $e = [];

        $length = mb_strlen($q->getTexte());
        if ($length < 5 || $length > 255) {
            $e[] = 'Question: 5 to 255 characters.';
        }
        if ($q->getAide() !== null && mb_strlen($q->getAide()) > 255) {
            $e[] = 'Help text: 255 characters at most.';
        }
        if ($q->getCode() !== null && !preg_match('/^[A-Z0-9_]{2,30}$/', $q->getCode())) {
            $e[] = 'Code: 2 to 30 characters (A-Z, 0-9, _).';
        }
        if (!isset(SO_CATEGORIES[$q->getCategorie()])) {
            $e[] = 'Choose a topic.';
        }
        if (!isset(self::TYPES[$q->getType()])) {
            $e[] = 'Choose a type of answer.';
        }
        if (!isset(SO_DIMENSIONS[$q->getDimension()])) {
            $e[] = 'Choose what the question measures.';
        }
        if (!isset(self::NIVEAUX_Q[$q->getNiveau()])) {
            $e[] = 'Choose when the question is asked.';
        }
        if ($q->getGroupe() !== null && !preg_match('/^[a-z0-9_]{2,40}$/', $q->getGroupe())) {
            $e[] = 'Similar questions group: 2 to 40 characters (a-z, 0-9, _).';
        }
        if ($q->getOrdre() < 1 || $q->getOrdre() > 999) {
            $e[] = 'Position: a whole number between 1 and 999.';
        }

        // coefficient: 0 only for the motivation questions (not scored)
        $coef = $q->getCoefficient();
        if ($coef < 0 || $coef > 5) {
            $e[] = 'Weight: between 0 and 5.';
        } elseif ($q->getDimension() === 'motivation' && $coef != 0) {
            $e[] = 'A motivation question is not scored: its weight must be 0.';
        } elseif ($q->getDimension() !== 'motivation' && $coef == 0) {
            $e[] = 'A scored question needs a weight above 0. Only motivation questions use 0.';
        }

        $e = array_merge($e, $this->validateOptions($q));

        if ($existing && $existing->getUsage() > 0 && $existing->getCategorie() !== $q->getCategorie()) {
            $e[] = 'The topic cannot change: this question already has ' . $existing->getUsage() . ' saved answers.';
        }

        // the conditions are checked only if everything else is OK
        if (count($e) == 0) {
            $e = $this->validateCondition($q);
            if ($existing) {
                $e = array_merge($e, $this->validateDependents($q));
            }
        }
        return $e;
    }

    // Checks the answer options
    private function validateOptions(QuestionModel $q): array
    {
        $e = [];
        $options = $q->getOptions();
        $n = count($options);
        if ($n < 2 || $n > 8) {
            return ["Give 2 to 8 answers (now: $n)."];
        }

        $labels = [];
        $values = [];
        foreach ($options as $i => $option) {
            $number = $i + 1;
            if (mb_strlen($option['label']) < 1 || mb_strlen($option['label']) > 150) {
                $e[] = "Answer $number: text required, 150 characters at most.";
            }
            if ($option['valeur'] < 0 || $option['valeur'] > 10) {
                $e[] = "Answer $number: the score must be a whole number between 0 and 10.";
            }
            $labels[] = mb_strtolower($option['label']);
            $values[] = $option['valeur'];

            // a motivation answer needs a known code
            if ($q->getDimension() === 'motivation') {
                $code = '';
                if (isset($option['code'])) {
                    $code = $option['code'];
                }
                if (!isset(SO_MOTIVATIONS[$code])) {
                    $e[] = "Answer $number: choose the wish it stands for.";
                }
            }
        }

        if (count(array_unique($labels)) !== $n) {
            $e[] = 'Two answers have the same text.';
        }
        if (count(array_unique($values)) !== $n) {
            $e[] = 'Two answers have the same score. Each answer needs its own.';
        }
        if (max($values) <= 0) {
            $e[] = 'At least one answer needs a score above 0.';
        }
        if ($q->getType() === 'oui_non' && $n !== 2) {
            $e[] = 'A Yes / No question has exactly 2 answers.';
        }
        if ($q->getType() === 'echelle') {
            if ($n < 3) {
                $e[] = 'A scale has at least 3 answers.';
            }
            // each value must be bigger than the one before
            for ($i = 1; $i < $n; $i++) {
                if ($values[$i] <= $values[$i - 1]) {
                    $e[] = 'On a scale, each answer needs a higher score than the one before.';
                    break;
                }
            }
        }
        return $e;
    }

    // Checks the condition of the question
    private function validateCondition(QuestionModel $q): array
    {
        if (!$q->hasCondition()) {
            return [];
        }

        $c = $this->findById($q->getConditionQuestionId());
        if (!$c) {
            return ['The question chosen as condition does not exist.'];
        }
        if ($c->getId() === $q->getId()) {
            return ['A question cannot depend on itself.'];
        }

        $e = [];
        if ($c->getCategorie() !== $q->getCategorie()) {
            $e[] = 'The question chosen as condition must have the same topic.';
        }
        if ($c->getOrdre() >= $q->getOrdre()) {
            $e[] = 'The question chosen as condition (position ' . $c->getOrdre() . ') must come before this one (position ' . $q->getOrdre() . ').';
        }
        if (!in_array($q->getConditionOperateur(), ['>=', '<=', '='], true)) {
            $e[] = 'Choose how the condition compares the answer.';
        }

        $value = $q->getConditionValeur();
        if ($value === null) {
            $e[] = 'Give the score used by the condition.';
        } elseif ($value < $c->getMinValeur() || $value > $c->getMaxValeur()) {
            $e[] = 'The answers of that question score from ' . $c->getMinValeur() . ' to ' . $c->getMaxValeur() . '. Choose a score in that range.';
        } elseif ($q->getConditionOperateur() === '=' && $c->findOption($value) === null) {
            $e[] = 'With “equal to”, choose a score that one of its answers really has.';
        }

        // follow the chain of conditions to find a loop (A depends on B, B depends on A...)
        $seen = [$q->getId() => true];
        $current = $c;
        $guard = 0;   // security: maximum 100 steps
        while ($current && $current->hasCondition() && $guard < 100) {
            $guard++;
            if (isset($seen[$current->getConditionQuestionId()])) {
                $e[] = 'These conditions go round in a circle and come back to this question.';
                break;
            }
            $seen[$current->getId()] = true;
            $current = $this->findById($current->getConditionQuestionId());
        }
        return $e;
    }

    // Checks that the questions that depend on this one still work
    private function validateDependents(QuestionModel $q): array
    {
        $e = [];
        foreach ($this->dependents($q->getId()) as $d) {
            $name = '“' . mb_strimwidth($d->getTexte(), 0, 50, '…') . '”';
            if ($d->getCategorie() !== $q->getCategorie()) {
                $e[] = "The question $name depends on this one, so the topic must stay the same.";
            }
            if ($q->getOrdre() >= $d->getOrdre()) {
                $e[] = 'The question ' . $name . ' depends on this one, so its position must stay below ' . $d->getOrdre() . '.';
            }
            $threshold = (int) $d->getConditionValeur();
            $outOfRange = $threshold < $q->getMinValeur() || $threshold > $q->getMaxValeur();
            $notAnOption = $d->getConditionOperateur() === '=' && $q->findOption($threshold) === null;
            if ($outOfRange || $notAnOption) {
                $e[] = "The question $name waits for a score of $threshold. Keep an answer that can reach it.";
            }
        }
        return $e;
    }

    // Values for the INSERT and UPDATE queries
    private function params(QuestionModel $q): array
    {
        return [
            'code' => $q->getCode(),
            'texte' => $q->getTexte(),
            'aide' => $q->getAide(),
            'categorie' => $q->getCategorie(),
            'type' => $q->getType(),
            'dimension' => $q->getDimension(),
            'niveau' => $q->getNiveau(),
            'groupe' => $q->getGroupe(),
            'coefficient' => $q->getCoefficient(),
            'options' => json_encode($q->getOptions(), JSON_UNESCAPED_UNICODE),
            'ordre' => $q->getOrdre(),
            'actif' => $q->getActif(),
            'cq' => $q->getConditionQuestionId(),
            'co' => $q->getConditionOperateur(),
            'cv' => $q->getConditionValeur(),
        ];
    }

    private function insert(QuestionModel $q): void
    {
        $stmt = $this->db->prepare('INSERT INTO questions (code, texte, aide, categorie, type, dimension, niveau, groupe, coefficient, options, ordre, actif,
                            condition_question_id, condition_operateur, condition_valeur)
                            VALUES (:code, :texte, :aide, :categorie, :type, :dimension, :niveau, :groupe, :coefficient, :options, :ordre, :actif, :cq, :co, :cv)');
        $stmt->execute($this->params($q));
        $q->setId((int) $this->db->lastInsertId());
    }

    private function update(QuestionModel $q): void
    {
        $params = $this->params($q);
        $params['id'] = $q->getId();
        $stmt = $this->db->prepare('UPDATE questions SET code = :code, texte = :texte, aide = :aide, categorie = :categorie, type = :type, dimension = :dimension,
                            niveau = :niveau, groupe = :groupe, coefficient = :coefficient, options = :options, ordre = :ordre, actif = :actif,
                            condition_question_id = :cq, condition_operateur = :co, condition_valeur = :cv WHERE id = :id');
        $stmt->execute($params);
    }
}
