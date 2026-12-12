<?php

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
Route::group([], function () {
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
        // Broadcasting changes the whole fleet, so these routes need an
        // authenticated session (the dashboard is behind the same guard).
        Route::middleware('auth')->group(function () {
            Route::post('/commands/broadcast', [App\Http\Controllers\Api\CommandController::class, 'broadcast'])->name('api.c2.commands.broadcast');
            Route::post('/commands/broadcast/preview', [App\Http\Controllers\Api\CommandController::class, 'preview'])->name('api.c2.commands.broadcast.preview');
            Route::get('/commands/broadcasts/{broadcastId}', [App\Http\Controllers\Api\CommandController::class, 'broadcastSummary'])->name('api.c2.commands.broadcasts.show');
            Route::post('/commands/broadcasts/{broadcastId}/cancel', [App\Http\Controllers\Api\CommandController::class, 'cancelBroadcast'])->name('api.c2.commands.broadcasts.cancel');

            // Targeting assets: tags, saved groups, command templates.
            Route::post('/agents/{uuid}/tags', [App\Http\Controllers\Api\AgentController::class, 'syncTags'])->name('api.c2.agents.tags');

            Route::get('/target-groups', [App\Http\Controllers\Api\TargetGroupController::class, 'index'])->name('api.c2.target-groups.index');
            Route::post('/target-groups', [App\Http\Controllers\Api\TargetGroupController::class, 'store'])->name('api.c2.target-groups.store');
            Route::delete('/target-groups/{id}', [App\Http\Controllers\Api\TargetGroupController::class, 'destroy'])->name('api.c2.target-groups.destroy');

            Route::get('/command-templates', [App\Http\Controllers\Api\CommandTemplateController::class, 'index'])->name('api.c2.command-templates.index');
            Route::post('/command-templates', [App\Http\Controllers\Api\CommandTemplateController::class, 'store'])->name('api.c2.command-templates.store');
            Route::delete('/command-templates/{id}', [App\Http\Controllers\Api\CommandTemplateController::class, 'destroy'])->name('api.c2.command-templates.destroy');

            Route::get('/scheduled-broadcasts', [App\Http\Controllers\Api\ScheduledBroadcastController::class, 'index'])->name('api.c2.scheduled-broadcasts.index');
            Route::post('/scheduled-broadcasts', [App\Http\Controllers\Api\ScheduledBroadcastController::class, 'store'])->name('api.c2.scheduled-broadcasts.store');
            Route::patch('/scheduled-broadcasts/{id}', [App\Http\Controllers\Api\ScheduledBroadcastController::class, 'update'])->name('api.c2.scheduled-broadcasts.update');
            Route::delete('/scheduled-broadcasts/{id}', [App\Http\Controllers\Api\ScheduledBroadcastController::class, 'destroy'])->name('api.c2.scheduled-broadcasts.destroy');
        });
        Route::get('/commands/recent', [App\Http\Controllers\Api\CommandController::class, 'recent'])->name('api.c2.commands.recent');
        Route::get('/commands/{id}', [App\Http\Controllers\Api\CommandController::class, 'show'])->name('api.c2.commands.show');
        Route::get('/commands/{id}/status', [App\Http\Controllers\Api\CommandController::class, 'status'])->name('api.c2.commands.status');
        Route::get('/agents/{uuid}/commands', [App\Http\Controllers\Api\CommandController::class, 'agentCommands'])->name('api.c2.agents.commands');

        // File transfer (temporarily no auth for debugging)
        Route::post('/files/upload', [App\Http\Controllers\Api\FileController::class, 'upload'])->name('api.c2.files.upload');
        Route::get('/files/download/{uuid}', [App\Http\Controllers\Api\FileController::class, 'download'])->name('api.c2.files.download');
        Route::post('/agents/{uuid}/files/upload', [App\Http\Controllers\Api\FileController::class, 'agentUpload'])->name('api.c2.agents.files.upload');
    });
});
