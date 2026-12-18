<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dette extends Model
{
    protected $fillable = [
        'client_id',
        'montant',
    ];

    // Une dette appartient à un seul client
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    // Une dette contient plusieurs détails (articles vendus)
    public function detailDettes(): HasMany
    {
        return $this->hasMany(DetailDette::class);
    }

    // Une dette peut avoir plusieurs paiements
    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }
}