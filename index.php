<?php
declare(strict_types=1);

 
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
 
session_name('KHOTWA_FINAL');
session_start();

 
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['flash'][] = ['type' => 'warning', 'msg' => 'Session expirée par inactivité, reconnecte-toi.'];
}
if (!empty($_SESSION['user_id'])) { $_SESSION['last_activity'] = time(); }

 
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'");

 
include_once __DIR__ . '/config/config.php';
include_once __DIR__ . '/config/helpers.php';
 
 

$user = new UserController();

 
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'home';

switch ($action) {
     
    case 'info':
        $infoPage = $_GET['page'] ?? '';
        if (!is_string($infoPage) || !in_array($infoPage, ['explore','emotional-support','contact','recovery-journey','community','about','smart-orientation','privacy','prevention','medical-network'], true)) { $user->notFound(); break; }
        include __DIR__ . '/views/frontoffice/info.php'; break;
    case 'home':            $user->landing();          break;
    case 'register':        $user->register();         break;
    case 'login':           $user->login();            break;
    case 'logout':          $user->logout();           break;
    case 'forgot':          $user->forgot();           break;
    case 'reset':           $user->reset();            break;

     
    case 'dashboard':       $user->dashboard();        break;
    case 'profile':         $user->profile();          break;
    case 'profile_edit':    $user->profileEdit();      break;
    case 'password':        $user->changePassword();   break;
    case 'delete_account':  $user->deleteAccount();    break;

     
    case 'admin':               $user->adminDashboard();   break;
    case 'admin_users':         $user->adminUsers();       break;
    case 'admin_user_create':   $user->adminUserCreate();  break;
    case 'admin_user_edit':     $user->adminUserEdit();    break;
    case 'admin_user_toggle':   $user->adminUserToggle();  break;
    case 'admin_user_role':     $user->adminUserRole();    break;
    case 'admin_user_delete':   $user->adminUserDelete();  break;
    case 'admin_pros':          $user->adminPros();        break;
    case 'admin_pro_decision':  $user->adminProDecision(); break;
    case 'admin_logs':          $user->adminLogs();        break;
    case 'admin_export':        $user->adminExport();      break;


    // ---------------- M1 · Smart Orientation (Front Office)
    case 'so_intro':           (new AssessmentController())->intro();        break;
    case 'so_start':           (new AssessmentController())->start();        break;
    case 'so_quiz':            (new AssessmentController())->quiz();         break;
    case 'so_answer':          (new AssessmentController())->answer();       break;
    case 'so_back':            (new AssessmentController())->back();         break;
    case 'so_cancel':          (new AssessmentController())->cancel();       break;
    case 'so_finish':          (new AssessmentController())->finish();       break;
    case 'so_result':          (new AssessmentController())->result();       break;
    case 'so_result_last':     (new AssessmentController())->resultLast();   break;
    case 'so_space':           (new AssessmentController())->overview();     break;
    case 'so_compare':         (new AssessmentController())->compareView();  break;
    case 'so_edit':            (new AssessmentController())->edit();         break;
    case 'so_update':          (new AssessmentController())->update();       break;
    case 'so_delete':          (new AssessmentController())->delete();       break;
    case 'so_pdf':             (new AssessmentController())->pdf();          break;
    case 'so_feedback':        (new AssessmentController())->feedback();     break;
    case 'so_recos_refresh':   (new AssessmentController())->recosRefresh(); break;

    // Onglets visibles mais temporairement désactivés (fonctionnalités hors périmètre M1) :
    // aucun code métier derrière, accès direct par URL refusé.
    case 'so_plan': case 'so_goals': case 'so_prevention':
    case 'so_evolution': case 'so_recos': case 'so_notifications':
        (new AssessmentController())->disabledTab(); break;

    // ---------------- M1 · Smart Orientation (Back Office)
    case 'admin_so':                 (new OrientationAdminController())->stats();         break;
    case 'admin_so_questions':       (new QuestionController())->adminList();             break;
    case 'admin_so_question_form':   (new QuestionController())->adminForm();             break;
    case 'admin_so_question_toggle': (new QuestionController())->adminToggle();           break;
    case 'admin_so_question_delete': (new QuestionController())->adminDelete();           break;
    case 'admin_so_assessments':       (new OrientationAdminController())->assessments();      break;
    case 'admin_so_assessment':        (new OrientationAdminController())->assessmentView();   break;
    case 'admin_so_assessment_delete': (new OrientationAdminController())->assessmentDelete(); break;
    case 'admin_so_settings':        (new OrientationAdminController())->settings();      break;

    default:                $user->notFound();
}
