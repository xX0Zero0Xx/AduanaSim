<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentEvent extends Model
{
    protected $fillable = [
        'document_type',
        'document_id',
        'user_id',
        'action',
        'from_status',
        'to_status',
        'observations',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
