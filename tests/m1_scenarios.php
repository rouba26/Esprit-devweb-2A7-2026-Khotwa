<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI uniquement'); }
$_SESSION = [];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
include_once __DIR__ . '/../config/config.php';
include_once __DIR__ . '/../config/helpers.php';

$db = Database::getConnexion();
$ok = 0; $ko = 0;
function check(string $label, bool $cond, string $info = ''): void
{
    global $ok, $ko;
    if ($cond) { $ok++; echo "  \033[32m✔\033[0m $label\n"; } else { $ko++; echo "  \033[31m✘ $label\033[0m" . ($info ? " — $info" : '') . "\n"; }
}
function section(string $t): void { echo "\n\033[1m$t\033[0m\n"; }
function qid(PDO $db, string $code): int { $s = $db->prepare('SELECT id FROM questions WHERE code = :c'); $s->execute(['c' => $code]); return (int) $s->fetchColumn(); }

function play(PDO $db, string $mode, array $choices, int $default = 0): array
{
    $engine = new AdaptiveEngine($mode, QuestionController::loadPool($db, $mode));
    $answers = []; $order = [];
    while ($n = $engine->next($answers)) {
        $q = $n['question'];
        $v = $choices[$q->getCode()] ?? ($q->getDimension() === 'motivation' ? 2 : $default);
        if ($q->findOption($v) === null) { $v = $q->getOptions()[0]['valeur']; }
        $answers[$q->getId()] = $v; $order[] = $q->getCode();
    }
    return [$engine, $answers, $order];
}
function save(PDO $db, int $uid, string $mode, array $choices, int $default = 0): int
{
    [$engine, $answers] = play($db, $mode, $choices, $default);
    $run = ['token' => bin2hex(random_bytes(16)), 'mode' => $mode, 'answers' => $answers, 'started' => time() - 60];
    return (new AssessmentController())->persist($uid, $run, $engine, $engine->replay($answers));
}

$db->exec("DELETE FROM users WHERE username IN ('test_m1_a','test_m1_b','test_m1_c')");
$ins =$db->prepare("INSERT INTO users (username, email, password, role) VALUES (:u, :e, 'x', 'user')");
$ins->execute(['u' => 'test_m1_a', 'e' => 'test_m1_a@khotwa.tn']); $A = (int) $db->lastInsertId();
$ins->execute(['u' => 'test_m1_b', 'e' => 'test_m1_b@khotwa.tn']); $B = (int) $db->lastInsertId();
OrientationConfig::reset();

