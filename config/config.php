<?php

// General settings of the site
const APP_NAME  = 'Khotwa';
const APP_DEBUG = true;
const BASE_URL = 'http://localhost/khotwa-new';
date_default_timezone_set('Africa/Tunis');

// Database connection
include_once __DIR__ . '/database.php';

// Smart Orientation settings (categories, dimensions...)
include_once __DIR__ . '/orientation.php';

// Models (they talk to the database)
include_once __DIR__ . '/../models/UserModel.php';
include_once __DIR__ . '/../models/QuestionModel.php';
include_once __DIR__ . '/../models/AssessmentModel.php';
// M5 · Prevention & Education (Academy)
include_once __DIR__ . '/../models/LessonModel.php';
include_once __DIR__ . '/../models/QuizModel.php';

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
include_once __DIR__ . '/../controllers/AssessmentController.php';
include_once __DIR__ . '/../controllers/QuestionController.php';
include_once __DIR__ . '/../controllers/OrientationAdminController.php';
// M5 · Prevention & Education controllers
include_once __DIR__ . '/../controllers/LessonController.php';
include_once __DIR__ . '/../controllers/QuizController.php';
include_once __DIR__ . '/../controllers/LearningController.php';
