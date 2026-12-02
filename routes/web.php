<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AdminWebController;

Route::get('/', function () {
    return view('welcome');
});


Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminWebController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminWebController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('/logout', [AdminWebController::class, 'logout']);
        Route::get('/', [AdminWebController::class, 'dashboard']);
        Route::get('/users', [AdminWebController::class, 'users']);
        Route::post('/users/{user}/status', [AdminWebController::class, 'userStatus']);
        Route::post('/users/{user}/role', [AdminWebController::class, 'userRole']);
        Route::post('/users/{user}/unblock', [AdminWebController::class, 'userUnblock']);
        Route::get('/reports', [AdminWebController::class, 'reports']);
        Route::post('/reports/{report}', [AdminWebController::class, 'reportHandle']);
        Route::get('/audit', [AdminWebController::class, 'audit']);
        Route::get('/security', [AdminWebController::class, 'security']);
        Route::post('/security/demo', [AdminWebController::class, 'securityDemo']);

        Route::get('/communities', [\App\Http\Controllers\Web\AdminCommunityWebController::class, 'index']);
        Route::get('/communities/{community}', [\App\Http\Controllers\Web\AdminCommunityWebController::class, 'show']);
        Route::post('/communities/{community}/settings', [\App\Http\Controllers\Web\AdminCommunityWebController::class, 'settings']);
        Route::post('/communities/{community}/members/{userId}/remove', [\App\Http\Controllers\Web\AdminCommunityWebController::class, 'memberRemove']);
        Route::post('/posts/{post}/pin', [\App\Http\Controllers\Web\AdminCommunityWebController::class, 'pin']);
        Route::post('/posts/{post}/status', [\App\Http\Controllers\Web\AdminCommunityWebController::class, 'postStatus']);
        Route::get('/groups', [\App\Http\Controllers\Web\AdminCommunityWebController::class, 'groups']);
        Route::post('/groups/{conversation}/members/{userId}/remove', [\App\Http\Controllers\Web\AdminCommunityWebController::class, 'groupMemberRemove']);
    });
    Route::get('/fields', [\App\Http\Controllers\Web\AdminContentWebController::class, 'fields']);
    Route::post('/fields', [\App\Http\Controllers\Web\AdminContentWebController::class, 'fieldStore']);
    Route::post('/fields/{field}', [\App\Http\Controllers\Web\AdminContentWebController::class, 'fieldUpdate']);
    Route::post('/fields/{field}/toggle', [\App\Http\Controllers\Web\AdminContentWebController::class, 'fieldToggle']);

    Route::get('/roadmaps', [\App\Http\Controllers\Web\AdminContentWebController::class, 'roadmaps']);
    Route::post('/roadmaps', [\App\Http\Controllers\Web\AdminContentWebController::class, 'roadmapStore']);
    Route::get('/roadmaps/{roadmap}', [\App\Http\Controllers\Web\AdminContentWebController::class, 'roadmapShow']);
    Route::post('/roadmaps/{roadmap}', [\App\Http\Controllers\Web\AdminContentWebController::class, 'roadmapUpdate']);
    Route::post('/roadmaps/{roadmap}/delete', [\App\Http\Controllers\Web\AdminContentWebController::class, 'roadmapDestroy']);
    Route::post('/roadmaps/{roadmap}/steps', [\App\Http\Controllers\Web\AdminContentWebController::class, 'stepStore']);
    Route::post('/steps/{step}', [\App\Http\Controllers\Web\AdminContentWebController::class, 'stepUpdate']);
    Route::post('/steps/{step}/delete', [\App\Http\Controllers\Web\AdminContentWebController::class, 'stepDestroy']);

    Route::get('/materials', [\App\Http\Controllers\Web\AdminContentWebController::class, 'materials']);
    Route::get('/materials/create', [\App\Http\Controllers\Web\AdminContentWebController::class, 'materialCreate']);
    Route::post('/materials', [\App\Http\Controllers\Web\AdminContentWebController::class, 'materialStore']);
    Route::get('/materials/{material}/edit', [\App\Http\Controllers\Web\AdminContentWebController::class, 'materialEdit']);
    Route::post('/materials/{material}', [\App\Http\Controllers\Web\AdminContentWebController::class, 'materialUpdate']);
    Route::post('/materials/{material}/visibility', [\App\Http\Controllers\Web\AdminContentWebController::class, 'materialToggle']);
    Route::post('/materials/{material}/delete', [\App\Http\Controllers\Web\AdminContentWebController::class, 'materialDestroy']);
});
