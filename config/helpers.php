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

// Name of a role in French
function role_label($role)
{
    if ($role == 'user') {
        return 'Utilisateur';
    }
    if ($role == 'professional') {
        return 'Professionnel';
    }
    if ($role == 'admin') {
        return 'Administrateur';
    }
    return $role;
}

// Link to the profile picture (or the default picture)
function avatar_url($photo)
{
    if ($photo) {
        return 'img/uploads/' . rawurlencode(basename($photo));
    }
    return 'img/avatar.svg';
}

// Class "active" for the link of the current page in the menu
function active_class($page, $currentPage)
{
    if ($page === $currentPage) {
        return 'active';
    }
    return '';
}

// Value of an array, or a default value when it does not exist
function get_value($array, $key, $default = '')
{
    if (isset($array[$key])) {
        return $array[$key];
    }
    return $default;
}

// Academy (M5): names of the lesson categories, levels and statuses
const LESSON_CATEGORIES = ['alcool' => 'Alcohol', 'drogues' => 'Drugs', 'tabac' => 'Tobacco', 'sante_mentale' => 'Mental health', 'proches' => 'Helping a loved one'];
const LESSON_LEVELS = ['debutant' => 'Beginner', 'intermediaire' => 'Intermediate', 'avance' => 'Advanced'];
function lesson_category_label($c) { return LESSON_CATEGORIES[$c] ?? (string) $c; }
function lesson_level_label($l) { return LESSON_LEVELS[$l] ?? (string) $l; }
function lesson_status_label($s) { return ['brouillon' => 'Draft', 'publie' => 'Published'][$s] ?? (string) $s; }

// True on the M5 Prevention & Education pages (Academy, lessons, quizzes): loads css/m5.css
function is_m5_page()
{
    return defined('KHOTWA_M5_PAGE') && KHOTWA_M5_PAGE;
}

if (!function_exists('so_asset')) {
    function so_asset(string $path): string
    {
        $file = dirname(__DIR__) . '/' . $path;
        return e(is_file($file) ? $path . '?v=' . filemtime($file) : $path);
    }
}