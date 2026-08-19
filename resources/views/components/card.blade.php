@php
    $report = $report ?? [];
    if (is_object($report) && method_exists($report, 'toArray')) {
        $report = $report->toArray();
    }
    $ok = (bool) ($report['ok'] ?? false);
    $planPct = (int) ($report['plan_remaining_pct'] ?? 0);
    $usedPct = (float) ($report['plan_used_pct'] ?? 0);
    $onDemandUsed = $report['on_demand_used'] ?? null;
    $models = $report['models'] ?? [];
    $tone = $report['tone_plan'] ?? 'ok';
    $toneColor = match ($tone) {
        'critical' => '#e11d48',
        'warn' => '#f59e0b',
        default => '#f97316',
    };
    $ring = ! empty($report['is_unlimited']) ? 100 : $planPct;
@endphp

<div class="cursor-usage-card" data-ok="{{ $ok ? '1' : '0' }}">
    <style>
        .cursor-usage-card { font-family: ui-sans-serif, system-ui, sans-serif; border: 1px solid #e5e7eb; border-radius: 12px; padding: 1.25rem; background: #0f172a; color: #e2e8f0; max-width: 42rem; }
        .cursor-usage-card h2 { margin: 0 0 .25rem; font-size: .7rem; letter-spacing: .18em; text-transform: uppercase; color: #fdba74; }
        .cursor-usage-card .sub { margin: 0 0 1rem; font-size: .8rem; color: #94a3b8; }
        .cursor-usage-card .error { background: rgba(251, 191, 36, .12); border: 1px solid rgba(251, 191, 36, .25); border-radius: .75rem; padding: .75rem 1rem; color: #fde68a; font-size: .875rem; }
        .cursor-usage-card .row { display: flex; flex-wrap: wrap; gap: 1.25rem; align-items: center; }
        .cursor-usage-card .meter { display: flex; align-items: center; gap: .75rem; }
        .cursor-usage-card .ring { position: relative; width: 4.5rem; height: 4.5rem; }
        .cursor-usage-card .ring span { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: .7rem; font-weight: 600; }
        .cursor-usage-card .value { font-size: 1.35rem; font-variant-numeric: tabular-nums; margin: 0; }
        .cursor-usage-card .muted { font-size: .75rem; color: #94a3b8; margin: .15rem 0 0; }
        .cursor-usage-card table { width: 100%; border-collapse: collapse; margin-top: 1rem; font-size: .8rem; }
        .cursor-usage-card th, .cursor-usage-card td { text-align: left; padding: .35rem 0; border-bottom: 1px solid rgba(255,255,255,.08); }
        .cursor-usage-card th { color: #94a3b8; font-weight: 500; }
        .cursor-usage-card td.num { text-align: right; font-variant-numeric: tabular-nums; }
    </style>

    <h2>Cursor AI usage</h2>
    <p class="sub">
        {{ $report['plan_label'] ?? $report['membership_type'] ?? 'Cursor' }}
        @if(! empty($report['billing_cycle_label']))
            · {{ $report['billing_cycle_label'] }}
        @endif
    </p>

    @unless($ok)
        <p class="error">{{ $report['error'] ?? 'Cursor usage is not available.' }}</p>
    @else
        <div class="row">
            <div class="meter">
                <div class="ring" aria-hidden="true">
                    <svg viewBox="0 0 36 36" width="72" height="72">
                        <g transform="rotate(-90 18 18)">
                            <circle cx="18" cy="18" r="15.5" fill="none" stroke="rgba(255,255,255,.08)" stroke-width="3.5"></circle>
                            <circle cx="18" cy="18" r="15.5" fill="none" stroke="{{ $toneColor }}" stroke-width="3.5" stroke-linecap="round"
                                stroke-dasharray="{{ $ring }} 100" pathLength="100"></circle>
                        </g>
                    </svg>
                    <span>{{ ! empty($report['is_unlimited']) ? '∞' : $planPct.'%' }}</span>
                </div>
                <div>
                    <p class="muted">Included remaining</p>
                    <p class="value">
                        @if(! empty($report['is_unlimited']))
                            ∞
                        @else
                            {{ $report['plan_remaining'] ?? '—' }}@isset($report['plan_limit']) / {{ $report['plan_limit'] }}@endisset
                        @endif
                    </p>
                    <p class="muted">{{ rtrim(rtrim(number_format($usedPct, 1), '0'), '.') }}% used</p>
                </div>
            </div>
            <div>
                <p class="muted">On-demand spend</p>
                <p class="value">
                    @if($onDemandUsed === null)
                        —
                    @else
                        ${{ number_format((float) $onDemandUsed, 2) }}
                    @endif
                </p>
                <p class="muted">{{ ($report['on_demand_enabled'] ?? false) ? 'enabled' : 'not enabled' }}</p>
            </div>
        </div>

        @if(count($models))
            <table>
                <thead>
                    <tr>
                        <th>Model</th>
                        <th class="num">Events</th>
                        <th class="num">Charged</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($models as $model)
                        <tr>
                            <td>{{ $model['model'] ?? 'unknown' }}</td>
                            <td class="num">{{ $model['events'] ?? 0 }}</td>
                            <td class="num">${{ number_format((float) ($model['charged'] ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endunless
</div>
