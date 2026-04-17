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
public function register(Request $request)
{
    $request->validate([
        'nom' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'mot_de_passe' => 'required|min:6',
        'role' => 'nullable|string'
    ]);

    $user = User::create([
        'nom' => $request->nom,
        'email' => $request->email,
        'mot_de_passe' => Hash::make($request->mot_de_passe), // IMPORTANT
        'role' => $request->role ?? 'user'
    ]);

    $token = $user->createToken('auth-token')->plainTextToken;

    return response()->json([
        'message' => 'Utilisateur créé avec succès',
        'token' => $token,
        'user' => $user
    ], 201);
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
