<?php
declare(strict_types=1);

// Chooses the next question of the questionnaire, depending on the previous answers
class AdaptiveEngine
{
    // Order of the categories in the questionnaire
    private const CAT_ORDER = ['alcool' => 1, 'drogues' => 2, 'general' => 3];

    private array $pool;   // all the questions, the key is the question id
    private string $mode;  // 'complet' or one category
    private array $cfg;    // settings (min / max questions...)

    private const MAX_EXTRA = 3;   // complementary questions about themes the person confirmed
    private array $focus;          // confirmed dimensions, empty for the classic questionnaire

    public function __construct(string $mode, array $pool, ?array $cfg = null, array $focus = [])
    {
        $this->mode = $mode;
        $this->focus = $focus;

        $this->pool = [];
        foreach ($pool as $question) {
            $this->pool[$question->getId()] = $question;
        }
        uasort($this->pool, [self::class, 'compareQuestions']);

        if ($cfg !== null) {
            $this->cfg = $cfg;
        } else {
            $this->cfg = [
                'min_questions' => (int) OrientationConfig::get('min_questions'),
                'max_questions' => (int) OrientationConfig::get('max_questions'),
                'min_par_categorie' => (int) OrientationConfig::get('min_par_categorie'),
                'seuil_approfondissement' => (float) OrientationConfig::get('seuil_approfondissement'),
            ];
        }
    }

    // Sort the questions: by category, then by "ordre", then by id
    private static function compareQuestions(QuestionModel $a, QuestionModel $b): int
    {
        $catA = self::categoryOrder($a->getCategorie());
        $catB = self::categoryOrder($b->getCategorie());
        if ($catA != $catB) {
            return $catA < $catB ? -1 : 1;
        }
        if ($a->getOrdre() != $b->getOrdre()) {
            return $a->getOrdre() < $b->getOrdre() ? -1 : 1;
        }
        if ($a->getId() != $b->getId()) {
            return $a->getId() < $b->getId() ? -1 : 1;
        }
        return 0;
    }

    private static function categoryOrder(string $category): int
    {
        if (isset(self::CAT_ORDER[$category])) {
            return self::CAT_ORDER[$category];
        }
        return 9;
    }

    // Get a question with its id (or null)
    private function findInPool($id): ?QuestionModel
    {
        if (isset($this->pool[$id])) {
            return $this->pool[$id];
        }
        return null;
    }

    public function getQuestion(int $id): ?QuestionModel
    {
        return $this->findInPool($id);
    }

    // Categories of this questionnaire
    public function categories(): array
    {
        if ($this->mode === 'complet') {
            return array_keys(self::CAT_ORDER);
        }
        return [$this->mode];
    }

    // Questions the user can still get
    private function eligibleQuestions(array $answers): array
    {
        $eligible = [];
        foreach ($this->pool as $id => $question) {
            if ($this->isEligible($question, $answers)) {
                $eligible[$id] = $question;
            }
        }
        return $eligible;
    }

    // Next question to ask, or null when the questionnaire is finished
    // Returns ['question' => QuestionModel, 'raison' => why this question]
    public function next(array $answers): ?array
    {
        if (count($answers) >= $this->cfg['max_questions']) {
            return null;
        }

        $eligible = $this->eligibleQuestions($answers);
        if (count($eligible) == 0) {
            return null;
        }

        // 1) first the screening questions (depistage)
        foreach ($eligible as $question) {
            if ($question->getNiveau() === 'depistage') {
                if ($question->isScored()) {
                    $categoryName = '';
                    if (isset(SO_CATEGORIES[$question->getCategorie()])) {
                        $categoryName = SO_CATEGORIES[$question->getCategorie()];
                    }
                    $reason = 'Screening question: it gives a first picture of the “' . $categoryName . '” category.';
                } else {
                    $reason = 'This question does not count towards the score: it helps tailor your support.';
                }
                return ['question' => $question, 'raison' => $reason];
            }
        }

        // 2) then deeper questions in the categories with a high score
        $profile = ScoringEngine::compute($this->items($answers));
        $deep = $this->deepCategories($profile);
        foreach ($deep as $category => $pct) {
            $pick = $this->pickInCategory($category, $pct, $eligible, $answers);
            if ($pick) {
                return $pick;
            }
        }

        // 3) not enough answers yet: give one more question
        if (count($answers) < $this->cfg['min_questions']) {
            $question = reset($eligible);
            return ['question' => $question, 'raison' => 'Extra question to gather enough information.'];
        }

        // 4) only after the usual questions: a few more about what the person said and confirmed
        return $this->focusQuestion($eligible, $answers);
    }

