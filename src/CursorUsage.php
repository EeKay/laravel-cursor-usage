<?php

namespace EeKay\CursorUsage;

use Carbon\Carbon;
use EeKay\CursorUsage\Contracts\TokenResolver;
use EeKay\CursorUsage\Data\UsageReport;
use EeKay\CursorUsage\Http\DashboardClient;
use EeKay\CursorUsage\Support\Cookie;
use Illuminate\Support\Facades\Cache;
use Throwable;

class CursorUsage
{
    public function __construct(
        protected TokenResolver $tokens,
        protected DashboardClient $client,
    ) {}

    public function report(bool $fresh = false): UsageReport
    {
        if (! $fresh && $this->cacheEnabled()) {
            $cached = $this->cacheStore()->get($this->cacheKey());
            if (is_array($cached)) {
                $cached['from_cache'] = true;

                return new UsageReport($cached);
            }
        }

        $report = $this->buildReport($this->fetchSnapshot());
        $report['from_cache'] = false;

        if ($this->cacheEnabled()) {
            $this->cacheStore()->put($this->cacheKey(), $report, now()->addSeconds($this->cacheTtl()));
        }

        return new UsageReport($report);
    }

    public function forgetCache(): void
    {
        $this->cacheStore()->forget($this->cacheKey());
    }

    /**
     * @return array{set: bool, expires_at: ?string, expired: bool}
     */
    public function cookieStatus(): array
    {
        return Cookie::status($this->tokens->token());
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return $this->fetchSnapshot();
    }

