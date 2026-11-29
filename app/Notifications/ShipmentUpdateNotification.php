<?php

namespace App\Notifications;

use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ShipmentUpdateNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Shipment $shipment,
        private readonly string $message
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'shipment_id' => $this->shipment->id,
            'shipment_number' => $this->shipment->shipment_number,
            'status' => $this->shipment->current_status,
            'url' => route('shipments.show', $this->shipment),
        ];
    }
}
