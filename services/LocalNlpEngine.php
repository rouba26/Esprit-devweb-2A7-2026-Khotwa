<?php
declare(strict_types=1);

/**
 * Local NLP engine for tokenization, TF-IDF similarity matching, emotion scoring,
 * and template-based letter drafting/rewriting.
 */
class LocalNlpEngine
{
    /** Multilingual stop words excluded from TF-IDF vectors. */
    private const STOP_WORDS = [
        // English
        'the', 'and', 'for', 'are', 'but', 'not', 'you', 'all', 'can', 'her', 'was', 'one', 'our', 'out',
        'has', 'have', 'had', 'this', 'that', 'with', 'from', 'they', 'been', 'will', 'what', 'when', 'where',
        'who', 'how', 'why', 'very', 'just', 'like', 'also', 'into', 'than', 'then', 'about', 'would', 'could',
        'should', 'dont', 'didnt', 'doesnt', 'cant', 'wont', 'im', 'ive', 'its', 'really', 'thing', 'things',
        'something', 'anything', 'nothing', 'everything', 'because', 'after', 'before', 'while', 'there',
        'their', 'them', 'your', 'mine', 'some', 'more', 'most', 'much', 'many', 'too', 'still', 'only',
        // French
        'les', 'des', 'une', 'est', 'sont', 'pour', 'par', 'sur', 'dans', 'avec', 'plus', 'pas', 'que', 'qui',
        'quoi', 'mais', 'tout', 'tous', 'moi', 'toi', 'lui', 'elle', 'nous', 'vous', 'leur', 'mes', 'tes', 'ses',
        'mon', 'ton', 'son', 'aux', 'cest', 'etre', 'avoir', 'faire', 'comme', 'bien', 'mal', 'tres', 'suis',
        'jai', 'nest', 'sans', 'sous', 'entre', 'vers', 'chez', 'autre', 'aussi', 'meme', 'alors', 'donc',
        'depuis', 'encore', 'toujours', 'jamais', 'rien', 'tout', 'vraiment', 'parce',
        // Arabic & Tunisian Darija (Latin)
        'من', 'في', 'على', 'إلى', 'الى', 'عن', 'مع', 'هذا', 'هذه', 'التي', 'الذي', 'كان', 'كنت', 'أنا', 'انا',
        'انت', 'نحن', 'ولا', 'لكن', 'أو', 'او', 'كل', 'بعد', 'قبل', 'حتى', 'بس', 'اللي', 'الي', 'فما', 'ما',
        'w', 'el', 'fi', 'fel', 'men', 'm3a', 'ala', '3la', 'elli', 'ali', 'bech', 'bach', 'hatta', 'ama',
        'barsha', 'barcha', 'yesser', 'chwaya', 'kima', 'kif', 'kifeh', 'tawa', 'ena', 'enti', 'ahna', 'houma',
    ];

    /** Negation markers that dampen/invert the following emotion token. */
    private const NEGATIONS = [
        'not', 'no', 'never', 'dont', 'didnt', 'doesnt', 'cant', 'isnt', 'arent', 'hardly', 'barely',
        'pas', 'plus', 'jamais', 'sans', 'aucun', 'aucune', 'ni',
        'مش', 'موش', 'لا', 'ما', 'mech', 'mouch', 'ma',
    ];

