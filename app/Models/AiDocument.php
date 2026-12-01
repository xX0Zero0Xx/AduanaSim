<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDocument extends Model
{
    protected $fillable = [
        'pedimento_id', 'user_id', 'original_name', 'path', 'mime_type', 'analysis', 'analyzed_by', 'analyzed_at',
    ];

    protected function casts(): array
    {
        return ['analyzed_at' => 'datetime'];
    }

    public function pedimento(): BelongsTo
    {
        return $this->belongsTo(Pedimento::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function analista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'analyzed_by');
    }
}
