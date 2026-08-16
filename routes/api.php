<?php

use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\MeasurementController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\StaffController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\CustomerInvitationController;
use App\Http\Controllers\Api\V1\BusinessIntelligenceController;
use App\Http\Controllers\Api\V1\SecurityController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| StitchFlow API v1
|--------------------------------------------------------------------------
|
| Token-based (Sanctum) API. Everything below /auth/register and
| /auth/login requires a valid bearer token.
|
| The CRM/production management endpoints (customers, measurements,
| orders, payments, appointments, dashboard) are designer-only: a
| "customer" role user does not manage another business's data in this
| MVP slice. Every designer-owned resource is scoped to the
| authenticated user's id in the controllers/policies.
|
*/

Route::prefix('v1')->group(function () {

    // Public auth endpoints.
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', [SecurityController::class, 'forgot'])->middleware('throttle:5,1');
    Route::post('/auth/reset-password', [SecurityController::class, 'reset'])->middleware('throttle:5,1');
    Route::get('/subscription/plans', [SubscriptionController::class, 'plans']);
    Route::get('/invitations/{token}', [CustomerInvitationController::class, 'show']);
    Route::post('/invitations/{token}/accept', [CustomerInvitationController::class, 'accept'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/email/resend', [SecurityController::class, 'resendVerification'])->middleware('throttle:3,1');
        Route::post('/auth/email/verify', [SecurityController::class, 'verifyEmail'])->middleware('throttle:6,1');
        Route::post('/auth/sessions/revoke-all', [SecurityController::class, 'revokeAll']);
        Route::post('/auth/token/rotate', [SecurityController::class, 'rotate']);
        Route::get('/account/export', [SecurityController::class, 'export']);
        Route::delete('/account', [SecurityController::class, 'deleteAccount']);
        Route::get('/subscription/status', [SubscriptionController::class, 'status']);
        Route::post('/subscription/initialize', [SubscriptionController::class, 'initialize']);
        Route::post('/subscription/verify/{reference}', [SubscriptionController::class, 'verify']);

        // Read endpoints shared by both roles: a designer sees every order
        // they own, a customer sees only orders under their linked CRM
        // record (OrderController@index branches on role; OrderPolicy
        // grants @view to the linked customer too). Creating/editing orders
        // stays designer-only below - customers track progress, they don't
        // manage production.
        Route::middleware(['email.verified','subscribed'])->group(function () {
        Route::get('orders', [OrderController::class, 'index']);
        Route::get('orders/{order}', [OrderController::class, 'show']);

        // Notifications - shared by both roles (a designer's own actions
        // never notify themselves; a customer gets order/payment updates).
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::patch('notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::get('conversations', [MessageController::class, 'conversations']);
        Route::get('messages/{customerId?}', [MessageController::class, 'index']);
        Route::post('messages/{customerId?}', [MessageController::class, 'store']);
        Route::patch('settings', [SettingsController::class, 'update']);
        Route::get('order-groups', [BusinessIntelligenceController::class, 'groups']);
        Route::post('orders/{order}/fit-feedback', [BusinessIntelligenceController::class, 'submitFit']);
        Route::get('wardrobe', [BusinessIntelligenceController::class, 'wardrobe']);
        Route::patch('wardrobe/{item}', [BusinessIntelligenceController::class, 'updateWardrobe']);

        // Designer-only business management endpoints.
        Route::middleware(['role:designer', 'subscribed'])->group(function () {
            Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

            Route::apiResource('customers', CustomerController::class)->except(['create', 'edit']);
            Route::post('customers/{customer}/invitation', [CustomerInvitationController::class, 'store']);
            Route::delete('customers/{customer}/invitation', [CustomerInvitationController::class, 'revoke']);

            Route::get('customers/{customer}/measurements', [MeasurementController::class, 'index']);
            Route::post('customers/{customer}/measurements', [MeasurementController::class, 'store']);
            Route::get('measurements/{measurement}', [MeasurementController::class, 'show']);
            Route::patch('measurements/{measurement}', [MeasurementController::class, 'update']);
            Route::delete('measurements/{measurement}', [MeasurementController::class, 'destroy']);

            Route::apiResource('orders', OrderController::class)->only(['store', 'update', 'destroy']);
            Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);
            Route::post('delivery-promises', [BusinessIntelligenceController::class, 'promise']);
            Route::post('orders/{order}/expenses', [BusinessIntelligenceController::class, 'addExpense']);
            Route::delete('orders/{order}/expenses/{expense}', [BusinessIntelligenceController::class, 'deleteExpense']);
            Route::post('order-groups', [BusinessIntelligenceController::class, 'createGroup']);
            Route::get('customers/{customer}/fit-insights', [BusinessIntelligenceController::class, 'fitInsights']);

            Route::get('orders/{order}/payments', [PaymentController::class, 'index']);
            Route::post('orders/{order}/payments', [PaymentController::class, 'store']);
            Route::get('payments/{payment}', [PaymentController::class, 'show']);
            Route::patch('payments/{payment}', [PaymentController::class, 'update']);
            Route::delete('payments/{payment}', [PaymentController::class, 'destroy']);

            Route::apiResource('appointments', AppointmentController::class)->except(['create', 'edit']);
            Route::get('reports/summary', [ReportController::class, 'summary']);
            Route::apiResource('inventory', InventoryController::class)->except(['create','edit','show']);
            Route::apiResource('staff', StaffController::class)->except(['create','edit','show']);
        });
        });
    });
});
