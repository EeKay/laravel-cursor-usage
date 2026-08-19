<?php

namespace EeKay\CursorUsage\Tests;

use EeKay\CursorUsage\Contracts\TokenResolver;
use EeKay\CursorUsage\CursorUsage;
use EeKay\CursorUsage\Facades\CursorUsage as CursorUsageFacade;
use Illuminate\Support\Facades\Http;

class CursorUsageTest extends TestCase
{
    public function test_report_without_cookie_is_not_ok(): void
    {
        $report = app(CursorUsage::class)->report();

        $this->assertFalse($report->ok());
        $this->assertTrue($report->needsCookie());
        $this->assertStringContainsString('cookie', strtolower((string) $report->error()));
    }

    public function test_snapshot_falls_back_on_401(): void
    {
        config(['cursor-usage.session_token' => $this->jwt(now()->addDay()->timestamp)]);

        Http::fake([
            'cursor.com/api/usage-summary' => Http::response(['error' => 'not_authenticated'], 401),
        ]);

        $snapshot = app(CursorUsage::class)->snapshot();

        $this->assertSame('none', $snapshot['source']);
        $this->assertNull($snapshot['live']);
        $this->assertStringContainsString('401', (string) $snapshot['error']);
    }

    public function test_snapshot_uses_dashboard_summary_and_events(): void
    {
        config(['cursor-usage.session_token' => $this->jwt(now()->addDay()->timestamp)]);

        Http::fake([
            'cursor.com/api/usage-summary' => Http::response($this->summaryPayload(), 200),
            'cursor.com/api/dashboard/get-filtered-usage-events' => Http::response($this->eventsPayload(), 200),
        ]);

        $snapshot = app(CursorUsage::class)->snapshot();

        $this->assertSame('dashboard', $snapshot['source']);
        $this->assertSame('pro', $snapshot['live']['membership_type']);
        $this->assertSame(40, $snapshot['live']['plan']['used']);
        $this->assertSame(1234, $snapshot['live']['on_demand']['used_cents']);
        $this->assertSame(2, $snapshot['live']['events']['total_events']);
        $this->assertSame('composer-2', $snapshot['live']['events']['by_model'][0]['model']);
        $this->assertSame(2, $snapshot['live']['events']['by_model'][0]['events']);
        $this->assertEqualsWithDelta(15.5, $snapshot['live']['events']['by_model'][0]['charged_cents'], 0.01);
        $this->assertNull($snapshot['error']);
    }

    public function test_report_maps_plan_and_on_demand(): void
    {
        config(['cursor-usage.session_token' => $this->jwt(now()->addDay()->timestamp)]);

        Http::fake([
            'cursor.com/api/usage-summary' => Http::response($this->summaryPayload(), 200),
            'cursor.com/api/dashboard/get-filtered-usage-events' => Http::response($this->eventsPayload(), 200),
        ]);

        $report = app(CursorUsage::class)->report();

        $this->assertTrue($report->ok());
        $this->assertSame(70, $report->get('plan_remaining_pct'));
        $this->assertEqualsWithDelta(12.34, $report->get('on_demand_used'), 0.001);
        $this->assertSame('composer-2', $report->get('models')[0]['model']);
        $this->assertEqualsWithDelta(0.16, $report->get('models')[0]['charged'], 0.01);
        $this->assertSame('ok', $report->get('tone_plan'));
    }

    public function test_custom_token_resolver_is_used(): void
    {
        $this->app->instance(TokenResolver::class, new class implements TokenResolver
        {
            public function token(): ?string
            {
                return 'custom-token';
            }
        });
        $this->app->forgetInstance(CursorUsage::class);

        Http::fake([
            'cursor.com/api/usage-summary' => Http::response($this->summaryPayload(), 200),
            'cursor.com/api/dashboard/get-filtered-usage-events' => Http::response($this->eventsPayload(), 200),
        ]);

        $this->assertTrue(app(CursorUsage::class)->report()->ok());

        Http::assertSent(function ($request) {
            return str_contains((string) $request->header('Cookie')[0], 'WorkosCursorSessionToken=custom-token');
        });
    }

    public function test_facade_report_without_cookie(): void
    {
        $this->assertTrue(CursorUsageFacade::report()->needsCookie());
    }

    /**
     * @return array<string, mixed>
     */
    private function summaryPayload(): array
    {
        return [
            'billingCycleStart' => '2026-08-01T00:00:00.000Z',
            'billingCycleEnd' => '2026-09-01T00:00:00.000Z',
            'membershipType' => 'pro',
            'individualUsage' => [
                'plan' => [
                    'used' => 40,
                    'limit' => 100,
                    'remaining' => 60,
                    'autoPercentUsed' => 10,
                    'apiPercentUsed' => 20,
                    'totalPercentUsed' => 30,
                ],
                'onDemand' => [
                    'enabled' => true,
                    'used' => 1234,
                    'limit' => null,
                    'remaining' => null,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function eventsPayload(): array
    {
        return [
            'totalUsageEventsCount' => 2,
            'usageEventsDisplay' => [
                [
                    'timestamp' => '1770000000000',
                    'model' => 'composer-2',
                    'kind' => 'USAGE_EVENT_KIND_INCLUDED_IN_BUSINESS',
                    'chargedCents' => 10.5,
                    'usageBasedCosts' => '$0.11',
                    'tokenUsage' => [
                        'inputTokens' => 100,
                        'outputTokens' => 50,
                        'cacheWriteTokens' => 10,
                    ],
                ],
                [
                    'timestamp' => '1770000001000',
                    'model' => 'composer-2',
                    'kind' => 'USAGE_EVENT_KIND_USAGE_BASED',
                    'chargedCents' => 5,
                    'tokenUsage' => [
                        'inputTokens' => 20,
                        'outputTokens' => 10,
                        'cacheWriteTokens' => 0,
                    ],
                ],
            ],
        ];
    }
}