    /**
     * Weighted emotion lexicons across EN, FR, AR, and Tunisian Darija (folded forms).
     * Each emotion has keywords + a label + recommended support route.
     */
    private const EMOTION_LEXICON = [
        'craving' => [
            'label' => 'Craving or urge',
            'route' => 'support_calm',
            'cta'   => 'Open the calm corner (10-minute reset)',
            'terms' => [
                'craving' => 3.0, 'urge' => 3.0, 'drink' => 1.8, 'drinking' => 2.2, 'alcohol' => 2.5,
                'beer' => 1.8, 'wine' => 1.5, 'bottle' => 1.5, 'drug' => 2.5, 'drugs' => 2.5, 'smoke' => 1.8,
                'weed' => 2.0, 'zatla' => 2.8, 'birra' => 2.5, 'chrob' => 2.5, 'envie' => 1.8, 'boire' => 2.4,
                'alcool' => 2.5, 'drogue' => 2.5, 'rechute' => 2.8, 'relapse' => 3.0, 'tempted' => 2.6,
                'manque' => 2.5, 'كحول' => 2.5, 'مخدرات' => 2.5, 'شرب' => 2.0, 'ننتكس' => 2.8, 'نرجع' => 1.2,
                'using' => 2.0, 'sober' => 1.5, 'sobriety' => 1.5, 'withdrawal' => 2.8, 'sevrage' => 2.8,
            ],
        ],
        'lonely' => [
            'label' => 'Loneliness / isolation',
            'route' => 'support_groups',
            'cta'   => 'Visit a support circle',
            'terms' => [
                'alone' => 2.6, 'lonely' => 3.0, 'isolated' => 3.0, 'nobody' => 2.4, 'no one' => 2.4,
                'seul' => 2.6, 'seule' => 2.6, 'solitude' => 3.0, 'isole' => 2.8, 'personne' => 2.0,
                'wa7di' => 3.0, 'wahdi' => 3.0, '7ad' => 1.5, 'وحدي' => 3.0, 'وحيد' => 3.0, 'وحيدة' => 3.0,
                'مافما حد' => 2.6, 'misunderstood' => 2.5, 'invisible' => 2.2, 'incompris' => 2.5,
            ],
        ],
        'family_tension' => [
            'label' => 'Relationship / family pressure',
            'route' => 'mes_mots',
            'cta'   => 'Draft a calm letter with Mes Mots',
            'terms' => [
                'family' => 2.2, 'parents' => 2.6, 'parent' => 2.5, 'mom' => 2.4, 'dad' => 2.4,
                'mother' => 2.4, 'father' => 2.4, 'brother' => 2.4, 'sister' => 2.4, 'home' => 1.6,
                'famille' => 2.3, 'mere' => 2.4, 'pere' => 2.4, 'frere' => 2.4, 'soeur' => 2.4,
                'maison' => 1.6, 'argue' => 2.4, 'fight' => 2.0, 'dispute' => 2.4, 'shame' => 2.2,
                'honte' => 2.2, 'judge' => 2.2, 'judged' => 2.4, 'juger' => 2.2, 'juge' => 2.2,
                'dar' => 1.6, 'ommi' => 2.5, 'baba' => 2.5, 'khouya' => 2.4, 'o5ti' => 2.4,
                'عائلتي' => 2.5, 'أمي' => 2.5, 'أبي' => 2.5, 'خويا' => 2.4, 'أختي' => 2.4, 'خايف يحكموا' => 2.6,
                'disappoint' => 2.3, 'decevoir' => 2.3, 'hide' => 1.8, 'hiding' => 2.0, 'cacher' => 2.0,
            ],
        ],
        'anxious' => [
            'label' => 'Anxiety / overwhelm',
            'route' => 'support_calm',
            'cta'   => 'Try breathing in the calm corner',
            'terms' => [
                'anxious' => 3.0, 'anxiety' => 3.0, 'stress' => 2.4, 'stressed' => 2.6, 'panic' => 3.0,
                'scared' => 2.4, 'afraid' => 2.4, 'fear' => 2.2, 'worried' => 2.3, 'overwhelmed' => 3.0,
                'sleep' => 1.5, 'insomnia' => 2.6, 'stresse' => 2.5, 'angoisse' => 3.0, 'anxieux' => 3.0,
                'peur' => 2.4, 'panique' => 3.0, 'crise' => 2.4, 'deborde' => 2.8, '5ayef' => 2.5,
                'khayef' => 2.5, 'mtawter' => 2.8, 'خايف' => 2.5, 'توتر' => 2.6, 'قلق' => 2.8, 'ضغط' => 2.4,
                'pressure' => 2.1, 'pression' => 2.1, 'racing' => 1.8, 'cant breathe' => 2.8,
            ],
        ],
        'heavy' => [
            'label' => 'Sadness / exhaustion',
            'route' => 'support_space',
            'cta'   => 'Check in with My little light',
            'terms' => [
                'sad' => 2.8, 'depressed' => 3.0, 'tired' => 2.2, 'exhausted' => 2.8, 'heavy' => 2.4,
                'empty' => 2.6, 'cry' => 2.4, 'crying' => 2.5, 'guilty' => 2.5, 'guilt' => 2.5,
                'lost' => 2.2, 'hard' => 1.7, 'pain' => 2.4, 'hurts' => 2.4, 'broken' => 2.5,
                'triste' => 2.8, 'fatigue' => 2.2, 'epuise' => 2.8, 'lourd' => 2.4, 'vide' => 2.5,
                'pleurer' => 2.4, 'coupable' => 2.5, 'culpabilite' => 2.5, 'perdu' => 2.2, 'dur' => 1.7,
                'ta3eb' => 2.5, 'taeb' => 2.5, 'mridh' => 2.0, '7zin' => 2.8, 'hzin' => 2.8, 'ma9hour' => 2.8,
                'تعبان' => 2.5, 'حزين' => 2.8, 'ثقيل' => 2.4, 'مخنوق' => 2.8, 'صعيب' => 1.9, 'ندمان' => 2.4,
            ],
        ],
        'hopeful' => [
            'label' => 'Hope / progress',
            'route' => 'support_futur',
            'cta'   => 'Save a step on My staircase',
            'terms' => [
                'proud' => 2.8, 'better' => 2.2, 'hope' => 2.6, 'hopeful' => 2.8, 'progress' => 2.6,
                'clean' => 2.0, 'strong' => 2.2, 'trying' => 2.0, 'step' => 1.8, 'grateful' => 2.6,
                'happy' => 2.5, 'good' => 1.8, 'calm' => 2.2, 'ready' => 2.0, 'changed' => 2.2,
                'fier' => 2.8, 'fiere' => 2.8, 'mieux' => 2.2, 'espoir' => 2.6, 'progres' => 2.6,
                'fort' => 2.2, 'calme' => 2.2, 'pret' => 2.0, 'heureux' => 2.5, 'etape' => 1.8,
                'labes' => 2.0, 'farhan' => 2.6, 'amal' => 2.6, 'أمل' => 2.6, 'فرحان' => 2.6, 'الحمد لله' => 2.0,
                'فخور' => 2.8, 'مرتاح' => 2.3, 'خطوة' => 1.8,
            ],
        ],
    ];

