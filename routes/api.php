<?php

use App\Http\Controllers\Api\LabApiController;
use App\Http\Middleware\LabBasicAuth;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [LabApiController::class, 'login']);

Route::middleware(LabBasicAuth::class)->group(function () {
    Route::get('/me', [LabApiController::class, 'me']);
    Route::patch('/me', [LabApiController::class, 'updateMe']);
    Route::get('/sections', [LabApiController::class, 'sections']);
    Route::get('/registrations', [LabApiController::class, 'registrationList']);
    Route::post('/registrations', [LabApiController::class, 'register']);
    Route::delete('/registrations/{registration}', [LabApiController::class, 'cancel']);
    Route::get('/invoices', [LabApiController::class, 'invoiceList']);
    Route::get('/payments', [LabApiController::class, 'paymentList']);
    Route::post('/payments', [LabApiController::class, 'pay']);
    Route::post('/payments/{payment}/refund', [LabApiController::class, 'refund']);
});
