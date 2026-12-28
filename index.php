<?php
declare(strict_types=1);

 
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
// with HTTPS, the session cookie never travels in clear
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.cookie_secure', $https ? '1' : '0');
 
session_name('KHOTWA_FINAL');
session_start();

 
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['flash'][] = ['type' => 'warning', 'msg' => 'Your session ended after some time without activity. Please log in again.'];
}
// M2 : les appels AJAX de polling (rappels / compteur) ne prolongent pas la session.
if (!empty($_SESSION['user_id']) && !in_array($_GET['action'] ?? '', ['smart_reminders', 'smart_notice_count', 'voice_status'], true)) {
    $_SESSION['last_activity'] = time();
}

 
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
// CSP commune : M1 n'utilise que 'self' ; M2 ajoute Leaflet/FullCalendar (jsDelivr), les tuiles OSM et Nominatim.
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; font-src 'self' data:; connect-src 'self' https://nominatim.openstreetmap.org; script-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com");

 
include_once __DIR__ . '/config/i18n.php';
lang_choose();           // ?lang=en|fr|ar
ob_start('i18n_page');   // the finished page is shown in the chosen language
include_once __DIR__ . '/config/config.php';
include_once __DIR__ . '/config/helpers.php';
include_once __DIR__ . '/config/helpers_admin.php';
 
 

$user = new UserController();
$appointment = new AppointmentController();
$consultation = new ConsultationController();

 
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'home';

// Visitors who are not logged in only see the home page and the account pages.
// Any other page sends them back to the home page, where the sign-in window opens;
// after logging in they land on the page they asked for.
const PUBLIC_ACTIONS = ['home', 'login', 'register', 'forgot', 'reset', 'logout'];
// About, Contact, Privacy and Recovery Journey (short version) can also be read without an account.
$publicInfo = $action === 'info' && in_array($_GET['page'] ?? '', ['about', 'contact', 'privacy', 'recovery-journey'], true);
if (empty($_SESSION['user_id']) && !$publicInfo && !in_array($action, PUBLIC_ACTIONS, true)) {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $_SESSION['after_login_url'] = 'index.php?' . ($_SERVER['QUERY_STRING'] ?? '');
    }
    header('Location: index.php?action=home&signin=1');
    exit;
}

// Pages du module M2 (Medical Network) : leurs CSS/JS et le chat-widget ne sont chargés
// que sur ces pages, pour que le Front Office M1 garde exactement son design.
const M2_ACTIONS = [
    'prendre_rdv', 'medical_network', 'professional_details', 'appointment_booking', 'my_appointments',
    'professional_appointments', 'professional_agenda', 'my_consultations', 'consultation_new',
    'consultation_edit', 'medical_tools', 'smart_health',
];
define('KHOTWA_M2_PAGE', in_array($action, M2_ACTIONS, true));

// M5 · Prevention & Education : pages that load css/m5.css
const M5_ACTIONS = ['academy', 'lesson', 'lesson_mine', 'lesson_form', 'quiz_take', 'quiz_result', 'quiz_form'];
define('KHOTWA_M5_PAGE', in_array($action, M5_ACTIONS, true));

// M6 · Awareness & Community : pages that load css/m6.css
const M6_ACTIONS = ['campaigns', 'campaign', 'manage_campaigns', 'campaign_create', 'campaign_edit', 'events', 'event', 'calendar',
                    'my_events', 'organized', 'event_create', 'event_edit', 'event_registrants'];
define('KHOTWA_M6_PAGE', in_array($action, M6_ACTIONS, true));

