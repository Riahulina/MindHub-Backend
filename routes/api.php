<?php

use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\CommunityController;
use App\Http\Controllers\Api\CommunityPostController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\FieldController;
use App\Http\Controllers\Api\LearningPostController;
use App\Http\Controllers\Api\MaterialController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProgressController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoadmapController;
use App\Http\Controllers\Api\UserFieldController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AiController;

// ---------- Publik (dengan rate limit untuk anti brute force) ----------
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
Route::post('/login/unblock-request', [AuthController::class, 'unblockRequest'])->middleware('throttle:5,60');


// ---------- Harus login (Sanctum) & akun aktif ----------
Route::middleware(['auth:sanctum', 'active'])->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Profile
    Route::get('/profile', [ProfileController::class, 'me']);
    Route::post('/profile', [ProfileController::class, 'update']); // POST agar bisa upload avatar (multipart)
    Route::get('/users/search', [ProfileController::class, 'search'])->middleware('throttle:30,1'); // sebelum {username}
    Route::get('/users/{username}', [ProfileController::class, 'show']);

    // Fields & pilihan bidang
    Route::get('/fields', [FieldController::class, 'index']);
    Route::get('/fields/{field}', [FieldController::class, 'show']);
    Route::get('/my-fields', [UserFieldController::class, 'index']);
    Route::post('/my-fields', [UserFieldController::class, 'store']);
    Route::delete('/my-fields/{field}', [UserFieldController::class, 'destroy']);

    // Class & Roadmap
    Route::get('/roadmaps', [RoadmapController::class, 'index']);
    Route::get('/roadmaps/{roadmap}', [RoadmapController::class, 'show']);
    Route::apiResource('materials', MaterialController::class);
    Route::put('/materials/{material}/progress', [ProgressController::class, 'update']);
    Route::get('/progress/summary', [ProgressController::class, 'summary']);
    Route::get('/progress/history', [ProgressController::class, 'history']);

    // Home (Learning Feed) - Like & Bookmark saja, tanpa komentar
    Route::get('/learning-posts/mine', [LearningPostController::class, 'mine']);
    Route::get('/learning-posts/bookmarks', [LearningPostController::class, 'bookmarks']);
    Route::apiResource('learning-posts', LearningPostController::class);
    Route::post('/learning-posts/{learning_post}/like', [LearningPostController::class, 'toggleLike']);
    Route::post('/learning-posts/{learning_post}/bookmark', [LearningPostController::class, 'toggleBookmark']);

    // Community
    Route::get('/communities', [CommunityController::class, 'index']);
    Route::get('/communities/{community}', [CommunityController::class, 'show']);
    Route::post('/communities/{community}/join', [CommunityController::class, 'join']);
    Route::delete('/communities/{community}/leave', [CommunityController::class, 'leave']);
    Route::get('/communities/{community}/members', [CommunityController::class, 'members']);

    Route::get('/feed', [CommunityPostController::class, 'feed']);
    Route::get('/communities/{community}/posts', [CommunityPostController::class, 'index']);
    Route::post('/communities/{community}/posts', [CommunityPostController::class, 'store']);
    Route::get('/posts/{post}', [CommunityPostController::class, 'show']);
    Route::put('/posts/{post}', [CommunityPostController::class, 'update']);
    Route::delete('/posts/{post}', [CommunityPostController::class, 'destroy']);
    Route::post('/posts/{post}/like', [CommunityPostController::class, 'toggleLike']);

    Route::get('/posts/{post}/comments', [CommentController::class, 'index']);
    Route::post('/posts/{post}/comments', [CommentController::class, 'store']);
    Route::put('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

    // Report
    Route::post('/reports', [ReportController::class, 'store']);
    Route::get('/reports/mine', [ReportController::class, 'mine']);

    // Personal Chat
    Route::get('/conversations', [ConversationController::class, 'index']);
    Route::post('/conversations/direct', [ConversationController::class, 'storeDirect']);
    Route::get('/conversations/{conversation}', [ConversationController::class, 'show']);
    Route::get('/conversations/{conversation}/messages', [MessageController::class, 'index']);
    Route::post('/conversations/{conversation}/messages', [MessageController::class, 'store'])->middleware('throttle:60,1');
    Route::post('/conversations/{conversation}/read', [MessageController::class, 'markRead']);
    Route::get('/messages/{message}/attachments/{attachment}', [MessageController::class, 'downloadAttachment']);
    Route::delete('/messages/{message}', [MessageController::class, 'destroy']);
    Route::post('/messages/{message}/attachments/{attachment}/received', [MessageController::class, 'attachmentReceived']);

    // ---------- Admin (RBAC dicek di server) ----------
    Route::prefix('admin')->middleware('admin')->group(function () {
        Route::get('/users', [Admin\UserController::class, 'index']);
        Route::patch('/users/{user}/status', [Admin\UserController::class, 'updateStatus']);
        Route::patch('/users/{user}/role', [Admin\UserController::class, 'updateRole']);

        Route::get('/reports', [Admin\ReportController::class, 'index']);
        Route::patch('/reports/{report}', [Admin\ReportController::class, 'update']);

        Route::apiResource('fields', Admin\FieldController::class)->except('show');

        Route::apiResource('roadmaps', Admin\RoadmapController::class)->except('show');
        Route::post('/roadmaps/{roadmap}/steps', [Admin\RoadmapController::class, 'storeStep']);
        Route::put('/roadmap-steps/{step}', [Admin\RoadmapController::class, 'updateStep']);
        Route::delete('/roadmap-steps/{step}', [Admin\RoadmapController::class, 'destroyStep']);

        Route::get('/materials/pending', [Admin\MaterialModerationController::class, 'pending']);
        Route::patch('/materials/{material}', [Admin\MaterialModerationController::class, 'update']);

        Route::patch('/communities/{community}', [Admin\CommunityController::class, 'update']);
        Route::patch('/communities/{community}/members/{userId}', [Admin\CommunityController::class, 'updateMember']);
        Route::get('/login-blocks', [Admin\LoginBlockController::class, 'index']);
        Route::patch('/users/{user}/unblock', [Admin\LoginBlockController::class, 'unblock']);
    });

    Route::get('/ai/conversations', [AiController::class, 'index']);
    Route::post('/ai/conversations', [AiController::class, 'store']);
    Route::get('/ai/conversations/{aiConversation}', [AiController::class, 'show']);
    Route::post('/ai/conversations/{aiConversation}/messages', [AiController::class, 'send'])->middleware('throttle:20,1');
    Route::delete('/ai/conversations/{aiConversation}', [AiController::class, 'destroy']);

    Route::prefix('vault')->group(function () {
        Route::get('/settings', [\App\Http\Controllers\Api\VaultController::class, 'settings']);
        Route::post('/unlock', [\App\Http\Controllers\Api\VaultController::class, 'unlock']);
        Route::post('/lock', [\App\Http\Controllers\Api\VaultController::class, 'lock']);
        Route::post('/biometric/enable', [\App\Http\Controllers\Api\VaultController::class, 'enableBiometric']);
        Route::post('/biometric/disable', [\App\Http\Controllers\Api\VaultController::class, 'disableBiometric']);
        Route::get('/files', [\App\Http\Controllers\Api\VaultController::class, 'index']);
        Route::post('/files', [\App\Http\Controllers\Api\VaultController::class, 'store']);
        Route::get('/files/{id}', [\App\Http\Controllers\Api\VaultController::class, 'download']);
        Route::delete('/files/{id}', [\App\Http\Controllers\Api\VaultController::class, 'destroy']);
        Route::get('/notes', [\App\Http\Controllers\Api\VaultNoteController::class, 'index']);
        Route::post('/notes', [\App\Http\Controllers\Api\VaultNoteController::class, 'store']);
        Route::get('/notes/{id}', [\App\Http\Controllers\Api\VaultNoteController::class, 'show']);
        Route::put('/notes/{id}', [\App\Http\Controllers\Api\VaultNoteController::class, 'update']);
        Route::delete('/notes/{id}', [\App\Http\Controllers\Api\VaultNoteController::class, 'destroy']);
    });
    Route::get('/notifications', [\App\Http\Controllers\Api\NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [\App\Http\Controllers\Api\NotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [\App\Http\Controllers\Api\NotificationController::class, 'readAll']);
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\Api\NotificationController::class, 'markRead']);
    Route::get('/chat/unread', [\App\Http\Controllers\Api\ChatUnreadController::class, 'index']);
    Route::get('/realtime/config', [\App\Http\Controllers\Api\RealtimeConfigController::class, 'show']);
    Route::post('/devices', [\App\Http\Controllers\Api\DeviceController::class, 'store']);
    Route::delete('/devices', [\App\Http\Controllers\Api\DeviceController::class, 'destroy']);
    Route::post('/realtime/auth', [\App\Http\Controllers\Api\RealtimeAuthController::class, 'auth'])->middleware('throttle:30,1');
    Route::post('/communities/{community}/settings', [\App\Http\Controllers\Api\CommunityController::class, 'settings']);
    Route::post('/posts/{post}/pin', [\App\Http\Controllers\Api\CommunityPostController::class, 'pin']);
    Route::delete('/posts/{post}/pin', [\App\Http\Controllers\Api\CommunityPostController::class, 'unpin']);
    Route::post('/groups', [\App\Http\Controllers\Api\GroupController::class, 'store']);
    Route::post('/conversations/{conversation}/group', [\App\Http\Controllers\Api\GroupController::class, 'update']);
    Route::post('/conversations/{conversation}/members', [\App\Http\Controllers\Api\GroupController::class, 'addMembers']);
    Route::delete('/conversations/{conversation}/members/{userId}', [\App\Http\Controllers\Api\GroupController::class, 'removeMember']);
    Route::post('/conversations/{conversation}/members/{userId}/role', [\App\Http\Controllers\Api\GroupController::class, 'setRole']);
    Route::post('/conversations/{conversation}/leave', [\App\Http\Controllers\Api\GroupController::class, 'leave']);
    Route::post('/conversations/{conversation}/mute', [\App\Http\Controllers\Api\GroupController::class, 'mute']);
    Route::post('/communities/{community}/group/join', [\App\Http\Controllers\Api\GroupController::class, 'joinCommunityGroup']);
    Route::get('/admin/groups', [\App\Http\Controllers\Api\GroupController::class, 'adminIndex']);
    Route::prefix('portfolio')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\PortfolioController::class, 'index']);
        Route::get('/recommendations', [\App\Http\Controllers\Api\PortfolioController::class, 'recommendations']);
        Route::get('/badges', [\App\Http\Controllers\Api\PortfolioController::class, 'badges']);
        Route::post('/entries', [\App\Http\Controllers\Api\PortfolioController::class, 'store']);
        Route::patch('/entries/{id}', [\App\Http\Controllers\Api\PortfolioController::class, 'update']);
        Route::delete('/entries/{id}', [\App\Http\Controllers\Api\PortfolioController::class, 'destroy']);
    });
    Route::prefix('account')->group(function () {
        Route::post('/password', [\App\Http\Controllers\Api\AccountSecurityController::class, 'changePassword'])->middleware('throttle:5,1');
        Route::get('/sessions', [\App\Http\Controllers\Api\AccountSecurityController::class, 'sessions']);
        Route::post('/sessions/revoke-others', [\App\Http\Controllers\Api\AccountSecurityController::class, 'revokeOtherSessions']);
        Route::delete('/sessions/{id}', [\App\Http\Controllers\Api\AccountSecurityController::class, 'revoke']);
    });
    Route::get('/notifications', [\App\Http\Controllers\Api\NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [\App\Http\Controllers\Api\NotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [\App\Http\Controllers\Api\NotificationController::class, 'readAll']);
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\Api\NotificationController::class, 'markRead']);
});
