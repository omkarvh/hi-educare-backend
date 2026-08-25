{{--
    Quick Setup slide-in drawer for online exams.

    Opened by [data-oeq-open]. Scaffolds an empty draft (no questions) over AJAX
    and jumps into the 5-step builder. Reuses the existing /school/get-sections
    and /school/get-subjects-by-class endpoints for the class-dependent selects.
--}}
<div id="oeqOverlay" class="oeq-overlay"></div>

<aside id="oeqDrawer" class="oeq-drawer" aria-hidden="true">
    <header class="oeq-head">
        <div class="oeq-head-brand">
            <span class="oeq-head-ico"><i class="fas fa-bolt"></i></span>
            <div>
                <h4>New paper</h4>
                <span class="oeq-head-sub">Six fields now, the rest in the builder</span>
            </div>
        </div>
        <button type="button" class="oeq-close" data-oeq-close aria-label="Close">&times;</button>
    </header>

    <div class="oeq-pane">
        <div id="oeqAlert" class="oeq-alert" style="display:none;"></div>
        <form id="oeqForm" action="{{ route('school.online-exam.manage-exams.quick') }}" method="POST" class="tpl-form">
            @csrf
            <div class="form-group">
                <label>Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control" placeholder="e.g. Unit Test 1 — Algebra" required>
            </div>
            <div class="form-group">
                <label>Kind <span class="text-danger">*</span></label>
                <select name="type" class="form-control">
                    <option value="exam">Exam — timed, graded</option>
                    <option value="quiz">Quiz — short, lighter</option>
                    <option value="practice">Practice set — untimed, repeatable</option>
                </select>
            </div>
            <div class="row">
                <div class="col-6 form-group">
                    <label>@term('class') <span class="text-danger">*</span></label>
                    <select name="school_class_id" id="oeqClass" class="form-control" required>
                        <option value="">-- Select --</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 form-group">
                    <label>@term('section') <span class="text-danger">*</span></label>
                    <select name="section_id" id="oeqSection" class="form-control" required>
                        <option value="">-- Select @term('class') first --</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>@term('subject') <span class="text-danger">*</span></label>
                <select name="subject_id" id="oeqSubject" class="form-control" required>
                    <option value="">-- Select @term('class') first --</option>
                </select>
            </div>
            <div class="row">
                <div class="col-6 form-group">
                    <label>Opens <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="start_time" class="form-control" required>
                </div>
                <div class="col-6 form-group">
                    <label>Closes <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="end_time" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>Duration (minutes) <span class="text-danger">*</span></label>
                <input type="number" min="1" name="duration_minutes" class="form-control" value="30" required>
            </div>

            <div class="oeq-note">
                <i class="fas fa-info-circle mr-1"></i>
                This creates a <strong>draft</strong> with one section and this sitting, then opens the
                builder: <strong>details → settings → sections → questions → schedules</strong>. Nobody
                sees it, and nobody is notified, until you publish.
            </div>

            <div class="oeq-actions">
                <button type="button" class="btn tpl-btn-ghost" data-oeq-close>Cancel</button>
                <button type="submit" class="btn tpl-btn-primary" id="oeqSubmit">
                    <i class="fas fa-arrow-right mr-1"></i> Create &amp; open builder
                </button>
            </div>
        </form>
    </div>
</aside>

