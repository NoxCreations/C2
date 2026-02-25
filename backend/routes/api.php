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
