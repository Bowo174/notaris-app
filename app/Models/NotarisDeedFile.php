<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotarisDeedFile extends Model
{
    protected $fillable = ['label', 'original_name', 'path', 'mime_type', 'size'];

    public function deed(): BelongsTo
    {
        return $this->belongsTo(NotarisDeed::class, 'notaris_deed_id');
    }
}
