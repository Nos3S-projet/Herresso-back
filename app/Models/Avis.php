<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Avis extends Model
{
    protected $fillable = ['bien_id', 'utilisateur_id', 'note', 'commentaire'];

    public function bien() { return $this->belongsTo(Bien::class); }
    public function utilisateur() { return $this->belongsTo(User::class, 'utilisateur_id'); }
}