<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LlmUsageLedger;
use App\Models\RiskEvent;
use App\Models\User;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class RiskControlController extends Controller
{
    public function __invoke(): Response
    {
        $since = now()->subDays(14);

        return Inertia::render('admin/risk/Index', [
            'stats' => [
                'events' => RiskEvent::query()->where('occurred_at', '>=', $since)->count(),
                'highEvents' => RiskEvent::query()
                    ->where('occurred_at', '>=', $since)
                    ->where('severity', 'high')
                    ->count(),
                'frozenUsers' => User::query()->whereNotNull('frozen_at')->count(),
                'bulkDevices' => $this->bulkDevices($since)->count(),
            ],
            'highUsageUsers' => $this->highUsageUsers($since),
            'abnormalIps' => $this->abnormalIps($since),
            'bulkDevices' => $this->bulkDevices($since)->take(10)->values(),
            'recentEvents' => $this->recentEvents($since),
        ]);
    }

    /**
     * @return list<array{user_id: string|null, name: string, email: string|null, tokens: int, calls: int, cost: float, frozen_at: string|null}>
     */
    private function highUsageUsers(\DateTimeInterface $since): array
    {
        return LlmUsageLedger::query()
            ->leftJoin('users', 'llm_usage_ledgers.user_id', '=', 'users.id')
            ->where('llm_usage_ledgers.created_at', '>=', $since)
            ->select('llm_usage_ledgers.user_id')
            ->selectRaw("COALESCE(users.name, '未归属') as name")
            ->selectRaw('users.email as email')
            ->selectRaw('users.frozen_at as frozen_at')
            ->selectRaw('COUNT(*) as calls')
            ->selectRaw('COALESCE(SUM(llm_usage_ledgers.charged_tokens), 0) as tokens')
            ->selectRaw('COALESCE(SUM(llm_usage_ledgers.estimated_cost), 0) as cost')
            ->groupBy('llm_usage_ledgers.user_id', 'users.name', 'users.email', 'users.frozen_at')
            ->orderByDesc('tokens')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => [
                'user_id' => is_string($row->user_id) ? $row->user_id : null,
                'name' => (string) $row->name,
                'email' => is_string($row->email) ? $row->email : null,
                'tokens' => (int) $row->tokens,
                'calls' => (int) $row->calls,
                'cost' => round((float) $row->cost, 6),
                'frozen_at' => $row->frozen_at === null ? null : (string) $row->frozen_at,
            ])
            ->all();
    }

    /**
     * @return list<array{ip_hash: string, risk_events: int, high_events: int, llm_tokens: int, llm_calls: int, latest_at: string|null}>
     */
    private function abnormalIps(\DateTimeInterface $since): array
    {
        $riskRows = RiskEvent::query()
            ->whereNotNull('ip_hash')
            ->where('occurred_at', '>=', $since)
            ->select('ip_hash')
            ->selectRaw('COUNT(*) as risk_events')
            ->selectRaw("SUM(CASE WHEN severity = 'high' THEN 1 ELSE 0 END) as high_events")
            ->selectRaw('MAX(occurred_at) as latest_at')
            ->groupBy('ip_hash')
            ->get()
            ->keyBy('ip_hash');

        $ledgerRows = LlmUsageLedger::query()
            ->whereNotNull('ip_address_hash')
            ->where('created_at', '>=', $since)
            ->selectRaw('ip_address_hash as ip_hash')
            ->selectRaw('COUNT(*) as llm_calls')
            ->selectRaw('COALESCE(SUM(charged_tokens), 0) as llm_tokens')
            ->groupBy('ip_address_hash')
            ->get()
            ->keyBy('ip_hash');

        return $riskRows
            ->keys()
            ->merge($ledgerRows->keys())
            ->unique()
            ->map(function (string $ipHash) use ($riskRows, $ledgerRows): array {
                $risk = $riskRows->get($ipHash);
                $ledger = $ledgerRows->get($ipHash);

                return [
                    'ip_hash' => $ipHash,
                    'risk_events' => (int) ($risk?->risk_events ?? 0),
                    'high_events' => (int) ($risk?->high_events ?? 0),
                    'llm_tokens' => (int) ($ledger?->llm_tokens ?? 0),
                    'llm_calls' => (int) ($ledger?->llm_calls ?? 0),
                    'latest_at' => $risk?->latest_at === null ? null : (string) $risk->latest_at,
                ];
            })
            ->sortByDesc(fn (array $row): int => $row['high_events'] * 1000000 + $row['risk_events'] * 1000 + $row['llm_tokens'])
            ->take(10)
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, array{device_hash: string, accounts: int, frozen_accounts: int, latest_registered_at: string|null}>
     */
    private function bulkDevices(\DateTimeInterface $since): Collection
    {
        return User::query()
            ->whereNotNull('registration_device_hash')
            ->where('created_at', '>=', $since)
            ->selectRaw('registration_device_hash as device_hash')
            ->selectRaw('COUNT(*) as accounts')
            ->selectRaw('SUM(CASE WHEN frozen_at IS NOT NULL THEN 1 ELSE 0 END) as frozen_accounts')
            ->selectRaw('MAX(created_at) as latest_registered_at')
            ->groupBy('registration_device_hash')
            ->having('accounts', '>', 1)
            ->orderByDesc('accounts')
            ->limit(25)
            ->get()
            ->map(fn ($row): array => [
                'device_hash' => (string) $row->device_hash,
                'accounts' => (int) $row->accounts,
                'frozen_accounts' => (int) $row->frozen_accounts,
                'latest_registered_at' => $row->latest_registered_at === null ? null : (string) $row->latest_registered_at,
            ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentEvents(\DateTimeInterface $since): array
    {
        return RiskEvent::query()
            ->with('user:id,name,email,frozen_at')
            ->where('occurred_at', '>=', $since)
            ->latest('occurred_at')
            ->limit(25)
            ->get()
            ->map(fn (RiskEvent $event): array => [
                'id' => $event->id,
                'type' => $event->type,
                'severity' => $event->severity,
                'ip_hash' => $event->ip_hash,
                'device_hash' => $event->device_hash,
                'metadata' => $event->metadata,
                'occurred_at' => $event->occurred_at?->toISOString(),
                'user' => $event->user === null ? null : [
                    'id' => $event->user->id,
                    'name' => $event->user->name,
                    'email' => $event->user->email,
                    'frozen_at' => $event->user->frozen_at?->toISOString(),
                ],
            ])
            ->all();
    }
}
