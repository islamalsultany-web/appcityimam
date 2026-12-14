{{--
    لوحة الترحيب والمخططات (المستفسر / المجيب / المدقق).
    المتغيرات: $stats (موجود أصلاً)، $insights (من buildInsights)، $insightsMode = asker|responder|reviewer
    المخططات SVG وCSS فقط، بدون مكتبات وبدون style داخل الوسوم (متوافقة مع CSP).
--}}
@php
    $insights = $insights ?? [];
    $mode = $insightsMode ?? 'responder';
    $stats = $stats ?? [];
    $monthly = is_array($insights['monthly'] ?? null) ? $insights['monthly'] : [];
    $types = is_array($insights['types'] ?? null) ? $insights['types'] : [];
    $typeLabels = ['financial' => 'مالي', 'administrative' => 'إداري', 'technical' => 'تقني', 'warehouse' => 'مخزني', 'other' => 'أخرى'];

    $uiUser = \App\Support\AppAuth::user(request());
    $uiName = $uiUser ? (string) $uiUser->username : '';

    $total = (int) ($stats['all'] ?? 0);
    if ($mode === 'reviewer') {
        $doneCount = (int) ($stats['approved'] ?? 0);
        $doneLabel = 'معتمد';
        $segments = [
            ['label' => 'معتمد', 'count' => (int) ($stats['approved'] ?? 0), 'key' => 'success'],
            ['label' => 'بانتظار التدقيق', 'count' => (int) ($stats['pending_review'] ?? 0), 'key' => 'chart-2'],
            ['label' => 'معاد للمجيب', 'count' => (int) ($stats['returned'] ?? 0), 'key' => 'chart-6'],
        ];
        $waiting = (int) ($stats['pending_review'] ?? 0);
        $summary = $waiting > 0 ? "لديك {$waiting} إجابة بانتظار التدقيق." : 'لا توجد إجابات بانتظار التدقيق حالياً.';
    } else {
        $doneCount = (int) ($stats['answered'] ?? 0);
        $doneLabel = 'تمت الإجابة';
        $segments = [
            ['label' => 'تمت الإجابة', 'count' => (int) ($stats['answered'] ?? 0), 'key' => 'success'],
            ['label' => 'بانتظار الرد', 'count' => (int) ($stats['pending'] ?? 0), 'key' => 'chart-2'],
            ['label' => 'قيد المعالجة', 'count' => (int) ($stats['in_progress'] ?? 0), 'key' => 'chart-3'],
            ['label' => 'بحاجة معلومات', 'count' => (int) ($stats['needs_info'] ?? 0), 'key' => 'chart-6'],
            ['label' => 'مغلق', 'count' => (int) ($stats['closed'] ?? 0), 'key' => 'chart-5'],
        ];
        $waiting = (int) ($stats['pending'] ?? 0);
        $summary = $mode === 'asker'
            ? ($total > 0 ? "أرسلت {$total} استفساراً، تمت الإجابة على {$doneCount} منها." : 'لم ترسل أي استفسار بعد.')
            : ($waiting > 0 ? "لديك {$waiting} استفساراً بانتظار الرد." : 'لا توجد استفسارات بانتظار الرد حالياً.');
    }
    $donePct = $total > 0 ? round($doneCount / $total * 100) : 0;

    // أعمدة شهرية
    $maxMonth = max(1, ...array_map(fn ($m) => (int) ($m['count'] ?? 0), $monthly ?: [['count' => 0]]));
    $monthTotal = array_sum(array_map(fn ($m) => (int) ($m['count'] ?? 0), $monthly));

    // الأنواع
    arsort($types);
    $typeMax = max(1, ...array_values($types ?: [0]));
@endphp

<section class="ui-hello" aria-label="ترحيب">
    <div>
        <h2 data-ui-greet="{{ $uiName }}">أهلاً بك{{ $uiName !== '' ? '، ' . $uiName : '' }}</h2>
        <p>{{ $summary }}</p>
    </div>
    <div class="ui-hello-time">
        <strong data-ui-clock>{{ now()->format('H:i') }}</strong>
        <span data-ui-today>{{ now()->format('Y/m/d') }}</span>
    </div>
</section>