switch ($action) {
     
    case 'info':
        $infoPage = $_GET['page'] ?? '';
        if (!is_string($infoPage) || !in_array($infoPage, ['explore','emotional-support','contact','recovery-journey','community','about','smart-orientation','privacy','prevention','medical-network'], true)) { $user->notFound(); break; }
        if ($infoPage === 'community') { redirect('campaigns'); }   // M6 : la page « Awareness & Community » ouvre les campagnes
        if ($infoPage === 'contact') { $contact = (new ContactController())->page(); }
        include __DIR__ . '/views/frontoffice/info.php'; break;
    case 'home':            $user->landing();          break;
    case 'rate':            (new RatingController())->save(); break;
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
    case 'admin_ratings':       (new RatingController())->adminList(); break;


    // ---------------- M1 · Smart Orientation (Front Office)
    case 'so_companion':           (new CompanionController())->show();     break;
    case 'so_companion_send':      (new CompanionController())->send();     break;
    case 'so_companion_clear':     (new CompanionController())->clear();    break;
    case 'so_companion_api':       (new CompanionController())->apiSend();  break;
    case 'so_companion_api_clear': (new CompanionController())->apiClear(); break;
    case 'so_talk':            (new TalkController())->show();    break;
    case 'so_talk_send':       (new TalkController())->send();    break;
    case 'so_talk_confirm':    (new TalkController())->confirm(); break;
    case 'so_talk_clear':      (new TalkController())->clear();   break;
    case 'ri_space':           (new IntelligenceController())->show(); break;
    case 'so_intro':           (new AssessmentController())->intro();        break;
    case 'so_start':           (new AssessmentController())->start();        break;
    case 'so_quiz':            (new AssessmentController())->quiz();         break;
    case 'so_about':           (new AssessmentController())->about();        break;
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
    case 'admin_so_patterns':          (new OrientationContentController())->patterns(); break;
    case 'admin_so_pattern_form':      (new OrientationContentController())->patternForm(); break;
    case 'admin_so_pattern_toggle':    (new OrientationContentController())->patternToggle(); break;
    case 'admin_so_advice':            (new OrientationContentController())->advice(); break;
    case 'admin_so_advice_form':       (new OrientationContentController())->adviceForm(); break;
    case 'admin_so_advice_toggle':     (new OrientationContentController())->adviceToggle(); break;
    case 'admin_so_advice_delete':     (new OrientationContentController())->adviceDelete(); break;

    // ---------------- M2 · Medical Network (Front Office)
    // Point d'entrée « Prendre rendez-vous » depuis le Front Office M1.
    case 'prendre_rdv':
        if (!UserController::isAuthenticated()) {
            $_SESSION['after_login'] = 'medical_network';
            flash('warning', 'Log in with a member account to book an appointment.');
            redirect('login');
        }
        $rdvTargets = ['user' => 'medical_network', 'professional' => 'professional_appointments', 'admin' => 'admin_appointments'];
        redirect($rdvTargets[$_SESSION['role'] ?? ''] ?? 'home');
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
        (new SmartHealthController())->handle($action);
        break;
    case 'medical_tools':
        if (($_SESSION['role'] ?? '') === 'user') { redirect('my_appointments'); }
        (new MedicalToolsController())->show();
        break;
    case 'medical_location':   (new MedicalToolsController())->saveLocation(); break;
    case 'medical_video':      (new MedicalToolsController())->video();        break;
    case 'medical_chat':       (new MedicalToolsController())->chat();         break;

    // « Professionnels » : annuaire des professionnels validés + carte
    case 'medical_network':
        $professionals = $appointment->getProfessionals();
        $role = $_SESSION['role'] ?? '';
        $locations = Database::getConnexion()->query("SELECT u.id,u.username,u.specialite,u.ville,l.latitude,l.longitude FROM professional_locations l JOIN users u ON u.id=l.professional_id WHERE u.role='professional' AND u.actif=1 AND u.valide=1")->fetchAll(PDO::FETCH_ASSOC);
        include __DIR__ . '/views/frontoffice/medical-network/annuaire.php';
        break;

    case 'professional_details':
        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) { $user->notFound(); break; }
        $professional = $appointment->findProfessional($id);
        if (!$professional) { $user->notFound(); break; }
        include __DIR__ . '/views/frontoffice/medical-network/fiche_pro.php';
        break;

    case 'appointment_booking':
        UserController::requireRole('user');
        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) { $user->notFound(); break; }
        $professional = $appointment->findProfessional($id);
        if (!$professional) { $user->notFound(); break; }
        include __DIR__ . '/views/frontoffice/medical-network/rdv_form.php';
        break;

    case 'appointment_create':  $appointment->createAppointment(); break;

    case 'my_appointments':
        if (($_SESSION['role'] ?? '') === 'user') { (new SmartHealthController())->handle($action); break; }
        $appointments = $appointment->getMyAppointments();
        include __DIR__ . '/views/frontoffice/medical-network/mes_rdv.php';
        break;

    case 'appointment_update':  $appointment->updateAppointment(); break;
    case 'appointment_ics':     $appointment->ics();              break;
    case 'appointment_cancel':  $appointment->cancelAppointment(); break;
    case 'appointment_delete':  $appointment->deleteAppointment(); break;

    case 'professional_appointments':
        $appointments = $appointment->getProfessionalAppointments();
        include __DIR__ . '/views/frontoffice/medical-network/demandes.php';
        break;

    case 'appointment_status':  $appointment->updateAppointmentStatus(); break;

    case 'professional_agenda':
        if (($_SESSION['role'] ?? '') === 'professional') { (new SmartHealthController())->handle($action); break; }
        $appointments = $appointment->getProfessionalAgenda();
        include __DIR__ . '/views/frontoffice/medical-network/agenda.php';
        break;

    case 'voice_status': case 'voice_transcribe':
        require_once __DIR__ . '/controllers/VoiceConsultationController.php';
        (new VoiceConsultationController())->handle($action); break;

    case 'my_consultations':                         $consultation->index(false);  break;
    case 'consultation_new': case 'consultation_edit': $consultation->form(false); break;
    case 'consultation_save':                        $consultation->save(false);   break;
    case 'consultation_delete':                      $consultation->delete(false); break;

    // ---------------- M2 · Medical Network (Back Office)
    case 'admin_appointments':
        $appointments = $appointment->getAdminAppointments();
        include __DIR__ . '/views/backoffice/appointments/list.php';
        break;
    case 'admin_appointment_cancel':  $appointment->adminCancelAppointment(); break;
    case 'admin_appointment_delete':  $appointment->adminDeleteAppointment(); break;

    case 'admin_consultations':                                  $consultation->index(true);  break;
    case 'admin_consultation_new': case 'admin_consultation_edit': $consultation->form(true); break;
    case 'admin_consultation_save':                              $consultation->save(true);   break;
    case 'admin_consultation_delete':                            $consultation->delete(true); break;

    case 'admin_medical_stats': case 'admin_medical_stats_csv':
        require_once __DIR__ . '/controllers/MedicalStatsController.php';
        (new MedicalStatsController())->show($action === 'admin_medical_stats_csv');
        break;

    // ---------------- M3 · Recovery Journey « Mon parcours » (Front Office)
    case 'm3_index':            (new WorldController())->home();       break;   // My world
    case 'm3_lab':              (new RecoveryLabController())->index(); break;  // Recovery Lab (advanced analytics extension)
    case 'm3_lab_simulate':     (new RecoveryLabController())->simulate(); break;
    case 'm3_lab_analyze':      (new RecoveryLabController())->analyze(); break;
    case 'jw_new':              (new WorldController())->create();     break;
    case 'jw_do':               (new WorldController())->act();        break;
    // goals followed with numbers, moods over 90 days, think it through and report: removed, old addresses lead to My world
    case 'm3_tracker': case 'm3_create': case 'm3_edit': case 'm3_show': case 'm3_status': case 'm3_delete': case 'm3_progress_add':
    case 'm3_analytics': case 'm3_assistant': case 'm3_report': case 'm3_export': case 'm3_adopt': case 'm3_reflect':
        redirect('m3_index');
        break;

    // ---------------- M3 · Recovery Journey (Back Office)
    case 'm3_admin':            (new JourneyAdminController())->overview(); break;
    case 'm3_admin_list':       (new GoalController())->adminList();   break;
    case 'm3_admin_delete':     (new GoalController())->adminDelete(); break;
    case 'm3_admin_category':   (new GoalController())->adminChangeCategory(); break;
    case 'm3_admin_export':     (new GoalController())->adminExport(); break;
    case 'm3_admin_templates':  (new GardenController())->adminTemplates(); break;
    case 'm3_admin_template_save':   (new GardenController())->adminTemplateSave(); break;
    case 'm3_admin_template_toggle': (new GardenController())->adminTemplateToggle(); break;
    case 'm3_admin_template_delete': (new GardenController())->adminTemplateDelete(); break;
    case 'm3_admin_ideas':       (new JourneyAdminController())->ideas(); break;
    case 'm3_admin_idea_form':   (new JourneyAdminController())->form(); break;
    case 'm3_admin_idea_toggle': (new JourneyAdminController())->toggle(); break;
    case 'm3_admin_idea_delete': (new JourneyAdminController())->delete(); break;

    // ---------------- M5 · Prevention & Education « Academy » (Front Office)
    case 'academy':             (new LessonController())->catalogue();   break;
    case 'lesson':              (new LessonController())->show();        break;
    case 'lesson_mine':         (new LessonController())->mine();        break;
    case 'lesson_form':         (new LessonController())->form();        break;
    case 'lesson_delete':       (new LessonController())->deleteMine();  break;
    case 'quiz_take':           (new QuizController())->take();          break;
    case 'quiz_result':         (new QuizController())->result();        break;
    case 'quiz_form':           (new QuizController())->form();          break;
    case 'quiz_delete':         (new QuizController())->deleteMine();    break;
    // M5 · new: My learning, finished / saved lessons, myth or fact of the day
    case 'academy_progress':    (new LearningController())->progress();        break;
    case 'lesson_finish':       (new LearningController())->toggleFinished();  break;
    case 'lesson_save':         (new LearningController())->toggleSaved();     break;
    case 'myth_answer':         (new LearningController())->answerMyth();      break;
    case 'admin_myths':         (new LearningController())->adminMyths();      break;
    case 'admin_myth_toggle':   (new LearningController())->adminMythToggle(); break;
    case 'admin_myth_delete':   (new LearningController())->adminMythDelete(); break;
    case 'admin_learning_stats':(new LearningController())->adminStats();      break;

    // ---------------- M5 · Prevention & Education (Back Office)
    case 'admin_lessons':       (new LessonController())->adminList();   break;
    case 'admin_lesson_status': (new LessonController())->adminStatus(); break;
    case 'admin_lesson_form':   (new LessonController())->form(true);    break;
    case 'admin_lesson_delete': (new LessonController())->adminDelete(); break;
    case 'admin_quizzes':       (new QuizController())->adminList();     break;
    case 'admin_quiz_delete':   (new QuizController())->adminDelete();   break;
    case 'admin_quiz_form':     (new QuizController())->form(true);      break;

    // ---------------- M6 · Awareness & Community (Front Office)
    case 'campaigns':               (new CampaignController())->index();        break;
    case 'campaign':                (new CampaignController())->show();         break;
    case 'manage_campaigns':        (new CampaignController())->manage();       break;
    case 'campaign_create':         (new CampaignController())->create();       break;
    case 'campaign_edit':           (new CampaignController())->edit();         break;
    case 'campaign_support':        (new CampaignController())->support();      break;
    case 'events':                  (new EventController())->index();           break;
    case 'event_assistant':         (new EventAssistantController())->handle(); break;
    case 'event':                   (new EventController())->show();            break;
    case 'calendar':                (new EventController())->calendar();        break;
    case 'event_login':             (new EventController())->loginRedirect();   break;
    case 'event_register':          (new EventController())->register();        break;
    case 'event_unregister':        (new EventController())->unregister();      break;
    case 'my_events':               (new EventController())->mine();            break;
    case 'organized':               (new EventController())->organized();       break;
    case 'event_create':            (new EventController())->create();          break;
    case 'event_edit':              (new EventController())->edit();            break;
    case 'event_cancel':            (new EventController())->cancel();          break;
    case 'event_registrants':       (new EventController())->registrants();     break;
    case 'event_export':            (new EventController())->export();          break;
    case 'event_ics':               (new EventController())->ics();             break;

    // ---------------- M6 · Awareness & Community (Back Office)
    case 'admin_campaigns':         (new CampaignController())->adminList();    break;
    case 'admin_campaign_create':   (new CampaignController())->adminCreate();  break;
    case 'admin_campaign_edit':     (new CampaignController())->adminEdit();    break;
    case 'admin_campaign_delete':   (new CampaignController())->adminDelete();  break;
    case 'admin_events':            (new EventController())->adminList();       break;
    case 'admin_event_create':      (new EventController())->adminCreate();     break;
    case 'admin_event_edit':        (new EventController())->adminEdit();       break;
    case 'admin_event_delete':      (new EventController())->adminDelete();     break;
    case 'admin_event_registrants': (new EventController())->adminRegistrants(); break;
    case 'admin_community_stats':   (new EventController())->adminStats();      break;

    // ---- M4 · Emotional & Social Support ----
    case 'support_groups':             (new SupportGroupController())->index();       break;
    case 'support_group':              (new SupportGroupController())->show();        break;
    case 'post_create':                (new PostController())->create();              break;
    case 'post_edit':                  (new PostController())->edit();                break;
    case 'post_delete':                (new PostController())->delete();              break;
    case 'post_report':                (new PostController())->report();              break;
    case 'support_mine':               (new PostController())->mine();                break;
    case 'support_capsules':           (new PostController())->capsules();            break;
    case 'support_futur':              (new PostController())->futur();               break;
    case 'admin_support_groups':       (new SupportGroupController())->adminList();   break;
    case 'admin_support_group_create': (new SupportGroupController())->adminCreate(); break;
    case 'admin_support_group_edit':   (new SupportGroupController())->adminEdit();   break;
    case 'admin_support_group_toggle': (new SupportGroupController())->adminToggle(); break;
    case 'admin_support_group_delete': (new SupportGroupController())->adminDelete(); break;
    case 'admin_support_stats':        (new SupportGroupController())->adminStats();  break;
    case 'admin_support_moderation':   (new PostController())->adminModeration();     break;
    case 'admin_post_decision':        (new PostController())->adminDecision();       break;
    // M4 · new: support space, mood check-in, calm corner, reactions
    case 'support_space':              (new WellbeingController())->space();          break;
    case 'support_mood':               (new WellbeingController())->moodSave();       break;
    case 'support_companion':          (new WellbeingController())->companionSave();  break;
    case 'support_mood_clear':         (new WellbeingController())->moodClear();      break;
    case 'support_calm':               (new WellbeingController())->calm();           break;
    case 'post_react':                 (new WellbeingController())->react();          break;
    case 'admin_wellbeing_stats':      (new WellbeingController())->adminStats();     break;
    // M4 · Feature 1: Mes Mots (AI helps you explain yourself)
    case 'mes_mots':                   (new MesMotsController())->index();            break;
    case 'mes_mots_step':              (new MesMotsController())->step();             break;
    case 'mes_mots_draft':             (new MesMotsController())->draft();            break;
    case 'mes_mots_save':              (new MesMotsController())->save();             break;
    case 'mes_mots_view':              (new MesMotsController())->view();             break;
    case 'mes_mots_download':          (new MesMotsController())->download();         break;
    case 'mes_mots_delete':            (new MesMotsController())->delete();           break;
    // M4 · Feature 2: Les Échos (AI matching)
    case 'echo_match':                 (new EchoController())->match();               break;
    case 'echo_consent':               (new EchoController())->toggleConsent();       break;
    case 'echo_helpful':               (new EchoController())->helpful();             break;
    case 'admin_echoes':               (new EchoController())->adminQueue();          break;
    case 'admin_echo_decision':        (new EchoController())->adminDecision();       break;
    case 'support_guide_chat':         (new SupportGuideController())->chat();        break;

    default:                $user->notFound();
}
