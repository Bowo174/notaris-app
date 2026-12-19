<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'order_id', 'billing_order_id', 'order_process_id', 'work_sheet_id', 'invoice_number', 'invoice_date', 'service_fee', 'pph_base', 'pph_rate',
        'pph_amount', 'bphtb_base', 'bphtb_rate', 'bphtb_amount', 'other_costs', 'total_amount', 'notes',
        'seller_name', 'buyer_name', 'transaction_name', 'certificate_number', 'land_area', 'building_area',
        'land_njop_rate', 'building_njop_rate', 'transaction_value', 'transaction_value_override', 'transaction_multiplier', 'rounding_increment', 'transaction_type',
    ];

    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'rounding_increment' => 'integer', 'transaction_value_override' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function workSheet(): BelongsTo
    {
        return $this->belongsTo(WorkSheet::class);
    }

    public function orderProcess(): BelongsTo
    {
        return $this->belongsTo(OrderProcess::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class)->orderBy('payment_date')->orderBy('id');
    }
}
