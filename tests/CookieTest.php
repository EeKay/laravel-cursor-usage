<?php

namespace EeKay\CursorUsage\Tests;

use EeKay\CursorUsage\Support\Cookie;
use Illuminate\Support\Carbon;

class CookieTest extends TestCase
{
    public function test_normalize_strips_cookie_name_prefix(): void
    {
        $this->assertSame('abc.def.ghi', Cookie::normalize('WorkosCursorSessionToken=abc.def.ghi'));
        $this->assertSame('abc.def.ghi', Cookie::normalize('  "abc.def.ghi"  '));
        $this->assertNull(Cookie::normalize('   '));
    }

    public function test_status_detects_expired_jwt(): void
    {
        $status = Cookie::status($this->jwt(now()->subHour()->timestamp));

        $this->assertTrue($status['set']);
        $this->assertTrue($status['expired']);
    }

    public function test_status_reads_user_id_prefixed_cookie(): void
    {
        $exp = now()->addDay()->timestamp;
        $status = Cookie::status('user_01TEST::'.$this->jwt($exp));

        $this->assertTrue($status['set']);
        $this->assertFalse($status['expired']);
        $this->assertNotNull($status['expires_at']);
        $this->assertTrue(Carbon::parse($status['expires_at'])->greaterThan(now()));
    }
}
