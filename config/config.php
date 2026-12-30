<?php

// General settings of the site
const APP_NAME  = 'Khotwa';
// Settings of this computer only (config/local.php, never shared): see local.example.php
$local = is_file(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];
// Development mode: asked for in local.php AND opened from this computer. Online it stays off.
$fromHere = PHP_SAPI === 'cli' || (in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && empty($_SERVER['HTTP_X_FORWARDED_FOR']));
define('APP_DEBUG', !empty($local['debug']) && $fromHere);
// Address used in e-mails. Never taken from the visitor's request, which can be forged.
define('BASE_URL', rtrim($local['base_url'] ?? '', '/') ?: 'http://localhost' . str_replace('%2F', '/', rawurlencode(rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\.'))));
date_default_timezone_set('Africa/Tunis');

// Database connection
include_once __DIR__ . '/database.php';

// Smart Orientation settings (categories, dimensions...)
include_once __DIR__ . '/orientation.php';

// Models (they talk to the database)
include_once __DIR__ . '/../models/UserModel.php';
include_once __DIR__ . '/../models/QuestionModel.php';
include_once __DIR__ . '/../models/AssessmentModel.php';
// M2 · Medical Network (rendez-vous, consultations, outils)
include_once __DIR__ . '/../models/AppointmentModel.php';
include_once __DIR__ . '/../models/ConsultationModel.php';
include_once __DIR__ . '/../models/SmartHealthModel.php';
// M3 · Recovery Journey (Mon parcours)
include_once __DIR__ . '/../models/GoalModel.php';
// M5 · Prevention & Education (Academy)
include_once __DIR__ . '/../models/LessonModel.php';
include_once __DIR__ . '/../models/QuizModel.php';
// M6 · Awareness & Community (campagnes + événements)
include_once __DIR__ . '/helpers_community.php';
include_once __DIR__ . '/../models/CampaignModel.php';
include_once __DIR__ . '/../models/EventModel.php';

// Small library to make PDF files
include_once __DIR__ . '/../lib/SimplePdf.php';

// Smart Orientation tools
// OrientationBase must be first because the controllers use it
include_once __DIR__ . '/../controllers/orientation/OrientationBase.php';
include_once __DIR__ . '/../controllers/orientation/OrientationConfig.php';
include_once __DIR__ . '/../controllers/orientation/ScoringEngine.php';
include_once __DIR__ . '/../controllers/orientation/AdaptiveEngine.php';
include_once __DIR__ . '/../controllers/orientation/PatternEngine.php';
include_once __DIR__ . '/../controllers/orientation/EarlyWarningEngine.php';
include_once __DIR__ . '/../controllers/orientation/RecommendationEngine.php';
include_once __DIR__ . '/../controllers/orientation/EvolutionTracker.php';
include_once __DIR__ . '/../controllers/orientation/ReportBuilder.php';

// Controllers (they handle the pages)
include_once __DIR__ . '/../controllers/UserController.php';
include_once __DIR__ . '/../controllers/ContactController.php';
include_once __DIR__ . '/../controllers/RatingController.php';
include_once __DIR__ . '/../controllers/AssessmentController.php';
include_once __DIR__ . '/../controllers/TalkController.php';
include_once __DIR__ . '/../controllers/CompanionController.php';
include_once __DIR__ . '/../controllers/IntelligenceController.php';
include_once __DIR__ . '/../controllers/QuestionController.php';
include_once __DIR__ . '/../controllers/OrientationAdminController.php';
include_once __DIR__ . '/../controllers/OrientationContentController.php';
// M2 · Medical Network controllers
include_once __DIR__ . '/../controllers/AppointmentController.php';
include_once __DIR__ . '/../controllers/ConsultationController.php';
include_once __DIR__ . '/../controllers/MedicalToolsController.php';
include_once __DIR__ . '/../controllers/SmartHealthController.php';
// M3 · Recovery Journey controllers
include_once __DIR__ . '/../controllers/GoalController.php';
include_once __DIR__ . '/../controllers/WorldController.php';
include_once __DIR__ . '/../controllers/GardenController.php';
include_once __DIR__ . '/../controllers/JourneyAdminController.php';
include_once __DIR__ . '/../controllers/RecoveryLabController.php';
// M5 · Prevention & Education controllers
include_once __DIR__ . '/../controllers/LessonController.php';
// M6 · Awareness & Community controllers
include_once __DIR__ . '/../controllers/CampaignController.php';
include_once __DIR__ . '/../controllers/EventController.php';
include_once __DIR__ . '/../controllers/EventAssistantController.php';
include_once __DIR__ . '/../controllers/QuizController.php';
include_once __DIR__ . '/../controllers/LearningController.php';
// M4 · Emotional & Social Support (groupes de soutien, posts, Mes Mots, Les Échos)
include_once __DIR__ . '/../models/SupportGroupModel.php';
include_once __DIR__ . '/../models/PostModel.php';
include_once __DIR__ . '/../models/SupportLetterModel.php';
include_once __DIR__ . '/../models/EchoModel.php';
include_once __DIR__ . '/../services/SupportSafetyService.php';
include_once __DIR__ . '/../services/AiClient.php';
include_once __DIR__ . '/../controllers/SupportGroupController.php';
include_once __DIR__ . '/../controllers/WellbeingController.php';
include_once __DIR__ . '/../controllers/PostController.php';
include_once __DIR__ . '/../controllers/MesMotsController.php';
include_once __DIR__ . '/../controllers/EchoController.php';
include_once __DIR__ . '/../controllers/SupportGuideController.php';
