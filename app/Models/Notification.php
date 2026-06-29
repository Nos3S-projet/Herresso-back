<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'utilisateur_id', 'titre', 'message', 'type', 'lu', 'data',
    ];

    protected $casts = ['lu' => 'boolean', 'data' => 'array'];

    public function utilisateur() { return $this->belongsTo(User::class, 'utilisateur_id'); }
}