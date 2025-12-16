<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Auth;

class AuthController extends Controller
{

    public function login(Request $request){
        return "login page";
    }



    public function loginPost(Request $request){


        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required'
        ], [
            'email.required' => 'Email is missing',
            'password.required' => 'Password is missing',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->all(), "status" => false], 422);
        }


        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $user = Auth::user(); // Use Auth::user() instead of $request->user()
        $token = $user->createToken('api')->plainTextToken;

        return response()->json(['token' => $token]);

    }

    public function logout(Request $request){

        $request->user()->currentAccessToken()->delete();
        
        return response()->json(['message' => 'Logged out']);
        
    }
}
