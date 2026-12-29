{{-- نافذة الكاميرا المشتركة بين الدخول والتفعيل. المتغير: faceAction --}}
<link rel="stylesheet" href="{{ asset('css/face-scanner.css') }}?v=20261229-2">
<dialog class="fs-dialog" id="faceScanner" aria-labelledby="fsTitle"
        data-action="{{ $faceAction }}" data-token="{{ csrf_token() }}" data-assets="{{ asset('vendor/face-api') }}">
    <h2 id="fsTitle">بصمة الوجه</h2>
    <div class="fs-frame" id="fsFrame">
        <video id="fsVideo" autoplay playsinline muted></video>
    </div>
    <input type="file" id="fsPhoto" accept="image/*" capture="user" hidden>
    <p class="fs-status" id="fsStatus" role="status" aria-live="polite">جارٍ التجهيز…</p>
    <div class="fs-actions">
        <button type="button" class="btn primary" id="fsRetry" hidden>إعادة المحاولة</button>
        <button type="button" class="btn" id="fsClose">إلغاء</button>
    </div>
</dialog>
<script src="{{ asset('js/face-scanner.js') }}?v=20261229-2" defer></script>
