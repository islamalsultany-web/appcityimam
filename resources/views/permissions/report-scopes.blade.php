@php
    $reportOptions = \App\Support\ReportAccess::options();
    $selectedReportScopes = old('report_scopes', isset($user) ? ($user->report_scopes ?? []) : []);
@endphp
<div class="field full">
    @include('report-organization.navigation')
    <h3>الوصول إلى تقارير الشعب والوحدات</h3>
    <p>فعّل صلاحية «الوصول إلى برنامج التقارير الرسمية» أعلاه. يمكن اختيار أكثر من شعبة أو وحدة. اختيار الشعبة يتيح الاطلاع على جميع تقاريرها ووحداتها، واختيار الوحدة يتيح تقارير تلك الوحدة فقط. تبقى تقارير المستخدم الخاصة متاحة له، والتعديل والحذف لصاحب التقرير ومدير النظام.</p>
    @foreach (['divisions' => 'الشعب', 'units' => 'الوحدات'] as $scopeKey => $scopeLabel)
        <h4>{{ $scopeLabel }}</h4>
        <div class="actions">
            @forelse ($reportOptions[$scopeKey] as $optionKey => $optionLabel)
                @php($optionValue = $scopeKey === 'divisions' ? $optionLabel : $optionKey)
                <label class="btn label-btn">
                    <input type="checkbox" name="report_scopes[{{ $scopeKey }}][]" value="{{ $optionValue }}" @checked(in_array($optionValue, $selectedReportScopes[$scopeKey] ?? [], true))>
                    {{ $optionLabel }}
                </label>
            @empty
                <p>لا توجد {{ $scopeLabel }} مسجلة بعد. تُجمع الخيارات من بيانات المنتسبين والتقارير.</p>
            @endforelse
        </div>
    @endforeach
</div>
