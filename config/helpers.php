<?php

// Folders that contain the header, navbar, footer...
define('FRONT_INC', dirname(__DIR__) . '/views/frontoffice/includes/');
define('BACK_INC', dirname(__DIR__) . '/views/backoffice/includes/');

// Protect a text before showing it in the page (against XSS)
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Go to another page and stop the script
function redirect($action, $params = [])
{
    $url = 'index.php?action=' . $action;
    if (count($params) > 0) {
        $url = $url . '&' . http_build_query($params);
    }
    header('Location: ' . $url);
    exit;
}

// Save a message to show on the next page
function flash($type, $message)
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

// Show the saved messages, then delete them
function render_flashes()
{
    $messages = [];
    if (isset($_SESSION['flash'])) {
        $messages = $_SESSION['flash'];
    }
    unset($_SESSION['flash']);

    foreach ($messages as $message) {
        echo '<div class="alert alert-' . e($message['type']) . '">' . e($message['msg']) . '</div>';
    }
}

// Show the list of form errors
function render_errors($errors)
{
    if (count($errors) > 0) {
        echo '<div class="alert alert-error">';
        foreach ($errors as $error) {
            echo '<div>' . e($error) . '</div>';
        }
        echo '</div>';
    }
}

// Hidden field with the security token, to put in every form
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(UserController::getCsrfToken()) . '">';
}

// Give back the value the user typed in the form (after an error)
function old($key, $default = '')
{
    if (isset($_POST[$key])) {
        return e($_POST[$key]);
    }
    return e($default);
}

// Build a link to the current page, changing some parameters
function qs($changes = [])
{
    $params = array_merge($_GET, $changes);
    return 'index.php?' . e(http_build_query($params));
}

// Name of a role
function role_label($role)
{
    if ($role == 'user') {
        return 'User';
    }
    if ($role == 'professional') {
        return 'Professional';
    }
    if ($role == 'admin') {
        return 'Administrator';
    }
    return $role;
}

// Name of an appointment status (values stored in the database stay in French)
function rdv_status_label($status)
{
    $labels = ['en_attente' => 'Pending', 'confirme' => 'Confirmed', 'annule' => 'Cancelled', 'termine' => 'Completed', 'refuse' => 'Declined'];
    return $labels[$status] ?? (string) $status;
}

// Academy: names of the lesson categories, levels and statuses
const LESSON_CATEGORIES = ['alcool' => 'Alcohol', 'drogues' => 'Drugs', 'tabac' => 'Tobacco', 'sante_mentale' => 'Mental health', 'proches' => 'Helping a loved one'];
const LESSON_LEVELS = ['debutant' => 'Beginner', 'intermediaire' => 'Intermediate', 'avance' => 'Advanced'];
function lesson_category_label($c) { return LESSON_CATEGORIES[$c] ?? (string) $c; }
function lesson_level_label($l) { return LESSON_LEVELS[$l] ?? (string) $l; }
function lesson_status_label($s) { return ['brouillon' => 'Draft', 'publie' => 'Published'][$s] ?? (string) $s; }

// Recovery Journey: names of the goal categories, types and statuses
const GOAL_CATEGORIES = ['alcool' => 'Alcohol', 'drogues' => 'Drugs', 'tabac' => 'Tobacco', 'autre' => 'Other'];
const GOAL_STATUSES = ['en_cours' => 'In progress', 'en_pause' => 'Paused', 'atteint' => 'Achieved', 'abandonne' => 'Closed'];
function goal_category_label($c) { return GOAL_CATEGORIES[$c] ?? (string) $c; }
function goal_status_label($s) { return GOAL_STATUSES[$s] ?? (string) $s; }

// English name of a professional's specialty (the database keeps the French value)
function speciality_label(?string $s): string
{
    $map = ['Psychologue' => 'Psychologist', 'Addictologue' => 'Addiction specialist', 'Psychiatre' => 'Psychiatrist',
            'Médecin généraliste' => 'General practitioner', 'Infirmier(ère)' => 'Nurse',
            'Assistant(e) social(e)' => 'Social worker', 'Autre' => 'Other'];
    return $map[$s ?? ''] ?? (string) $s;
}

// Name of an appointment mode
function rdv_mode_label($mode)
{
    $labels = ['en_ligne' => 'Online', 'presentiel' => 'In person'];
    return $labels[$mode] ?? (string) $mode;
}

// Link to the profile picture (or the default picture)
// (version M2 reprise : vérifie l'extension et l'existence du fichier)
function avatar_url($photo)
{
    $name = basename(str_replace('\\', '/', (string) $photo));
    // one of the ready-made KHOTWA profile icons
    if (preg_match('/^avatar-([1-9]|1[0-9]|20)\.webp$/', $name) && is_file(dirname(__DIR__) . '/img/avatars/' . $name)) {
        return 'img/avatars/' . $name;
    }
    if ($name === '' || !preg_match('/\.(jpg|jpeg|png|webp)$/i', $name)) {
        return 'img/avatar.svg';
    }
    if (!is_file(dirname(__DIR__) . '/img/uploads/' . $name)) {
        return 'img/avatar.svg';
    }
    return 'img/uploads/' . rawurlencode($name);
}

// Is the current page a page of the M2 module (Medical Network)?
function is_m2_page()
{
    return defined('KHOTWA_M2_PAGE') && KHOTWA_M2_PAGE;
}

// True on the M5 Prevention & Education pages (Academy, lessons, quizzes): loads css/m5.css
function is_m5_page()
{
    return defined('KHOTWA_M5_PAGE') && KHOTWA_M5_PAGE;
}

// True on the M6 Awareness & Community pages (campaigns, events, calendar): loads css/m6.css
function is_m6_page()
{
    return defined('KHOTWA_M6_PAGE') && KHOTWA_M6_PAGE;
}

// Value of an array, or a default value when it does not exist
function get_value($array, $key, $default = '')
{
    if (isset($array[$key])) {
        return $array[$key];
    }
    return $default;
}
