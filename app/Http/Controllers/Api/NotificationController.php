<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // Liste des notifications
    public function index(Request $request)
    {
        $notifications = Notification::where('utilisateur_id', $request->user()->id)
            ->latest()
            ->get();
        return response()->json($notifications);
    }

    // Marquer une notification comme lue
    public function marquerLue($id)
    {
        $notification = Notification::findOrFail($id);
        $notification->update(['lu' => true]);
        return response()->json(['message' => 'Notification lue']);
    }

    // Marquer toutes comme lues
    public function marquerToutesLues(Request $request)
    {
        Notification::where('utilisateur_id', $request->user()->id)->update(['lu' => true]);
        return response()->json(['message' => 'Toutes les notifications sont lues']);
    }

    // Enregistrer token FCM
    public function saveToken(Request $request)
    {
        $request->validate(['fcm_token' => 'required|string']);
        $request->user()->update(['fcm_token' => $request->fcm_token]);
        return response()->json(['message' => 'Token FCM enregistré']);
    }
}
