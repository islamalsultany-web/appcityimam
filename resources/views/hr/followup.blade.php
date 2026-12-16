<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>الخدمات الإدارية</title>
<link rel="stylesheet" href="{{ asset('css/cairo-font.css') }}">
<style nonce="{{ $cspNonce }}">
    body { margin: 0; font-family: 'Cairo', sans-serif; background: #0f172a; color: #e8edf7; }
    .page { max-width: 1200px; margin: 0 auto; padding: 24px 16px 48px; }
    a { color: #f3c542; }
    h1 { margin: 0 0 8px; font-size: 1.8rem; }
    .sub { color: #b8c1d5; margin: 0 0 18px; }
    .toolbar, .card, .error { background: rgba(245,245,245,.96); color: #0f172a; border-radius: 16px; padding: 16px; margin-bottom: 16px; }
    .error { background: #fff1f2; color: #9f1239; }
    form { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; }
    label { display: block; font-size: .9rem; margin-bottom: 4px; }
    input { border: 1px solid rgba(15,23,42,.16); border-radius: 10px; padding: 8px 10px; font: inherit; }
    button, .back { background: #0f172a; color: #fff; border: 0; border-radius: 10px; padding: 9px 14px; text-decoration: none; display: inline-block; }
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; margin-bottom: 8px; }
    a.stat { display: block; background: rgba(245,245,245,.96); color: #0f172a; border-radius: 14px; padding: 12px; text-decoration: none; border: 2px solid transparent; }
    a.stat strong { display: block; font-size: 1.4rem; }
    a.stat:hover, a.stat.active { border-color: #0f766e; }
    .filter-note { margin: 0 0 16px; color: #b8c1d5; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: right; padding: 8px; border-bottom: 1px solid rgba(15,23,42,.08); vertical-align: top; }
    th { color: #5f6674; font-weight: 700; }
    .meta { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 8px; }
    h2 { margin: 0 0 10px; font-size: 1.15rem; }
</style>
<link rel="stylesheet" href="{{ asset('css/responsive-shell.css') }}">
@include('partials.theme-head')
</head>
<body class="app-ui followup-page followup-hr">
@include('partials.workspace-header')
<main class="page" id="main-content" tabindex="-1">
    <p><a class="back" href="{{ route('home') }}">العودة إلى البوابة</a></p>
    <h1>الخدمات الإدارية</h1>
    <p class="sub">بيانات المتابعة تُجلب من نظام الموارد البشرية.</p>

    <div class="toolbar">
        <form method="GET" action="{{ route('hr.followup') }}">
            @if ($canSearch)
                <div>
                    <label for="q">الرقم الوظيفي أو رقم الباج أو الاسم</label>
                    <input id="q" name="q" value="{{ $queryText }}" required>
                </div>
            @endif
            <div>
                <label for="start_date">من تاريخ</label>
                <input id="start_date" name="start_date" type="date" value="{{ $startDate }}">
            </div>
            <div>
                <label for="end_date">إلى تاريخ</label>
                <input id="end_date" name="end_date" type="date" value="{{ $endDate }}">
            </div>
            @if ($section)
                <input type="hidden" name="section" value="{{ $section }}">
            @endif
            <button type="submit">عرض</button>
        </form>
    </div>

    @if ($error)
        <div class="error">{{ $error }}</div>
    @endif

    @if ($report)
        @php
            $employee = $report['employee'] ?? [];
            $counts = $report['counts'] ?? [];
        @endphp
        <div class="card">
            <div class="meta">
                <span><strong>الاسم:</strong> {{ $employee['full_name'] ?? '-' }}</span>
                <span><strong>الرقم الوظيفي:</strong> {{ $employee['employee_number'] ?? '-' }}</span>
                <span><strong>الباج:</strong> {{ $employee['badge_number'] ?? '-' }}</span>
                <span><strong>الشعبة:</strong> {{ $employee['division_name'] ?? '-' }}</span>
                <span><strong>الوحدة:</strong> {{ $employee['unit_name'] ?? '-' }}</span>
                <span><strong>العنوان:</strong> {{ $employee['job_title'] ?? '-' }}</span>
            </div>
        </div>

        @php
            $panels = [
                'leaves' => ['label' => 'سجلات الإجازات', 'count' => $counts['leave_records'] ?? 0, 'title' => 'الإجازات', 'headers' => ['من', 'إلى', 'النوع', 'الأيام', 'ملاحظة'], 'rows' => collect($report['leaves'] ?? [])->map(fn ($row) => [$row['from_date'] ?? '-', $row['to_date'] ?? '-', $row['status'] ?? '-', $row['days'] ?? '-', $row['note'] ?? '-'])->all()],
                'balance' => ['label' => 'رصيد الإجازة المتبقي', 'count' => $counts['remaining_leave_balance'] ?? 0, 'title' => 'رصيد الإجازة المتبقي', 'headers' => null, 'rows' => []],
                'hourly_leaves' => ['label' => 'إجازات زمنية', 'count' => $counts['hourly_leaves'] ?? 0, 'title' => 'الإجازات الزمنية', 'headers' => ['التاريخ', 'اليوم', 'من', 'إلى', 'الساعات'], 'rows' => collect($report['hourly_leaves'] ?? [])->map(fn ($row) => [$row['leave_date'] ?? '-', $row['day_name'] ?? '-', $row['start_time'] ?? '-', $row['end_time'] ?? '-', $row['hours'] ?? '-'])->all()],
                'appreciation_letters' => ['label' => 'كتب الشكر', 'count' => $counts['appreciation_letters'] ?? 0, 'title' => 'كتب الشكر', 'headers' => ['النوع', 'الرقم', 'التاريخ', 'الموضوع'], 'rows' => collect($report['appreciation_letters'] ?? [])->map(fn ($row) => [$row['letter_type'] ?? '-', $row['letter_number'] ?? '-', $row['letter_date'] ?? '-', $row['subject'] ?? '-'])->all()],
                'annual_increments' => ['label' => 'علاوات', 'count' => $counts['annual_increments'] ?? 0, 'title' => 'العلاوات', 'headers' => ['التسلسل', 'التاريخ', 'رقم الكتاب', 'الشعبة'], 'rows' => collect($report['annual_increments'] ?? [])->map(fn ($row) => [$row['increment_seq'] ?? '-', $row['increment_date'] ?? '-', $row['letter_number'] ?? '-', $row['division_name'] ?? '-'])->all()],
                'penalties' => ['label' => 'عقوبات', 'count' => $counts['penalties'] ?? 0, 'title' => 'العقوبات', 'headers' => ['رقم الكتاب', 'التاريخ', 'النوع', 'الموضوع'], 'rows' => collect($report['penalties'] ?? [])->map(fn ($row) => [$row['book_number'] ?? '-', $row['book_date'] ?? '-', $row['penalty_type'] ?? '-', $row['subject'] ?? '-'])->all()],
                'land_plots' => ['label' => 'قطع الأراضي', 'count' => $counts['land_plots'] ?? 0, 'title' => 'قطع الأراضي', 'headers' => ['رقم القطعة', 'المساحة', 'المنطقة', 'الاستحقاق'], 'rows' => collect($report['land_plots'] ?? [])->map(fn ($row) => [$row['plot_number'] ?? '-', $row['plot_area'] ?? '-', $row['region'] ?? '-', $row['eligibility'] ?? '-'])->all()],
            ];
        @endphp
        <div class="stats">
            @foreach ($panels as $key => $panel)
                <a class="stat {{ $section === $key ? 'active' : '' }}" href="{{ route('hr.followup', $section === $key ? $filters : array_merge($filters, ['section' => $key])) }}">
                    <strong>{{ $panel['count'] }}</strong>{{ $panel['label'] }}
                </a>
            @endforeach
        </div>
        <p class="filter-note">انقر البطاقة لعرض بياناتها فقط، وانقر البطاقة المحددة مرة أخرى لعرض كل الأقسام.</p>

        @foreach ($panels as $key => $panel)
            @continue($section !== null && $section !== $key)
            @continue($section === null && $key === 'balance')
            <div class="card">
                <h2>{{ $panel['title'] }}</h2>
                @if ($panel['headers'] === null)
                    <p>الرصيد المتبقي: <strong>{{ $panel['count'] }}</strong></p>
                @else
                    @include('hr.partials.table', ['headers' => $panel['headers'], 'rows' => $panel['rows']])
                @endif
            </div>
        @endforeach
    @endif
</main>
</body>
</html>