    /** Dynamic follow-up questions per detected emotion for Mes Mots local interview mode. */
    private const SMART_QUESTIONS = [
        'craving' => [
            'What usually triggers the urge most strongly during your week?',
            'When the urge hits, what do you wish this person understood instead of getting angry?',
            'What is one small boundary or habit that would make tonight easier for you?',
        ],
        'lonely' => [
            'When do you feel most alone with what you are carrying?',
            'What makes it hard to reach out even when you want company?',
            'What kind of presence from them would help — just sitting with you, checking in, or listening?',
        ],
        'family_tension' => [
            'What reaction are you most afraid of when you bring this up?',
            'Is there something you have been hiding because you did not want to disappoint them?',
            'How would you like them to respond during the first five minutes after reading this?',
        ],
        'anxious' => [
            'What thought keeps looping in your head the most right now?',
            'How has this stress been affecting your sleep, focus, or energy?',
            'What is one small thing that would take a bit of pressure off your shoulders?',
        ],
        'heavy' => [
            'How long have you been carrying this feeling on your own?',
            'If you could drop just one heavy expectation today, which one would it be?',
            'What gentle reminder or support do you need most from them right now?',
        ],
        'hopeful' => [
            'What small step or win recently made you feel a bit prouder of yourself?',
            'Who or what helped you keep going when things were difficult?',
            'How can this person best support you in keeping this momentum?',
        ],
    ];

    // 1. Text normalization & stemming

    /** Normalizes case, apostrophes, French accents, Arabic hamza/tashkeel, and whitespace. */
    public static function fold(string $text): string
    {
        $t = strtr(mb_strtolower($text, 'UTF-8'), [
            '’' => "'", '‘' => "'", '`' => "'",
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'û' => 'u', 'ù' => 'u', 'ü' => 'u',
            'ç' => 'c', 'œ' => 'oe', 'æ' => 'ae',
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ـ' => '',
        ]);
        $t = (string) preg_replace('/\p{Mn}+/u', '', $t);
        return trim((string) preg_replace('/\s+/u', ' ', $t));
    }

