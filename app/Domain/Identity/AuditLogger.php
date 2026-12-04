<?php

namespace App\Domain\Identity;

use App\Models\AuditLog;
use Illuminate\Http\Request;

final class AuditLogger
{
    public function record(string $action, ?int $actorId = null, ?object $subject = null, array $metadata = []): void
    {
        $request = app(Request::class);
        AuditLog::query()->create([
            'actor_user_id' => $actorId,
            'event' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject && isset($subject->id) ? (string) $subject->id : null,
            'metadata' => $metadata,
            'request_id' => $request->attributes->get('request_id'),
            'occurred_at' => now(),
        ]);
    }
}
