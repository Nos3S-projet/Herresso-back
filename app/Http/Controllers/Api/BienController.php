<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bien;
use App\Models\Notification;
use Illuminate\Http\Request;

class BienController extends Controller
{
    // Liste des biens avec filtres
    public function index(Request $request)
    {
        $query = Bien::with('proprietaire');
        if ($request->ville && $request->ville != 'Tous') {
            $query->where('ville', $request->ville);
        }
        if ($request->type_location) {
            $query->where('type_location', $request->type_location);
        }
        if ($request->prix_max) {
            $query->where('prix', '<=', $request->prix_max);
        }
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('titre', 'ilike', '%'.$request->search.'%')
                  ->orWhere('ville', 'ilike', '%'.$request->search.'%')
                  ->orWhere('secteur', 'ilike', '%'.$request->search.'%');
            });
        }

        $biens = $query->where('statut', 'disponible')->latest()->paginate(20);
        return response()->json($biens);
    }

    // Détail d'un bien
    public function show($id)
    {
        $bien = Bien::with(['proprietaire', 'avis.utilisateur'])->findOrFail($id);
        return response()->json($bien);
    }


    public function store(Request $request)
    {
        $request->validate([
            'titre'                 => 'required|string|max:255',
            'description'           => 'required|string',
            'prix'                  => 'required|numeric|min:0',
            'type_bien'             => 'required|in:logement,local_commercial',
            'type_location'         => 'required|in:sejour,long_terme',
            'ville'                 => 'required|string',
            'secteur'               => 'required|string',
            'quartier'              => 'nullable|string',
            'nombre_chambres'       => 'nullable|integer',
            'nombre_salles_de_bain' => 'nullable|integer',
            'climatisation'         => 'boolean',
            'wifi'                  => 'boolean',
            'parking'               => 'boolean',
            'eau'                   => 'boolean',
            'electricite'           => 'boolean',
            'photos'                => 'nullable|array',
            'photos.*'              => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        // Sauvegarde des photos envoyées (champ photos[] en multipart depuis Flutter)
        $cheminsPhotos = [];
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $chemin = $photo->store('biens', 'public');
                $cheminsPhotos[] = $chemin;
            }
        }

        $bien = Bien::create([
            'utilisateur_id'        => $request->user()->id,
            'titre'                 => $request->titre,
            'description'           => $request->description,
            'prix'                  => $request->prix,
            'type_bien'             => $request->type_bien,
            'type_location'         => $request->type_location,
            'statut'                => 'disponible',
            'ville'                 => $request->ville,
            'secteur'               => $request->secteur,
            'quartier'              => $request->quartier,
            'nombre_chambres'       => $request->nombre_chambres,
            'nombre_salles_de_bain' => $request->nombre_salles_de_bain,
            'climatisation'         => $request->climatisation ?? false,
            'wifi'                  => $request->wifi ?? false,
            'parking'               => $request->parking ?? false,
            'eau'                   => $request->eau ?? true,
            'electricite'           => $request->electricite ?? true,
            'photos'                => $cheminsPhotos,
        ]);

        return response()->json([
            'message' => 'Bien publié avec succès.',
            'bien'    => $bien->load('proprietaire'),
        ], 201);
    }

// Supprimer un bien
    public function destroy(Request $request, $id)
    {
        $bien = Bien::findOrFail($id);
        if ($bien->utilisateur_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }
        $bien->delete();
        return response()->json(['message' => 'Bien supprimé']);
    }

    // Biens du propriétaire connecté
    public function mesBiens(Request $request)
    {
        $biens = Bien::where('utilisateur_id', $request->user()->id)->latest()->get();
        return response()->json($biens);
    }

    // Signaler un bien
    public function signaler(Request $request, $id)
    {
        $request->validate(['motif' => 'required|string']);
        // Pour l'instant on log juste — à connecter à un système de modération
         return response()->json(['message' => 'Signalement enregistré. Merci !']);
    }
}

    
    