{{-- Live Class slide-in drawer: AJAX-loads the Schedule form and Provider
     Settings into an 80vw panel so the user never leaves the list.
     Triggered by any [data-lcd-open] element (url + title). --}}

{{-- Critical closed-state CSS first (avoids a flash during streaming render). --}}
<style>
    .lcd-overlay{position:fixed;inset:0;opacity:0;visibility:hidden;z-index:1055;}
    .lcd-drawer{position:fixed;top:0;right:0;height:100%;width:80vw;max-width:1120px;transform:translateX(100%);z-index:1060;}
    .lcd-toast{position:fixed;opacity:0;pointer-events:none;}
</style>

<div id="lcdOverlay" class="lcd-overlay"></div>

<aside id="lcdDrawer" class="lcd-drawer" aria-hidden="true"
       data-create-url="{{ route('school.study-center.live-classes.create') }}"
       data-settings-url="{{ route('school.study-center.live-classes.settings') }}">
    <header class="lcd-head">
        <div class="lcd-head-brand">
            <span class="lcd-head-ico"><i id="lcdIcon" class="fas fa-video"></i></span>
            <div>
                <h4 id="lcdTitle">Live Classes</h4>
                <span class="lcd-head-sub" id="lcdSub">&nbsp;</span>
            </div>
        </div>
        <button type="button" class="lcd-close" data-lcd-close aria-label="Close">&times;</button>
    </header>
    <div class="lcd-pane" id="lcdPane"></div>
</aside>

<div id="lcdToast" class="lcd-toast" role="status" aria-live="polite"></div>

