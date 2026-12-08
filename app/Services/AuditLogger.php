<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogger
{
    public function record(
        string $action,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $metadata = []
    ): AuditLog {
        $request = app(Request::class);
        $actorId = session('staff_role') === 'admin'
            ? (session('admin_id') ?: session('staff_id'))
            : (session('staff_id') ?: session('admin_id'));
        $actor = $actorId ? Admin::query()->find($actorId) : null;

        return AuditLog::create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->username ?? session('admin_name') ?? session('staff_name'),
            'actor_role' => $actor?->role ?? session('staff_role', 'public'),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'metadata' => $metadata ?: null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);
    }
}