<div class="ui-charts">
    {{-- الأعمدة الشهرية --}}
    <article class="ui-chart">
        <div class="ui-chart-head">
            <h3>{{ $mode === 'reviewer' ? 'الإجابات الواردة للتدقيق' : 'الاستفسارات' }} في آخر 6 أشهر<small>المجموع {{ $monthTotal }}</small></h3>
            <button type="button" class="ui-chart-toggle" data-chart-toggle aria-pressed="false">جدول</button>
        </div>
        <div class="ui-chart-graphic">
            @if ($monthly && $monthTotal > 0)
                <ol class="ui-cols" aria-label="عدد الاستفسارات لكل شهر">
                    @foreach ($monthly as $m)
                        @php
                            $count = (int) ($m['count'] ?? 0);
                            $step = $count > 0 ? max(1, (int) round($count / $maxMonth * 20)) : 0;
                        @endphp
                        <li title="{{ $m['label'] }}: {{ $count }}">
                            <span class="col-plot"><b>{{ $count }}</b><i class="col-bar h-{{ $step }} {{ $loop->last ? 'now' : '' }}"></i></span>
                            <span class="col-lab">{{ $m['label'] }}</span>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="ui-empty">لا توجد استفسارات في آخر 6 أشهر.</p>
            @endif
        </div>
        <div class="ui-chart-table">
            <table>
                <thead><tr><th>الشهر</th><th>العدد</th></tr></thead>
                <tbody>
                    @forelse ($monthly as $m)
                        <tr><td>{{ $m['label'] }}</td><td>{{ (int) ($m['count'] ?? 0) }}</td></tr>
                    @empty
                        <tr><td colspan="2">لا توجد بيانات</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    {{-- حلقة النسبة --}}
    <article class="ui-chart">
        <div class="ui-chart-head">
            <h3>توزيع الحالات<small>{{ $doneLabel }} {{ $donePct }}% من المجموع</small></h3>
            <button type="button" class="ui-chart-toggle" data-chart-toggle aria-pressed="false">جدول</button>
        </div>
        <div class="ui-chart-graphic">
            @if ($total > 0)
                <div class="ui-ring-wrap">
                    <svg class="ui-ring" viewBox="0 0 42 42" role="img" aria-label="{{ $doneLabel }} {{ $donePct }} بالمئة">
                        <circle class="ring-bg" cx="21" cy="21" r="15.915" fill="none" stroke-width="5.5"></circle>
                        @php $offset = 25; $segTotal = max(1, array_sum(array_column($segments, 'count'))); @endphp
                        @foreach ($segments as $seg)
                            @if ($seg['count'] > 0)
                                @php $pct = $seg['count'] / $segTotal * 100; @endphp
                                <circle cx="21" cy="21" r="15.915" fill="none" class="ring-seg k-{{ $seg['key'] }}" stroke-width="5.5"
                                        stroke-dasharray="{{ round($pct, 2) }} {{ round(100 - $pct, 2) }}" stroke-dashoffset="{{ round($offset, 2) }}">
                                    <title>{{ $seg['label'] }}: {{ $seg['count'] }}</title>
                                </circle>
                                @php $offset -= $pct; @endphp
                            @endif
                        @endforeach
                        <text class="ring-num" x="21" y="22.5" text-anchor="middle">{{ $donePct }}%</text>
                        <text class="ring-cap" x="21" y="27.5" text-anchor="middle">{{ $doneLabel }}</text>
                    </svg>
                    <ul class="ui-legend">
                        @foreach ($segments as $seg)
                            <li><i class="k-{{ $seg['key'] }}"></i>{{ $seg['label'] }} <b>{{ $seg['count'] }}</b></li>
                        @endforeach
                    </ul>
                </div>
            @else
                <p class="ui-empty">لا توجد بيانات لعرضها بعد.</p>
            @endif
        </div>
        <div class="ui-chart-table">
            <table>
                <thead><tr><th>الحالة</th><th>العدد</th></tr></thead>
                <tbody>
                    @foreach ($segments as $seg)
                        <tr><td>{{ $seg['label'] }}</td><td>{{ $seg['count'] }}</td></tr>
                    @endforeach
                    <tr><td><strong>المجموع</strong></td><td><strong>{{ $total }}</strong></td></tr>
                </tbody>
            </table>
        </div>
    </article>

    {{-- حسب النوع --}}
    @if ($types)
        <article class="ui-chart wide">
            <div class="ui-chart-head">
                <h3>حسب نوع الاستفسار</h3>
                <button type="button" class="ui-chart-toggle" data-chart-toggle aria-pressed="false">جدول</button>
            </div>
            <div class="ui-chart-graphic">
                <ul class="ui-hbars">
                    @foreach ($types as $type => $count)
                        <li>
                            <span>{{ $typeLabels[$type] ?? ($type ?: 'غير محدد') }}</span>
                            <span class="track"><span class="fill t-{{ $loop->index % 5 }}" data-value="{{ round($count / $typeMax * 100, 1) }}"></span></span>
                            <b>{{ $count }}</b>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="ui-chart-table">
                <table>
                    <thead><tr><th>النوع</th><th>العدد</th></tr></thead>
                    <tbody>
                        @foreach ($types as $type => $count)
                            <tr><td>{{ $typeLabels[$type] ?? ($type ?: 'غير محدد') }}</td><td>{{ $count }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </article>
    @endif
</div>
