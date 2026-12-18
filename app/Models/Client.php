<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = [
        'surname',
        'adresse',
        'telephone',
        'user_id',
    ];

    // Relation avec User : un client peut avoir un compte
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relation avec Dette : un client peut avoir plusieurs dettes
    public function dettes(): HasMany
    {
        return $this->hasMany(Dette::class);
    }
}