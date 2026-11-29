@php
    $organizationOptions = \App\Support\ReportAccess::options();
    $organizationPairs = array_map(fn ($key) => json_decode($key, true), array_keys($organizationOptions['units']));
    $selectedDivision = $selectedDivision ?? '';
    $selectedUnit = $selectedUnit ?? '';
@endphp
<div class="field">
    <label for="division">الشعبة</label>
    <select id="division" name="division">
        <option value="">{{ ($organizationFilter ?? false) ? 'جميع الشعب' : 'اختر الشعبة' }}</option>
        @foreach($organizationOptions['divisions'] as $divisionName)
            <option value="{{ $divisionName }}" @selected($selectedDivision === $divisionName)>{{ $divisionName }}</option>
        @endforeach
    </select>
</div>
<div class="field">
    <label for="unit">الوحدة</label>
    <select id="unit" name="unit" data-selected-unit="{{ $selectedUnit }}">
        <option value="">{{ ($organizationFilter ?? false) ? 'جميع الوحدات' : 'بدون وحدة / اختر الوحدة' }}</option>
        @foreach($organizationPairs as [$divisionName, $unitName])
            @if($divisionName === $selectedDivision)
                <option value="{{ $unitName }}" @selected($selectedUnit === $unitName)>{{ $unitName }}</option>
            @endif
        @endforeach
    </select>
</div>
<script nonce="{{ $cspNonce }}" type="application/json" id="user-organization-options">{!! json_encode($organizationPairs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
<script src="{{ asset('js/user-organization.js') }}" defer></script>
