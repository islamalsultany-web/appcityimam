<a class="skip-link" href="#main-content">انتقل إلى المحتوى</a>
<header class="topbar">
    <a class="brand" href="{{ route('home') }}" aria-label="بوابة البرامج — الرئيسية">
        <div class="logo-wrap"><img class="logo-image" src="{{ asset('brand-logo-clean.png') }}" alt="شعار مدينة الإمام الحسين للزائرين"></div>
        <div class="title-wrap"><img class="title-image" src="{{ asset('brand-title-clean.png') }}" alt="مدينة الإمام الحسين (عليه السلام) للزائرين"></div>
    </a>
    <nav class="topbar-nav" aria-label="التنقل العام">
        <a class="btn" href="{{ route('home') }}">بوابة البرامج</a>
        @include('partials.theme-toggle')
    </nav>
</header>
