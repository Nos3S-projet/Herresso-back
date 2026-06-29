<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chambre extends Model
{
    protected $fillable = [
        'bien_id',
        'type',
        'nom',
        'prix',
        'capacite',
        'petit_dejeuner',
        'dejeuner',
        'diner',
        'nombre_disponible',
    ];

    protected $casts = [
        'petit_dejeuner' => 'boolean',
        'dejeuner'       => 'boolean',
        'diner'          => 'boolean',
        'prix'           => 'float',
    ];

    public function bien()
    {
        return $this->belongsTo(Bien::class);
    }
}