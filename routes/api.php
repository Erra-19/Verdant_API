<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\BoardController;
use App\Http\Controllers\Api\CharacterController;
use App\Http\Controllers\Api\GuildController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PartyController;
use App\Http\Controllers\Api\QuestController;
use Illuminate\Support\Facades\Route;

// Auth
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login',    [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout',       [AuthController::class, 'logout']);
        Route::get('me',            [AuthController::class, 'me']);
        Route::patch('profile',          [AuthController::class, 'updateProfile']);
        Route::post('change-password',   [AuthController::class, 'changePassword']);
        Route::delete('account',         [AuthController::class, 'deleteAccount']);
        Route::post('data-export',  [AuthController::class, 'dataExport']);
        Route::get('search-users',  [AuthController::class, 'searchUsers']);
    });
});

Route::middleware('auth:sanctum')->group(function () {

    // Quests
    Route::prefix('quests')->group(function () {
        Route::get('/',                                     [QuestController::class, 'index']);
        Route::post('/',                                    [QuestController::class, 'store']);
        Route::get('history',                               [QuestController::class, 'history']);
        Route::get('{quest}',                               [QuestController::class, 'show']);
        Route::patch('{quest}',                             [QuestController::class, 'update']);
        Route::delete('{quest}',                            [QuestController::class, 'destroy']);
        Route::post('{quest}/start',                        [QuestController::class, 'start']);
        Route::post('{quest}/abandon',                      [QuestController::class, 'abandon']);
        Route::post('{quest}/complete',                     [QuestController::class, 'complete']);
        Route::get('{quest}/assignment',                    [QuestController::class, 'myAssignment']);
        Route::patch('{quest}/subtasks/{subtask}',          [QuestController::class, 'toggleSubtask']);
    });

    // Assignments & Tracking
    Route::prefix('assignments/{assignment}')->group(function () {
        Route::get('/',         [AssignmentController::class, 'show']);
        Route::post('logs',     [AssignmentController::class, 'storeLogs']);
        Route::get('logs',      [AssignmentController::class, 'getLogs']);
        Route::get('summary',   [AssignmentController::class, 'getSummary']);
        Route::post('proofs',   [AssignmentController::class, 'storeProof']);
    });

    // Guild Board
    Route::prefix('board')->group(function () {
        Route::get('/',                     [BoardController::class, 'index']);
        Route::get('guild-quests',          [BoardController::class, 'guildQuests']);
        Route::get('posted',                [BoardController::class, 'posted']);
        Route::get('taken',                 [BoardController::class, 'taken']);
        Route::get('new-count',             [BoardController::class, 'newCount']);
        Route::get('{quest}',               [BoardController::class, 'show']);
        Route::post('{quest}/accept',       [BoardController::class, 'accept']);
        Route::get('{quest}/review',        [BoardController::class, 'review']);
        Route::post('{quest}/approve',      [BoardController::class, 'approve']);
        Route::post('{quest}/reject',       [BoardController::class, 'reject']);
        Route::post('{quest}/ignore',       [BoardController::class, 'ignore']);
        Route::get('{quest}/completion',    [BoardController::class, 'completion']);
    });

    // Notifications
    Route::prefix('notifications')->group(function () {
        Route::get('/',             [NotificationController::class, 'feed']);
        Route::get('unread-count',  [NotificationController::class, 'unreadCount']);
        Route::post('read',         [NotificationController::class, 'markRead']);
    });

    // Parties
    Route::prefix('parties')->group(function () {
        Route::get('/', [PartyController::class, 'index']);
        Route::post('/', [PartyController::class, 'store']);
        Route::get('invites', [PartyController::class, 'invites']);
        Route::get('{party}',                               [PartyController::class, 'show']);
        Route::patch('{party}',                             [PartyController::class, 'update']);
        Route::delete('{party}',                            [PartyController::class, 'destroy']);
        Route::post('{party}/invite',                       [PartyController::class, 'invite']);
        Route::post('{party}/accept',                       [PartyController::class, 'acceptInvite']);
        Route::post('{party}/decline',                      [PartyController::class, 'declineInvite']);
        Route::delete('{party}/members/{user}',             [PartyController::class, 'kick']);
        Route::post('{party}/leave',                        [PartyController::class, 'leave']);
        Route::post('{party}/transfer',                     [PartyController::class, 'transferLeadership']);
        Route::post('{party}/quests',                       [PartyController::class, 'assignQuest']);
        Route::get('{party}/quests',                        [PartyController::class, 'quests']);
    });

    // Character
    Route::prefix('character')->group(function () {
        Route::get('/',             [CharacterController::class, 'index']);
        Route::get('stats',         [CharacterController::class, 'stats']);
        Route::get('achievements',  [CharacterController::class, 'achievements']);
        Route::get('xp-history',    [CharacterController::class, 'xpHistory']);
        Route::get('streak',        [CharacterController::class, 'streak']);
    });

    // Guild Master (Admin)
    Route::middleware('role:admin')->prefix('guild')->group(function () {
        Route::get('users',                     [GuildController::class, 'users']);
        Route::patch('users/{user}/xp',         [GuildController::class, 'updateXp']);
        Route::patch('users/{user}/ban',        [GuildController::class, 'ban']);
        Route::delete('quests/{quest}',         [GuildController::class, 'removeQuest']);
        Route::get('treasury',                  [GuildController::class, 'treasury']);
        Route::get('config',                    [GuildController::class, 'config']);
    });

});
