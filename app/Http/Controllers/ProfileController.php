<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class ProfileController extends Controller
{
    public function testApi(Request $request){  
        return "test api success";
    }


    public function profile(Request $request)
    {
        $user = $request->user(); // or Auth::user()
    
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'balance' => $user->balance ?? 0,
            'assets' => $user->assets ?? [],
        ]);
    }
}
