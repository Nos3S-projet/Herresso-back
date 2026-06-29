<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    const INDICATIFS_VALIDES = [
        '+229', '+226', '+238', '+225', '+220', '+233',
        '+224', '+245', '+231', '+223', '+222', '+227',
        '+234', '+221', '+232', '+228',
    ];

    public function register(Request $request)
    {
        $estProprietaire = $request->role === 'proprietaire';

        $request->validate([
            'nom'          => 'required|string|max:100',
            'prenom'       => 'required|string|max:100',
            'email'        => 'required_without:telephone|nullable|email|unique:users,email',
            'telephone'    => [
                'required_without:email',
                'nullable',
                'string',
                'unique:users,telephone',
                function ($attribute, $value, $fail) {
                    if ($value === null) return;
                    $valide = false;
                    foreach (self::INDICATIFS_VALIDES as $indicatif) {
                        if (str_starts_with($value, $indicatif)) {
                            $valide = true;
                            break;
                        }
                    }
                    if (!$valide) {
                        $fail('L\'indicatif téléphonique n\'est pas valide pour l\'Afrique de l\'Ouest.');
                    }
                },
            ],
            'password'     => 'required|string|min:6',
            'role'         => 'required|in:locataire,proprietaire',
            // CNIB obligatoire seulement pour propriétaire
            'cnib_numero'  => $estProprietaire ? 'required|string|unique:users,cnib_numero' : 'nullable|string',
            'cnib_photo'   => $estProprietaire ? 'required|image|max:5120' : 'nullable|image|max:5120',
            'selfie_photo' => $estProprietaire ? 'required|image|max:5120' : 'nullable|image|max:5120',
        ]);

        // Sauvegarde des photos
        $cnibPath   = null;
        $selfiePath = null;

        if ($request->hasFile('cnib_photo')) {
            $cnibPath = $request->file('cnib_photo')->store('documents/cnib', 'local');
        }

        if ($request->hasFile('selfie_photo')) {
            $selfiePath = $request->file('selfie_photo')->store('documents/selfies', 'local');
        }

        $user = Utilisateur::create([
            'nom'         => strtoupper($request->nom),
            'prenom'      => ucfirst(strtolower($request->prenom)),
            'email'       => $request->email ?: null,
            'telephone'   => $request->telephone ?: null,
            'password'    => Hash::make($request->password),
            'role'        => $request->role,
            'cnib_numero' => $request->cnib_numero ? strtoupper($request->cnib_numero) : null,
            'cnib_photo'  => $cnibPath,
            'avatar'      => $selfiePath,
            'est_verifie' => false,
        ]);

        $token = $user->createToken('herresso')->plainTextToken;

        return response()->json([
            'message' => 'Inscription réussie.',
            'token'   => $token,
            'user'    => $user,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'identifiant' => 'required|string',
            'password'    => 'required|string',
        ]);

        $user = Utilisateur::where('email', $request->identifiant)
            ->orWhere('telephone', $request->identifiant)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'identifiant' => ['Identifiant ou mot de passe incorrect.'],
            ]);
        }

        $token = $user->createToken('herresso')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $user,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    public function saveFcmToken(Request $request)
    {
        $request->validate(['fcm_token' => 'required|string']);
        $request->user()->update(['fcm_token' => $request->fcm_token]);
        return response()->json(['message' => 'Token FCM enregistré.']);
    }

    public function updateProfil(Request $request)
    {
        $request->validate([
            'nom'       => 'nullable|string|max:100',
            'prenom'    => 'nullable|string|max:100',
            'telephone' => 'nullable|string|unique:users,telephone,' . $request->user()->id,
        ]);

        $request->user()->update($request->only(['nom', 'prenom', 'telephone']));
        return response()->json($request->user());
    }

    public function servirDocument(Request $request, $path)
    {
        $path = str_replace('__', '/', $path);
        if (!Storage::disk('local')->exists($path)) {
            abort(404);
        }
        return response()->file(Storage::disk('local')->path($path));
    }
}