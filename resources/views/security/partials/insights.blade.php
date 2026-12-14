{{-- مؤشرات ومخططات سجل التدقيق. المتغير: $auditInsights (من AuditLogController) --}}
@php
    $ai = $auditInsights ?? [];
    $aiDaily = is_array($ai['daily'] ?? null) ? $ai['daily'] : [];
    $aiActions = is_array($ai['actions'] ?? null) ? $ai['actions'] : [];
    $aiTotal = array_sum(array_map(fn ($d) => (int) ($d['count'] ?? 0), $aiDaily));
    $aiMax = max(1, ...array_map(fn ($d) => (int) ($d['count'] ?? 0), $aiDaily ?: [['count' => 0]]));
    $aiActMax = max(1, ...array_values($aiActions ?: [0]));
@endphp

<div class="ui-kpis">
    <div class="ui-kpi k1"><span class="ui-kpi-icon" data-icon="audit" aria-hidden="true"></span><div><span>عمليات آخر 14 يوماً</span><strong>{{ $aiTotal }}</strong></div></div>
    <div class="ui-kpi k2"><span class="ui-kpi-icon" data-icon="chart" aria-hidden="true"></span><div><span>عمليات اليوم</span><strong>{{ (int) ($ai['today'] ?? 0) }}</strong></div></div>
    <div class="ui-kpi k3"><span class="ui-kpi-icon" data-icon="users" aria-hidden="true"></span><div><span>مستخدمون نشطون</span><strong>{{ (int) ($ai['actors'] ?? 0) }}</strong></div></div>
    <div class="ui-kpi k4"><span class="ui-kpi-icon" data-icon="shield" aria-hidden="true"></span><div><span>محاولات دخول فاشلة</span><strong>{{ (int) ($ai['failed_logins'] ?? 0) }}</strong></div></div>
</div>

@if ($aiTotal > 0)
<div class="ui-charts">
    <article class="ui-chart">
        <div class="ui-chart-head">
            <h3>النشاط اليومي<small>آخر 14 يوماً</small></h3>
            <button type="button" class="ui-chart-toggle" data-chart-toggle aria-pressed="false">جدول</button>
        </div>
        <div class="ui-chart-graphic">
            <ol class="ui-cols dense" aria-label="عدد العمليات لكل يوم">
                @foreach ($aiDaily as $d)
                    @php $c = (int) ($d['count'] ?? 0); $step = $c > 0 ? max(1, (int) round($c / $aiMax * 20)) : 0; @endphp
                    <li title="{{ $d['label'] }}: {{ $c }}">
                        <span class="col-plot"><b>{{ $c ?: '' }}</b><i class="col-bar h-{{ $step }} {{ $loop->last ? 'now' : '' }}"></i></span>
                        <span class="col-lab">{{ $d['label'] }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
        <div class="ui-chart-table">
            <table><thead><tr><th>اليوم</th><th>العمليات</th></tr></thead><tbody>
                @foreach ($aiDaily as $d)<tr><td>{{ $d['label'] }}</td><td>{{ (int) ($d['count'] ?? 0) }}</td></tr>@endforeach
            </tbody></table>
        </div>
    </article>

    <article class="ui-chart">
        <div class="ui-chart-head">
            <h3>أكثر الإجراءات تكراراً</h3>
            <button type="button" class="ui-chart-toggle" data-chart-toggle aria-pressed="false">جدول</button>
        </div>
        <div class="ui-chart-graphic">
            <ul class="ui-hbars">
                @foreach ($aiActions as $label => $count)
                    <li>
                        <span title="{{ $label }}">{{ \Illuminate\Support\Str::limit((string) $label, 24) }}</span>
                        <span class="track"><span class="fill t-{{ $loop->index % 5 }}" data-value="{{ round($count / $aiActMax * 100, 1) }}"></span></span>
                        <b>{{ $count }}</b>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="ui-chart-table">
            <table><thead><tr><th>الإجراء</th><th>العدد</th></tr></thead><tbody>
                @foreach ($aiActions as $label => $count)<tr><td>{{ $label }}</td><td>{{ $count }}</td></tr>@endforeach
            </tbody></table>
        </div>
    </article>
</div>
@endif
