<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderProcess extends Model
{
    public const NON_AKTA_REQUEST_TYPES = [
        'Pengukuran',
        'Konversi / Pendaftaran Hak',
        'Pendaftaran Hak Milik Sarusun',
        'Pendaftaran Tanah Wakaf',
        'Pendaftaran Pemindahan Hak',
        'Pendaftaran Perubahan Hak',
        'Pemecahan / Penggabungan Hak',
        'Pendaftaran Hak Tanggungan',
        'Roya atas Hak Tanggungan',
        'Penerbitan Sertipikat Pengganti',
        'Surat Keterangan Pendaftaran Tanah',
        'Pengecekan Sertipikat',
        'Pencatatan',
        'Surat Keterangan Perubahan Penggunaan Tanah',
        'Pendaftaran Penataan Batas / Ganti Blanko',
    ];

    protected $fillable = [
        'order_id', 'process_type', 'service_id', 'name_snapshot', 'code_snapshot', 'action_snapshot', 'book_entry_enabled',
    ];

    protected function casts(): array
    {
        return ['book_entry_enabled' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function workSheet(): HasOne
    {
        return $this->hasOne(WorkSheet::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function notarisDeed(): HasOne
    {
        return $this->hasOne(NotarisDeed::class);
    }
}
