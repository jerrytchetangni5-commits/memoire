<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LectureProgress extends Model
{
    protected $table = 'lecture_progress';

    protected $fillable = [
        'memoire_id',
        'user_id',
        'paiement_id',
        'page_number',
        'position_x',
        'position_y',
    ];

    protected function casts(): array
    {
        return [
            'page_number' => 'integer',
            'position_x' => 'float',
            'position_y' => 'float',
        ];
    }

    public function memoire(): BelongsTo
    {
        return $this->belongsTo(Memoire::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class);
    }
}
