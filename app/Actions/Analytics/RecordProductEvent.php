<?php

namespace App\Actions\Analytics;

use App\Models\ProductEvent;
use App\Models\User;
use Illuminate\Http\Request;

class RecordProductEvent
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __invoke(
        string $event,
        ?User $user = null,
        array $metadata = [],
        ?Request $request = null,
        ?string $visitorId = null,
    ): ProductEvent {
        $acquisition = $request?->session()->get('acquisition', []);

        if (! is_array($acquisition)) {
            $acquisition = [];
        }

        return ProductEvent::query()->create([
            'user_id' => $user?->id,
            'visitor_id' => $visitorId
                ?? $request?->cookie('analytics_visitor_id')
                ?? $request?->session()->get('analytics_visitor_id'),
            'event' => $event,
            'utm_source' => $user !== null ? $user->utm_source : ($acquisition['utm_source'] ?? null),
            'utm_medium' => $user !== null ? $user->utm_medium : ($acquisition['utm_medium'] ?? null),
            'utm_campaign' => $user !== null ? $user->utm_campaign : ($acquisition['utm_campaign'] ?? null),
            'utm_content' => $user !== null ? $user->utm_content : ($acquisition['utm_content'] ?? null),
            'utm_term' => $user !== null ? $user->utm_term : ($acquisition['utm_term'] ?? null),
            'referrer_host' => $user !== null ? $user->referrer_host : ($acquisition['referrer_host'] ?? null),
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);
    }
}