<style>
    :root{ --lcd-indigo:var(--tpl-primary); }
    .lcd-overlay{background:rgba(18,23,33,.5);opacity:0;visibility:hidden;transition:opacity .22s;}
    .lcd-overlay.open{opacity:1;visibility:visible;}
    .lcd-drawer{background:#f6f8fb;box-shadow:-8px 0 40px rgba(0,0,0,.18);transform:translateX(100%);
        transition:transform .28s cubic-bezier(.4,0,.2,1);display:flex;flex-direction:column;overflow:hidden;}
    .lcd-drawer.open{transform:translateX(0);}
    body.lcd-open{overflow:hidden;}
    body.lcd-open .chatbot-fab, body.lcd-open .chatbot-widget-container{display:none !important;}

    .lcd-head{display:flex;align-items:center;justify-content:space-between;padding:15px 22px;background:#fff;border-bottom:1px solid #eef1f5;flex-shrink:0;}
    .lcd-head-brand{display:flex;align-items:center;gap:13px;}
    .lcd-head-ico{width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,var(--tpl-primary-2),var(--tpl-primary));color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;}
    .lcd-head h4{margin:0;font-size:18px;font-weight:700;color:#1f2430;line-height:1.1;}
    .lcd-head-sub{font-size:12px;color:#8a95a5;text-transform:uppercase;letter-spacing:.04em;}
    .lcd-close{background:none;border:none;font-size:30px;line-height:1;color:#adb5bd;cursor:pointer;transition:color .15s;}
    .lcd-close:hover{color:#1f2430;}

    .lcd-pane{flex:1;overflow-y:auto;padding:22px 26px;min-width:0;}
    .lcd-pane .content-header, .lcd-pane > .card > .card-footer{display:none;} /* strip full-page chrome bits if present */
    .lcd-fade{animation:lcdFade .22s ease;}
    @keyframes lcdFade{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:none;}}

    /* Loading skeleton */
    .lcd-skel-bar{height:16px;border-radius:8px;margin-bottom:14px;background:linear-gradient(90deg,#eef1f5 25%,#e2e7ee 37%,#eef1f5 63%);background-size:400% 100%;animation:lcdShim 1.3s ease infinite;}
    .lcd-skel-bar.lg{height:28px;width:40%;margin-bottom:22px;}
    .lcd-skel-bar.sm{width:65%;}
    .lcd-skel-card{height:160px;border-radius:14px;margin-top:8px;background:linear-gradient(90deg,#eef1f5 25%,#e2e7ee 37%,#eef1f5 63%);background-size:400% 100%;animation:lcdShim 1.3s ease infinite;}
    @keyframes lcdShim{0%{background-position:100% 0;}100%{background-position:0 0;}}

    /* Schedule form styling inside the drawer */
    #lcdCreateForm{max-width:960px;}
    #lcdCreateForm .card, #lcdCreateForm > .card{border:none;box-shadow:none;background:transparent;}
    #lcdCreateForm label{font-weight:600;color:#4a5260;font-size:13px;}
    .lcd-form-note{margin-top:8px;font-size:12.5px;color:#8a6d2f;background:#fffaf0;border:1px solid #f6e6c4;border-radius:9px;padding:9px 13px;}
    .lcd-actions{position:sticky;bottom:-22px;margin:20px -26px -22px;padding:14px 26px;background:#fff;border-top:1px solid #eef1f5;display:flex;justify-content:flex-end;gap:10px;}
    .lcd-btn{background:linear-gradient(135deg,var(--tpl-primary-2),var(--tpl-primary));color:#fff;border:none;font-weight:600;border-radius:8px;padding:9px 20px;box-shadow:0 2px 8px color-mix(in srgb, var(--tpl-primary) 28%, transparent);cursor:pointer;}
    .lcd-btn:hover{filter:brightness(1.06);}
    .lcd-btn:disabled{opacity:.7;cursor:default;}

    .lcd-alert{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:10px;padding:11px 14px;margin-bottom:16px;font-size:13.5px;}
    .lcd-alert ul{margin:6px 0 0;padding-left:18px;}

    .lcd-panel-head{margin-bottom:16px;}
    .lcd-panel-head h2{font-size:20px;font-weight:700;color:#1f2430;margin:0 0 3px;}
    .lcd-panel-head p{color:#8a95a5;margin:0;font-size:13.5px;}

    /* Toast */
    .lcd-toast{bottom:26px;right:26px;z-index:1075;display:flex;align-items:center;gap:10px;background:#1f2a37;color:#fff;
        padding:12px 20px;border-radius:11px;box-shadow:0 8px 30px rgba(0,0,0,.25);font-size:14px;font-weight:500;
        transform:translateY(14px);pointer-events:none;transition:opacity .2s,transform .2s;}
    .lcd-toast.show{opacity:1;transform:none;}
    .lcd-toast.ok{background:#127a53;} .lcd-toast.err{background:#b23b3b;}

    @media (max-width:768px){ .lcd-drawer{width:100vw;max-width:100vw;} .lcd-pane{padding:18px;} .lcd-actions{margin:16px -18px -18px;padding:12px 18px;} }
</style>

<script>
(function(){
    var drawer = document.getElementById('lcdDrawer');
    if (!drawer) return;
    var overlay = document.getElementById('lcdOverlay'),
        pane    = document.getElementById('lcdPane'),
        titleEl = document.getElementById('lcdTitle'),
        subEl   = document.getElementById('lcdSub'),
        iconEl  = document.getElementById('lcdIcon'),
        toastEl = document.getElementById('lcdToast'),
        settingsUrl = drawer.getAttribute('data-settings-url'),
        mode = null, currentUrl = null, toastTimer = null;

    var SKELETON = '<div class="lcd-skel-bar lg"></div><div class="lcd-skel-bar"></div><div class="lcd-skel-bar sm"></div><div class="lcd-skel-card"></div>';

    function open(){ drawer.classList.add('open'); overlay.classList.add('open'); drawer.setAttribute('aria-hidden','false'); document.body.classList.add('lcd-open'); }
    function close(){ drawer.classList.remove('open'); overlay.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); document.body.classList.remove('lcd-open'); }
    function render(html){ pane.innerHTML = html; pane.classList.remove('lcd-fade'); void pane.offsetWidth; pane.classList.add('lcd-fade'); pane.scrollTop = 0; }

    function toast(msg, kind){
        toastEl.className = 'lcd-toast show ' + (kind || 'ok');
        toastEl.innerHTML = '<i class="fas ' + (kind === 'err' ? 'fa-exclamation-circle' : 'fa-check-circle') + '"></i> ' + msg;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function(){ toastEl.classList.remove('show'); }, 2600);
    }

    function load(url){
        render(SKELETON);
        fetch(url, {headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
            .then(function(r){ if(!r.ok) throw new Error(r.status); return r.text(); })
            .then(function(html){ render(html); if (mode === 'create') initCreateForm(); })
            .catch(function(){ render('<div class="lcd-alert">Could not load this. <a href="javascript:void(0)" onclick="location.reload()">Reload the page</a>.</div>'); });
    }

    function openFor(m, url, title){
        mode = m; currentUrl = url;
        titleEl.textContent = title || (m === 'create' ? 'Schedule a Class' : 'Live Class Providers');
        subEl.textContent = m === 'create' ? 'New live class' : 'Configure hosting';
        iconEl.className = m === 'create' ? 'fas fa-plus' : 'fas fa-sliders-h';
        open(); load(url);
    }

    // ---- Cascading dropdowns + toggles for the schedule form ----
    function initCreateForm(){
        var form = pane.querySelector('#lcdCreateForm'); if (!form) return;
        var classSel = form.querySelector('#school_class_id'),
            sectionSel = form.querySelector('#section_id'),
            subjectSel = form.querySelector('#subject_id'),
            secUrl = form.getAttribute('data-sections-url'),
            subUrl = form.getAttribute('data-subjects-url');

        function fill(sel, items, placeholder){
            sel.innerHTML = '<option value="">' + placeholder + '</option>';
            (items || []).forEach(function(it){ var o = document.createElement('option'); o.value = it.id; o.textContent = it.name; sel.appendChild(o); });
        }
        function loadDependent(cid){
            if (!cid){ fill(sectionSel, [], 'Select a class first'); fill(subjectSel, [], 'Select a class first'); return; }
            sectionSel.innerHTML = '<option>Loading…</option>'; subjectSel.innerHTML = '<option>Loading…</option>';
            fetch(secUrl.replace('__CID__', cid), {headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json();})
                .then(function(d){ fill(sectionSel, d, 'Select @term('section')'); }).catch(function(){ fill(sectionSel, [], 'Failed to load'); });
            fetch(subUrl.replace('__CID__', cid), {headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json();})
                .then(function(d){ fill(subjectSel, d, 'Select @term('subject')'); }).catch(function(){ fill(subjectSel, [], 'Failed to load'); });
        }
        if (classSel) classSel.addEventListener('change', function(){ loadDependent(this.value); });

        var providerSel = form.querySelector('#provider'),
            linkGroup = form.querySelector('#meeting_link_group'),
            linkInput = form.querySelector('#meeting_link');
        function toggleProvider(){
            if (!providerSel || !linkGroup) return;
            var opt = providerSel.options[providerSel.selectedIndex];
            var needs = opt && (String(opt.getAttribute('data-needs-link')) === '1');
            if (needs){ linkGroup.style.display = ''; if (linkInput) linkInput.setAttribute('required','required'); }
            else { linkGroup.style.display = 'none'; if (linkInput){ linkInput.removeAttribute('required'); linkInput.value = ''; } }
        }
        if (providerSel){ providerSel.addEventListener('change', toggleProvider); toggleProvider(); }

        var recSel = form.querySelector('#recurrence'),
            recEnd = form.querySelector('#recurrence_end_group'),
            recEndInput = form.querySelector('#recurrence_end_date');
        function toggleRec(){
            if (!recSel || !recEnd) return;
            if (recSel.value && recSel.value !== 'none'){ recEnd.style.display = ''; if (recEndInput) recEndInput.setAttribute('required','required'); }
            else { recEnd.style.display = 'none'; if (recEndInput){ recEndInput.removeAttribute('required'); recEndInput.value = ''; } }
        }
        if (recSel){ recSel.addEventListener('change', toggleRec); toggleRec(); }
    }

    function showErrors(form, data){
        var old = form.querySelector('.lcd-alert'); if (old) old.remove();
        var msgs = [];
        if (data && data.errors){ Object.keys(data.errors).forEach(function(k){ msgs.push(data.errors[k][0]); }); }
        else if (data && data.message){ msgs.push(data.message); }
        if (!msgs.length) msgs.push('Please check the form and try again.');
        var box = document.createElement('div');
        box.className = 'lcd-alert';
        box.innerHTML = '<strong><i class="fas fa-exclamation-circle mr-1"></i>Could not save</strong><ul>' + msgs.map(function(m){ return '<li>' + m + '</li>'; }).join('') + '</ul>';
        form.prepend(box);
        pane.scrollTop = 0;
    }

    // ---- Submit (delegated, survives pane re-renders) ----
    pane.addEventListener('submit', function(e){
        var form = e.target.closest('form'); if (!form) return;
        e.preventDefault();
        var isCreate = form.id === 'lcdCreateForm';
        var btn = form.querySelector('[type="submit"]'), orig = btn ? btn.innerHTML : '';
        if (btn){ btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…'; }

        fetch(form.getAttribute('action'), {
            method: 'POST',
            body: new FormData(form),
            headers: {'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},
            credentials: 'same-origin'
        }).then(function(r){
            return r.json().then(function(d){ return {status:r.status, ok:r.ok, d:d}; }).catch(function(){ return {status:r.status, ok:r.ok, d:{}}; });
        }).then(function(res){
            if (res.status === 422){ showErrors(form, res.d); if (btn){ btn.disabled = false; btn.innerHTML = orig; } return; }
            if (!res.ok){ throw new Error(); }
            if (isCreate){ close(); toast(res.d.message || 'Class scheduled'); setTimeout(function(){ location.reload(); }, 500); }
            else { toast(res.d.message || 'Saved'); load(settingsUrl); }   // reload settings pane in place
        }).catch(function(){
            toast('Something went wrong. Please try again.', 'err');
            if (btn){ btn.disabled = false; btn.innerHTML = orig; }
        });
    });

    // ---- Triggers + close handlers ----
    document.addEventListener('click', function(e){
        var t = e.target.closest('[data-lcd-open]');
        if (t){ e.preventDefault(); openFor(t.getAttribute('data-lcd-open'), t.getAttribute('data-lcd-url'), t.getAttribute('data-lcd-title')); return; }
        if (e.target.closest('[data-lcd-close]') || e.target === overlay){ close(); }
    });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && drawer.classList.contains('open')) close(); });
})();
</script>
