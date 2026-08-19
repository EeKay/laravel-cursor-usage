<?php

namespace EeKay\CursorUsage\Tests;

use Illuminate\Support\Facades\Http;

class ShowCursorUsageCommandTest extends TestCase
{
    public function test_command_fails_without_cookie(): void
    {
        $this->artisan('cursor-usage')
            ->assertFailed()
            ->expectsOutputToContain('No Cursor session cookie');
    }

    public function test_command_prints_json_on_success(): void
    {
        config(['cursor-usage.session_token' => $this->jwt(now()->addDay()->timestamp)]);

        Http::fake([
            'cursor.com/api/usage-summary' => Http::response([
                'membershipType' => 'pro',
                'individualUsage' => [
                    'plan' => ['used' => 10, 'limit' => 100, 'remaining' => 90, 'totalPercentUsed' => 10],
                    'onDemand' => ['enabled' => false, 'used' => 0],
                ],
            ], 200),
            'cursor.com/api/dashboard/get-filtered-usage-events' => Http::response([
                'totalUsageEventsCount' => 0,
                'usageEventsDisplay' => [],
            ], 200),
        ]);

        $this->artisan('cursor-usage')
            ->assertSuccessful()
            ->expectsOutputToContain('"membership_type": "pro"');
    }
}
