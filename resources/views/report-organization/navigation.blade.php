<div class="actions">
    @foreach(['divisions' => 'الشعب', 'units' => 'الوحدات'] as $kind => $label)
        @if(\App\Support\AppAuth::can(request(), "report-organization.$kind.view"))
            <a class="btn" href="{{ route("report-organization.$kind.index") }}">{{ $label }}</a>
        @endif
    @endforeach
</div>
