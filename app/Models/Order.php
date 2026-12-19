<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = ['Konsultasi', 'Dalam proses', 'Selesai'];

    protected $fillable = [
        'order_code', 'client_profile_id', 'service_id', 'other_service', 'process_type', 'created_by', 'client_name_snapshot',
        'service_code_snapshot', 'service_name_snapshot',
        'client_nik_snapshot', 'client_npwp_snapshot', 'client_type_snapshot', 'represented_party_snapshot',
        'client_phone_snapshot', 'client_email_snapshot', 'client_address_snapshot', 'seller_name', 'buyer_name', 'title',
        'object_location', 'related_parties', 'internal_notes', 'status', 'requirements_status',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(ClientProfile::class, 'client_profile_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'order_services')
            ->withPivot(['service_code_snapshot', 'service_name_snapshot'])
            ->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(OrderFile::class);
    }

    public function workSheets(): HasMany
    {
        return $this->hasMany(WorkSheet::class);
    }

    public function processes(): HasMany
    {
        return $this->hasMany(OrderProcess::class)->orderBy('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
