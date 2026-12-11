<?php
// routes/api.php

use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Controllers\AuthController;
use App\Controllers\PublicController;
use App\Controllers\TaxonomyController;
use App\Controllers\DocumentController;
use App\Controllers\ChatController;
use App\Controllers\QuizController;
use App\Controllers\FlashcardController;
use App\Controllers\TaskController;
use App\Controllers\NoteController;
use App\Controllers\SessionController;
use App\Controllers\AnalyticsController;
use App\Controllers\NotificationController;
use App\Controllers\IntegrationController;
use App\Controllers\AdminController;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\RoleMiddleware;

/** @var \App\Core\Router $router */

// 1. Comprehensive System Health Checks
$healthHandler = function (Request $request) {
    $dbOk = false;
    $dbVersion = 'unknown';
    $dbError = null;
    try {
        $dbStatus = Database::queryOne("SELECT VERSION() as version, NOW() as server_time");
        $dbOk = true;
        $dbVersion = $dbStatus['version'] ?? 'unknown';
    } catch (\Throwable $e) {
        $dbOk = false;
        $dbError = $e->getMessage();
    }

    // Check AI Service
    $aiOk = false;
    $aiDetails = ['service' => 'offline', 'vector_store' => 'offline'];
    $aiUrl = getenv('AI_SERVICE_URL') ?: 'http://127.0.0.1:8000';
    $ch = curl_init("{$aiUrl}/internal/v1/health");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT_MS, 1200);
    $aiRes = curl_exec($ch);
    $aiCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($aiCode === 200 && $aiRes) {
        $aiData = json_decode($aiRes, true);
        if (is_array($aiData)) {
            $aiOk = true;
            $aiDetails = $aiData;
        }
    }

    // Check Storage Directory
    $storageDir = __DIR__ . '/../storage';
    $storageOk = is_dir($storageDir) && is_writable($storageDir);

    $allHealthy = ($dbOk && $storageOk);
    $statusCode = $allHealthy ? 200 : 503;

    Response::json($statusCode, [
        'status'         => $allHealthy ? 'healthy' : 'degraded',
        'application'    => [
            'name'       => 'StudyMate AI',
            'status'     => 'running',
            'php_version'=> PHP_VERSION,
            'environment'=> getenv('APP_ENV') ?: 'production',
        ],
        'database'       => [
            'connected'  => $dbOk,
            'engine'     => 'MySQL/MariaDB',
            'version'    => $dbVersion,
            'error'      => $dbError,
        ],
        'ai_service'     => [
            'connected'  => $aiOk,
            'url'        => preg_replace('/:[^@\/]+@/', ':***@', $aiUrl),
            'details'    => $aiDetails,
        ],
        'file_storage'   => [
            'writable'   => $storageOk,
            'driver'     => 'local_disk',
        ],
    ], $allHealthy ? 'Toàn bộ dịch vụ đang hoạt động bình thường.' : 'Một số thành phần hệ thống đang gặp sự cố.');
};

$router->get('/health', $healthHandler);
$router->get('/api/health', $healthHandler);
$router->get('/api/v1/health', $healthHandler);

// 1.2 Dedicated AI Microservice Health
$router->get('/api/ai/health', function (Request $request) {
    $aiUrl = getenv('AI_SERVICE_URL') ?: 'http://127.0.0.1:8000';
    $ch = curl_init("{$aiUrl}/internal/v1/health");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT_MS, 1500);
    $aiRes = curl_exec($ch);
    $aiCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($aiCode === 200 && $aiRes) {
        $data = json_decode($aiRes, true) ?: ['raw' => $aiRes];
        Response::success($data, 'AI Service đang hoạt động tốt.');
    } else {
        Response::json(503, [
            'status'  => 'offline',
            'fallback'=> 'PHP In-Memory / Standalone Fallback Chunker is Active',
        ], 'Không thể kết nối trực tiếp đến Python AI Service.');
    }
});

// 2. Public Routes
$router->post('/api/v1/public/ai-demo', [PublicController::class, 'aiDemo']);
$router->get('/api/v1/majors', [TaxonomyController::class, 'getMajors']);
$router->get('/api/v1/courses', [TaxonomyController::class, 'getCourses']);
$router->get('/api/v1/taxonomy/tree', [TaxonomyController::class, 'getTree']);
$router->get('/api/v1/majors/{major_id}/courses', [TaxonomyController::class, 'getCoursesByMajor']);
$router->get('/api/v1/courses/{course_id}/chapters', [TaxonomyController::class, 'getChaptersByCourse']);

// 3. Authentication Routes
$router->post('/api/v1/auth/register', [AuthController::class, 'register']);
$router->post('/api/v1/auth/login', [AuthController::class, 'login']);
$router->post('/api/v1/auth/logout', [AuthController::class, 'logout']);
$router->post('/api/v1/auth/forgot-password', [AuthController::class, 'forgotPassword']);
$router->post('/api/v1/auth/reset-password', [AuthController::class, 'resetPassword']);
$router->post('/api/v1/auth/google', [AuthController::class, 'googleLogin']);

