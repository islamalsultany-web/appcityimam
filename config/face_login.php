<?php

return [

    // أقصى مسافة مقبولة بين الوجه المحفوظ والوجه أمام الكاميرا. الأصغر أكثر تشدداً.
    'threshold' => (float) env('FACE_LOGIN_THRESHOLD', 0.45),

    // مدة بقاء الهاتف موثوقاً (بالأيام). المتصفحات لا تقبل أكثر من 400 يوم.
    'device_days' => (int) env('FACE_LOGIN_DEVICE_DAYS', 365),

];