    /**
     * @return array<string, mixed>
     */
    protected function fetchSnapshot(): array
    {
        $cookie = Cookie::normalize($this->tokens->token());
        if (! $cookie) {
            return [
                'source' => 'none',
                'live' => null,
                'error' => null,
            ];
        }

        try {
            $summaryResponse = $this->client->summary($cookie);
        } catch (Throwable $e) {
            return [
                'source' => 'none',
                'live' => null,
                'error' => 'Cursor usage-summary: '.$e->getMessage(),
            ];
        }

        if ($this->client->isAuthFailure($summaryResponse)) {
            return [
                'source' => 'none',
                'live' => null,
                'error' => 'Cursor session cookie is invalid or expired (HTTP '.$summaryResponse->status().').',
            ];
        }

        if (! $summaryResponse->successful()) {
            return [
                'source' => 'none',
                'live' => null,
                'error' => 'Cursor usage-summary HTTP '.$summaryResponse->status(),
            ];
        }

        $summary = $summaryResponse->json();
        if (! is_array($summary)) {
            return [
                'source' => 'none',
                'live' => null,
                'error' => 'Cursor usage-summary did not return JSON.',
            ];
        }

        return [
            'source' => 'dashboard',
            'live' => $this->normalizeSummary($summary, $this->fetchEvents($cookie, $summary)),
            'error' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    public function toReport(array $snapshot): array
    {
        return $this->buildReport($snapshot);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    protected function buildReport(array $snapshot): array
    {
        $cookie = $this->cookieStatus();
        $live = is_array($snapshot['live'] ?? null) ? $snapshot['live'] : null;
        $ok = ($snapshot['source'] ?? null) === 'dashboard' && $live !== null;
        $plan = is_array($live['plan'] ?? null) ? $live['plan'] : [];
        $onDemand = is_array($live['on_demand'] ?? null) ? $live['on_demand'] : [];
        $events = is_array($live['events'] ?? null) ? $live['events'] : [];

        $limit = $plan['limit'] ?? null;
        $used = $plan['used'] ?? null;
        $remaining = $plan['remaining'] ?? null;
        $usedPct = (float) ($plan['total_percent_used'] ?? 0);
        if ($usedPct <= 0 && is_numeric($limit) && (float) $limit > 0 && is_numeric($used)) {
            $usedPct = round(((float) $used / (float) $limit) * 100, 1);
        }
        $remainingPct = ! empty($live['is_unlimited'])
            ? 100
            : (int) max(0, min(100, round(100 - $usedPct)));

        $onDemandUsed = $this->centsToUsd($onDemand['used_cents'] ?? null);
        $onDemandLimit = $this->centsToUsd($onDemand['limit_cents'] ?? null);
        $onDemandRemaining = $this->centsToUsd($onDemand['remaining_cents'] ?? null);
        $onDemandRemainingPct = null;
        if ($onDemandLimit !== null && $onDemandLimit > 0) {
            $left = $onDemandRemaining ?? max(0, $onDemandLimit - ($onDemandUsed ?? 0));
            $onDemandRemainingPct = (int) max(0, min(100, round(($left / $onDemandLimit) * 100)));
        }

        $models = [];
        foreach ($events['by_model'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $models[] = [
                'model' => $row['model'] ?? 'unknown',
                'events' => (int) ($row['events'] ?? 0),
                'charged' => $this->centsToUsd($row['charged_cents'] ?? 0) ?? 0.0,
                'input_tokens' => (int) ($row['input_tokens'] ?? 0),
                'output_tokens' => (int) ($row['output_tokens'] ?? 0),
                'cache_write_tokens' => (int) ($row['cache_write_tokens'] ?? 0),
            ];
        }
        $models = array_slice($models, 0, 8);

        $error = $snapshot['error'] ?? null;
        if (! $cookie['set'] && ! $ok) {
            $error = 'No Cursor session cookie. Set CURSOR_SESSION_TOKEN or bind a TokenResolver.';
        }

        return [
            'ok' => $ok,
            'error' => $error,
            'source' => $snapshot['source'] ?? 'none',
            'needs_cookie' => ! $cookie['set'],
            'cookie_expired' => (bool) ($cookie['expired'] ?? false),
            'cookie_expires_at' => $cookie['expires_at'] ?? null,
            'from_cache' => false,
            'membership_type' => $live['membership_type'] ?? null,
            'plan_label' => $live['membership_type'] ?? null,
            'display_message' => $live['display_message'] ?? null,
            'billing_cycle_start' => $live['billing_cycle_start'] ?? null,
            'billing_cycle_end' => $live['billing_cycle_end'] ?? null,
            'billing_cycle_label' => $this->cycleLabel($live['billing_cycle_start'] ?? null, $live['billing_cycle_end'] ?? null),
            'is_unlimited' => (bool) ($live['is_unlimited'] ?? false),
            'plan_used' => $used,
            'plan_limit' => $limit,
            'plan_remaining' => $remaining,
            'plan_used_pct' => round($usedPct, 1),
            'plan_remaining_pct' => $remainingPct,
            'auto_percent_used' => $plan['auto_percent_used'] ?? null,
            'api_percent_used' => $plan['api_percent_used'] ?? null,
            'total_percent_used' => $plan['total_percent_used'] ?? $usedPct,
            'on_demand_enabled' => (bool) ($onDemand['enabled'] ?? false),
            'on_demand_used' => $onDemandUsed,
            'on_demand_limit' => $onDemandLimit,
            'on_demand_remaining' => $onDemandRemaining,
            'on_demand_remaining_pct' => $onDemandRemainingPct,
            'tone_plan' => $this->tone($remainingPct),
            'tone_ondemand' => $onDemandRemainingPct === null ? 'ok' : $this->tone($onDemandRemainingPct),
            'events_count' => $events['total_events'] ?? null,
            'events_sampled' => $events['sampled'] ?? null,
            'models' => $models,
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    protected function fetchEvents(string $cookie, array $summary): array
    {
        $body = [
            'page' => 1,
            'pageSize' => (int) config('cursor-usage.events_page_size', 100),
        ];
        $start = $this->toUnixMs($summary['billingCycleStart'] ?? null);
        $end = $this->toUnixMs($summary['billingCycleEnd'] ?? null);
        if ($start) {
            $body['startDate'] = (string) $start;
        }
        if ($end) {
            $body['endDate'] = (string) $end;
        }

        try {
            $response = $this->client->events($cookie, $body);
        } catch (Throwable $e) {
            return ['error' => 'Cursor usage-events: '.$e->getMessage()];
        }

        if ($this->client->isAuthFailure($response)) {
            return ['error' => 'Cursor usage-events HTTP '.$response->status().' (cookie rejected)'];
        }

        if (! $response->successful()) {
            return ['error' => 'Cursor usage-events HTTP '.$response->status()];
        }

        $json = $response->json();
        if (! is_array($json)) {
            return ['error' => 'Cursor usage-events did not return JSON.'];
        }

        return $this->summarizeEvents($json);
    }

    /**
     * @param  array<string, mixed>  $summary
     * @param  array<string, mixed>  $events
     * @return array<string, mixed>
     */
    protected function normalizeSummary(array $summary, array $events): array
    {
        $plan = data_get($summary, 'individualUsage.plan', []);
        $onDemand = data_get($summary, 'individualUsage.onDemand', []);
        $teamOnDemand = data_get($summary, 'teamUsage.onDemand');

        $eventsError = $events['error'] ?? null;
        unset($events['error']);

        return [
            'billing_cycle_start' => $summary['billingCycleStart'] ?? null,
            'billing_cycle_end' => $summary['billingCycleEnd'] ?? null,
            'membership_type' => $summary['membershipType'] ?? null,
            'limit_type' => $summary['limitType'] ?? null,
            'is_unlimited' => (bool) ($summary['isUnlimited'] ?? false),
            'display_message' => $summary['autoModelSelectedDisplayMessage']
                ?? $summary['namedModelSelectedDisplayMessage']
                ?? null,
            'plan' => is_array($plan) ? [
                'used' => $plan['used'] ?? null,
                'limit' => $plan['limit'] ?? null,
                'remaining' => $plan['remaining'] ?? null,
                'auto_percent_used' => $plan['autoPercentUsed'] ?? null,
                'api_percent_used' => $plan['apiPercentUsed'] ?? null,
                'total_percent_used' => $plan['totalPercentUsed'] ?? null,
                'breakdown' => $plan['breakdown'] ?? null,
            ] : null,
            'on_demand' => is_array($onDemand) ? [
                'enabled' => (bool) ($onDemand['enabled'] ?? false),
                'used_cents' => $onDemand['used'] ?? null,
                'limit_cents' => $onDemand['limit'] ?? null,
                'remaining_cents' => $onDemand['remaining'] ?? null,
            ] : null,
            'team_on_demand' => is_array($teamOnDemand) ? [
                'enabled' => (bool) ($teamOnDemand['enabled'] ?? false),
                'used_cents' => $teamOnDemand['used'] ?? null,
                'limit_cents' => $teamOnDemand['limit'] ?? null,
                'remaining_cents' => $teamOnDemand['remaining'] ?? null,
            ] : null,
            'events' => $eventsError ? ['error' => $eventsError] : $events,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function summarizeEvents(array $payload): array
    {
        $display = $payload['usageEventsDisplay'] ?? [];
        if (! is_array($display)) {
            $display = [];
        }

        $byModel = [];
        foreach ($display as $event) {
            if (! is_array($event)) {
                continue;
            }
            $model = (string) ($event['model'] ?? 'unknown');
            if (! isset($byModel[$model])) {
                $byModel[$model] = [
                    'model' => $model,
                    'events' => 0,
                    'charged_cents' => 0.0,
                    'input_tokens' => 0,
                    'output_tokens' => 0,
                    'cache_write_tokens' => 0,
                ];
            }
            $byModel[$model]['events']++;
            $byModel[$model]['charged_cents'] += (float) ($event['chargedCents'] ?? 0);
            $tokens = is_array($event['tokenUsage'] ?? null) ? $event['tokenUsage'] : [];
            $byModel[$model]['input_tokens'] += (int) ($tokens['inputTokens'] ?? 0);
            $byModel[$model]['output_tokens'] += (int) ($tokens['outputTokens'] ?? 0);
            $byModel[$model]['cache_write_tokens'] += (int) ($tokens['cacheWriteTokens'] ?? 0);
        }

        uasort($byModel, fn ($a, $b) => $b['charged_cents'] <=> $a['charged_cents']);

        $recent = [];
        foreach (array_slice($display, 0, 8) as $event) {
            if (! is_array($event)) {
                continue;
            }
            $recent[] = [
                'timestamp' => $event['timestamp'] ?? null,
                'model' => $event['model'] ?? null,
                'kind' => $event['kind'] ?? null,
                'charged_cents' => $event['chargedCents'] ?? null,
                'usage_based_costs' => $event['usageBasedCosts'] ?? null,
            ];
        }

        return [
            'total_events' => $payload['totalUsageEventsCount'] ?? count($display),
            'sampled' => count($display),
            'by_model' => array_values($byModel),
            'recent' => $recent,
        ];
    }

    protected function centsToUsd(mixed $cents): ?float
    {
        if ($cents === null || $cents === '') {
            return null;
        }
        if (! is_numeric($cents)) {
            return null;
        }

        return round(((float) $cents) / 100, 2);
    }

    protected function cycleLabel(mixed $start, mixed $end): ?string
    {
        if (! $start || ! $end) {
            return null;
        }
        try {
            $tz = config('cursor-usage.timezone') ?: config('app.timezone', 'UTC');

            return Carbon::parse((string) $start)->timezone($tz)->format('j M')
                .' – '.Carbon::parse((string) $end)->timezone($tz)->format('j M');
        } catch (Throwable) {
            return null;
        }
    }

    protected function tone(int $remainingPct): string
    {
        if ($remainingPct <= 10) {
            return 'critical';
        }
        if ($remainingPct <= 30) {
            return 'warn';
        }

        return 'ok';
    }

    protected function toUnixMs(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            $n = (int) $value;

            return $n < 1_000_000_000_000 ? $n * 1000 : $n;
        }
        try {
            return (int) Carbon::parse((string) $value)->getTimestamp() * 1000;
        } catch (Throwable) {
            return null;
        }
    }

    protected function cacheEnabled(): bool
    {
        return (bool) config('cursor-usage.cache.enabled', true);
    }

    protected function cacheKey(): string
    {
        return (string) config('cursor-usage.cache.key', 'cursor-usage.summary');
    }

    protected function cacheTtl(): int
    {
        return (int) config('cursor-usage.cache.ttl', 300);
    }

    protected function cacheStore(): \Illuminate\Contracts\Cache\Repository
    {
        $store = config('cursor-usage.cache.store');

        return $store ? Cache::store($store) : Cache::store();
    }
}
