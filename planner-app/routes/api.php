<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PlannerController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\BoardController;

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

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::patch('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/planner', [PlannerController::class, 'index']);
    Route::post('/tasks', [PlannerController::class, 'storeTask']);
    Route::post('/events', [PlannerController::class, 'storeEvent']);
    Route::post('/tasks/{taskId}/subtasks', [PlannerController::class, 'storeSubtask']);
    Route::patch('/subtasks/{subtaskId}/status', [PlannerController::class, 'updateSubtaskStatus']);
    Route::patch('/tasks/{taskId}/status', [PlannerController::class, 'updateTaskStatus']);
    Route::post('/planner/preview', [PlannerController::class, 'previewPlan']);
    Route::post('/planner/save', [PlannerController::class, 'savePlan']);
    Route::get('/groups', [GroupController::class, 'index']);
    Route::post('/groups', [GroupController::class, 'store']);
    Route::post('/groups/{groupId}/members', [GroupController::class, 'addMember']);
    Route::get('/boards', [BoardController::class, 'index']);
    Route::post('/boards', [BoardController::class, 'store']);
    Route::post('/boards/{boardId}/tasks/{taskId}', [BoardController::class, 'attachTask']);
    Route::patch('/boards/{boardId}/tasks/{taskId}', [BoardController::class, 'moveTask']);
    Route::delete('/boards/{boardId}', [BoardController::class, 'destroy']);
});
