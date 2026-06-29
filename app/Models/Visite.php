<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visite extends Model
{
    protected $fillable = [
        'bien_id', 'utilisateur_id', 'date_visite',
        'heure_visite', 'message', 'statut',
    ];

    public function bien() { return $this->belongsTo(Bien::class); }
    public function utilisateur() { return $this->belongsTo(User::class, 'utilisateur_id'); }
}