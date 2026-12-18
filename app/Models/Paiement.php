<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    protected $fillable = [
        'dette_id',
        'montant',
    ];

    public function dette(): BelongsTo
    {
        return $this->belongsTo(Dette::class);
    }
}