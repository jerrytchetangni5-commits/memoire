<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationSetting extends Model
{
    protected $fillable = [
        'embargo_duration_days',
    ];

    protected function casts(): array
    {
        return [
            'embargo_duration_days' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->findOrFail(1);
    }
}
