<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailDette extends Model
{
    protected $fillable = [
        'dette_id',
        'article_id',
        'qte_vente',
        'prix_vente',
    ];

    public function dette(): BelongsTo
    {
        return $this->belongsTo(Dette::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}