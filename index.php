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

if (!empty($_SESSION['user_id']) && !in_array($_GET['action'] ?? '', ['smart_reminders','smart_notice_count'],true)) {
    $_SESSION['last_activity'] = time();
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; connect-src 'self' https://nominatim.openstreetmap.org; script-src 'self' https://cdn.jsdelivr.net");

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/AppointmentController.php';
require_once __DIR__ . '/controllers/ConsultationController.php';

require_once __DIR__ . '/controllers/MedicalToolsController.php';
$user = new UserController();
$appointment = new AppointmentController();
$consultation = new ConsultationController();

$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'home';

switch ($action) {

    case 'info':
        $infoPage = $_GET['page'] ?? '';

        if (!is_string($infoPage) || !in_array($infoPage, [
            'explore',
            'emotional-support',
            'contact',
            'recovery-journey',
            'community',
            'about',
            'smart-orientation',
            'privacy',
            'prevention',
            'medical-network'
        ], true)) {
            $user->notFound();
            break;
        }

        require __DIR__ . '/views/frontoffice/info.php';
        break;

    case 'home':
        $user->landing();
        break;

    case 'register':
        $user->register();
        break;

    case 'login':
        $user->login();
        break;

    case 'logout':
        $user->logout();
        break;

    case 'forgot':
        $user->forgot();
        break;

    case 'reset':
        $user->reset();
        break;

    case 'dashboard':
        $user->dashboard();
        break;

    case 'profile':
        $user->profile();
        break;

    case 'profile_edit':
        $user->profileEdit();
        break;

    case 'password':
        $user->changePassword();
        break;

    case 'delete_account':
        $user->deleteAccount();
        break;

    case 'admin':
        $user->adminDashboard();
        break;

    case 'admin_users':
        $user->adminUsers();
        break;

    case 'admin_user_create':
        $user->adminUserCreate();
        break;

    case 'admin_user_edit':
        $user->adminUserEdit();
        break;

    case 'admin_user_toggle':
        $user->adminUserToggle();
        break;

    case 'admin_user_role':
        $user->adminUserRole();
        break;

    case 'admin_user_delete':
        $user->adminUserDelete();
        break;

    case 'admin_pros':
        $user->adminPros();
        break;

    case 'admin_pro_decision':
        $user->adminProDecision();
        break;

    case 'admin_logs':
        $user->adminLogs();
        break;

    case 'admin_export':
        $user->adminExport();
        break;

    case 'smart_health':
    case 'smart_slots':
    case 'smart_reminders':
    case 'smart_notice_count':
    case 'smart_read':
    case 'smart_off':
    case 'smart_on':
    case 'smart_wait':
    case 'smart_leave':
        require_once __DIR__.'/controllers/SmartHealthController.php';
        (new SmartHealthController())->handle($action);
        break;
    case 'medical_tools':
        if (($_SESSION['role'] ?? '') === 'user') { redirect('my_appointments'); }
        (new MedicalToolsController())->show();
        break;
    case 'medical_location':
        (new MedicalToolsController())->saveLocation();
        break;
    case 'medical_video':
        (new MedicalToolsController())->video();
        break;
    case 'medical_chat':
        (new MedicalToolsController())->chat();
        break;
    case 'medical_network':
        if (($_SESSION['role'] ?? '') === 'user') { require_once __DIR__.'/controllers/SmartHealthController.php'; (new SmartHealthController())->handle($action); break; }
        $professionals = $appointment->getProfessionals();
        $role=$_SESSION['role']??''; $locations=Database::getConnexion()->query("SELECT u.id,u.username,u.specialite,u.ville,l.latitude,l.longitude FROM professional_locations l JOIN users u ON u.id=l.professional_id WHERE u.role='professional' AND u.actif=1 AND u.valide=1")->fetchAll(PDO::FETCH_ASSOC);

        require __DIR__ . '/views/frontoffice/medical-network/annuaire.php';
        break;

    case 'professional_details':
        $id = filter_var(
            $_GET['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            $user->notFound();
            break;
        }

        $professional = $appointment->findProfessional($id);

        if (!$professional) {
            $user->notFound();
            break;
        }

        $rating = 0;

        require __DIR__ . '/views/frontoffice/medical-network/fiche_pro.php';
        break;

    case 'appointment_booking':
        UserController::requireRole('user');

        $id = filter_var(
            $_GET['id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            $user->notFound();
            break;
        }

        $professional = $appointment->findProfessional($id);

        if (!$professional) {
            $user->notFound();
            break;
        }

        require __DIR__ . '/views/frontoffice/medical-network/rdv_form.php';
        break;

    case 'appointment_create':
        $appointment->createAppointment();
        break;

    case 'my_appointments':
        if (($_SESSION['role'] ?? '') === 'user') { require_once __DIR__.'/controllers/SmartHealthController.php'; (new SmartHealthController())->handle($action); break; }
        $appointments = $appointment->getMyAppointments();

        require __DIR__ . '/views/frontoffice/medical-network/mes_rdv.php';
        break;

    case 'appointment_update':
        $appointment->updateAppointment();
        break;

    case 'appointment_cancel':
        $appointment->cancelAppointment();
        break;

    case 'appointment_delete':
        $appointment->deleteAppointment();
        break;

    case 'professional_appointments':
        $appointments = $appointment->getProfessionalAppointments();

        require __DIR__ . '/views/frontoffice/medical-network/demandes.php';
        break;

    case 'appointment_status':
        $appointment->updateAppointmentStatus();
        break;

    case 'professional_agenda':
        if (($_SESSION['role'] ?? '') === 'professional') { require_once __DIR__.'/controllers/SmartHealthController.php'; (new SmartHealthController())->handle($action); break; }
        $appointments = $appointment->getProfessionalAgenda();

        require __DIR__ . '/views/frontoffice/medical-network/agenda.php';
        break;

    case 'my_consultations':
        $consultation->index(false);
        break;
    case 'consultation_new':
    case 'consultation_edit':
        $consultation->form(false);
        break;
    case 'consultation_save':
        $consultation->save(false);
        break;
    case 'consultation_delete':
        $consultation->delete(false);
        break;

    case 'admin_appointments':
        $appointments = $appointment->getAdminAppointments();

        require __DIR__ . '/views/backoffice/appointments/list.php';
        break;

    case 'admin_appointment_cancel':
        $appointment->adminCancelAppointment();
        break;

    case 'admin_appointment_delete':
        $appointment->adminDeleteAppointment();
        break;

    case 'admin_consultations':
        $consultation->index(true);
        break;
    case 'admin_consultation_new':
    case 'admin_consultation_edit':
        $consultation->form(true);
        break;
    case 'admin_consultation_save':
        $consultation->save(true);
        break;
    case 'admin_consultation_delete':
        $consultation->delete(true);
        break;

    case 'admin_medical_stats':
        $stats = $appointment->getAppointmentStats();
        $monthlyStats = $appointment->getMonthlyStats();
        $topProfessionals = Database::getConnexion()->query("SELECT username, specialite, ville, COUNT(a.id) AS total_rendezvous FROM users u LEFT JOIN appointments a ON a.professional_id=u.id WHERE u.role='professional' GROUP BY u.id, username, specialite, ville ORDER BY total_rendezvous DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

        require __DIR__ . '/views/backoffice/appointments/stats.php';
        break;

    default:
        $user->notFound();
}