<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotarisDeed extends Model
{
    protected $fillable = ['order_id', 'order_process_id', 'deed_date', 'deed_nature', 'description', 'annual_number', 'monthly_number', 'file_status'];

    protected function casts(): array
    {
        return ['deed_date' => 'date'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderProcess(): BelongsTo
    {
        return $this->belongsTo(OrderProcess::class);
    }

    public function appearers(): BelongsToMany
    {
        return $this->belongsToMany(NotarisAppearer::class, 'notaris_deed_appearers')->withPivot('position')->withTimestamps()->orderByPivot('position');
    }

    public function files(): HasMany
    {
        return $this->hasMany(NotarisDeedFile::class);
    }

    public function isComplete(): bool
    {
        $people = $this->appearers;
        if ($people->isEmpty()) {
            return false;
        }

        return $people->every(fn (NotarisAppearer $person) => filled($person->name)
            && filled($person->birth_place)
            && filled($person->birth_date)
            && filled($person->occupation)
            && filled($person->address)
            && preg_match('/^\d{16}$/', (string) $person->nik) === 1);
    }
}