    private function focusQuestion(array $eligible, array $answers): ?array
    {
        if (!$this->focus) {
            return null;
        }
        $done = 0;
        foreach ($answers as $id => $value) {
            $q = $this->findInPool($id);
            if ($q && $q->getNiveau() === 'approfondissement' && in_array($q->getDimension(), $this->focus, true)) {
                $done++;
            }
        }
        if ($done >= self::MAX_EXTRA) {
            return null;
        }
        foreach ($this->focus as $dimension) {
            foreach ($eligible as $q) {
                if ($q->getNiveau() === 'approfondissement' && $q->getDimension() === $dimension) {
                    return ['question' => $q, 'raison' => 'Extra question: you mentioned “' . (SO_DIMENSIONS[$dimension] ?? $dimension) . '”.'];
                }
            }
        }
        return null;
    }

    // Replays the questionnaire with the submitted answers to check they are valid
    public function replay(array $submitted): array
    {
        $kept = [];
        $raisons = [];

        $next = $this->next($kept);
        while ($next !== null) {
            $id = $next['question']->getId();

            // the expected question was not answered
            if (!array_key_exists($id, $submitted)) {
                return ['answers' => $kept, 'raisons' => $raisons, 'complete' => false];
            }

            // the answer is not one of the options
            $valeur = (int) $submitted[$id];
            if ($next['question']->findOption($valeur) === null) {
                return ['answers' => $kept, 'raisons' => $raisons, 'complete' => false];
            }

            $kept[$id] = $valeur;
            $raisons[$id] = $next['raison'];

            $next = $this->next($kept);
        }

        return ['answers' => $kept, 'raisons' => $raisons, 'complete' => true];
    }

    // Answers in the format used by ScoringEngine
    public function items(array $answers): array
    {
        $items = [];
        foreach ($answers as $id => $value) {
            $question = $this->findInPool($id);
            if (!$question) {
                continue;
            }
            $items[] = [
                'categorie' => $question->getCategorie(),
                'dimension' => $question->getDimension(),
                'coefficient' => $question->getCoefficient(),
                'valeur' => (int) $value,
                'valeur_max' => $question->getMaxValeur(),
            ];
        }
        return $items;
    }

    // Progress of the questionnaire in %
    public function progress(array $answers): int
    {
        $remaining = count($this->eligibleQuestions($answers));
        if ($remaining < 1) {
            $remaining = 1;
        }

        $total = count($answers) + $remaining;
        if ($total > $this->cfg['max_questions']) {
            $total = $this->cfg['max_questions'];
        }
        if ($total < 1) {
            $total = 1;
        }

        return (int) round(count($answers) / $total * 100);
    }

    // For each category: number of answers and if it was explored in depth
    public function categoryStatus(array $answers): array
    {
        $profile = ScoringEngine::compute($this->items($answers));
        $deep = $this->deepCategories($profile);

        $result = [];
        foreach ($this->categories() as $category) {
            $count = 0;
            foreach ($answers as $id => $value) {
                $question = $this->findInPool($id);
                if ($question !== null && $question->getCategorie() === $category) {
                    $count++;
                }
            }
            $result[$category] = ['n' => $count, 'approfondie' => isset($deep[$category])];
        }
        return $result;
    }

    // Can this question be asked now?
    private function isEligible(QuestionModel $question, array $answers): bool
    {
        // inactive or already answered
        if (!$question->getActif() || array_key_exists($question->getId(), $answers)) {
            return false;
        }

        // depends on another answer
        if ($question->hasCondition() && !$this->conditionMet($question, $answers)) {
            return false;
        }

        // only one question of the same group
        if ($question->getGroupe() !== null) {
            foreach ($answers as $id => $value) {
                $answered = $this->findInPool($id);
                if ($answered !== null && $answered->getGroupe() === $question->getGroupe()) {
                    return false;
                }
            }
        }

        return true;
    }

