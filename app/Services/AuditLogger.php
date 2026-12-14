<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\PollResponse;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    public function record(string $action, Model|string $entity, ?int $id = null, array $changes = []): void
    {
        $admin = auth('admin')->user();
        AuditLog::create([
            'admin_id' => $admin?->id,
            'action' => $action,
            'entity_type' => is_string($entity) ? $entity : $entity::class,
            'entity_id' => is_string($entity) ? $id : $entity->getKey(),
            'changes' => $entity instanceof PollResponse && $action === 'created' ? ['answer_count' => $entity->answers()->count(), 'duration_seconds' => $entity->duration_seconds, 'is_suspicious' => $entity->is_suspicious] : ($changes ?: null),
            'ip_address' => request()?->ip(),
            'created_at' => now('UTC'),
        ]);
    }
}
