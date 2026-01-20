<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\Registered;

use Illuminate\Support\Facades\Hash;

class UserAuthController extends Controller
{
    //
    function login(Request $request)
    {
        $user = User::where('email', $request->email)->first();
        if(!$user || !Hash::check($request->password, $user->password)){
            return [
                'success' => false,
                'msg' => 'Invalid Credentials'
            ];
        } 
        if(! $user->hasVerifiedEmail()) {
            return [
                'success' => false,
                'msg' => 'Email not verified'
            ];
        }
        
        $success['token'] = $user->createToken('API Token')->plainTextToken;
        $user['name'] = $user->name;
        
        return [
            'success' => true,
            'result' => $success,
            'msg' => 'User logged in successfully'
        ];
    }

     function signup(Request $request)
    {
        $inputs = $request->all(); 
        $inputs['password'] = bcrypt($inputs['password']);
        $user = User::create($inputs);
        
        // Dispatch the Registered event to send email verification
        event(new Registered($user));
        
        $success['token'] = $user->createToken('API Token')->plainTextToken;
        
        return [
            'success' => true,
            'result' => $success,
            'msg' => 'User registered successfully. Please check your email to verify your account.'
        ];
    }
}
