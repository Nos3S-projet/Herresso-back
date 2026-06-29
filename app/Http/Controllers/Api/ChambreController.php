<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chambre;
use App\Models\Bien;
use Illuminate\Http\Request;

class ChambreController extends Controller
{

    public function index($bienId)
    {
        $chambres = Chambre::where('bien_id', $bienId)->get();
        return response()->json($chambres);
    }

    
    public function store(Request $request, $bienId)
    {
        $bien = Bien::findOrFail($bienId);

        
        if ($bien->user_id !== auth()->id()) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        $validated = $request->validate([
            'type'               => 'required|string',
            'nom'                => 'required|string|max:100',
            'prix'               => 'required|numeric|min:0',
            'capacite'           => 'integer|min:1',
            'petit_dejeuner'     => 'boolean',
            'dejeuner'           => 'boolean',
            'diner'              => 'boolean',
            'nombre_disponible'  => 'integer|min:1',
        ]);

        $chambre = Chambre::create([...$validated, 'bien_id' => $bienId]);
        return response()->json($chambre, 201);
    }

    
    public function update(Request $request, $id)
    {
        $chambre = Chambre::findOrFail($id);

        if ($chambre->bien->user_id !== auth()->id()) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        $chambre->update($request->all());
        return response()->json($chambre);
    }

    
    public function destroy($id)
    {
        $chambre = Chambre::findOrFail($id);

        if ($chambre->bien->user_id !== auth()->id()) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        $chambre->delete();
        return response()->json(['message' => 'Chambre supprimée']);
    }
}