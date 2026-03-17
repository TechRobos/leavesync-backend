<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\HolidayController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;

/*
|--------------------------------------------------------------------------
| AUTH (Public)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES (Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // ===== PROFILE =====
    Route::get('/user/profile', [UserController::class, 'profile']);
    Route::post('/user/profile/update', [UserController::class, 'update']);

    // ===== LEAVE =====
    Route::post('/leave-request', [LeaveController::class, 'store']);
    Route::get('/user/{id}/leave-balance', [LeaveController::class, 'balance']);
    Route::get('/leave/summary', [LeaveController::class, 'summary']);
    Route::get('/leaves/all', [LeaveController::class, 'all']);
    Route::get('/leave/search', [LeaveController::class, 'search']);

    // ===== HOLIDAY =====
    Route::get('/holidays', [HolidayController::class, 'index']);

});

//===== PASSWORD====
Route::post('/forgot-password', function (Request $request) {
    $request->validate([
        'email' => 'required|email',
    ]);

    $user = \App\Models\User::where('email', $request->email)->first();

    if (!$user) {
        return response()->json([
            'message' => 'Email not found'
        ], 400);
    }

    $token = Str::random(64);

    DB::table('password_reset_tokens')->updateOrInsert(
        ['email' => $request->email],
        [
            'token' => bcrypt($token),
            'created_at' => now(),
        ]
    );

    $resetLink = "leavesync://reset-password?token=$token&email={$request->email}";

    // Hantar email manual
    Mail::raw("Reset password link: $resetLink", function ($message) use ($request) {
        $message->to($request->email)
                ->subject('Reset Password');
    });

    return response()->json([
        'message' => 'Reset link sent'
    ]);
});
