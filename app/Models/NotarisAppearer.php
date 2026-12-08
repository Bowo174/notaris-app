<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class NotarisAppearer extends Model
{
    protected $fillable = ['name', 'birth_place', 'birth_date', 'occupation', 'address', 'nik'];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    public function deeds(): BelongsToMany
    {
        return $this->belongsToMany(NotarisDeed::class, 'notaris_deed_appearers')->withPivot('position')->withTimestamps();
    }
}
