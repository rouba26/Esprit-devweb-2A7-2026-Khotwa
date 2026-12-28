<?php
declare(strict_types=1);
/** Back office: the menu, and the small pieces every admin page is built from (all start with ad_). */

/** The whole back office in one place: section => [name, icon, module?, pages]. A page = action => [tab name, other actions shown under this tab]. */
function ad_nav(): array
{
    static $nav = null;
    return $nav ??= [
        'dashboard' => ['Dashboard', 'home', false, ['admin' => ['Dashboard', []]]],
        'accounts' => ['Accounts', 'people', false, ['admin_users' => ['Accounts', ['admin_user_create', 'admin_user_edit']]]],
        'activity' => ['Activity', 'pulse', false, ['admin_logs' => ['Activity log', []], 'admin_ratings' => ['Site ratings', []]]],
        'orientation' => ['Smart Orientation', 'compass', true, [
            'admin_so' => ['Overview', []],
            'admin_so_questions' => ['Questions', ['admin_so_question_form']],
            'admin_so_patterns' => ['Patterns', ['admin_so_pattern_form']],
            'admin_so_advice' => ['Suggestions', ['admin_so_advice_form']],
            'admin_so_assessments' => ['Assessments', ['admin_so_assessment']],
            'admin_so_settings' => ['Settings', []],
        ]],
        'medical' => ['Medical Network', 'care', true, [
            'admin_medical_stats' => ['Overview', []],
            'admin_pros' => ['Professionals', []],
            'admin_appointments' => ['Appointments', []],
            'admin_consultations' => ['Reports', ['admin_consultation_new', 'admin_consultation_edit']],
        ]],
        'recovery' => ['Recovery Journey', 'island', true, [
            'm3_admin' => ['Overview', []],
            'm3_admin_ideas' => ['Suggested goals', ['m3_admin_idea_form']],
            'm3_admin_list' => ['Earlier goals', ['m3_admin_templates']],
        ]],
        'support' => ['Emotional & Social Support', 'circle', true, [
            'admin_support_stats' => ['Overview', []],
            'admin_support_groups' => ['Circles', ['admin_support_group_create', 'admin_support_group_edit']],
            'admin_support_moderation' => ['Moderation', []],
            'admin_echoes' => ['Les Échos', []],
            'admin_wellbeing_stats' => ['Moods and reactions', []],
        ]],
        'education' => ['Prevention & Education', 'book', true, [
            'admin_learning_stats' => ['Overview', []],
            'admin_lessons' => ['Lessons', ['admin_lesson_form']],
            'admin_quizzes' => ['Quizzes and games', ['admin_quiz_form']],
            'admin_myths' => ['Myth or fact', []],
        ]],
        'community' => ['Awareness & Community', 'flag', true, [
            'admin_community_stats' => ['Overview', []],
            'admin_campaigns' => ['Campaigns', ['admin_campaign_create', 'admin_campaign_edit']],
            'admin_events' => ['Events', ['admin_event_create', 'admin_event_edit', 'admin_event_registrants']],
        ]],
    ];
}

/** Where we are: [section key, tab action]. */
function ad_here(): array
{
    $a = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'admin';
    foreach (ad_nav() as $key => $s) {
        foreach ($s[3] as $tab => $p) { if ($a === $tab || in_array($a, $p[1], true)) { return [$key, $tab]; } }
    }
    return ['dashboard', 'admin'];
}

/** What is waiting for the team, shown as a number next to the section and the tab. */
function ad_waiting(): array
{
    static $w = null;
    if ($w !== null) { return $w; }
    $n = static fn(string $sql): int => (int) Database::getConnexion()->query($sql)->fetchColumn();
    return $w = [
        'admin_pros' => $n("SELECT COUNT(*) FROM users WHERE role = 'professional' AND valide = 0"),
        'admin_support_moderation' => $n("SELECT COUNT(*) FROM posts WHERE type = 'public' AND statut = 'signale'"),
        'admin_lessons' => $n("SELECT COUNT(*) FROM lessons WHERE statut = 'brouillon'"),
    ];
}

function ad_url(string $action, array $p = []): string { return 'index.php?' . e(http_build_query(['action' => $action] + $p)); }
/** A GET value as text, only if it is one of the allowed ones when a list is given. */
function ad_get(string $k, ?array $allowed = null): string
{
    $v = is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
    return $allowed === null || in_array($v, array_map('strval', $allowed), true) ? $v : '';
}
function ad_day(?string $d, bool $time = false): string { return $d ? e(date($time ? 'j M Y, H:i' : 'j M Y', strtotime($d))) : '<span class="none">none</span>'; }
function ad_num($v): string { return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); }

