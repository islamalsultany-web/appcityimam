@extends('users.layout')
@section('title', 'إدارة الوحدات')
@section('page-title', 'إدارة الوحدات التابعة للشعب')
@section('content')
    @include('report-organization.navigation')
    @if(\App\Support\AppAuth::can(request(), 'report-organization.units.create'))
        <h3>إضافة وحدة</h3>
        <form method="post" action="{{ route('report-organization.units.store') }}" class="form-grid">
            @csrf
            <div class="field"><label>الشعبة التابعة لها</label>
                <select name="report_division_id" required>
                    <option value="">اختر الشعبة</option>
                    @foreach($divisions as $division)<option value="{{ $division->id }}" @selected((string) old('report_division_id') === (string) $division->id)>{{ $division->name }}</option>@endforeach
                </select>
            </div>
            <div class="field"><label>اسم الوحدة</label><input name="name" required maxlength="80" value="{{ old('name') }}"></div>
            <div class="actions"><button class="btn primary" @disabled($divisions->isEmpty())>إضافة وحدة</button></div>
        </form>
        @if($divisions->isEmpty())<p>أضف شعبة أولاً لتتمكن من إضافة الوحدات التابعة لها.</p>@endif
    @endif
    <h3>الوحدات المسجلة</h3>
    @forelse($units as $unit)
        <div class="actions">
            <strong>{{ $unit->division->name }} / {{ $unit->name }}</strong>
            @if(\App\Support\AppAuth::can(request(), 'report-organization.units.update'))
                <form method="post" action="{{ route('report-organization.units.update', $unit) }}">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $unit->name }}" aria-label="اسم الوحدة" required maxlength="80">
                    <button class="btn">حفظ التعديل</button>
                </form>
            @endif
            @if(\App\Support\AppAuth::can(request(), 'report-organization.units.delete'))
                <form method="post" action="{{ route('report-organization.units.destroy', $unit) }}">
                    @csrf @method('DELETE') <button class="btn danger">حذف الوحدة</button>
                </form>
            @endif
        </div>
    @empty
        <p>لم تُضف وحدات بعد.</p>
    @endforelse
    <p>لا يمكن حذف أو تغيير اسم وحدة مرتبطة بمنتسبين أو تقارير أو صلاحيات.</p>
@endsection
