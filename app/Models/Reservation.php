<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = [
        'bien_id', 'utilisateur_id', 'date_debut', 'date_fin',
        'montant_total', 'mode_paiement', 'statut',
    ];

    public function bien() { return $this->belongsTo(Bien::class); }
    public function utilisateur() { return $this->belongsTo(User::class, 'utilisateur_id'); }
}