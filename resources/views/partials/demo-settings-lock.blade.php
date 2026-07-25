{{--
    Demo-mode read-only lock for the crucial standalone settings pages
    (General, Payments, SMS, Notifications, Appearance, Face Vectors).

    Mirrors the Settings Center (settings-hub) behaviour: shows a notice bar and
    disables every save/test/delete submit control. The backend already rejects
    these writes with a 403 via the `demo_block` middleware — this just makes the
    lock visible so a demo visitor isn't left wondering why nothing saved.

    Usage: @include('partials.demo-settings-lock') near the top of @section('content').
    Optional: pass a custom message, e.g.
        @include('partials.demo-settings-lock', ['message' => 'this content is read-only — publishing and deleting are disabled.'])
--}}
@if(config('app.demo_mode'))
<div class="alert d-flex align-items-center" style="background:#fff3cd;border:1px solid #ffc107;color:#664d03;border-radius:8px;">
    <i class="fas fa-lock mr-2"></i>
    <span><strong>Demo mode:</strong> {{ $message ?? 'these settings are read-only — saving, testing and deleting are disabled for security.' }}</span>
</div>
@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var scope = document.querySelector('.content-wrapper') || document;
        // Disable every state-changing submit control on the page.
        scope.querySelectorAll('button[type=submit], input[type=submit]').forEach(function (b) {
            b.disabled = true;
            b.title = 'Disabled in demo mode';
        });
        // Belt-and-braces: block programmatic/Enter-key submits too.
        scope.querySelectorAll('form').forEach(function (f) {
            f.addEventListener('submit', function (e) { e.preventDefault(); }, true);
        });
    });
</script>
@endpush
@endif