    // Checks the condition of a question (ex: answer to question 3 >= 2)
    private function conditionMet(QuestionModel $question, array $answers): bool
    {
        $conditionId = $question->getConditionQuestionId();
        if (!array_key_exists($conditionId, $answers)) {
            return false;
        }

        $value = (int) $answers[$conditionId];
        $target = (int) $question->getConditionValeur();
        $operator = $question->getConditionOperateur();

        if ($operator === '>=') {
            return $value >= $target;
        }
        if ($operator === '<=') {
            return $value <= $target;
        }
        if ($operator === '=') {
            return $value === $target;
        }
        return false;
    }

    // Categories to explore in depth, the highest score first
    private function deepCategories(array $profile): array
    {
        $deep = [];
        foreach ($this->categories() as $category) {
            if (!isset($profile['categories'][$category])) {
                continue;
            }
            $pct = (float) $profile['categories'][$category]['pct'];
            if ($this->mode !== 'complet' || $pct >= $this->cfg['seuil_approfondissement']) {
                $deep[$category] = $pct;
            }
        }
        arsort($deep);
        return $deep;
    }

    // Chooses a deeper question (approfondissement) in one category
    private function pickInCategory(string $category, float $pct, array $eligible, array $answers): ?array
    {
        // deeper questions of this category
        $candidates = [];
        foreach ($eligible as $id => $question) {
            if ($question->getCategorie() === $category && $question->getNiveau() === 'approfondissement') {
                $candidates[$id] = $question;
            }
        }
        if (count($candidates) == 0) {
            return null;
        }

        $label = $category;
        if (isset(SO_CATEGORIES[$category])) {
            $label = SO_CATEGORIES[$category];
        }

        // dimensions already covered, and number of scored answers in this category
        $covered = [];
        $scoredInCat = 0;
        foreach ($answers as $id => $value) {
            $question = $this->findInPool($id);
            if ($question && $question->getCategorie() === $category) {
                $covered[$question->getDimension()] = true;
                if ($question->isScored()) {
                    $scoredInCat++;
                }
            }
        }

        // 1) follow-up question unlocked by a previous answer
        foreach ($candidates as $question) {
            $source = null;
            if ($question->hasCondition()) {
                $source = $this->findInPool($question->getConditionQuestionId());
            }
            if ($source && $source->getDimension() === $question->getDimension()) {
                return ['question' => $question, 'raison' => 'Follow-up question unlocked by your answer to “' . $source->getTexte() . '”.'];
            }
        }

        // 2) question about a dimension not explored yet
        $uncovered = [];
        foreach ($candidates as $question) {
            if (!isset($covered[$question->getDimension()])) {
                $uncovered[] = $question;
            }
        }
        if (count($uncovered) > 0) {
            // biggest coefficient first, then smallest "ordre"
            usort($uncovered, function ($a, $b) {
                if ($a->getCoefficient() != $b->getCoefficient()) {
                    return $a->getCoefficient() > $b->getCoefficient() ? -1 : 1;
                }
                if ($a->getOrdre() != $b->getOrdre()) {
                    return $a->getOrdre() < $b->getOrdre() ? -1 : 1;
                }
                return 0;
            });
            $question = $uncovered[0];

            $dimensionName = $question->getDimension();
            if (isset(SO_DIMENSIONS[$question->getDimension()])) {
                $dimensionName = SO_DIMENSIONS[$question->getDimension()];
            }
            $reason = 'Going deeper on “' . $label . '” (signal of ' . self::fmt($pct) . '%): the “' . $dimensionName . '” dimension has not been explored yet.';
            return ['question' => $question, 'raison' => $reason];
        }

        // 3) not enough answers in this category
        if ($scoredInCat < $this->cfg['min_par_categorie']) {
            $question = reset($candidates);
            return ['question' => $question, 'raison' => "Extra question: the “{$label}” category still lacks information."];
        }

        return null;
    }

    // Number with 1 decimal, without useless zeros
    private static function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }
}
