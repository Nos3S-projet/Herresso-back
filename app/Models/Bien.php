<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bien extends Model
{
    protected $table = 'biens';

    protected $fillable = [
        'utilisateur_id',
        'titre',
        'description',
        'prix',
        'type_bien',
        'type_location',
        'statut',
        'ville',
        'secteur',
        'quartier',
        'nombre_chambres',
        'nombre_salles_de_bain',
        'climatisation',
        'wifi',
        'parking',
        'eau',
        'electricite',
        'photos',
        'note_moyenne',
        'nombre_avis',
    ];

    protected $casts = [
        'photos'        => 'array',
        'climatisation' => 'boolean',
        'wifi'          => 'boolean',
        'parking'       => 'boolean',
        'eau'           => 'boolean',
        'electricite'   => 'boolean',
        'prix'          => 'float',
        'note_moyenne'  => 'float',

    ];

    // Relation avec le propriétaire
    public function proprietaire()
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }
     public function avis()
    {
        return $this->hasMany(Avis::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function visites()
    {
        return $this->hasMany(Visite::class);
    }
}


