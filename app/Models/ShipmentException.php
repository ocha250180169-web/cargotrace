<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ShipmentException extends Model
{
    protected $fillable = ['shipment_id','type','severity','status','description','detected_at','resolved_at'];
    protected function casts(): array { return ['detected_at'=>'datetime','resolved_at'=>'datetime']; }
    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
}
