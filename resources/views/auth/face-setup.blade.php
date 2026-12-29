@extends('users.layout')

@section('title', 'الدخول ببصمة الوجه')
@section('page-title', 'الدخول ببصمة الوجه')

@section('header-actions')
    <a class="btn" href="{{ route('user.info') }}">معلومات المستخدم</a>
@endsection

@section('content')
    <p>
        @if ($enabled)
            <strong>بصمة الوجه مفعّلة على هذا الهاتف.</strong> يمكنك إعادة التسجيل إذا أصبح التعرف عليك صعباً.
        @else
            فعّلها على هاتفك مرة واحدة، ثم ادخل بعدها بالنظر إلى الكاميرا بدل كتابة كلمة المرور.
        @endif
    </p>
    <p class="muted">
        لا نحفظ صورتك، بل قياسات رقمية مشفّرة لوجهك. تعمل البصمة على هذا الهاتف وهذا المتصفح فقط، وتتوقف إذا تغيّرت كلمة المرور.
        لا تفعّلها على هاتف يستخدمه غيرك.
    </p>

    <form method="POST" action="{{ route('user.face.store') }}" id="faceEnroll" class="form-grid">
        @csrf
        <div class="field">
            <label for="current_password">كلمة المرور الحالية</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        </div>
        <div class="field full">
            <div class="actions">
                <button class="btn primary" type="submit">{{ $enabled ? 'إعادة تسجيل الوجه' : 'فتح الكاميرا وتفعيل البصمة' }}</button>
            </div>
        </div>
    </form>

    <form method="POST" action="{{ route('user.face.destroy') }}" data-confirm="إلغاء بصمة الوجه من جميع هواتفك؟">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn warn">إلغاء البصمة من جميع هواتفي</button>
    </form>

    @include('partials.face-scanner', ['faceAction' => route('user.face.store')])
    <script nonce="{{ $cspNonce }}">
        document.getElementById('faceEnroll').addEventListener('submit', function (event) {
            event.preventDefault();
            window.FaceScanner.open({ current_password: document.getElementById('current_password').value });
        });
    </script>
@endsection
