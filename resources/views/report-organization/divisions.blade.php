@extends('users.layout')
@section('title', 'إدارة الشعب')
@section('page-title', 'إدارة الشعب')
@section('content')
    @include('report-organization.navigation')
    @if(\App\Support\AppAuth::can(request(), 'report-organization.divisions.create'))
        <h3>إضافة شعبة</h3>
        <form method="post" action="{{ route('report-organization.divisions.store') }}" class="form-grid">
            @csrf
            <div class="field"><label>اسم الشعبة</label><input name="name" required maxlength="80" value="{{ old('name') }}"></div>
            <div class="actions"><button class="btn primary">إضافة شعبة</button></div>
        </form>
    @endif
    <h3>الشعب المسجلة</h3>
    @forelse($divisions as $division)
        <div class="actions">
            <strong>{{ $division->name }} — عدد الوحدات: {{ $division->units_count }}</strong>
            @if(\App\Support\AppAuth::can(request(), 'report-organization.divisions.update'))
                <form method="post" action="{{ route('report-organization.divisions.update', $division) }}">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $division->name }}" aria-label="اسم الشعبة" required maxlength="80">
                    <button class="btn">حفظ التعديل</button>
                </form>
            @endif
            @if(\App\Support\AppAuth::can(request(), 'report-organization.divisions.delete'))
                <form method="post" action="{{ route('report-organization.divisions.destroy', $division) }}">
                    @csrf @method('DELETE') <button class="btn danger">حذف الشعبة</button>
                </form>
            @endif
        </div>
    @empty
        <p>لم تُضف شعب بعد.</p>
    @endforelse
    <p>لا يمكن حذف أو تغيير اسم جهة مرتبطة بمنتسبين أو تقارير أو صلاحيات. يجب إزالة الارتباطات أولاً.</p>
@endsection
