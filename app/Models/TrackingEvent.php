<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class TrackingEvent extends Model
{
    protected $fillable = ['shipment_id','status','event_time','location_id','latitude','longitude','description','created_by','estimated_arrival'];
    protected function casts(): array
    {
        return ['event_time'=>'datetime','estimated_arrival'=>'datetime','latitude'=>'float','longitude'=>'float'];
    }
    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
    public function location(): BelongsTo { return $this->belongsTo(Location::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
