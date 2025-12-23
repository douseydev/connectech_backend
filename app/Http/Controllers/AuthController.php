<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        // Validation des données de l'inscription
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:admin,client',
            'telephone' => 'required|string|max:255',
        ]);

        // Création de l'utilisateur
        $user = User::create([
            'nom' => $validated['nom'],
            'prenom' => $validated['prenom'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'telephone' => $validated['telephone'],
            'date_creation' => now(),
        ]);

        // Rafraîchir l'instance de l'utilisateur
        $user->refresh();

        // Création d'un token pour l'utilisateur
        $token = $user->createToken('YourAppName')->plainTextToken;

        return response()->json([
            'message' => 'Utilisateur créé et connecté avec succès.',
            'user' => $user,
            'token' => $token,
            'role' => $user->role,
        ], 201);
    }

    public function login(Request $request)
    {
        // Validation des données de la connexion
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Vérifier les credentials
        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Les informations de connexion sont incorrectes.'],
            ]);
        }

        // Générer un token pour l'utilisateur
        $token = $user->createToken('YourAppName')->plainTextToken;

        return response()->json([
            'message' => 'Utilisateur connecté avec succès.',
            'user' => $user,
            'token' => $token,
            'role' => $user->role,
        ], 200);
    }

    public function logout(Request $request)
    {
        // Révoquer le token actuel
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Utilisateur déconnecté avec succès.',
        ], 200);
    }
}