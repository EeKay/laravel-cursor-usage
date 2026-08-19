<?php

namespace EeKay\CursorUsage\Facades;

use EeKay\CursorUsage\Data\UsageReport;
use Illuminate\Support\Facades\Facade;

/**
 * @method static UsageReport report(bool $fresh = false)
 * @method static void forgetCache()
 * @method static array cookieStatus()
 * @method static array snapshot()
 * @method static array toReport(array $snapshot)
 *
 * @see \EeKay\CursorUsage\CursorUsage
 */
class CursorUsage extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \EeKay\CursorUsage\CursorUsage::class;
    }
}