function ad_icon(string $n): string
{
    $p = [
        'home' => '<path d="M4 11.5 12 5l8 6.5V20h-5.5v-5h-5v5H4z"/>',
        'people' => '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.5 20c.6-3.7 3.2-5.5 6.5-5.500s5.9 1.8 6.5 5.500M15.5 5.300a3.5 3.5 0 0 1 0 6.400M18 14.900c2 .8 3.2 2.5 3.5 5.1"/>',
        'pulse' => '<path d="M3 13h4l2.5-7 4.5 12 2.5-5H21"/>',
        'compass' => '<circle cx="12" cy="12" r="8.5"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
        'care' => '<path d="M12 20s-8-4.7-8-10.500A4.5 4.5 0 0 1 12 7a4.5 4.5 0 0 1 8 2.500C20 15.3 12 20 12 20zM12 10v5M9.5 12.500h5"/>',
        'island' => '<path d="M3 17.500c2 1.5 4 1.5 6 0s4-1.5 6 0 4 1.5 6 0M6 14.500c1-3 3.5-4.5 6-4.500s5 1.5 6 4.500M12 10V4.500l4 1.7-4 1.7"/>',
        'circle' => '<circle cx="12" cy="5" r="2"/><circle cx="18.7" cy="10" r="2"/><circle cx="16" cy="18" r="2"/><circle cx="8" cy="18" r="2"/><circle cx="5.3" cy="10" r="2"/>',
        'book' => '<path d="M12 6.500C10 5 7 4.5 4 5v13c3-.5 6 0 8 1.5 2-1.5 5-2 8-1.500V5c-3-.5-6 0-8 1.500zM12 6.500v13"/>',
        'flag' => '<path d="M6 21V4M6 5c4-2 8 2 12 0v9c-4 2-8-2-12 0"/>',
        'out' => '<path d="M14 5h5v5M19 5l-8 8M17 14v5H5V7h5"/>',
        'leave' => '<path d="M14 7V4.500H5v15h9V17M10 12h10M17 9l3 3-3 3"/>',
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($p[$n] ?? '') . '</svg>';
}

/** A state in words, with a colour. Tones: ok, wait, off, info. */
function ad_tag(string $text, string $tone = 'info'): string { return '<span class="tag tag-' . $tone . '">' . e($text) . '</span>'; }

/** One small button that sends a protected form. $o: confirm, danger, fields, name + value (of the button). */
function ad_do(string $action, int $id, string $label, array $o = []): string
{
    $h = '<form method="post" action="' . ad_url($action) . '"' . (isset($o['confirm']) ? ' data-confirm="' . e($o['confirm']) . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '">';
    foreach ($o['fields'] ?? [] as $k => $v) { $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">'; }
    return $h . '<button type="submit" class="do' . (empty($o['danger']) ? '' : ' do-no') . '"' . (isset($o['name']) ? ' name="' . e($o['name']) . '" value="' . e($o['value']) . '"' : '') . '>' . e($label) . '<span class="sr"> ' . e($o['about'] ?? '#' . $id) . '</span></button></form>';
}
function ad_edit(string $action, array $p, string $about, string $label = 'Edit'): string { return '<a class="do" href="' . ad_url($action, $p) . '">' . e($label) . '<span class="sr"> ' . e($about) . '</span></a>'; }

/** The search and filter row. $fields: name => ['search', placeholder] or name => [label, [value => text]]. */
function ad_filter(string $action, array $fields, int $total, string $one, string $many): void
{
    $on = false;
    echo '<form class="flt" method="get" action="index.php"><input type="hidden" name="action" value="' . e($action) . '">';
    foreach ($fields as $name => [$label, $opt]) {
        $v = ad_get($name); $on = $on || $v !== '';
        if (!is_array($opt)) { echo '<label class="flt-q"><span class="sr">' . e($label) . '</span>' . ad_icon('search') . '<input type="search" name="' . e($name) . '" value="' . e($v) . '" placeholder="' . e($label) . '" maxlength="100"></label>'; continue; }
        echo '<label><span class="sr">' . e($label) . '</span><select name="' . e($name) . '" data-go><option value="">' . e($label) . '</option>';
        foreach ($opt as $k => $t) { echo '<option value="' . e($k) . '"' . ((string) $k === $v ? ' selected' : '') . '>' . e($t) . '</option>'; }
        echo '</select></label>';
    }
    echo '<button class="btn" type="submit">Show</button>' . ($on ? '<a class="do" href="' . ad_url($action) . '">Clear</a>' : '') . '<span class="flt-n">' . $total . ' ' . e($total === 1 ? $one : $many) . '</span></form>';
}

/** Keeps the rows that contain the words, looked up in the given columns. */
function ad_search(array $rows, string $q, callable $text): array
{
    if ($q === '') { return $rows; }
    $q = mb_strtolower($q);
    return array_values(array_filter($rows, static fn($r) => str_contains(mb_strtolower($text($r)), $q)));
}
/** One page of a list: [rows, page, pages, total]. */
function ad_slice(array $rows, int $per = 20): array
{
    $total = count($rows); $pages = max(1, (int) ceil($total / $per)); $page = min($pages, max(1, (int) ad_get('page')));
    return [array_slice($rows, ($page - 1) * $per, $per), $page, $pages, $total];
}
function ad_pager(int $page, int $pages): void
{
    if ($pages < 2) { return; }
    echo '<nav class="pgr" aria-label="Pages">' . ($page > 1 ? '<a class="btn" href="' . qs(['page' => $page - 1]) . '">Previous</a>' : '') . '<span>Page ' . $page . ' of ' . $pages . '</span>' . ($page < $pages ? '<a class="btn" href="' . qs(['page' => $page + 1]) . '">Next</a>' : '') . '</nav>';
}

/** Key numbers of a page. Each: [label, value, link or '', note or '']. */
function ad_nums(array $list): void
{
    echo '<dl class="nums">';
    foreach ($list as $n) {
        $in = '<dt>' . e($n[0]) . '</dt><dd>' . e((string) $n[1]) . (!empty($n[3]) ? '<small>' . e($n[3]) . '</small>' : '') . '</dd>';
        echo empty($n[2]) ? '<div>' . $in . '</div>' : '<div class="is-link">' . $in . '<a href="' . $n[2] . '"><span class="sr">Open: ' . e($n[0]) . '</span></a></div>';
    }
    echo '</dl>';
}

/** Columns over time: label => value. One measure, one colour, the value is written on each column. */
function ad_cols(array $data, string $what, ?float $max = null): void
{
    if (!array_filter($data)) { echo '<p class="hint">Nothing in this period yet.</p>'; return; }
    $max = max(1, $max ?? max([0, ...array_values($data)]));
    echo '<div class="cols" role="img" aria-label="' . e($what . ': ' . implode(', ', array_map(static fn($k, $v) => $k . ' ' . $v, array_keys($data), $data))) . '">';
    foreach ($data as $k => $v) { echo '<div title="' . e($k . ': ' . $v . ' ' . $what) . '"><b>' . ($v ? e((string) $v) : '') . '</b><i style="height:' . round($v / $max * 100, 1) . '%"></i><span>' . e((string) $k) . '</span></div>'; }
    echo '</div>';
}
/** Horizontal bars: [[label, value, text shown]]. Value null = hidden for privacy. */
function ad_bars(array $rows, ?float $max = null): void
{
    $max = max(1, $max ?? max([0, ...array_map(static fn($r) => (float) ($r[1] ?? 0), $rows)]));
    echo '<ul class="hb">';
    foreach ($rows as $r) { echo '<li' . ($r[1] === null ? ' class="is-hid"' : '') . '><span>' . e((string) $r[0]) . '</span><i><b style="width:' . round((float) ($r[1] ?? 0) / $max * 100, 1) . '%"></b></i><em>' . e((string) ($r[2] ?? $r[1] ?? 'too few to show')) . '</em></li>'; }
    echo '</ul>';
}
/** An empty list says what to do next. */
function ad_empty(string $title, string $text = '', string $link = '', string $label = ''): void
{
    echo '<div class="nil"><b>' . e($title) . '</b>' . ($text !== '' ? '<p>' . e($text) . '</p>' : '') . ($link !== '' ? '<a class="btn btn-go" href="' . $link . '">' . e($label) . '</a>' : '') . '</div>';
}
/** month keys 2026-12 to Dec */
function ad_months(array $m): array { $o = []; foreach ($m as $k => $v) { $o[date('M', strtotime($k . '-01'))] = (int) $v; } return $o; }

/** Starts a page: title, one sentence saying what is managed here, buttons [[label, link, 'go' or '']], way back [label, link]. */
function ad_open(string $pageTitle, string $pageIntro = '', array $pageActions = [], array $pageBack = []): void { require BACK_INC . 'head.php'; }
/** Ends it. $pageJs = extra scripts of this page. */
function ad_close(array $pageJs = []): void { require BACK_INC . 'footer.php'; }

/** <option> list. */
function ad_options(array $list, $selected): string
{
    $h = ''; foreach ($list as $k => $v) { $h .= '<option value="' . e($k) . '"' . ((string) $k === (string) $selected ? ' selected' : '') . '>' . e($v) . '</option>'; } return $h;
}
/** Activity codes in words. */
function ad_event(string $code): string
{
    return ['M2_APPOINTMENT_CREATE'=>'Appointment booked','M2_APPOINTMENT_UPDATE'=>'Appointment updated','M2_APPOINTMENT_STATUS'=>'Appointment status changed',
        'M2_APPOINTMENT_CANCEL'=>'Appointment cancelled','M2_APPOINTMENT_DELETE'=>'Appointment deleted','M2_ADMIN_APPOINTMENT_CANCEL'=>'Team cancelled an appointment',
        'M2_ADMIN_APPOINTMENT_DELETE'=>'Team deleted an appointment','M2_CONSULTATION_CREATE'=>'Report created','M2_CONSULTATION_UPDATE'=>'Report updated',
        'M2_CONSULTATION_DELETE'=>'Report deleted','M2_DAY_BLOCK'=>'Day blocked','M2_DAY_REOPEN'=>'Day reopened','M2_LOCATION_UPDATE'=>'Practice location saved',
        'M2_STATS_EXPORT'=>'Medical statistics exported',
        'login_success' => 'Logged in', 'login_failed' => 'Failed login', 'logout' => 'Logged out', 'register' => 'New account', 'account_locked' => 'Account locked after failed logins', 'password_change' => 'Password changed',
        'site_rating' => 'Rated the site', 'site_rating_test' => 'Rated the site (test)', 'mood_checkin' => 'Mood saved', 'post_create' => 'Message posted', 'futur_save' => 'Future self saved', 'progress_saved' => 'Goal entry saved', 'goal_status' => 'Goal status changed',
        'so_assessment' => 'Self-assessment done', 'so_assessment_update' => 'Self-assessment changed', 'so_assessment_delete' => 'Self-assessment deleted', 'so_admin_assessment_delete' => 'Team deleted a self-assessment', 'so_pdf' => 'Report downloaded', 'so_settings' => 'Orientation settings changed', 'so_question_save' => 'Question saved', 'so_question_delete' => 'Question deleted',
        'admin_pro_validate' => 'Professional approved', 'admin_pro_refuse' => 'Professional declined', 'admin_export' => 'Account list exported', 'admin_user_create' => 'Team created an account', 'admin_user_update' => 'Team edited an account', 'admin_user_toggle' => 'Account blocked or unblocked', 'admin_user_role' => 'Role changed', 'admin_user_delete' => 'Account deleted',
        'admin_post_masquer' => 'Message hidden', 'admin_post_retablir' => 'Message restored', 'admin_post_supprimer' => 'Message deleted', 'admin_post_bloquer' => 'Author blocked', 'admin_post_epingler' => 'Message pinned or unpinned',
        'admin_group_create' => 'Circle created', 'admin_group_update' => 'Circle edited', 'admin_group_delete' => 'Circle deleted', 'admin_group_toggle' => 'Circle archived or reopened', 'm6_event_register' => 'Registered for an event', 'm6_event_unregister' => 'Left an event', 'm6_event_export' => 'Event list exported',
        'journey_idea_save' => 'Suggested goal saved', 'journey_idea_toggle' => 'Suggested goal shown or hidden', 'journey_idea_delete' => 'Suggested goal removed', 'so_pattern_save' => 'Pattern edited', 'so_pattern_toggle' => 'Pattern turned on or off', 'so_suggestion_save' => 'Suggestion saved', 'so_suggestion_toggle' => 'Suggestion turned on or off', 'so_suggestion_delete' => 'Suggestion deleted',
    ][$code] ?? ucfirst(preg_replace(['/^(m\d_)?(admin_)?/', '/_/', '/(create|update|delete)$/', '/cancel$/', '/export$/', '/toggle$/', '/save$/'], ['', ' ', '$1d', 'cancelled', 'exported', 'opened or archived', 'saved'], $code));
}
