<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use App\Http\Controllers\UserAuthController;
use App\Models\User;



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
    
    // Verify the hash matches
    if (! hash_equals((string) $request->hash, sha1($user->getEmailForVerification()))) {
        return response()->json(['message' => 'Invalid verification link'], 403);
    }
    
    if ($user->hasVerifiedEmail()) {
        return ['message' => 'Email already verified'];
    }
    
    $user->markEmailAsVerified();
    
    return ['message' => 'Email verified successfully'];
})->middleware(['signed'])->name('verification.verify');

Route::post('email/verification-notification', function(Request $request){
    $request->user()->sendEmailVerificationNotification();
    return ['message' => 'Verification link sent again!'];
})->middleware(['auth:sanctum', 'throttle:6,1'])->name('verification.send');


Route::group(['middleware' => ['auth:sanctum', 'verified']], function (){
Route::get("/test", function(){
    return ["name" => "Choity", "age" => 26];
});
});



// Route::get('login', [UserAuthController::class, 'login'])->name('login');