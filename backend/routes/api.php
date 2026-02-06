<?php

use App\Constants\RouteConstants;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommandController;
use App\Http\Controllers\ErrorController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// v1 routes
Route::middleware('throttle:api')->group(function () {

    Route::group(['prefix' => 'v1', 'namespace' => 'App\Http\Controllers'], function () {
        Route::controller(AuthController::class)->group(function () {
            Route::post(RouteConstants::REGISTER, 'register')->name('auth.register');
            Route::post(RouteConstants::LOGIN, 'login')->name('auth.login');

            Route::post(RouteConstants::LOGOUT, 'logout')->name('auth.logout')->middleware('auth:sanctum');
            Route::post(RouteConstants::LOGOUT_ALL_SESSIONS, 'logoutAllSessions')->name('auth.logoutAll')->middleware('auth:sanctum');
            Route::post(RouteConstants::FORGOT_PASSWORD, 'sendResetCode')->name('auth.sendResetCode');
            Route::post(RouteConstants::RESET_PASSWORD, 'resetPassword')->name('auth.resetPassword');

            Route::post(RouteConstants::VERIFY_EMAIL, 'sendEmailVerificationCode')->name('auth.sendEmailVerificationCode')->middleware('auth:sanctum');
            Route::post(RouteConstants::VERIFY_EMAIL_CONFIRM, 'verifyEmail')->name('auth.verifyEmail')->middleware('auth:sanctum');

            Route::post(RouteConstants::VERIFY_PHONE, 'sendPhoneVerificationCode')->name('auth.sendPhoneVerificationCode')->middleware('auth:sanctum');
            Route::post(RouteConstants::VERIFY_PHONE_CONFIRM, 'verifyPhone')->name('auth.verifyPhone')->middleware('auth:sanctum');
        });

        Route::controller(UserController::class)->group(function () {
            Route::get(RouteConstants::USERS, 'index')->name('users.index')->middleware('auth:sanctum');
            Route::get(RouteConstants::USERS_ME, 'me')->name('users.me')->middleware('auth:sanctum');
            Route::get(RouteConstants::USERS_EXPORT, 'export')->name('users.export')->middleware('auth:sanctum');

            Route::get(RouteConstants::USERS_ADMIN_CHECK, 'is_admin')->name('users.adminCheck')->middleware('auth:sanctum');
            Route::get(RouteConstants::USERS_DETAIL, 'show')->name('users.show')->middleware('auth:sanctum');

            Route::post(RouteConstants::USERS_CREATE, 'store')->name('users.store')->middleware('auth:sanctum');
            Route::put(RouteConstants::USERS_UPDATE, 'update')->name('users.update')->middleware('auth:sanctum');
            Route::patch(RouteConstants::USERS_PATCH, 'patch')->name('users.patch')->middleware('auth:sanctum');
            Route::delete(RouteConstants::USERS_DESTROY, 'destroy')->name('users.destroy')->middleware('auth:sanctum');

            Route::post(RouteConstants::USERS_AVATAR, 'updateAvatar')->name('users.avatar')->middleware('auth:sanctum');
            Route::post(RouteConstants::USERS_DISABLE, 'disableUser')->name('users.disable')->middleware('auth:sanctum');
            Route::post(RouteConstants::USERS_ENABLE, 'enableUser')->name('users.enable')->middleware('auth:sanctum');

            Route::post(RouteConstants::USERS_BULK, 'bulkUsers')->name('users.bulk')->middleware('auth:sanctum');
        });

        Route::controller(ErrorController::class)->group(function () {
            Route::get(RouteConstants::ERRORS, 'index')->name('errors.index')->middleware('auth:sanctum');
            Route::get(RouteConstants::ERROR_DETAIL, 'show')->name('errors.show')->middleware('auth:sanctum');

            Route::post(RouteConstants::ERROR_CREATE, 'store')->name('errors.store')->middleware('auth:sanctum');
            Route::put(RouteConstants::ERROR_UPDATE, 'update')->name('errors.update')->middleware('auth:sanctum');
            Route::delete(RouteConstants::ERROR_DELETE, 'destroy')->name('errors.destroy')->middleware('auth:sanctum');
        });

        Route::controller(PostController::class)->group(function () {
            Route::get(RouteConstants::POSTS, 'index')->name('posts.index');
            Route::get(RouteConstants::POST_DETAIL, 'show')->name('posts.show');

            Route::post(RouteConstants::POST_CREATE, 'store')->name('posts.store')->middleware('auth:sanctum');
            Route::put(RouteConstants::POST_UPADTE, 'update')->name('posts.update')->middleware('auth:sanctum');
            Route::patch(RouteConstants::POST_PATCH, 'patch')->name('posts.patch')->middleware('auth:sanctum');
            Route::delete(RouteConstants::POST_DELETE, 'destroy')->name('posts.destroy')->middleware('auth:sanctum');
        });

        Route::controller(AgentController::class)->group(function () {
            Route::post(RouteConstants::AGENT_REGISTER, 'register')->name('agent.register');
            Route::post(RouteConstants::AGENT_CHECKIN, 'checkin')->name('agent.checkin');
            Route::get(RouteConstants::AGENT_LIST, 'index')->name('agent.index')->middleware('auth:sanctum');
            Route::get(RouteConstants::AGENT_DETAIL, 'show')->name('agent.show')->middleware('auth:sanctum');
            Route::put(RouteConstants::AGENT_UPDATE, 'update')->name('agent.update')->middleware('auth:sanctum');
            Route::delete(RouteConstants::AGENT_DELETE, 'destroy')->name('agent.destroy')->middleware('auth:sanctum');

            Route::get(RouteConstants::AGENT_METADATA_GET, 'getMetadata')->name('agent.metadata.get')->middleware('auth:sanctum');
            Route::post(RouteConstants::AGENT_METADATA_SET, 'setMetadata')->name('agent.metadata.set')->middleware('auth:sanctum');

            Route::get(RouteConstants::AGENT_HEARTBEAT_GET, 'heartbeats')->name('agent.heartbeats')->middleware('auth:sanctum');
        });

        Route::controller(CommandController::class)->group(function () {
            Route::post(RouteConstants::COMMAND_SEND, 'send')->name('commands.send');
            Route::post(RouteConstants::COMMAND_RESULT, 'result')->name('commands.result');
            Route::get(RouteConstants::COMMAND_HISTORY, 'history')->name('commands.history')->middleware('auth:sanctum');
            Route::get(RouteConstants::COMMAND_SHOW, 'status')->name('commands.show')->middleware('auth:sanctum');
        });
    });

    // C2 Agent API Routes
    Route::prefix('c2')->group(function () {
        // Agent registration and heartbeat (no auth required for agent operations)
        Route::post('/agents/register', [App\Http\Controllers\Api\AgentController::class, 'register'])->name('api.c2.agents.register');
        Route::post('/agents/{uuid}/heartbeat', [App\Http\Controllers\Api\AgentController::class, 'heartbeat'])->name('api.c2.agents.heartbeat');
        Route::post('/agents/{uuid}/commands/{commandId}/result', [App\Http\Controllers\Api\AgentController::class, 'submitResult'])->name('api.c2.agents.result');

        // Admin endpoints (temporarily no auth for debugging)
        // Agent management
        Route::get('/agents', [App\Http\Controllers\Api\AgentController::class, 'index'])->name('api.c2.agents.index');
        Route::post('/agents/create', [App\Http\Controllers\Api\AgentController::class, 'create'])->name('api.c2.agents.create');
        Route::get('/agents/{uuid}', [App\Http\Controllers\Api\AgentController::class, 'show'])->name('api.c2.agents.show');
        Route::delete('/agents/{uuid}', [App\Http\Controllers\Api\AgentController::class, 'destroy'])->name('api.c2.agents.destroy');

        // Command management
        Route::post('/commands/execute', [App\Http\Controllers\Api\CommandController::class, 'execute'])->name('api.c2.commands.execute');
        Route::get('/commands/{id}', [App\Http\Controllers\Api\CommandController::class, 'show'])->name('api.c2.commands.show');
        Route::get('/commands/{id}/status', [App\Http\Controllers\Api\CommandController::class, 'status'])->name('api.c2.commands.status');
        Route::get('/commands/recent', [App\Http\Controllers\Api\CommandController::class, 'recent'])->name('api.c2.commands.recent');
        Route::get('/agents/{uuid}/commands', [App\Http\Controllers\Api\CommandController::class, 'agentCommands'])->name('api.c2.agents.commands');
    });
});
