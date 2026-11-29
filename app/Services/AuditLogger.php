<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public function log(string $action, Model $entity, ?array $before = null, ?array $after = null, ?Request $request = null): AuditLog
    {
        return AuditLog::create([
            'actor_id' => Auth::id() ?? $request?->user()?->id,
            'action' => $action,
            'entity_type' => $entity::class,
            'entity_id' => $entity->getKey(),
            'before' => $before,
            'after' => $after,
            'ip_address' => $request?->ip(),
        ]);
    }
}
