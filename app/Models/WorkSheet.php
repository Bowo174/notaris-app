<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WorkSheet extends Model
{
    protected $fillable = [
        'order_id', 'order_process_id', 'service_id', 'service_name_snapshot', 'code', 'previous_code', 'deed_date', 'deed_number',
        'deed_name', 'party_one', 'party_two', 'parties', 'certificate_details', 'land_location',
        'land_area', 'building_area', 'transaction_value',
        'pbb_amount', 'bphtb_amount', 'bphtb_date', 'pph_amount', 'pph_date', 'completion_status', 'file_status',
    ];

    protected function casts(): array
    {
        return [
            'deed_date' => 'date',
            'bphtb_date' => 'date',
            'pph_date' => 'date',
            'party_one' => 'array',
            'party_two' => 'array',
            'parties' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function orderProcess(): BelongsTo
    {
        return $this->belongsTo(OrderProcess::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(WorkSheetFile::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field === 'code') {
            return $this->newQuery()
                ->where(fn ($query) => $query->where('code', $value)->orWhere('previous_code', $value))
                ->first();
        }

        if ($field === null) {
            return $this->newQuery()
                ->where(fn ($query) => $query->whereKey($value)->orWhere('code', $value)->orWhere('previous_code', $value))
                ->first();
        }

        return parent::resolveRouteBinding($value, $field);
    }
}
