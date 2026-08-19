<?php

namespace EeKay\CursorUsage\Console;

use EeKay\CursorUsage\CursorUsage;
use Illuminate\Console\Command;

class ShowCursorUsageCommand extends Command
{
    protected $signature = 'cursor-usage {--fresh : Bypass the usage cache}';

    protected $description = 'Print Cursor AI usage for the configured session cookie';

    public function handle(CursorUsage $usage): int
    {
        $report = $usage->report((bool) $this->option('fresh'));
        $data = $report->toArray();

        if (! $report->ok()) {
            $this->error($report->error() ?: 'Cursor usage is not available.');

            $this->line(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Cursor %s · plan remaining %s / %s · on-demand $%s',
            $data['membership_type'] ?? 'unknown',
            $data['plan_remaining'] ?? '—',
            $data['plan_limit'] ?? '—',
            number_format((float) ($data['on_demand_used'] ?? 0), 2)
        ));

        $this->line(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');

        return self::SUCCESS;
    }
}
