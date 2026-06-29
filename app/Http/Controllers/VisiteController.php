<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Visite;
use App\Models\Bien;
use App\Models\Notification;
use Illuminate\Http\Request;

class VisiteController extends Controller
{
    // Liste des visites de l'utilisateur connecté (locataire)
    public function index(Request $request)
    {
        $visites = Visite::with('bien')
            ->where('utilisateur_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($visites);
    }

    // Demander une visite
    public function store(Request $request)
    {
        $request->validate([
            'bien_id'      => 'required|exists:biens,id',
            'date_visite'  => 'required|date|after:today',
            'heure_visite' => 'required|date_format:H:i',
            'message'      => 'nullable|string|max:500',
        ]);

        $visite = Visite::create([
            'bien_id'         => $request->bien_id,
            'utilisateur_id'  => $request->user()->id,
            'date_visite'     => $request->date_visite,
            'heure_visite'    => $request->heure_visite,
            'message'         => $request->message,
            'statut'          => 'en_attente',
        ]);

        // Notifier le propriétaire
        $bien = Bien::find($request->bien_id);
        Notification::create([
            'utilisateur_id' => $bien->utilisateur_id,
            'titre'   => 'Nouvelle demande de visite',
            'message' => $request->user()->prenom.' '.$request->user()->nom.' souhaite visiter "'.$bien->titre.'" le '.$request->date_visite,
            'type'    => 'visite',
            'data'    => json_encode(['visite_id' => $visite->id, 'bien_id' => $bien->id]),
        ]);

        return response()->json($visite, 201);
    }

    // Voir le détail d'une visite (locataire OU propriétaire concerné)
    public function show(Request $request, $id)
    {
        $visite = Visite::with(['bien', 'users'])->findOrFail($id);

        $estLocataire     = $visite->utilisateur_id === $request->user()->id;
        $estProprietaire  = $visite->bien->utilisateur_id === $request->user()->id;

        if (!$estLocataire && !$estProprietaire) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        return response()->json($visite);
    }

    // Modifier une visite (le locataire peut changer date/heure/message tant que c'est en attente)
    public function update(Request $request, $id)
    {
        $visite = Visite::findOrFail($id);

        if ($visite->utilisateur_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        if ($visite->statut !== 'en_attente') {
            return response()->json(['message' => 'Cette visite ne peut plus être modifiée'], 422);
        }

        $request->validate([
            'date_visite'  => 'sometimes|date|after:today',
            'heure_visite' => 'sometimes|date_format:H:i',
            'message'      => 'nullable|string|max:500',
        ]);

        $visite->update($request->only(['date_visite', 'heure_visite', 'message']));

        return response()->json($visite);
    }

    // Annuler une visite (locataire) — on garde une trace via le statut
    public function destroy(Request $request, $id)
    {
        $visite = Visite::findOrFail($id);

        if ($visite->utilisateur_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        if ($visite->statut === 'annule') {
            return response()->json(['message' => 'Cette visite est déjà annulée'], 422);
        }

        $visite->update(['statut' => 'annule']);

        return response()->json(['message' => 'Visite annulée', 'visite' => $visite]);
    }

    // Mes visites (locataire) — alias historique, gardé si utilisé ailleurs côté frontend
    public function mesVisites(Request $request)
    {
        $visites = Visite::with('bien')
            ->where('utilisateur_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($visites);
    }

    // Visites reçues (propriétaire)
    public function visitesRecues(Request $request)
    {
        $visites = Visite::with(['bien', 'users'])
            ->whereHas('bien', fn($q) => $q->where('utilisateur_id', $request->user()->id))
            ->latest()
            ->get();

        return response()->json($visites);
    }

    // Confirmer ou refuser une visite (propriétaire)
    public function repondre(Request $request, $id)
    {
        $request->validate(['statut' => 'required|in:confirme,refuse']);

        $visite = Visite::with('bien')->findOrFail($id);

        if ($visite->bien->utilisateur_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        $visite->update(['statut' => $request->statut]);

        // Notifier le locataire
        Notification::create([
            'utilisateur_id' => $visite->utilisateur_id,
            'titre'   => $request->statut === 'confirme' ? 'Visite confirmée ' : 'Visite refusée ',
            'message' => 'Votre demande de visite pour "'.$visite->bien->titre.'" a été '.($request->statut === 'confirme' ? 'confirmée' : 'refusée'),
            'type'    => 'visite',
            'data'    => json_encode(['visite_id' => $visite->id]),
        ]);

        return response()->json($visite);
    }
}