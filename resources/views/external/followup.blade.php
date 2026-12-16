<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $title }}</title>
<link rel="stylesheet" href="{{ asset('css/cairo-font.css') }}">
<style nonce="{{ $cspNonce }}">
    body { margin: 0; font-family: 'Cairo', sans-serif; background: #0f172a; color: #e8edf7; }
    .page { max-width: 1200px; margin: 0 auto; padding: 24px 16px 48px; }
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
    .meta { display: flex; flex-wrap: wrap; gap: 12px; }
    h2 { margin: 0 0 10px; font-size: 1.15rem; }
    .table-wrap { overflow-x: auto; }
</style>
<link rel="stylesheet" href="{{ asset('css/responsive-shell.css') }}">
@include('partials.theme-head')
</head>
<body class="app-ui followup-page followup-{{ $system ?? 'external' }}">
@include('partials.workspace-header')
<main class="page" id="main-content" tabindex="-1">
    <p><a class="back" href="{{ route('home') }}">العودة إلى البوابة</a></p>
    <h1>{{ $title }}</h1>
    <p class="sub">{{ $subtitle }}</p>

    <div class="toolbar">
        <form method="GET">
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
        @php $employee = $report['employee'] ?? []; @endphp
        <div class="card">
            <div class="meta">
                <span><strong>الاسم:</strong> {{ $employee['full_name'] ?? '-' }}</span>
                <span><strong>الرقم الوظيفي:</strong> {{ $employee['employee_number'] ?? '-' }}</span>
                <span><strong>الباج:</strong> {{ $employee['badge_number'] ?? '-' }}</span>
                @if (!empty($employee['department']))
                    <span><strong>القسم:</strong> {{ $employee['department'] }}</span>
                @endif
                @if (!empty($employee['division_name']))
                    <span><strong>الشعبة:</strong> {{ $employee['division_name'] }}</span>
                @endif
                @if (!empty($employee['job_title']))
                    <span><strong>العنوان:</strong> {{ $employee['job_title'] }}</span>
                @endif
            </div>
        </div>
        <div class="stats">
            @foreach ($report['sections'] ?? [] as $item)
                @php
                    $key = (string) ($item['key'] ?? '');
                    $statValue = $item['count'] ?? 0;
                    // العلاوات السنوية: اعرض تسلسل آخر علاوة مضافة (أول صف، لأن الصفوف مرتبة من الأحدث) بدلاً من عدد السجلات.
                    if ($key === 'annual_increments') {
                        $seqIndex = array_search('تسلسل', array_values($item['columns'] ?? []), true);
                        $latestRow = ($item['rows'] ?? [])[0] ?? null;
                        $latestSeq = ($seqIndex !== false && is_array($latestRow)) ? (array_values($latestRow)[$seqIndex] ?? null) : null;
                        if ($latestSeq !== null && trim((string) $latestSeq) !== '' && trim((string) $latestSeq) !== '-') {
                            $statValue = $latestSeq;
                        }
                    }
                @endphp
                <a class="stat {{ $section === $key ? 'active' : '' }}" href="{{ route(request()->route()->getName(), $section === $key ? $filters : array_merge($filters, ['section' => $key])) }}">
                    <strong>{{ $statValue }}</strong>{{ $item['label'] ?? '' }}
                </a>
            @endforeach
        </div>
        <p class="filter-note">انقر البطاقة لعرض بياناتها فقط، وانقر البطاقة المحددة مرة أخرى لعرض كل الأقسام.</p>
        @foreach ($report['sections'] ?? [] as $item)
            @continue($section !== null && $section !== ($item['key'] ?? null))
            <div class="card">
                <h2>{{ $item['label'] ?? '' }}</h2>
                @include('hr.partials.table', ['headers' => $item['columns'] ?? [], 'rows' => $item['rows'] ?? []])
            </div>
        @endforeach
    @endif
</main>
</body>
</html>
