<?php

namespace App\Actions\Admin;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RecordAdminAudit
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __invoke(
        ?User $actor,
        string $action,
        ?Model $subject = null,
        array $metadata = [],
        ?Request $request = null,
        ?string $routeName = null,
        ?string $method = null,
    ): AdminAuditLog {
        $userAgent = $request?->userAgent();

        return AdminAuditLog::query()->create([
            'user_id' => $actor?->id,
            'action' => $action,
            'route_name' => $routeName ?? $request?->route()?->getName(),
            'method' => $method ?? $request?->method(),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata,
            'ip_address' => $request?->ip(),
            'user_agent' => is_string($userAgent)
                ? Str::limit($userAgent, 512, '')
                : null,
            'occurred_at' => now(),
        ]);
    }
}