    /** Lightweight multilingual suffix stemmer so "drinking"/"drinks"/"drink" share the same root. */
    public static function stem(string $token): string
    {
        $len = mb_strlen($token, 'UTF-8');
        if ($len <= 3) {
            return $token;
        }
        // Arabic definite prefix "ال"
        if (str_starts_with($token, 'ال') && $len >= 5) {
            $token = mb_substr($token, 2, null, 'UTF-8');
            $len = mb_strlen($token, 'UTF-8');
        }
        // English & French common suffixes
        foreach (['ement', 'ation', 'ition', 'iness', 'ment', 'ness', 'ting', 'ing', 'ers', 'eur', 'euse', 'ed', 'es', 'er', 's'] as $suf) {
            $sl = strlen($suf);
            if ($len > $sl + 2 && str_ends_with($token, $suf)) {
                return substr($token, 0, -$sl);
            }
        }
        return $token;
    }

    /**
     * Tokenizes text into normalized, stop-word-filtered, stemmed tokens (preserves duplicates for TF).
     * @return string[]
     */
    public static function tokenize(string $text, bool $removeStop = true): array
    {
        $folded = self::fold($text);
        $parts = preg_split('/[^\pL\d]+/u', $folded) ?: [];
        $stop = $removeStop ? array_flip(self::STOP_WORDS) : [];
        $out = [];
        foreach ($parts as $raw) {
            if (mb_strlen($raw, 'UTF-8') < 2) {
                continue;
            }
            if ($removeStop && (mb_strlen($raw, 'UTF-8') < 3 || isset($stop[$raw]))) {
                continue;
            }
            $out[] = self::stem($raw);
        }
        return $out;
    }

    // 2. TF-IDF vectorization & cosine similarity

