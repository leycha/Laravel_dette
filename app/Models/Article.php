<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    protected $fillable = [
        'libelle',
        'prix',
        'qteStock',
    ];

    // Un article peut apparaître dans plusieurs détails de dettes
    public function detailDettes(): HasMany
    {
        return $this->hasMany(DetailDette::class);
    }
}