try {
section('1. Évaluation normale (score pondéré côté serveur)');
[$engine, $answers, $order] = play($db, 'alcool', ['ALC_FREQ' => 2, 'ALC_CTRL' => 2], 1);
$p = ScoringEngine::compute($engine->items($answers));
$manualS = 0; $manualM = 0;
foreach ($answers as $id => $v) { $q = $engine->getQuestion($id); if ($q->isScored()) { $manualS += $v * $q->getCoefficient(); $manualM += $q->getMaxValeur() * $q->getCoefficient(); } }
check('score = Σ valeur × coefficient', abs($p['score'] - $manualS) < 0.001, "{$p['score']} vs $manualS");
check('pourcentage calculé sur les questions présentées', abs($p['pct'] - round($manualS / $manualM * 100, 2)) < 0.01);
check('question de motivation exclue du score', !isset($p['dimensions']['motivation']));
$id1 = save($db, $A, 'alcool', ['ALC_FREQ' => 2, 'ALC_CTRL' => 2], 1);
$row = $db->query("SELECT * FROM assessments WHERE id = $id1")->fetch();
check('évaluation enregistrée avec niveau cohérent', $row['niveau'] === ScoringEngine::level((float) $row['pourcentage']));
check('réponses figées (texte, options, coefficient)', (int) $db->query("SELECT COUNT(*) FROM assessment_answers WHERE assessment_id = $id1 AND question_texte <> '' AND options_snapshot IS NOT NULL")->fetchColumn() === (int) $row['nb_questions']);

section('2. Questions conditionnelles et adaptation');
[, $ans0, $order0] = play($db, 'alcool', ['ALC_FREQ' => 0]);
check('non-consommateur : aucune question conditionnée par ALC_FREQ', !array_intersect($order0, ['ALC_CTRL', 'ALC_STRESS', 'ALC_MAINT']), implode(',', $order0));
[, , $orderLow] = play($db, 'alcool', ['ALC_FREQ' => 1, 'ALC_CTRL' => 1]);
check('ALC_MAINT absente si ALC_CTRL < 2', !in_array('ALC_MAINT', $orderLow, true));
[, , $orderHigh] = play($db, 'alcool', ['ALC_FREQ' => 4, 'ALC_CTRL' => 3], 2);
check('ALC_MAINT présente si ALC_CTRL ≥ 2', in_array('ALC_MAINT', $orderHigh, true));
[, , $orderC] = play($db, 'complet', ['ALC_FREQ' => 0, 'DRG_FREQ' => 0, 'GEN_STRESS' => 4, 'GEN_ISOL' => 3], 3);
check('mode complet : catégorie à signal nul non approfondie', !array_intersect($orderC, ['ALC_STRESS', 'DRG_STRESS']));
check('mode complet : catégorie au signal fort approfondie', in_array('GEN_PRESS', $orderC, true) && in_array('GEN_SOUTIEN', $orderC, true));
check('nombre maximum respecté', count($orderC) <= OrientationConfig::get('max_questions'));
check('aucune question posée deux fois', count($orderC) === count(array_unique($orderC)));

$db->exec("UPDATE questions SET actif = 0 WHERE code = 'ALC_ENNUI'");
[, , $orderD] = play($db, 'alcool', ['ALC_FREQ' => 4, 'ALC_CTRL' => 4], 4);
check('question désactivée jamais affichée', !in_array('ALC_ENNUI', $orderD, true));
$db->exec("UPDATE questions SET actif = 1 WHERE code = 'ALC_ENNUI'");

$db->exec("UPDATE questions SET groupe = 'alc_controle' WHERE code = 'ALC_MAINT'");
[, , $orderG] = play($db, 'alcool', ['ALC_FREQ' => 4, 'ALC_CTRL' => 4], 4);
check('anti-répétition : une seule question par groupe', !in_array('ALC_MAINT', $orderG, true));
$db->exec("UPDATE questions SET groupe = NULL WHERE code = 'ALC_MAINT'");

section('3. Réponses invalides / questions non éligibles ignorées');
$engine = new AdaptiveEngine('alcool', QuestionController::loadPool($db, 'alcool'));
$bad = [qid($db, 'ALC_FREQ') => 0, qid($db, 'ALC_STRESS') => 4, qid($db, 'GEN_MOTIV') => 2];
$r = $engine->replay($bad);
check('rejeu : réponse à une question masquée ignorée', !array_key_exists(qid($db, 'ALC_STRESS'), $r['answers']) && $r['complete']);
$r = $engine->replay([qid($db, 'ALC_FREQ') => 9]);
check('rejeu : valeur hors options refusée (évaluation incomplète)', !$r['complete'] && !$r['answers']);
$qc = new QuestionController();
$q = new QuestionModel(); $q->setTexte('Test question'); $q->setCategorie('alcool'); $q->setType('echelle'); $q->setDimension('stress');
$q->setCoefficient(1); $q->setOrdre(50); $q->setOptions([['label' => 'A', 'valeur' => 0], ['label' => 'A', 'valeur' => 0]]);
$err = $qc->validate($q, null);
check('BO : doublons et « au moins une valeur > 0 » détectés', count(array_filter($err, fn($e) => str_contains($e, 'même') || str_contains($e, 'supérieure'))) >= 2, implode(' | ', $err));
$q->setOptions([['label' => 'A', 'valeur' => 0]]);
check('BO : minimum 2 réponses', (bool) array_filter($qc->validate($q, null), fn($e) => str_contains($e, 'entre 2 et 8')));
$q->setOptions([['label' => 'Non', 'valeur' => 0], ['label' => 'Un peu', 'valeur' => 1], ['label' => 'Oui', 'valeur' => 2]]);
$q->setConditionQuestionId(qid($db, 'GEN_STRESS')); $q->setConditionOperateur('>='); $q->setConditionValeur(2);
check('BO : condition d\'une autre catégorie refusée', (bool) array_filter($qc->validate($q, null), fn($e) => str_contains($e, 'même catégorie')));
$q->setConditionQuestionId(qid($db, 'ALC_FREQ')); $q->setConditionValeur(9);
check('BO : seuil incompatible refusé', (bool) array_filter($qc->validate($q, null), fn($e) => str_contains($e, 'incompatible')));
$q->setConditionValeur(2); $q->setOrdre(1);
check('BO : condition placée après refusée', (bool) array_filter($qc->validate($q, null), fn($e) => str_contains($e, 'AVANT')));

$freq = $qc->findById(qid($db, 'ALC_FREQ')); $freq2 = clone $freq;
$freq2->setConditionQuestionId(qid($db, 'ALC_CTRL')); $freq2->setConditionOperateur('>='); $freq2->setConditionValeur(1); $freq2->setOrdre(3);
check('BO : condition circulaire refusée', (bool) array_filter($qc->validate($freq2, $freq), fn($e) => str_contains($e, 'circulaire')));
$freq3 = clone $freq; $freq3->setCategorie('drogues');
check('BO : catégorie verrouillée après utilisation', (bool) array_filter($qc->validate($freq3, $freq), fn($e) => str_contains($e, 'ne peut pas être modifiée')));
$freq4 = clone $freq; $freq4->setOrdre(5);
check('BO : ordre incompatible avec les dépendantes refusé', (bool) array_filter($qc->validate($freq4, $freq), fn($e) => str_contains($e, 'ordre doit rester')));

section('4. Double soumission');
[$engine, $answers] = play($db, 'general', ['GEN_STRESS' => 2]);
$run = ['token' => bin2hex(random_bytes(16)), 'mode' => 'general', 'answers' => $answers, 'started' => time()];
$c = new AssessmentController();
$first = $c->persist($A, $run, $engine, $engine->replay($answers));
$dup = false;
try { $c->persist($A, $run, $engine, $engine->replay($answers)); } catch (PDOException $e) { $dup = $e->getCode() === '23000'; }
check('second enregistrement du même jeton refusé par UNIQUE(submit_token)', $dup);
check('aucune donnée partielle après l\'échec (transaction annulée)', (int) $db->query("SELECT COUNT(*) FROM assessments WHERE submit_token = '{$run['token']}'")->fetchColumn() === 1);

section('5–6. Historique, patterns comportementaux');
$id2 = save($db, $A, 'alcool', ['ALC_FREQ' => 3, 'ALC_CTRL' => 3, 'ALC_STRESS' => 4, 'ALC_PRESS' => 4, 'GEN_MOTIV' => 3], 2);
$pats = $db->query("SELECT bp.code FROM assessment_patterns ap JOIN behavioral_patterns bp ON bp.id = ap.pattern_id WHERE ap.assessment_id = $id2")->fetchAll(PDO::FETCH_COLUMN);
check('pattern « stress » détecté (stress + contrôle + pression)', in_array('stress_conso', $pats, true), implode(',', $pats));
$expl = $db->query("SELECT explication FROM assessment_patterns WHERE assessment_id = $id2 LIMIT 1")->fetchColumn();
check('explication lisible et non diagnostique', str_contains((string) $expl, 'pas d\'un diagnostic'));
$same = PatternEngine::evaluate([['type' => 'dimension', 'cle' => 'stress', 'min' => 50, 'poids' => 3, 'libelle' => 'x']], ['dimensions' => ['social' => ['pct' => 90]]], []);
check('critère non évaluable exclu (couverture 0 %)', $same['couverture'] == 0);

$e1 = PatternEngine::evaluate(json_decode($db->query("SELECT regles FROM behavioral_patterns WHERE code = 'social'")->fetchColumn(), true), ['dimensions' => ['social' => ['pct' => 100], 'frequence' => ['pct' => 50]]], []);
$e2 = PatternEngine::evaluate(json_decode($db->query("SELECT regles FROM behavioral_patterns WHERE code = 'social'")->fetchColumn(), true), ['dimensions' => ['stress' => ['pct' => 100], 'frequence' => ['pct' => 50]]], []);
check('deux profils au même score n\'ont pas les mêmes patterns', $e1['score'] >= 65 && $e2['couverture'] < 50);

section('7. Transaction limitée au périmètre M1');
$tables = $db->query("SELECT COUNT(*) FROM recommendation_history WHERE assessment_id = $id2")->fetchColumn();
check('évaluation + recommandations enregistrées ensemble', (int) $tables >= 1);
check('signal d\'évolution enregistré avec l\'évaluation', (int) $db->query("SELECT COUNT(*) FROM orientation_signals WHERE assessment_id = $id2")->fetchColumn() === 1);
check('contrôleur d\'espace personnel hors périmètre supprimé', !class_exists('OrientationController', false) && !class_exists('RoadmapEngine', false) && !class_exists('NotificationEngine', false));

section('10–11. Recommandations et feedback');
$recos = $db->query("SELECT h.*, r.code, r.type FROM recommendation_history h JOIN recommendations r ON r.id = h.recommendation_id WHERE h.assessment_id = $id2 AND est_alternative = 0")->fetchAll();
check('recommandations prioritaires enregistrées', count($recos) >= 1 && count($recos) <= OrientationConfig::get('reco_nombre'));
check('chaque recommandation est expliquée', !array_filter($recos, fn($r) => !json_decode($r['raisons'], true)));
$types = array_count_values(array_column($recos, 'type'));
check('diversité : max par type respecté', max($types) <= OrientationConfig::get('reco_max_par_type'));
$target = array_values(array_filter($recos, fn($r) => $r['type'] !== 'professionnel'))[0];
$db->prepare("UPDATE recommendation_history SET feedback = 'pas_pour_moi' WHERE id = :id")->execute(['id' => $target['id']]);
$ctxP = ['dimensions' => ['stress' => ['pct' => 90], 'controle' => ['pct' => 80], 'pression' => ['pct' => 90]], 'categories' => ['alcool' => ['pct' => 70]]];
$res = (new RecommendationEngine($db))->recommend(['user_id' => $A, 'niveau' => 'eleve', 'profile' => $ctxP, 'categories' => ['alcool'],
    'patterns' => ['stress_conso' => ['score' => 90, 'nom' => 'Stress']], 'motivations' => ['stress'], 'preoccupant' => true]);
$all = array_merge($res['principales'], $res['alternatives']);
check('recommandation refusée plus jamais reproposée', !array_filter($all, fn($s) => $s['reco']['code'] === $target['code']));
check('une seule recommandation proposée', count($res['principales']) === 1 && count($res['alternatives']) === 0);
check('signal préoccupant : orientation professionnelle mise en avant', (bool) array_filter($res['principales'], fn($s) => $s['reco']['type'] === 'professionnel'));

section('12. Évolution préoccupante (25 % → 39 % → 57 %)');
$series = [['pourcentage' => 25, 'niveau' => 'faible', 'profil' => [], 'created_at' => '2026-09-01'],
           ['pourcentage' => 39, 'niveau' => 'modere', 'profil' => [], 'created_at' => '2026-10-01'],
           ['pourcentage' => 57, 'niveau' => 'modere', 'profil' => [], 'created_at' => '2026-11-01']];
$s = EarlyWarningEngine::analyze($series);
check('signal « préoccupant » + hausses répétées', $s['type'] === 'preoccupant' && in_array('hausses_repetees', $s['codes'], true), json_encode($s['codes']));
check('le signal explique pourquoi', str_contains($s['explication'], 'augmenté 2 fois'));
check('amélioration détectée', EarlyWarningEngine::analyze([['pourcentage' => 60, 'niveau' => 'modere', 'profil' => [], 'created_at' => '2026-01-01'], ['pourcentage' => 40, 'niveau' => 'modere', 'profil' => [], 'created_at' => '2026-03-01']])['type'] === 'amelioration');
check('données insuffisantes', EarlyWarningEngine::analyze([$series[0]])['type'] === 'donnees_insuffisantes');

$ids = [];
foreach ([[1, 1], [2, 2], [3, 3], [4, 4]] as [$f, $cv]) { $ids[] = save($db, $B, "drogues", ["DRG_FREQ" => $f, "DRG_CTRL" => $cv], $cv); }
$types = $db->query("SELECT type_signal FROM orientation_signals WHERE user_id = $B ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
check('signaux enregistrés pour chaque évaluation', count($types) === 4, implode(',', $types));
check('hausse répétée signalée en base', in_array('preoccupant', $types, true));

section('13. Personalized Recommendation Engine : préférences');
$ctxQ = ['user_id' => $B, 'niveau' => 'modere', 'profile' => $ctxP, 'categories' => ['alcool'],
         'patterns' => ['stress_conso' => ['score' => 90, 'nom' => 'Stress']], 'motivations' => [], 'preoccupant' => false];


section('14. Liens de ressources : pages désactivées refusées');
check('lien autorisé conservé', so_safe_link('index.php?action=info&page=prevention') !== '');
check('lien vers un onglet désactivé refusé', so_safe_link('index.php?action=so_prevention') === '' && so_safe_link('index.php?action=so_pros') === '' && so_safe_link('index.php?action=so_space') !== '');
check('page info inconnue refusée', so_safe_link('index.php?action=info&page=hack') === '');
check('aucune recommandation active ne pointe vers une page désactivée',
    (int) $db->query("SELECT COUNT(*) FROM recommendations WHERE actif = 1 AND lien REGEXP 'so_(prevention|goals|plan|pros|simulator|evolution|recos|notifications|space)'")->fetchColumn() === 0);

section('15. Suppression d\'une évaluation (cascade)');
$_SESSION['user_id'] = $B;
$victim = end($ids);
$db->prepare('DELETE FROM assessments WHERE id = :id AND user_id = :u')->execute(['id' => $victim, 'u' => $B]);
check('réponses, tendances, signal et recommandations supprimés avec l\'évaluation',
    (int) $db->query("SELECT (SELECT COUNT(*) FROM assessment_answers WHERE assessment_id = $victim) + (SELECT COUNT(*) FROM assessment_patterns WHERE assessment_id = $victim)
                      + (SELECT COUNT(*) FROM orientation_signals WHERE assessment_id = $victim) + (SELECT COUNT(*) FROM recommendation_history WHERE assessment_id = $victim)")->fetchColumn() === 0);

section('16. Isolation des données');
$_SESSION['user_id'] = $B;
$own = array_map(fn($x) => $x->getId(), $c->allOwn());
check('l\'utilisateur B ne voit pas les évaluations de A', !in_array($id2, $own, true));
$stmt = $db->prepare('UPDATE recommendation_history SET feedback = \'utile\' WHERE id = :id AND user_id = :u');
$stmt->execute(['id' => $target['id'], 'u' => $B]);
check('B ne peut pas modifier le feedback de A', $stmt->rowCount() === 0);

section('17. Protection des questions utilisées');
$fk = false; try { $db->exec('DELETE FROM questions WHERE id = ' . qid($db, 'ALC_FREQ')); } catch (PDOException $e) { $fk = true; }
check('suppression d\'une question utilisée bloquée par la base (FK RESTRICT)', $fk);
$db->exec("UPDATE questions SET texte = 'Texte modifié' WHERE code = 'ALC_FREQ'");
check('historique figé : l\'ancien texte est conservé', $db->query("SELECT question_texte FROM assessment_answers WHERE assessment_id = $id1 AND question_id = " . qid($db, 'ALC_FREQ'))->fetchColumn() !== 'Texte modifié');
$db->exec("UPDATE questions SET texte = 'À quelle fréquence consommes-tu de l''alcool ?' WHERE code = 'ALC_FREQ'");

section('18. Rapport PDF');
$_SESSION['user_id'] = $A;
$a = $c->loadOwn($id2);
$pdf = ReportBuilder::build($a, ['patterns' => [], 'recos' => [], 'prev' => null, 'cmp' => null, 'signal' => null]);
check('PDF valide généré', str_starts_with($pdf, '%PDF-1.4') && str_contains($pdf, '%%EOF'));
file_put_contents(sys_get_temp_dir() . '/khotwa_test.pdf', $pdf);

section('Comparaison détaillée');
$cmp = $c->compare($c->loadOwn($id1), $c->loadOwn($id2));
check('comparaison par catégorie, dimension, réponses', isset($cmp['categories']['alcool']) && $cmp['dimensions'] && is_array($cmp['changes']));
check('comparaison sans données hors périmètre (objectifs)', !array_key_exists('goals', $cmp));

section('Mon évolution : suivi longitudinal (EvolutionTracker)');
$ins->execute(['u' => 'test_m1_c', 'e' => 'test_m1_c@khotwa.tn']); $C = (int) $db->lastInsertId();
$snapshot = fn(int $u) => $db->query("SELECT id, pourcentage, profil FROM assessments WHERE user_id = $u ORDER BY id")->fetchAll();
$_SESSION['user_id'] = $C;
$evo = EvolutionTracker::build($c->allOwn());
check('aucune évaluation : aucun point, aucun type, aucune dimension inventée', $evo['evals'] === [] && $evo['mode'] === null && array_keys($evo['metrics']) === ['global']);
$evoS = EvolutionTracker::build([], 30.0, 70.0);
check('aucune évaluation : cadre du graphique conservé avec les seuils actuels', $evoS['seuils'] === ['m' => 30.0, 'e' => 70.0]);
$cid1 = save($db, $C, 'alcool', ['ALC_FREQ' => 1], 1);
$evo = EvolutionTracker::build($c->allOwn());
$r1 = $db->query("SELECT pourcentage, profil FROM assessments WHERE id = $cid1")->fetch();
check('une évaluation : un seul point réel, égal au score enregistré', count($evo['evals']) === 1 && $evo['evals'][0]['global'] === round((float) $r1['pourcentage'], 1));
$storedDims = array_map(fn($d) => round((float) $d['pct'], 1), json_decode($r1['profil'], true)['dimensions']);
unset($storedDims['motivation']);
check('scores par dimension lus tels qu\'enregistrés (sans motivation)', (array) $evo['evals'][0]['dims'] == $storedDims && !isset(((array) $evo['evals'][0]['dims'])['motivation']));
$before = $evo['evals'];
$cid2 = save($db, $C, 'alcool', ['ALC_FREQ' => 4, 'ALC_CTRL' => 4], 3);
$evo2 = EvolutionTracker::build($c->allOwn());
check('nouvelle évaluation : un point ajouté, anciens points conservés à l\'identique', count($evo2['evals']) === 2 && $evo2['evals'][0] == $before[0] && $evo2['evals'][1]['id'] === $cid2);
$cid3 = save($db, $C, 'alcool', ['ALC_FREQ' => 0, 'ALC_CTRL' => 0], 0);
$cid4 = save($db, $C, 'drogues', ['DRG_FREQ' => 2], 2);
$snapC = $snapshot($C);
$evo3 = EvolutionTracker::build($c->allOwn());
$alc = EvolutionTracker::ofMode($evo3, 'alcool');
$dimsAlc = array_map(fn($e) => (array) $e['dims'], $alc);
check('dimension non évaluée : absente, jamais remplacée par une valeur artificielle', !array_filter($dimsAlc, fn($d) => in_array(null, $d, true)) && !isset($dimsAlc[0]['isolement']));
check('plusieurs évaluations : progression chronologique complète par type', array_column($alc, 'id') === [$cid1, $cid2, $cid3] && count(EvolutionTracker::ofMode($evo3, 'drogues')) === 1);
check('types d\'évaluation disponibles et type par défaut = dernière évaluation', isset(((array) $evo3['modes'])['alcool'], ((array) $evo3['modes'])['drogues']) && $evo3['mode'] === 'drogues');
check('sélection d\'une dimension : valeurs propres à la dimension', ((array) $alc[0]['dims'])['frequence'] === round((float) json_decode($db->query("SELECT profil FROM assessments WHERE id = $cid1")->fetchColumn(), true)['dimensions']['frequence']['pct'], 1));
check('construction en lecture seule : scores et profils inchangés en base', $snapshot($C) === $snapC);
$_SESSION['user_id'] = $A;
$idsA = array_column(EvolutionTracker::build($c->allOwn())['evals'], 'id');
check('isolation : l\'utilisateur A ne reçoit aucune évaluation de C', !array_intersect($idsA, [$cid1, $cid2, $cid3, $cid4]) && in_array($id2, $idsA, true));
$_SESSION['user_id'] = $C;
$idsC = array_column(EvolutionTracker::build($c->allOwn())['evals'], 'id');
check('isolation : l\'utilisateur C ne reçoit aucune évaluation de A ni de B', !array_intersect($idsC, array_merge([$id1, $id2], $ids)));
} catch (Throwable $e) {
    $ko++; echo "\n\033[31mERREUR : " . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\033[0m\n";
} finally {
    $db->exec("DELETE FROM users WHERE username IN ('test_m1_a','test_m1_b','test_m1_c')");
    echo "\n" . ($ko ? "\033[31m" : "\033[32m") . "$ok réussi(s), $ko échec(s)\033[0m\n";
    exit($ko ? 1 : 0);
}
