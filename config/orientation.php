<?php
const SO_CATEGORIES = [
    'alcool'  => 'Alcohol',
    'drogues' => 'Drugs and substances',
    'general' => 'General well-being',
];

const SO_MODES = SO_CATEGORIES + ['complet' => 'Full assessment (adaptive)'];

// first step of every assessment: sex and age (saved with the result, not scored)
const SO_SEXES = ['female' => 'Female', 'male' => 'Male'];
const SO_AGE_MIN = 12;
const SO_AGE_MAX = 100;

const SO_DIMENSIONS = [
    'frequence'    => 'Frequency',
    'controle'     => 'Control',
    'stress'       => 'Stress and emotions',
    'ennui'        => 'Boredom',
    'social'       => 'Social context',
    'pression'     => 'Periods of pressure',
    'consequences' => 'Negative consequences',
    'maintien'     => 'Keeping changes going',
    'isolement'    => 'Isolation',
    'activite'     => 'Lack of activity',
    'motivation'   => 'Motivation (not scored)',
];

const SO_MOTIVATIONS = [
    'comprendre'     => 'Understand my habits better',
    'reduire'        => 'Cut down on a habit',
    'stress'         => 'Manage stress better',
    'accompagnement' => 'Get support',
    'maintenir'      => 'Keep my progress',
];

const SO_NIVEAUX = ['faible' => 'Low', 'modere' => 'Moderate', 'eleve' => 'High'];

const SO_RECO_TYPES = [
    'respiration'   => 'Breathing / relaxation',
    'activite'      => 'Activity',
    'ressource'     => 'Learning resource',
    'professionnel' => 'Professional guidance',
    'soutien'       => 'Support and people around you',
    'reflexion'     => 'Personal reflection',
];

const SO_ALLOWED_LINK_ACTIONS = ['info', 'so_intro', 'so_result_last', 'so_space'];
const SO_ALLOWED_INFO_PAGES   = ['explore', 'emotional-support', 'contact', 'recovery-journey', 'community', 'about', 'smart-orientation', 'privacy', 'prevention', 'medical-network'];

const SO_DEFAULT_SETTINGS = [

    'seuil_modere'               => [35, 1, 98, 'Moderate level starts at (%)'],
    'seuil_eleve'                => [65, 2, 99, 'High level starts at (%)'],

    'min_questions'              => [4, 1, 30, 'Fewest questions asked'],
    'max_questions'              => [20, 3, 60, 'Most questions asked'],
    'min_par_categorie'          => [2, 1, 10, 'Scored questions for each category, at least'],
    'seuil_approfondissement'    => [25, 0, 100, 'First signal that opens the deeper questions (%)'],

    'ew_hausses_consecutives'    => [2, 1, 10, 'Rises in a row before a signal'],
    'ew_hausse_cumulee'          => [15, 1, 100, 'Total rise before a signal (points)'],
    'ew_hausse_brutale'          => [20, 1, 100, 'Sudden rise between two self-assessments (points)'],
    'ew_hausse_categorie'        => [20, 1, 100, 'Rise in one category (points)'],
    'ew_amelioration'            => [10, 1, 100, 'Drop that counts as progress (points)'],
    'ew_dimension_persistante'   => [60, 1, 100, 'A dimension stays high from (%), over 3 self-assessments'],
    'ew_cooldown_jours'          => [14, 0, 365, 'Days before the same signal can come back'],
    'ew_frequence_jours'         => [7, 1, 60, 'Days within which self-assessments count as close together'],

    'reco_nombre'                => [1, 1, 1, 'Suggestions shown'],
    'reco_max_par_type'          => [2, 1, 10, 'Suggestions of the same kind, at most'],

    'stat_seuil_anonymat'        => [5, 5, 50, 'Fewest people needed to show a detail'],
];

// Number with 1 decimal, without useless zeros (12,0 -> 12)
function so_number($v)
{
    return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
}

// Percentage for the views: "12,5 %" (or "—" if there is no value)
function so_pct($v): string
{
    if ($v === null) {
        return '—';
    }
    return rtrim(rtrim(number_format((float) $v, 1, '.', ','), '0'), '.') . '%';
}

// Difference with an arrow: "↑ +5 pt", "↓ -3 pt" or "→ 0 pt"
function so_delta($v): string
{
    if ($v === null) {
        return '<span class="so-delta">—</span>';
    }
    $v = (float) $v;

    if ($v > 0.05) {
        $class = 'up';
        $arrow = '↑';
    } elseif ($v < -0.05) {
        $class = 'down';
        $arrow = '↓';
    } else {
        $class = 'flat';
        $arrow = '→';
    }

    $sign = '';
    if ($v > 0) {
        $sign = '+';
    }
    return '<span class="so-delta ' . $class . '">' . $arrow . ' ' . e($sign . so_number($v)) . ' pt</span>';
}

// Level with its color (faible, modere, eleve)
function so_level(string $n): string
{
    $label = $n;
    if (isset(SO_NIVEAUX[$n])) {
        $label = SO_NIVEAUX[$n];
    }
    return '<span class="so-level lvl-' . e($n) . '">' . e($label) . '</span>';
}

// Date in French format (with the time if $time is true)
function so_date(?string $d, bool $time = false): string
{
    if (!$d) {
        return '—';
    }
    $format = 'd/m/Y';
    if ($time) {
        $format = 'd/m/Y H:i';
    }
    return e(date($format, strtotime($d)));
}

// Stands for the account in what the browser remembers (guide of My world already seen, rating card put away). Visitors: "seen".
function account_mark(): string
{
    return empty($_SESSION['user_id']) ? 'seen' : substr(hash('sha256', 'khotwa ' . (int) $_SESSION['user_id']), 0, 10);
}

// Link to a CSS/JS file with its modification date: the browser loads the file again when it changes
function so_asset(string $path): string
{
    $file = dirname(__DIR__) . '/' . $path;
    if (is_file($file)) {
        return e($path . '?v=' . filemtime($file));
    }
    return e($path);
}

// Name of a type of assessment
function so_cat(string $c): string
{
    if (isset(SO_MODES[$c])) {
        return e(SO_MODES[$c]);
    }
    return e($c);
}

// Name of a dimension
function so_dim(string $d): string
{
    if (isset(SO_DIMENSIONS[$d])) {
        return e(SO_DIMENSIONS[$d]);
    }
    return e($d);
}

// Only allow links to pages of the site that we know (security)
function so_safe_link(?string $l): string
{
    if (!$l) {
        return '';
    }
    if (!preg_match('/^index\.php\?action=([a-z_]+)(?:&page=([a-z\-]+))?$/', $l, $m)) {
        return '';
    }
    if (!in_array($m[1], SO_ALLOWED_LINK_ACTIONS, true)) {
        return '';
    }
    if ($m[1] === 'info') {
        $page = '';
        if (isset($m[2])) {
            $page = $m[2];
        }
        if (!in_array($page, SO_ALLOWED_INFO_PAGES, true)) {
            return '';
        }
    }
    return e($l);
}

// Progress bar with a label and a percentage
function so_bar(string $label, $pct, string $mod = ''): string
{
    // width between 0 and 100
    $width = max(0, min(100, (float) $pct));
    $html = '<div class="so-bar ' . e($mod) . '"><span class="so-bar-label">' . e($label) . '</span>';
    $html = $html . '<span class="so-bar-track" role="img" aria-label="' . e($label . ' ' . so_pct($pct)) . '">';
    $html = $html . '<i style="width:' . round($width, 1) . '%"></i></span><b>' . so_pct($pct) . '</b></div>';
    return $html;
}
