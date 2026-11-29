<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Shipment extends Model
{
    protected $fillable = [
        'shipment_number','customer_id','carrier_id','origin_id','destination_id',
        'cargo_type','weight_kg','volume_m3','expected_departure','expected_arrival','current_status'
    ];

    protected function casts(): array
    {
        return ['expected_departure' => 'datetime', 'expected_arrival' => 'datetime', 'weight_kg' => 'decimal:2', 'volume_m3' => 'decimal:3'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function carrier(): BelongsTo { return $this->belongsTo(Carrier::class); }
    public function origin(): BelongsTo { return $this->belongsTo(Location::class, 'origin_id'); }
    public function destination(): BelongsTo { return $this->belongsTo(Location::class, 'destination_id'); }
    public function trackingEvents(): HasMany { return $this->hasMany(TrackingEvent::class)->orderBy('event_time'); }
    public function exceptions(): HasMany { return $this->hasMany(ShipmentException::class); }
    public function items(): HasMany { return $this->hasMany(ShipmentItem::class); }

    public function scopeDelayed(Builder $query): Builder
    {
        $arrival = <<<'SQL'
            COALESCE(
                (SELECT te.event_time FROM tracking_events te
                 WHERE te.shipment_id = shipments.id AND te.status = 'DELIVERED'
                 ORDER BY te.event_time DESC, te.id DESC LIMIT 1),
                (SELECT te.estimated_arrival FROM tracking_events te
                 WHERE te.shipment_id = shipments.id AND te.estimated_arrival IS NOT NULL
                 ORDER BY te.event_time DESC, te.id DESC LIMIT 1),
                shipments.expected_arrival
            )
            SQL;

        return $query->whereRaw("$arrival > shipments.expected_arrival");
    }

    public function getDelayHoursAttribute(): float
    {
        return app(\App\Services\EtaCalculator::class)->calculate($this)['delay_hours'];
    }

    public function getDelaySeverityAttribute(): string
    {
        return app(\App\Services\EtaCalculator::class)->calculate($this)['severity'];
    }
}
