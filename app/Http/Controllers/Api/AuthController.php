<?php

namespace App\Http\Controllers\Api;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(Request $request)
{
    $request->validate([
        'email' => 'required|email',
        'mot_de_passe' => 'required',
    ]);

    // Auth::attempt attend toujours la clé "password" pour la tentative
    $tentative = [
        'email' => $request->email,
        'password' => $request->mot_de_passe,  // mapping manuel
    ];

    if (!Auth::attempt($tentative)) {
        return response()->json(['message' => 'Identifiants incorrects'], 401);
    }

    $token = $request->user()->createToken('auth-token')->plainTextToken;

    return response()->json([
        'token' => $token,
        'user' => $request->user()
    ]);
}

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnexion réussie']);
    }

      public function me(Request $request)
    {
        return response()->json($request->user());
    }
}
