<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bien;
use Illuminate\Http\Request;

class BienController extends Controller
{
    
    // LISTE DES BIENS (avec filtres)
    public function index(Request $request)
    {
        $query = Bien::with('proprietaire')
            ->where('statut', 'disponible');

        // Filtres
        if ($request->filled('ville')) {
            $query->where('ville', $request->ville);
        }
        if ($request->filled('type_location')) {
            $query->where('type_location', $request->type_location);
        }
        if ($request->filled('type_bien')) {
            $query->where('type_bien', $request->type_bien);
        }
        if ($request->filled('prix_max')) {
            $query->where('prix', '<=', $request->prix_max);
        }
        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($query) use ($q) {
                $query->where('titre', 'ilike', "%$q%")
                      ->orWhere('ville', 'ilike', "%$q%")
                      ->orWhere('secteur', 'ilike', "%$q%")
                      ->orWhere('description', 'ilike', "%$q%");
            });
        }

        $biens = $query->orderBy('created_at', 'desc')
                       ->paginate(10);

        return response()->json($biens);
    }

    
    // DÉTAIL D'UN BIEN
    public function show($id)
    {
        $bien = Bien::with('proprietaire')->findOrFail($id);
        return response()->json($bien);
    }

    
    // PUBLIER UN BIEN
    public function store(Request $request)
    {
        $request->validate([
            'type_location'         => 'required|in:sejour,long_terme',
            'type_bien'             => 'required|in:villa,residence,auberge,hotel,local_commercial',
            'titre'                 => 'required|string|max:255',
            'description'           => 'required|string',
            'ville'                 => 'required|string',
            'secteur'               => 'required|string',
            'quartier'              => 'nullable|string',
            'nombre_chambres'       => 'nullable|integer',
            'nombre_salles_de_bain' => 'nullable|integer',
            'prix'                  => 'required|numeric|min:0',
        ]);
        dd($request->hasFile('photos'), $request->allFiles());
        $bien = Bien::create([
             'type_location'        => $request->type_location,
              'type_bien'           => $request->type_bien,
              'titre'               => $request->titre,
            'description'           => $request->description,
             'statut'               => 'disponible',
            'utilisateur_id'        => $request->user()->id,
            'ville'                 => $request->ville,
            'secteur'               => $request->secteur,
            'quartier'              => $request->quartier,
            'nombre_chambres'       => $request->nombre_chambres,
            'nombre_salles_de_bain' => $request->nombre_salles_de_bain,
           'climatisation'          => $request->climatisation === 'true' || $request->climatisation === '1' || $request->climatisation === true,
            'wifi'                  => $request->wifi === 'true' || $request->wifi === '1' || $request->wifi === true,
            'parking'               => $request->parking === 'true' || $request->parking === '1' || $request->parking === true,
            'eau'                   => $request->eau === 'true' || $request->eau === '1' || $request->eau === true,
            'electricite'           => $request->electricite === 'true' || $request->electricite === '1' || $request->electricite === true,
            'prix'                  => $request->prix,
            'photos'                => $this->_sauvegarderPhotos($request),
        ]);

        return response()->json([
            'message' => 'Bien publié avec succès.',
            'bien'    => $bien->load('proprietaire'),
        ], 201);
    }

// MODIFIER UN BIEN
public function update(Request $request, $id)
{
    $bien = Bien::findOrFail($id);

    if ($bien->utilisateur_id !== $request->user()->id) {
        return response()->json(['message' => 'Non autorisé.'], 403);
    }

    $request->validate([
        'titre'                 => 'sometimes|string|max:255',
        'description'           => 'sometimes|string',
        'prix'                  => 'sometimes|numeric|min:0',
        'type_bien'             => 'sometimes|in:villa,residence,auberge,hotel,local_commercial',
        'type_location'         => 'sometimes|in:sejour,long_terme',
        'ville'                 => 'sometimes|string',
        'secteur'               => 'sometimes|string',
        'quartier'              => 'nullable|string',
        'nombre_chambres'       => 'nullable|integer',
        'nombre_salles_de_bain' => 'nullable|integer',
        'climatisation'         => filter_var($request->climatisation, FILTER_VALIDATE_BOOLEAN),
        'wifi'                  => filter_var($request->wifi, FILTER_VALIDATE_BOOLEAN),
        'parking'               => filter_var($request->parking, FILTER_VALIDATE_BOOLEAN),
        'eau'                   => filter_var($request->eau, FILTER_VALIDATE_BOOLEAN),
        'electricite'           => filter_var($request->electricite, FILTER_VALIDATE_BOOLEAN),
        'statut'                => 'sometimes|in:disponible,loue,reserve',
    ]);

    $bien->update($request->only([
        'type_location','type_bien', 'titre','description', 
        'ville', 'secteur', 'quartier', 'nombre_chambres',
        'nombre_salles_de_bain', 'climatisation', 'wifi',
        'parking', 'eau', 'electricite', 'prix','statut',
    ]));

    return response()->json([
        'message' => 'Bien modifié avec succès.',
        'bien'    => $bien->load('proprietaire'),
    ]);
}

    
    // SUPPRIMER UN BIEN

    public function destroy(Request $request, $id)
    {
        $bien = Bien::findOrFail($id);

        if ($bien->utilisateur_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $bien->delete();
        return response()->json(['message' => 'Bien supprimé.']);
    }

    
    // MES BIENS (propriétaire connecté)
    
    public function mesBiens(Request $request)
    {
        $biens = Bien::where('utilisateur_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($biens);
    }

    
    // LAISSER UN AVIS
    
    public function laisserAvis(Request $request, $id)
    {
        $request->validate([
            
            'note'        => 'required|numeric|min:1|max:5',
            'commentaire' => 'required|string',
        ]);

        $bien = Bien::findOrFail($id);

        // Calcul nouvelle note moyenne
        $totalAvis      = $bien->nombre_avis + 1;
        $nouvelleMoyenne = (($bien->note_moyenne * $bien->nombre_avis) + $request->note) / $totalAvis;

        $bien->update([
            'note_moyenne' => round($nouvelleMoyenne, 1),
            'nombre_avis'  => $totalAvis,
        ]);

        return response()->json([
            'message'      => 'Avis enregistré.',
            'note_moyenne' => $bien->note_moyenne,
            'nombre_avis'  => $bien->nombre_avis,
        ]);
    }
    private function _sauvegarderPhotos(Request $request): array
{
    $urls = [];
    if ($request->hasFile('photos')) {
        foreach ($request->file('photos') as $photo) {
            $path = $photo->store('biens', 'public');
            $urls[] = asset('storage/' . $path);
        }
    }
    return $urls;
}
}