// 4. Authenticated User Profile
$router->get('/api/v1/auth/me', [AuthController::class, 'me'], [AuthMiddleware::class]);
$router->put('/api/v1/user/profile', [AuthController::class, 'updateProfile'], [AuthMiddleware::class]);

// 5. Knowledge Library
$router->get('/api/v1/documents', [DocumentController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/v1/documents', [DocumentController::class, 'upload'], [AuthMiddleware::class]);
$router->get('/api/v1/documents/{id}', [DocumentController::class, 'show'], [AuthMiddleware::class]);
$router->post('/api/v1/documents/{id}/reprocess', [DocumentController::class, 'reprocess'], [AuthMiddleware::class]);
$router->post('/api/v1/documents/{id}/propose-public', [DocumentController::class, 'proposePublic'], [AuthMiddleware::class]);
$router->delete('/api/v1/documents/{id}', [DocumentController::class, 'delete'], [AuthMiddleware::class]);

// 6. AI Learning Assistant
$router->get('/api/v1/chat/conversations', [ChatController::class, 'getConversations'], [AuthMiddleware::class]);
$router->post('/api/v1/chat/conversations', [ChatController::class, 'createConversation'], [AuthMiddleware::class]);
$router->get('/api/v1/chat/conversations/{id}/messages', [ChatController::class, 'getMessages'], [AuthMiddleware::class]);
$router->post('/api/v1/chat/messages', [ChatController::class, 'sendMessage'], [AuthMiddleware::class]);
$router->delete('/api/v1/chat/conversations/{id}', [ChatController::class, 'deleteConversation'], [AuthMiddleware::class]);

// 7. Smart Quiz & Question Bank
$router->get('/api/v1/quizzes', [QuizController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/v1/quizzes/generate', [QuizController::class, 'generate'], [AuthMiddleware::class]);
$router->post('/api/v1/quizzes/parse-import', [QuizController::class, 'parseImport'], [AuthMiddleware::class]);
$router->post('/api/v1/quizzes/import-save', [QuizController::class, 'importSave'], [AuthMiddleware::class]);
$router->get('/api/v1/quizzes/history/list', [QuizController::class, 'history'], [AuthMiddleware::class]);
$router->get('/api/v1/quizzes/{id}', [QuizController::class, 'show'], [AuthMiddleware::class]);
$router->put('/api/v1/quizzes/{id}', [QuizController::class, 'updateQuiz'], [AuthMiddleware::class]);
$router->post('/api/v1/quizzes/{id}/submit', [QuizController::class, 'submit'], [AuthMiddleware::class]);
$router->delete('/api/v1/quizzes/{id}', [QuizController::class, 'delete'], [AuthMiddleware::class]);

// 8. Flashcards (SM-2 Spaced Repetition)
$router->get('/api/v1/flashcards/sets', [FlashcardController::class, 'getSets'], [AuthMiddleware::class]);
$router->post('/api/v1/flashcards/sets', [FlashcardController::class, 'createSet'], [AuthMiddleware::class]);
$router->post('/api/v1/flashcards/generate-from-doc', [FlashcardController::class, 'generateFromDocument'], [AuthMiddleware::class]);
$router->post('/api/v1/flashcards/from-wrong-answers', [FlashcardController::class, 'createFromWrongAnswers'], [AuthMiddleware::class]);
$router->get('/api/v1/flashcards/sets/{id}', [FlashcardController::class, 'getCards'], [AuthMiddleware::class]);
$router->delete('/api/v1/flashcards/sets/{id}', [FlashcardController::class, 'deleteSet'], [AuthMiddleware::class]);
$router->post('/api/v1/flashcards/sets/{id}/cards', [FlashcardController::class, 'createCard'], [AuthMiddleware::class]);
$router->put('/api/v1/flashcards/{id}', [FlashcardController::class, 'updateCard'], [AuthMiddleware::class]);
$router->delete('/api/v1/flashcards/{id}', [FlashcardController::class, 'deleteCard'], [AuthMiddleware::class]);
$router->post('/api/v1/flashcards/{id}/review', [FlashcardController::class, 'review'], [AuthMiddleware::class]);

// 9. Study Productivity (Tasks, Notes, Sessions)
$router->get('/api/v1/tasks', [TaskController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/v1/tasks', [TaskController::class, 'create'], [AuthMiddleware::class]);
$router->put('/api/v1/tasks/{id}', [TaskController::class, 'update'], [AuthMiddleware::class]);
$router->delete('/api/v1/tasks/{id}', [TaskController::class, 'delete'], [AuthMiddleware::class]);

$router->get('/api/v1/notes', [NoteController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/v1/notes', [NoteController::class, 'create'], [AuthMiddleware::class]);
$router->put('/api/v1/notes/{id}', [NoteController::class, 'update'], [AuthMiddleware::class]);
$router->delete('/api/v1/notes/{id}', [NoteController::class, 'delete'], [AuthMiddleware::class]);

$router->get('/api/v1/sessions', [SessionController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/v1/sessions', [SessionController::class, 'record'], [AuthMiddleware::class]);

// 10. AI Personalization & Analytics (Roadmaps & Reports)
$router->get('/api/v1/analytics/overview', [AnalyticsController::class, 'overview'], [AuthMiddleware::class]);
$router->get('/api/v1/analytics/goals', [AnalyticsController::class, 'getGoals'], [AuthMiddleware::class]);
$router->post('/api/v1/analytics/goals', [AnalyticsController::class, 'createGoal'], [AuthMiddleware::class]);
$router->delete('/api/v1/analytics/goals/{id}', [AnalyticsController::class, 'deleteGoal'], [AuthMiddleware::class]);
$router->put('/api/v1/analytics/milestones/{id}', [AnalyticsController::class, 'updateMilestone'], [AuthMiddleware::class]);

// 11. Integrations & Notifications
$router->get('/api/v1/notifications', [NotificationController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/v1/notifications/{id}/read', [NotificationController::class, 'markRead'], [AuthMiddleware::class]);
$router->post('/api/v1/notifications/read-all', [NotificationController::class, 'markAllRead'], [AuthMiddleware::class]);
$router->get('/api/v1/notifications/preferences', [NotificationController::class, 'getPreferences'], [AuthMiddleware::class]);
$router->put('/api/v1/notifications/preferences', [NotificationController::class, 'updatePreferences'], [AuthMiddleware::class]);

$router->get('/api/v1/integrations/status', [IntegrationController::class, 'getStatus'], [AuthMiddleware::class]);
$router->get('/api/v1/integrations/google/auth-url', [IntegrationController::class, 'getGoogleAuthUrl'], [AuthMiddleware::class]);
$router->get('/api/v1/integrations/google/callback', [IntegrationController::class, 'handleGoogleCallback']);
$router->get('/api/v1/integrations/google/export-ics', [IntegrationController::class, 'exportIcs'], [AuthMiddleware::class]);
$router->post('/api/v1/integrations/google/sync', [IntegrationController::class, 'syncGoogleCalendar'], [AuthMiddleware::class]);
$router->post('/api/v1/integrations/google/disconnect', [IntegrationController::class, 'disconnectGoogleCalendar'], [AuthMiddleware::class]);
$router->get('/api/v1/integrations/telegram/code', [IntegrationController::class, 'getTelegramCode'], [AuthMiddleware::class]);
$router->post('/api/v1/integrations/telegram/verify', [IntegrationController::class, 'verifyTelegram'], [AuthMiddleware::class]);
$router->post('/api/v1/integrations/telegram/disconnect', [IntegrationController::class, 'disconnectTelegram'], [AuthMiddleware::class]);

// 12. Admin Management Portal (Protected by AuthMiddleware and RoleMiddleware)
$router->get('/api/v1/admin/dashboard', [AdminController::class, 'dashboard'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->get('/api/v1/admin/users', [AdminController::class, 'getUsers'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->post('/api/v1/admin/users/{id}/toggle-status', [AdminController::class, 'toggleUserStatus'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->get('/api/v1/admin/documents/pending', [AdminController::class, 'getPendingDocuments'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->post('/api/v1/admin/documents/{id}/approve', [AdminController::class, 'approveDocument'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->post('/api/v1/admin/documents/{id}/reject', [AdminController::class, 'rejectDocument'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->get('/api/v1/admin/ai-usage', [AdminController::class, 'getAiUsageLogs'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->get('/api/v1/admin/logs', [AdminController::class, 'getSystemLogs'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->get('/api/v1/admin/settings', [AdminController::class, 'getSettings'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->put('/api/v1/admin/settings', [AdminController::class, 'updateSettings'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->post('/api/v1/admin/announcements', [AdminController::class, 'sendAnnouncement'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->post('/api/v1/admin/majors', [TaxonomyController::class, 'createMajor'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->post('/api/v1/admin/majors/{id}/toggle', [TaxonomyController::class, 'toggleMajor'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->post('/api/v1/admin/courses', [TaxonomyController::class, 'createCourse'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->post('/api/v1/admin/courses/{id}/toggle', [TaxonomyController::class, 'toggleCourse'], [AuthMiddleware::class, RoleMiddleware::class]);
$router->post('/api/v1/admin/chapters', [TaxonomyController::class, 'createChapter'], [AuthMiddleware::class, RoleMiddleware::class]);
