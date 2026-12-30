<div class="form-grid">
    <div class="field">
        <label for="username">اسم المستخدم</label>
        <input id="username" name="username" value="{{ old('username', $user?->username) }}" required>
    </div>

    <div class="field">
        <label for="role">الدور</label>
        <select id="role" name="role" required>
            @php($currentRole = old('role', $user?->role ?? 'asker'))
            @php($authUser = \App\Support\AppAuth::user(request()))
            <option value="asker" @selected($currentRole === 'asker')>مستفسر</option>
            <option value="responder" @selected($currentRole === 'responder')>مجيب</option>
            <option value="reviewer" @selected($currentRole === 'reviewer')>مدقق</option>
            @if (\App\Support\AdminRoleGuard::isAdmin($authUser))
                <option value="admin" @selected($currentRole === 'admin')>مسؤول</option>
            @endif
        </select>
    </div>

    <div class="field full" id="responderScopesField">
        <label>اختصاصات المجيب</label>
        @php($scopeLabels = \App\Models\AppUser::RESPONDER_SCOPE_LABELS)
        @php($currentScopes = old('responder_scopes', $user?->normalizedResponderScopes() ?? (in_array($currentRole, ['responder', 'admin'], true) ? ['all'] : [])))
        <div class="actions">
            @foreach ($scopeLabels as $scopeValue => $scopeLabel)
                <label class="btn label-btn">
                    <input type="checkbox" name="responder_scopes[]" value="{{ $scopeValue }}" @checked(in_array($scopeValue, $currentScopes, true))>
                    {{ $scopeLabel }}
                </label>
            @endforeach
        </div>
        <span class="muted">تُستخدم للمجيب أو المسؤول فقط. إذا تم اختيار "كل الأنواع" فستظهر له جميع الاستفسارات.</span>
    </div>

    <div class="field">
        <label for="password">كلمة المرور</label>
        <div class="password-input-wrap">
            <input id="password" name="password" type="password" required autocomplete="new-password">
            <button type="button" class="password-toggle" data-password-toggle="password" aria-label="إظهار كلمة المرور" aria-pressed="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
        </div>
        <span class="muted">8 أحرف على الأقل، وحرف واحد على الأقل، ورقم واحد على الأقل.</span>
    </div>

    <div class="field">
        <label for="password_confirmation">تأكيد كلمة المرور</label>
        <div class="password-input-wrap">
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            <button type="button" class="password-toggle" data-password-toggle="password_confirmation" aria-label="إظهار تأكيد كلمة المرور" aria-pressed="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
        </div>
    </div>

    <div class="field">
        <label for="employee_number">الرقم الوظيفي</label>
        <input id="employee_number" name="employee_number" value="{{ old('employee_number', $user?->employee_number) }}">
    </div>

    <div class="field">
        <label for="badge_number">رقم الباج</label>
        <input id="badge_number" name="badge_number" value="{{ old('badge_number', $user?->badge_number) }}">
    </div>

    @include('users.partials.organization-fields', ['selectedDivision' => old('division', $user?->division), 'selectedUnit' => old('unit', $user?->unit)])
</div>

<script nonce="{{ $cspNonce }}">
    (function () {
        var roleSelect = document.getElementById('role');
        var scopesField = document.getElementById('responderScopesField');
        if (!roleSelect || !scopesField) {
            return;
        }

        var toggleScopes = function () {
            var visible = roleSelect.value === 'responder' || roleSelect.value === 'admin';
            scopesField.style.display = visible ? '' : 'none';
        };

        roleSelect.addEventListener('change', toggleScopes);
        toggleScopes();

        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.getAttribute('data-password-toggle'));
                if (!input) {
                    return;
                }
                var showing = input.type === 'password';
                input.type = showing ? 'text' : 'password';
                button.setAttribute('aria-pressed', showing ? 'true' : 'false');
                var name = input.id === 'password_confirmation' ? 'تأكيد كلمة المرور' : 'كلمة المرور';
                button.setAttribute('aria-label', (showing ? 'إخفاء ' : 'إظهار ') + name);
            });
        });
    })();
</script>
