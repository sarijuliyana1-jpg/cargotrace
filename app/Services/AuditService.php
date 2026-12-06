<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

/** Writes the audit log: who did what, when, to which record. */
class AuditService
{
    /** Record who did what, when, and to which entity. */
    public function record(string $action, string $entityType, int $entityId, array $details = [], ?User $actor = null): AuditLog
    {
        $actor ??= request()->user();

        return AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => $details,
            'created_at' => now(),
        ]);
    }
}