@push('css')
<style>
    .oeq-overlay { position:fixed; inset:0; background:rgba(18,23,33,.5); opacity:0; visibility:hidden; z-index:1055; transition:opacity .22s; }
    .oeq-overlay.open { opacity:1; visibility:visible; }
    .oeq-drawer { position:fixed; top:0; right:0; height:100%; width:460px; max-width:100vw; background:#f6f8fb;
        box-shadow:-8px 0 40px rgba(0,0,0,.18); transform:translateX(100%); z-index:1060;
        transition:transform .28s cubic-bezier(.4,0,.2,1); display:flex; flex-direction:column; overflow:hidden; }
    .oeq-drawer.open { transform:translateX(0); }
    body.oeq-open { overflow:hidden; }
    .oeq-head { display:flex; align-items:center; justify-content:space-between; padding:15px 20px; background:#fff; border-bottom:1px solid #eef1f5; flex-shrink:0; }
    .oeq-head-brand { display:flex; align-items:center; gap:12px; }
    .oeq-head-ico { width:40px; height:40px; border-radius:11px; background:linear-gradient(135deg,var(--tpl-primary-2,#8b5cf6),var(--tpl-primary,#6f42c1));
        color:#fff; display:flex; align-items:center; justify-content:center; font-size:17px; }
    .oeq-head h4 { margin:0; font-size:17px; font-weight:700; color:#1f2430; line-height:1.1; }
    .oeq-head-sub { font-size:11.5px; color:#8a95a5; }
    .oeq-close { background:none; border:none; font-size:28px; line-height:1; color:#adb5bd; cursor:pointer; }
    .oeq-close:hover { color:#1f2430; }
    .oeq-pane { flex:1; overflow-y:auto; padding:20px; min-width:0; }
    .oeq-note { background:#f0f6ff; border:1px solid #cfe1fb; color:#1e40af; border-radius:10px; padding:10px 13px; font-size:.82rem; margin:6px 0 16px; }
    .oeq-alert { background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; border-radius:10px; padding:10px 13px; margin-bottom:14px; font-size:.85rem; }
    .oeq-alert ul { margin:6px 0 0; padding-left:18px; }
    .oeq-actions { display:flex; justify-content:flex-end; gap:8px; }
    @media (max-width:520px){ .oeq-drawer{ width:100vw; } }
</style>
@endpush

@push('js')
<script>
(function () {
    var drawer  = document.getElementById('oeqDrawer');
    if (!drawer) return;
    var overlay = document.getElementById('oeqOverlay'),
        form    = document.getElementById('oeqForm'),
        alertEl = document.getElementById('oeqAlert'),
        classEl = document.getElementById('oeqClass'),
        secEl   = document.getElementById('oeqSection'),
        subEl   = document.getElementById('oeqSubject'),
        submit  = document.getElementById('oeqSubmit');

    function open()  { drawer.classList.add('open'); overlay.classList.add('open'); drawer.setAttribute('aria-hidden','false'); document.body.classList.add('oeq-open'); }
    function close() { drawer.classList.remove('open'); overlay.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); document.body.classList.remove('oeq-open'); }

    classEl.addEventListener('change', function () {
        var id = this.value;
        secEl.innerHTML = '<option value="">-- Loading… --</option>';
        subEl.innerHTML = '<option value="">-- Loading… --</option>';
        if (!id) { secEl.innerHTML = subEl.innerHTML = '<option value="">-- Select @term('class') first --</option>'; return; }

        fetch('/school/get-sections/' + id, { headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                secEl.innerHTML = '<option value="">-- Select @term('section') --</option>';
                data.forEach(function (s) { secEl.insertAdjacentHTML('beforeend', '<option value="' + s.id + '">' + s.name + '</option>'); });
            });
        fetch('/school/get-subjects-by-class/' + id, { headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                subEl.innerHTML = '<option value="">-- Select @term('subject') --</option>';
                data.forEach(function (s) {
                    var name = s.subject_code ? s.name + ' (' + s.subject_code + ')' : s.name;
                    subEl.insertAdjacentHTML('beforeend', '<option value="' + s.id + '">' + name + '</option>');
                });
            });
    });

    function showErrors(data) {
        var msgs = [];
        if (data && data.errors) { Object.keys(data.errors).forEach(function (k) { msgs.push(data.errors[k][0]); }); }
        else if (data && data.message) { msgs.push(data.message); }
        if (!msgs.length) msgs.push('Please check the form and try again.');
        alertEl.innerHTML = '<strong>Could not create</strong><ul>' + msgs.map(function (m) { return '<li>' + m + '</li>'; }).join('') + '</ul>';
        alertEl.style.display = '';
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        alertEl.style.display = 'none';
        var orig = submit.innerHTML;
        submit.disabled = true; submit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating…';
        fetch(form.getAttribute('action'), {
            method:'POST', body:new FormData(form),
            headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}, credentials:'same-origin'
        })
        .then(function (r) { return r.json().then(function (d) { return { status:r.status, ok:r.ok, d:d }; }); })
        .then(function (res) {
            if (res.status === 422 || res.status === 500) { showErrors(res.d); submit.disabled = false; submit.innerHTML = orig; return; }
            window.location = res.d.redirect;
        })
        .catch(function () { showErrors({ message:'Something went wrong. Please try again.' }); submit.disabled = false; submit.innerHTML = orig; });
    });

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-oeq-open]')) { e.preventDefault(); open(); return; }
        if (e.target.closest('[data-oeq-close]') || e.target === overlay) { close(); }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && drawer.classList.contains('open')) close(); });

    // Arriving with ?new=1 means the author asked for a new paper somewhere else
    // (the dashboard, the guide, the retired create URL) — open the drawer for
    // them rather than making them find the button again.
    if (new URLSearchParams(window.location.search).has('new')) { open(); }
})();
</script>
@endpush
