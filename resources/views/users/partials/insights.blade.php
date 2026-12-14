{{-- مؤشرات ومخططات صفحة المستخدمين. المتغير: $userInsights (من AppUserController) --}}
@php
    $ui = $userInsights ?? [];
    $uiTotal = (int) ($ui['total'] ?? 0);
    $uiRoles = is_array($ui['roles'] ?? null) ? $ui['roles'] : [];
    $uiDivisions = is_array($ui['divisions'] ?? null) ? $ui['divisions'] : [];
    $uiRoleKeys = ['asker' => 'chart-1', 'responder' => 'chart-2', 'reviewer' => 'chart-3', 'admin' => 'chart-6'];
    $uiRoleSegments = [];
    foreach ($uiRoleKeys as $roleKey => $colorKey) {
        $uiRoleSegments[] = ['label' => \App\Models\AppUser::ROLE_LABELS[$roleKey] ?? $roleKey, 'count' => (int) ($uiRoles[$roleKey] ?? 0), 'key' => $colorKey];
    }
    $uiOther = array_sum(array_diff_key($uiRoles, $uiRoleKeys));
    if ($uiOther > 0) {
        $uiRoleSegments[] = ['label' => 'أخرى', 'count' => $uiOther, 'key' => 'chart-5'];
    }
    $uiSegTotal = max(1, array_sum(array_column($uiRoleSegments, 'count')));
    $uiDivMax = max(1, ...array_values($uiDivisions ?: [0]));
    $uiStaff = (int) ($uiRoles['responder'] ?? 0) + (int) ($uiRoles['reviewer'] ?? 0) + (int) ($uiRoles['admin'] ?? 0);
@endphp

<div class="ui-kpis">
    <div class="ui-kpi k1"><span class="ui-kpi-icon" data-icon="users" aria-hidden="true"></span><div><span>كل المستخدمين</span><strong>{{ $uiTotal }}</strong></div></div>
    <div class="ui-kpi k2"><span class="ui-kpi-icon" data-icon="plus" aria-hidden="true"></span><div><span>أضيفوا هذا الشهر</span><strong>{{ (int) ($ui['new_month'] ?? 0) }}</strong></div></div>
    <div class="ui-kpi k3"><span class="ui-kpi-icon" data-icon="shield" aria-hidden="true"></span><div><span>مجيبون ومدققون ومدراء</span><strong>{{ $uiStaff }}</strong></div></div>
    <div class="ui-kpi k5"><span class="ui-kpi-icon" data-icon="key" aria-hidden="true"></span><div><span>لديهم رقم وظيفي</span><strong>{{ (int) ($ui['with_employee_number'] ?? 0) }}</strong></div></div>
</div>

@if ($uiTotal > 0)
<div class="ui-charts">
    <article class="ui-chart">
        <div class="ui-chart-head">
            <h3>المستخدمون حسب الدور</h3>
            <button type="button" class="ui-chart-toggle" data-chart-toggle aria-pressed="false">جدول</button>
        </div>
        <div class="ui-chart-graphic">
            <div class="ui-ring-wrap">
                <svg class="ui-ring" viewBox="0 0 42 42" role="img" aria-label="توزيع المستخدمين حسب الدور">
                    <circle class="ring-bg" cx="21" cy="21" r="15.915" fill="none" stroke-width="5.5"></circle>
                    @php $uiOffset = 25; @endphp
                    @foreach ($uiRoleSegments as $seg)
                        @if ($seg['count'] > 0)
                            @php $pct = $seg['count'] / $uiSegTotal * 100; @endphp
                            <circle cx="21" cy="21" r="15.915" fill="none" class="ring-seg k-{{ $seg['key'] }}" stroke-width="5.5"
                                    stroke-dasharray="{{ round($pct, 2) }} {{ round(100 - $pct, 2) }}" stroke-dashoffset="{{ round($uiOffset, 2) }}"><title>{{ $seg['label'] }}: {{ $seg['count'] }}</title></circle>
                            @php $uiOffset -= $pct; @endphp
                        @endif
                    @endforeach
                    <text class="ring-num" x="21" y="22.5" text-anchor="middle">{{ $uiTotal }}</text>
                    <text class="ring-cap" x="21" y="27.5" text-anchor="middle">مستخدم</text>
                </svg>
                <ul class="ui-legend">
                    @foreach ($uiRoleSegments as $seg)
                        <li><i class="k-{{ $seg['key'] }}"></i>{{ $seg['label'] }} <b>{{ $seg['count'] }}</b></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="ui-chart-table">
            <table><thead><tr><th>الدور</th><th>العدد</th></tr></thead><tbody>
                @foreach ($uiRoleSegments as $seg)<tr><td>{{ $seg['label'] }}</td><td>{{ $seg['count'] }}</td></tr>@endforeach
            </tbody></table>
        </div>
    </article>

    <article class="ui-chart">
        <div class="ui-chart-head">
            <h3>أكثر الشعب عدداً<small>أعلى 8 شعب</small></h3>
            <button type="button" class="ui-chart-toggle" data-chart-toggle aria-pressed="false">جدول</button>
        </div>
        <div class="ui-chart-graphic">
            @if ($uiDivisions)
                <ul class="ui-hbars">
                    @foreach ($uiDivisions as $division => $count)
                        <li>
                            <span title="{{ $division }}">{{ \Illuminate\Support\Str::limit((string) $division, 22) }}</span>
                            <span class="track"><span class="fill t-{{ $loop->index % 5 }}" data-value="{{ round($count / $uiDivMax * 100, 1) }}"></span></span>
                            <b>{{ $count }}</b>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="ui-empty">لم تُحدد شعب للمستخدمين بعد.</p>
            @endif
        </div>
        <div class="ui-chart-table">
            <table><thead><tr><th>الشعبة</th><th>العدد</th></tr></thead><tbody>
                @forelse ($uiDivisions as $division => $count)<tr><td>{{ $division }}</td><td>{{ $count }}</td></tr>@empty<tr><td colspan="2">لا توجد بيانات</td></tr>@endforelse
            </tbody></table>
        </div>
    </article>
</div>
@endif
