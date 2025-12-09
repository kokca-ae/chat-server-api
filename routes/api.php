<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/users/add', [UserController::class, 'add']);

Route::post('/chats/add', [ChatController::class, 'add']);
Route::post('/chats/get', [ChatController::class, 'get']);

Route::post('/messages/add', [MessageController::class, 'add']);
Route::post('/messages/get', [MessageController::class, 'get']);
