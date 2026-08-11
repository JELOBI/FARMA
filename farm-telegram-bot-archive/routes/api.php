<?php

use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

// Dodaj ovu liniju u postojeći routes/api.php
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle']);
