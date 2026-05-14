<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Http\Request;

class PasswordResetRequestController extends Controller
{

    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $request->email)->first();

        $existing = PasswordResetRequest::where('user_id', $user->id)
            ->where('resolved', false)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Une demande est déjà en attente. L\'administrateur sera notifié.'
            ]);
        }

        PasswordResetRequest::create([
            'user_id' => $user->id,
            'email'   => $user->email,
            'nom'     => $user->nom,
        ]);

        return response()->json([
            'message' => 'Votre demande a été envoyée à l\'administrateur. Vous serez contacté.'
        ]);
    }


    public function index()
    {
        $requests = PasswordResetRequest::with('user:id,nom,email,avatar')
            ->where('resolved', false)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($req) {
                $arr = $req->toArray();
                $arr['avatar_url'] = $req->user?->avatar
                    ? asset('storage/' . $req->user->avatar)
                    : null;
                return $arr;
            });

        return response()->json($requests);
    }


    public function count()
    {
        return response()->json([
            'count' => PasswordResetRequest::where('resolved', false)->count()
        ]);
    }
}
