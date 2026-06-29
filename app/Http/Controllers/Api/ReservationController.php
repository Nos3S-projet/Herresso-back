<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Bien;
use App\Models\Notification;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    // Créer une réservation
    public function store(Request $request)
    {
        $request->validate([
            'bien_id'       => 'required|exists:biens,id',
            'date_debut'    => 'required|date|after_or_equal:today',
            'date_fin'      => 'required|date|after:date_debut',
            'mode_paiement' => 'required|in:orange_money,ligdicash',
        ]);

        $bien = Bien::findOrFail($request->bien_id);

        // Calcul du montant
        $debut = \Carbon\Carbon::parse($request->date_debut);
        $fin   = \Carbon\Carbon::parse($request->date_fin);
        $jours = $debut->diffInDays($fin);
        $montant = $jours * $bien->prix;

        $reservation = Reservation::create([
            'bien_id'        => $request->bien_id,
            'utilisateur_id' => $request->user()->id,
            'date_debut'     => $request->date_debut,
              'date_fin'       => $request->date_fin,
            'montant_total'  => $montant,
            'mode_paiement'  => $request->mode_paiement,
            'statut'         => 'en_attente',
        ]);

        // Notifier le propriétaire
        Notification::create([
            'utilisateur_id' => $bien->utilisateur_id,
            'titre'   => 'Nouvelle réservation ',
            'message' => $request->user()->prenom.' a réservé "'.$bien->titre.'" du '.$request->date_debut.' au '.$request->date_fin,
            'type'    => 'reservation',
            'data'    => json_encode(['reservation_id' => $reservation->id]),
        ]);

        return response()->json($reservation, 201);
    }

    // Mes réservations (locataire)
    public function mesReservations(Request $request)
    {
        $reservations = Reservation::with('bien')
            ->where('utilisateur_id', $request->user()->id)
            ->latest()
            ->get();
        return response()->json($reservations);
    }

    // Annuler une réservation
    public function annuler(Request $request, $id)
    {
        $reservation = Reservation::findOrFail($id);
        if ($reservation->utilisateur_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }
        $reservation->update(['statut' => 'annule']);
        return response()->json(['message' => 'Réservation annulée']);
    }

    // Réservations reçues (propriétaire)
    public function reservationsRecues(Request $request)
    {
        $reservations = Reservation::with(['bien', 'users'])
            ->whereHas('bien', fn($q) => $q->where('utilisateur_id', $request->user()->id))
            ->latest()
            ->get();
        return response()->json($reservations);
    }
}
