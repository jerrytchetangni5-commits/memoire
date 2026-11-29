<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EtudiantEneam extends Model
{
    use HasFactory;

    protected $table = 'etudiants_eneam';

    protected $fillable = [
        'matricule',
        'email',
        'nom',
        'prenom',
        'filiere_id',
    ];

    public function filiere(): BelongsTo
    {
        return $this->belongsTo(Filiere::class);
    }
}
