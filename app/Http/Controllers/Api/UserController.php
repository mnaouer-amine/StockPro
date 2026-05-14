<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('nom')
            ->get()
            ->map(fn($u) => $this->formatUser($u));

        return response()->json($users);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nom'          => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'mot_de_passe' => 'required|min:6',
            'role'         => 'required|in:admin,gestionnaire',
            'avatar'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = [
            'nom'          => $request->nom,
            'email'        => $request->email,
            'mot_de_passe' => Hash::make($request->mot_de_passe),
            'role'         => $request->role,
        ];

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user = User::create($data);

        return response()->json($this->formatUser($user), 201);
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'nom'          => 'sometimes|required|string|max:255',
            'email'        => 'sometimes|required|email|unique:users,email,' . $user->id,
            'mot_de_passe' => 'nullable|min:6',
            'role'         => 'sometimes|required|in:admin,gestionnaire',
            'avatar'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = $request->only('nom', 'email', 'role');

        if ($request->filled('mot_de_passe')) {
            $data['mot_de_passe'] = Hash::make($request->mot_de_passe);
        }

        if ($request->hasFile('avatar')) {
            // Supprimer l'ancien avatar
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        return response()->json($this->formatUser($user->fresh()));
    }

    public function destroy(User $user)
    {
        // Empêcher l'admin de se supprimer lui-même
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'Vous ne pouvez pas supprimer votre propre compte.'], 422);
        }

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->delete();

        return response()->json(['message' => 'Utilisateur supprimé.']);
    }

    public function resetPassword(Request $request, User $user)
    {
        $request->validate([
            'mot_de_passe' => 'required|min:6',
        ]);

        $user->update([
            'mot_de_passe' => Hash::make($request->mot_de_passe),
        ]);

        \App\Models\PasswordResetRequest::where('user_id', $user->id)
            ->where('resolved', false)
            ->update(['resolved' => true, 'resolved_at' => now()]);

        return response()->json(['message' => 'Mot de passe réinitialisé avec succès.']);
    }

    private function formatUser(User $user): array
    {
        $data = $user->toArray();
        $data['avatar_url'] = $user->avatar
            ? asset('storage/' . $user->avatar)
            : null;
        return $data;
    }
}
