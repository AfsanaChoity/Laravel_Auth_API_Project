<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use App\Http\Controllers\UserAuthController;
use App\Models\User;
use Illuminate\Routing\Middleware\ValidateSignature;



Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');



Route::post('signup', [UserAuthController::class, 'signup']);
Route::post('login', [UserAuthController::class, 'login']);

Route::get('email/verify', function(){
    return ['message' => 'Please verify you email address'];
})->middleware('auth:sanctum')->name('verification.notice');

Route::get('email/verify/{id}/{hash}', function(Request $request){
    $user = User::findOrFail($request->id);
    
    // Check if signature is valid
    try {
        // Manually check if signature is valid (expires in 60 minutes by default)
        if (! \Illuminate\Support\Facades\URL::hasValidSignature($request, false)) {
            return response()->json([
                'message' => 'Verification link expired',
                'action' => 'Please request a new verification email',
                'resend_endpoint' => '/api/email/verification-notification',
                'resend_method' => 'POST',
                'resend_body' => ['email' => $user->email]
            ], 403);
        }
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Invalid verification link',
            'action' => 'Please request a new verification email',
            'resend_endpoint' => '/api/email/verification-notification'
        ], 403);
    }
    
    // Verify the hash matches
    if (! hash_equals((string) $request->hash, sha1($user->getEmailForVerification()))) {
        return response()->json(['message' => 'Invalid verification link'], 403);
    }
    
    if ($user->hasVerifiedEmail()) {
        return ['message' => 'Email already verified'];
    }
    
    $user->markEmailAsVerified();
    
    return ['message' => 'Email verified successfully'];
})->name('verification.verify');

Route::post('email/verification-notification', function(Request $request){
    // For authenticated users
    if ($request->user()) {
        $request->user()->sendEmailVerificationNotification();
        return ['message' => 'Verification link sent again!'];
    }
    
    // For unverified users (expired link scenario)
    $request->validate(['email' => 'required|email']);
    $user = User::where('email', $request->email)->first();
    
    if (!$user) {
        return response()->json(['message' => 'User not found'], 404);
    }
    
    if ($user->hasVerifiedEmail()) {
        return response()->json(['message' => 'Email already verified'], 200);
    }
    
    $user->sendEmailVerificationNotification();
    return ['message' => 'Verification link sent to your email!'];
})->middleware('throttle:6,1')->name('verification.send');


Route::group(['middleware' => ['auth:sanctum', 'verified']], function (){
Route::get("/test", function(){
    return ["name" => "Choity", "age" => 26];
});
});



// Route::get('login', [UserAuthController::class, 'login'])->name('login');