    /**
     * Matches a query against candidate echo rows using real TF-IDF + Cosine Similarity.
     *
     * @param string $queryText
     * @param string $queryTheme
     * @param array<int, array<string, mixed>> $candidates Rows containing id, contenu, theme
     * @param int $maxResults
     * @param float $minScore
     * @return array<int, array{score: float, row: array<string, mixed>}>
     */
    public static function matchEchoes(
        string $queryText,
        string $queryTheme,
        array $candidates,
        int $maxResults = 3,
        float $minScore = 0.08
    ): array {
        $qTokens = self::tokenize($queryText);
        if (!$qTokens || !$candidates) {
            return [];
        }

        // Build corpus token lists (candidates + query) for IDF computation.
        $docs = [];
        $df = [];
        foreach ($candidates as $idx => $row) {
            $toks = self::tokenize((string) ($row['contenu'] ?? ''));
            $docs[$idx] = $toks;
            foreach (array_unique($toks) as $t) {
                $df[$t] = ($df[$t] ?? 0) + 1;
            }
        }
        foreach (array_unique($qTokens) as $t) {
            $df[$t] = ($df[$t] ?? 0) + 1;
        }

        $totalDocs = count($candidates) + 1;
        $idf = [];
        foreach ($df as $term => $count) {
            // Smoothed IDF prevents division by zero and over-weighting single-doc corpora.
            $idf[$term] = log(($totalDocs + 1) / ($count + 1)) + 1.0;
        }

        $qVec = self::tfidfVector($qTokens, $idf);
        $qEmotion = self::analyze($queryText)['dominant'];

        $scored = [];
        foreach ($candidates as $idx => $row) {
            $cVec = self::tfidfVector($docs[$idx], $idf);
            $sim = self::sparseCosine($qVec, $cVec);

            // Small contextual bonuses only when there is genuine vector overlap OR matching dominant emotion.
            $cEmotion = self::analyze((string) ($row['contenu'] ?? ''))['dominant'];
            $emotionBonus = ($qEmotion !== 'neutral' && $qEmotion === $cEmotion) ? 0.14 : 0.0;
            $themeBonus = ($sim > 0.0 && $queryTheme !== '' && $queryTheme === (string) ($row['theme'] ?? '')) ? 0.08 : 0.0;

            $final = min(0.99, $sim + $emotionBonus + $themeBonus);
            if (($sim > 0.0 || $emotionBonus > 0.0) && $final >= $minScore) {
                $scored[] = ['score' => round($final, 3), 'row' => $row];
            }
        }

        usort($scored, static fn($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($scored, 0, $maxResults);
    }

    /** @param string[] $tokens @param array<string, float> $idf @return array<string, float> */
    private static function tfidfVector(array $tokens, array $idf): array
    {
        if (!$tokens) {
            return [];
        }
        $tf = array_count_values($tokens);
        $maxTf = max($tf);
        $vec = [];
        foreach ($tf as $term => $count) {
            $weight = (0.5 + 0.5 * ($count / $maxTf)) * ($idf[$term] ?? 1.0);
            $vec[$term] = $weight;
        }
        return $vec;
    }

    /** @param array<string, float> $a @param array<string, float> $b */
    private static function sparseCosine(array $a, array $b): float
    {
        if (!$a || !$b) {
            return 0.0;
        }
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        foreach ($a as $k => $v) {
            $normA += $v * $v;
            if (isset($b[$k])) {
                $dot += $v * $b[$k];
            }
        }
        foreach ($b as $v) {
            $normB += $v * $v;
        }
        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }
        return $dot / (sqrt($normA) * sqrt($normB));
    }

    // ==================== 3. EMOTION SIGNAL & SENTIMENT ANALYSIS ====================

    /**
     * Analyzes text locally across EN/FR/AR/Darija with simple negation handling.
     *
     * @return array{
     *   dominant: string,
     *   label: string,
     *   confidence: int,
     *   signals: array<int, array{key: string, label: string, score: float}>,
     *   route: string,
     *   cta: string
     * }
     */
    public static function analyze(string $text): array
    {
        $folded = self::fold($text);
        if ($folded === '') {
            return [
                'dominant' => 'neutral',
                'label' => 'Reflective / neutral',
                'confidence' => 0,
                'signals' => [],
                'route' => 'support_space',
                'cta' => 'Open My little light',
            ];
        }

        $words = preg_split('/[^\pL\d]+/u', $folded) ?: [];
        $negSet = array_flip(self::NEGATIONS);
        $scores = [];

        foreach (self::EMOTION_LEXICON as $key => $meta) {
            $score = 0.0;
            foreach ($meta['terms'] as $term => $weight) {
                $ft = self::fold($term);
                if (str_contains($ft, ' ')) {
                    if (preg_match('/(?<![\pL\d])' . preg_quote($ft, '/') . '(?![\pL\d])/u', $folded) === 1) {
                        $score += $weight;
                    }
                    continue;
                }
                foreach ($words as $i => $w) {
                    if ($w !== $ft) {
                        continue;
                    }
                    // Look back up to 2 words for negation ("not happy", "pas bien", "mouch labes").
                    $negated = ($i >= 1 && isset($negSet[$words[$i - 1]]))
                        || ($i >= 2 && isset($negSet[$words[$i - 2]]));
                    $score += $negated ? ($weight * 0.15) : $weight;
                }
            }
            if ($score > 0.0) {
                $scores[$key] = round($score, 2);
            }
        }

        if (!$scores) {
            return [
                'dominant' => 'neutral',
                'label' => 'Reflective / neutral',
                'confidence' => 0,
                'signals' => [],
                'route' => 'support_space',
                'cta' => 'Open My little light',
            ];
        }

        arsort($scores);
        $total = array_sum($scores);
        $dominant = (string) array_key_first($scores);
        $topScore = $scores[$dominant];
        $confidence = (int) min(96, max(28, round(($topScore / max(2.5, $total)) * 100)));

        $signals = [];
        foreach (array_slice($scores, 0, 3, true) as $k => $sc) {
            $signals[] = [
                'key' => $k,
                'label' => self::EMOTION_LEXICON[$k]['label'],
                'score' => $sc,
            ];
        }

        return [
            'dominant' => $dominant,
            'label' => self::EMOTION_LEXICON[$dominant]['label'],
            'confidence' => $confidence,
            'signals' => $signals,
            'route' => self::EMOTION_LEXICON[$dominant]['route'],
            'cta' => self::EMOTION_LEXICON[$dominant]['cta'],
        ];
    }

    // ==================== 4. MES MOTS LOCAL INTERVIEW, DRAFT & TONE REWRITE ====================

    /**
     * Picks the next adaptive interview question locally using detected emotion from previous answers.
     */
    public static function nextQuestion(array $history, string $recipient, string $goal, array $fallbackQuestions): string
    {
        $step = count($history);
        $asked = array_map(static fn($h) => self::fold((string) ($h['q'] ?? '')), $history);

        // Combine prior answers to detect dominant emotional context.
        $combined = implode(' ', array_map(static fn($h) => (string) ($h['a'] ?? ''), $history));
        $analysis = self::analyze($combined);
        $emotion = $analysis['dominant'];

        // Build candidate pool: adaptive emotion questions first (after Q1), then anchors.
        $pool = [];
        if ($step >= 1 && isset(self::SMART_QUESTIONS[$emotion])) {
            foreach (self::SMART_QUESTIONS[$emotion] as $q) {
                $pool[] = $q;
            }
        }
        foreach ($fallbackQuestions as $fq) {
            $pool[] = $fq;
        }

        // Tailor first question lightly to recipient.
        if ($step === 0) {
            return match ($recipient) {
                'friend'       => 'What has been weighing on you lately that you want your friend to understand?',
                'professional' => 'What made you decide to write this down before talking to a professional?',
                default        => 'What has been weighing on you most lately at home or inside yourself?',
            };
        }

        foreach ($pool as $q) {
            if (!in_array(self::fold($q), $asked, true)) {
                return $q;
            }
        }
        return $fallbackQuestions[$step % count($fallbackQuestions)];
    }

    /**
     * Drafts a warm, coherent, first-person letter locally using ONLY what the user actually wrote.
     * Supports EN, FR, and AR without any external API call.
     *
     * @param array<int, array{q: string, a: string}> $history
     */
    public static function draftLetter(array $history, string $recipient, string $goal, string $lang = 'en'): string
    {
        $answers = [];
        foreach ($history as $item) {
            $a = trim((string) ($item['a'] ?? ''));
            if ($a !== '') {
                $answers[] = self::ensureSentence($a);
            }
        }
        if (!$answers) {
            return '';
        }

        $greeting = match ($lang) {
            'fr' => match ($recipient) {
                'friend'       => 'Salut,',
                'professional' => 'Bonjour,',
                default        => 'Maman / Papa,',
            },
            'ar' => match ($recipient) {
                'friend'       => 'أهلاً،',
                'professional' => 'مرحباً،',
                default        => 'أمي / أبي،',
            },
            default => match ($recipient) {
                'friend'       => 'Hey,',
                'professional' => 'Hello,',
                default        => 'Dear Mom / Dad,',
            },
        };

        $opener = match ($lang) {
            'fr' => "J'avais du mal à trouver les mots à voix haute, alors j'ai préféré te l'écrire calmement.",
            'ar' => 'كان من الصعب عليّ أن أقول هذا بصوت عالٍ، لذلك فضّلت أن أكتبه لك بهدوء.',
            default => 'It has been hard for me to say this out loud, so I wanted to write it down calmly.',
        };

        $goalLine = match ($lang) {
            'fr' => match ($goal) {
                'help'       => "Aujourd'hui, je n'attends pas de solution parfaite — j'ai simplement besoin que tu m'aides à ne pas rester seul(e) avec tout ça.",
                'understand' => "Je ne cherche pas d'excuses ; j'espère juste que tu pourras comprendre un peu mieux ce que je traverse.",
                default      => "Pour l'instant, ce qui m'aiderait le plus, c'est simplement que tu m'écoutes sans me juger.",
            },
            'ar' => match ($goal) {
                'help'       => 'اليوم لا أطلب حلاً مثالياً، أحتاج فقط أن تساعدني حتى لا أبقى وحدي أمام كل هذا.',
                'understand' => 'لا أبحث عن أعذار، أتمنى فقط أن تفهم قليلاً ما أمرّ به.',
                default      => 'أكثر ما يساعدني الآن هو أن تستمع إليّ بهدوء ودون حكم.',
            },
            default => match ($goal) {
                'help'       => "I am not asking for a perfect fix right now — I just need help so I don't have to carry this alone.",
                'understand' => "I am not making excuses; I just hope you can understand a little more of what I am going through.",
                default      => 'Right now, what would help me most is simply for you to listen without judging me.',
            },
        };

        $closing = match ($lang) {
            'fr' => "Merci d'avoir pris le temps de me lire.\nQuand tu te sentiras prêt(e), nous pourrons en parler tranquillement.",
            'ar' => "شكراً لأنك أخذت وقتك لقراءة كلماتي.\nعندما تكون مستعداً، يمكننا التحدث بهدوء.",
            default => "Thank you for taking the time to read this.\nWhenever you are ready, we can talk about it calmly.",
        };

        $paragraphs = [$greeting, '', $opener];
        // Group answers into natural short paragraphs (max 2 sentences per paragraph).
        $chunks = array_chunk($answers, 2);
        foreach ($chunks as $chunk) {
            $paragraphs[] = '';
            $paragraphs[] = implode(' ', $chunk);
        }
        $paragraphs[] = '';
        $paragraphs[] = $goalLine;
        $paragraphs[] = '';
        $paragraphs[] = $closing;

        return implode("\n", $paragraphs);
    }

    /**
     * Rewrites an existing letter locally according to mode: 'shorter', 'softer', or 'direct'.
     */
    public static function rewriteLetter(string $body, string $mode, string $lang = 'en'): string
    {
        $body = trim($body);
        if ($body === '') {
            return '';
        }

        $rawLines = array_values(array_filter(array_map('trim', preg_split('/\R+/', $body) ?: []), static fn($l) => $l !== ''));
        if (count($rawLines) <= 1) {
            return $body;
        }

        $greeting = $rawLines[0];
        $closing = count($rawLines) >= 3 ? $rawLines[count($rawLines) - 1] : '';
        $middleLines = count($rawLines) >= 3 ? array_slice($rawLines, 1, -1) : array_slice($rawLines, 1);

        // Split into units on BOTH newlines and sentence punctuation so letters without periods work cleanly.
        $sentences = [];
        foreach ($middleLines as $line) {
            $parts = preg_split('/(?<=[.!?؟])\s+/u', $line) ?: [$line];
            foreach ($parts as $p) {
                $p = trim($p);
                if ($p !== '') {
                    $sentences[] = $p;
                }
            }
        }
        if (!$sentences) {
            return $body;
        }

        if ($mode === 'shorter') {
            // Remove trivial single-word filler replies like "nothing", "idk", "none", "rien".
            $meaningful = array_values(array_filter($sentences, static function (string $s): bool {
                $f = LocalNlpEngine::fold($s);
                return !in_array($f, ['nothing', 'none', 'idk', 'na', 'rien', 'walou', 'chay', 'no', 'yes'], true);
            }));
            $pool = $meaningful ?: $sentences;

            if (count($pool) === 1) {
                $out = $pool[0];
            } else {
                // Extractive summarization: score each unit by TF-IDF importance.
                $docTokens = [];
                $df = [];
                foreach ($pool as $i => $s) {
                    $t = self::tokenize($s);
                    $docTokens[$i] = $t;
                    foreach (array_unique($t) as $tok) {
                        $df[$tok] = ($df[$tok] ?? 0) + 1;
                    }
                }
                $n = count($pool);
                $scores = [];
                foreach ($docTokens as $i => $t) {
                    if (!$t) {
                        $scores[$i] = 0.0;
                        continue;
                    }
                    $sum = 0.0;
                    foreach ($t as $tok) {
                        $sum += log(($n + 1) / (($df[$tok] ?? 0) + 1)) + 1.0;
                    }
                    $scores[$i] = $sum / sqrt(count($t));
                }
                arsort($scores);
                $keepCount = max(1, min(count($pool) - 1, (int) ceil($n * 0.5)));
                $keepIdx = array_slice(array_keys($scores), 0, $keepCount);
                sort($keepIdx);
                $out = implode("\n\n", array_map(static fn($i) => $pool[$i], $keepIdx));
            }
            $parts = [$greeting, $out];
            if ($closing !== '') {
                $parts[] = $closing;
            }
            return implode("\n\n", $parts);
        }

        if ($mode === 'softer') {
            $replacements = [
                '/\byou never\b/i'      => 'sometimes it feels like you do not',
                '/\byou always\b/i'     => 'often it feels like you',
                '/\byou don\'t care\b/i' => 'sometimes I worry you might not understand',
                '/\byou hate\b/i'       => 'I am afraid you might be upset',
                '/\bi must\b/i'         => 'I would really like to',
                '/\bi need you to\b/i'  => 'it would mean a lot if you could',
                '/\btu ne\b/i'          => "parfois j'ai l'impression que tu ne",
                '/\btu es toujours\b/i' => "souvent j'ai le sentiment que tu es",
                '/\bje veux que tu\b/i' => "cela m'aiderait beaucoup si tu pouvais",
            ];
            $cleaned = [];
            foreach ($sentences as $s) {
                $soft = preg_replace(array_keys($replacements), array_values($replacements), $s) ?? $s;
                $cleaned[] = self::ensureSentence($soft);
            }
            $gentleOpen = match ($lang) {
                'fr' => "Je t'écris doucement parce que ce n'est pas facile à dire à voix haute.",
                'ar' => 'أكتب لك بلطف لأنه ليس من السهل قول هذا بصوت عالٍ.',
                default => "I'm writing this gently because it's hard for me to say it out loud.",
            };
            $warmNote = match ($lang) {
                'fr' => "Je sais que ce n'est pas facile à lire non plus, et je te remercie de ta patience.",
                'ar' => 'أعلم أن قراءة هذا ليست سهلة أيضاً، وأشكرك على صبرك.',
                default => 'I know this is not easy to read either, and I truly appreciate your patience with me.',
            };
            $parts = [$greeting, $gentleOpen, implode(' ', $cleaned), $warmNote];
            if ($closing !== '') {
                $parts[] = $closing;
            }
            return implode("\n\n", $parts);
        }

        if ($mode === 'direct') {
            $fillers = [
                '/\b(i think maybe|maybe|perhaps|sort of|kind of|just wanted to say that|it feels like|a little bit|honestly|just)\s+/i',
                '/\b(peut-etre|en fait|un peu|je voulais juste dire que|honnêtement)\s+/iu',
            ];
            $directLines = [];
            foreach ($sentences as $s) {
                $f = self::fold($s);
                if (in_array($f, ['nothing', 'none', 'idk', 'na', 'rien', 'walou', 'chay'], true)) {
                    continue;
                }
                $clean = trim((string) preg_replace($fillers, '', $s));
                if ($clean !== '') {
                    $directLines[] = '- ' . ucfirst(self::ensureSentence($clean));
                }
            }
            if (!$directLines) {
                $directLines = array_map(static fn($s) => '- ' . ucfirst(self::ensureSentence($s)), $sentences);
            }
            $lead = match ($lang) {
                'fr' => "Voici l'essentiel de ce que je veux te dire :",
                'ar' => 'هذا هو ما أريد أن أقوله لك بوضوح:',
                default => 'Here is what I want to tell you clearly:',
            };
            $parts = [$greeting, $lead . "\n" . implode("\n", $directLines)];
            if ($closing !== '') {
                $parts[] = $closing;
            }
            return implode("\n\n", $parts);
        }

        return $body;
    }

    private static function ensureSentence(string $text): string
    {
        $t = trim((string) preg_replace('/\s+/u', ' ', $text));
        if ($t === '') {
            return '';
        }
        $last = mb_substr($t, -1, 1, 'UTF-8');
        if (!in_array($last, ['.', '!', '?', '؟', '…'], true)) {
            $t .= '.';
        }
        return $t;
    }
}
