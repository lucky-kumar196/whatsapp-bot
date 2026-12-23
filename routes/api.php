<?php

use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Multi-tenant dynamic WhatsApp webhook routes
Route::get('/webhook/whatsapp/{client}', [WhatsAppWebhookController::class, 'verify'])->name('webhook.whatsapp.client.verify');
Route::post('/webhook/whatsapp/{client}', [WhatsAppWebhookController::class, 'handle'])->name('webhook.whatsapp.client.handle');

// Legacy single-tenant fallback routes
Route::get('/webhook/whatsapp', [WhatsAppWebhookController::class, 'verify'])->name('webhook.whatsapp.verify');
Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class, 'handle'])->name('webhook.whatsapp.handle');
