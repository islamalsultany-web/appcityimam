/* بصمة الوجه: كاميرا + حركة رأس عشوائية (ضد الصور الثابتة) + إرسال القياسات. الصورة لا تغادر الهاتف. */
(function () {
    'use strict';

    var dialog = document.getElementById('faceScanner');
    if (!dialog) { return; }

    var video = document.getElementById('fsVideo');
    var frame = document.getElementById('fsFrame');
    var status = document.getElementById('fsStatus');
    var retry = document.getElementById('fsRetry');
    var SAMPLES = 3;
    var TIMEOUT_MS = 45000;
    var extra = {};
    var stream = null;
    var engine = null;
    var run = 0; // كل محاولة لها رقم؛ تغيّره يوقف المحاولة السابقة.

    function say(text, state) {
        if (status.textContent !== text) { status.textContent = text; }
        frame.className = 'fs-frame' + (state ? ' ' + state : '');
    }

    function stopCamera() {
        if (stream) { stream.getTracks().forEach(function (track) { track.stop(); }); }
        stream = null;
        video.srcObject = null;
    }

    function fail(text) {
        run++;
        stopCamera();
        say(text, 'bad');
        retry.hidden = false;
    }

    function loadEngine() {
        if (engine) { return engine; }
        engine = new Promise(function (resolve, reject) {
            if (window.faceapi) { return resolve(); }
            var script = document.createElement('script');
            script.src = dialog.dataset.assets + '/face-api.js';
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        }).then(function () {
            var models = dialog.dataset.assets + '/model';
            return Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(models),
                faceapi.nets.faceLandmark68Net.loadFromUri(models),
                faceapi.nets.faceRecognitionNet.loadFromUri(models)
            ]);
        });
        engine.catch(function () { engine = null; });
        return engine;
    }

    function cameraError(error) {
        var name = error && error.name;
        if (name === 'NotAllowedError') { return 'لم يُسمح باستخدام الكاميرا. فعّل إذن الكاميرا لهذا الموقع من إعدادات المتصفح ثم أعد المحاولة.'; }
        if (name === 'NotFoundError' || name === 'OverconstrainedError') { return 'لم نجد كاميرا أمامية في هذا الجهاز.'; }
        if (name === 'NotReadableError') { return 'الكاميرا مشغولة ببرنامج آخر. أغلقه ثم أعد المحاولة.'; }
        return 'تعذّر تشغيل بصمة الوجه. تحقق من الاتصال ثم أعد المحاولة.';
    }

    /* موضع الأنف بين طرفي الوجه: 0.5 = أمامي، أصغر = يمين المستخدم، أكبر = يساره. */
    function yaw(landmarks) {
        var points = landmarks.positions;
        return (points[30].x - points[0].x) / (points[16].x - points[0].x);
    }

    function pause(ms) { return new Promise(function (resolve) { setTimeout(resolve, ms); }); }

    async function scan(id) {
        var options = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
        var toRight = Math.random() < 0.5;
        var turnText = toRight ? 'أدر وجهك قليلاً إلى اليمين' : 'أدر وجهك قليلاً إلى اليسار';
        var step = 'front';
        var samples = [];
        var canvas = document.createElement('canvas');
        var deadline = Date.now() + TIMEOUT_MS;

        while (id === run) {
            if (Date.now() > deadline) { fail('انتهى الوقت. أعد المحاولة في إضاءة جيدة.'); return null; }

            // لقطة ثابتة، حتى تُؤخذ القياسات من الصورة نفسها التي فُحص اتجاه الوجه فيها.
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            var task = faceapi.detectAllFaces(canvas, options).withFaceLandmarks();
            var faces = await (step === 'capture' ? task.withFaceDescriptors() : task);
            if (id !== run) { return null; }

            if (faces.length !== 1) {
                // اختفاء الوجه بعد الحركة أو ظهور وجه ثانٍ يعيد التحقق، حتى لا تُستبدل به صورة.
                if (faces.length > 1 || step === 'capture') { step = 'front'; samples = []; }
                say(faces.length ? 'يجب أن يظهر وجه واحد فقط' : 'ضع وجهك داخل الإطار');
                await pause(80);
                continue;
            }

            var box = faces[0].detection.box;
            if (box.width < Math.min(video.videoWidth, video.videoHeight) * 0.25) {
                say('قرّب الهاتف من وجهك');
                await pause(80);
                continue;
            }

            var ratio = yaw(faces[0].landmarks);
            var front = ratio > 0.38 && ratio < 0.62;

            if (step === 'front') {
                if (front) { step = 'turn'; } else { say('انظر إلى الكاميرا مباشرة'); }
            } else if (step === 'turn') {
                say(turnText, 'ok');
                if (toRight ? ratio < 0.33 : ratio > 0.67) { step = 'capture'; }
            } else if (!front) {
                say('أحسنت، انظر الآن إلى الكاميرا', 'ok');
            } else {
                say('ثبّت وجهك لحظة…', 'ok');
                samples.push(Array.from(faces[0].descriptor));
                if (samples.length === SAMPLES) { return samples; }
            }
            await pause(60);
        }
        return null;
    }

    async function send(samples) {
        var response = await fetch(dialog.dataset.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': dialog.dataset.token },
            body: JSON.stringify(Object.assign({ samples: samples }, extra))
        });
        if (response.status === 419 || response.status === 401 || response.redirected) {
            throw new Error('انتهت صلاحية الصفحة. حدّثها ثم أعد المحاولة.');
        }
        var data = await response.json().catch(function () { return {}; });
        if (!response.ok || !data.redirect) {
            throw new Error((response.status < 500 && data.message) || 'حدث خطأ في الخادم. ادخل بكلمة المرور أو أعد المحاولة.');
        }
        return data.redirect;
    }

    async function start() {
        var id = ++run;
        retry.hidden = true;
        stopCamera();
        say('جارٍ فتح الكاميرا…');

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            fail(window.isSecureContext ? 'هذا المتصفح لا يدعم الكاميرا.' : 'تعمل الكاميرا فقط عند فتح الموقع عبر رابط آمن يبدأ بـ https.');
            return;
        }

        try {
            var opened = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }
            });
            if (id !== run) { opened.getTracks().forEach(function (track) { track.stop(); }); return; }
            stream = opened;
            video.srcObject = stream;
            await video.play();
            say('جارٍ التجهيز… قد يستغرق أول استخدام بضع ثوانٍ');
            await loadEngine();
        } catch (error) {
            if (id === run) { fail(cameraError(error)); }
            return;
        }

        var samples;
        try {
            samples = await scan(id);
        } catch (error) {
            if (id === run) { fail('تعذّر تحليل الصورة على هذا الهاتف. ادخل بكلمة المرور.'); }
            return;
        }
        if (!samples) { return; }

        stopCamera();
        say('جارٍ التحقق…', 'ok');
        try {
            var target = await send(samples);
            say('تم بنجاح', 'ok');
            window.location.assign(target);
        } catch (error) {
            if (id === run) { fail(error instanceof TypeError ? 'تعذّر الاتصال بالخادم. تحقق من الشبكة.' : error.message); }
        }
    }

    function shut() {
        run++;
        stopCamera();
        if (dialog.open) { dialog.close(); }
    }

    retry.addEventListener('click', start);
    document.getElementById('fsClose').addEventListener('click', shut);
    dialog.addEventListener('cancel', shut);
    window.addEventListener('pagehide', shut);
    document.addEventListener('visibilitychange', function () {
        if (document.hidden && dialog.open && stream) { fail('توقفت الكاميرا. أعد المحاولة.'); }
    });

    window.FaceScanner = {
        open: function (fields) {
            extra = fields || {};
            dialog.showModal();
            start();
        }
    };
})();
