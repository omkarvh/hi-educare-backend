{{-- Quick Fee Setup slide-in drawer. Mirrors the Live Class drawer contract:
     any [data-fsw-open] element opens an 80vw panel that AJAX-loads the wizard
     body, wires the live preview, and submits over AJAX — the user never leaves
     the Fees dashboard. window.fswWirePreview() is shared with the full-page
     fallback so both entry points behave identically. --}}

{{-- Closed-state geometry first, to avoid a flash during streamed render. --}}
<style>
    .fsw-overlay{position:fixed;inset:0;opacity:0;visibility:hidden;z-index:1055;}
    .fsw-drawer{position:fixed;top:0;right:0;height:100%;width:80vw;max-width:920px;transform:translateX(100%);z-index:1060;}
    .fsw-toast{position:fixed;opacity:0;pointer-events:none;}
</style>

<div id="fswOverlay" class="fsw-overlay"></div>

<aside id="fswDrawer" class="fsw-drawer" aria-hidden="true" data-url="{{ route('school.fee-setup-wizard.index') }}">
    <header class="fsw-head">
        <div class="fsw-head-brand">
            <span class="fsw-head-ico"><i class="fas fa-magic"></i></span>
            <div>
                <h4>Quick Fee Setup</h4>
                <span class="fsw-head-sub">Guided tuition structure</span>
            </div>
        </div>
        <button type="button" class="fsw-close" data-fsw-close aria-label="Close">&times;</button>
    </header>
    <div class="fsw-pane" id="fswPane"></div>
</aside>

<div id="fswToast" class="fsw-toast" role="status" aria-live="polite"></div>

<style>
    /* ---- drawer shell ---- */
    .fsw-overlay{background:rgba(18,23,33,.5);transition:opacity .22s;}
    .fsw-overlay.open{opacity:1;visibility:visible;}
    .fsw-drawer{background:#f6f8fb;box-shadow:-8px 0 40px rgba(0,0,0,.18);
        transition:transform .28s cubic-bezier(.4,0,.2,1);display:flex;flex-direction:column;overflow:hidden;}
    .fsw-drawer.open{transform:translateX(0);}
    body.fsw-open{overflow:hidden;}
    body.fsw-open .chatbot-fab, body.fsw-open .chatbot-widget-container{display:none !important;}
    .fsw-head{display:flex;align-items:center;justify-content:space-between;padding:15px 22px;background:#fff;border-bottom:1px solid #eef1f5;flex-shrink:0;}
    .fsw-head-brand{display:flex;align-items:center;gap:13px;}
    .fsw-head-ico{width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,var(--tpl-primary-2),var(--tpl-primary));color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;}
    .fsw-head h4{margin:0;font-size:18px;font-weight:700;color:#1f2430;line-height:1.1;}
    .fsw-head-sub{font-size:12px;color:#8a95a5;text-transform:uppercase;letter-spacing:.04em;}
    .fsw-close{background:none;border:none;font-size:30px;line-height:1;color:#adb5bd;cursor:pointer;transition:color .15s;}
    .fsw-close:hover{color:#1f2430;}
    .fsw-pane{flex:1;overflow-y:auto;padding:22px 26px;min-width:0;}
    .fsw-fade{animation:fswFade .22s ease;}
    @keyframes fswFade{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:none;}}
    .fsw-skel{height:150px;border-radius:14px;margin-bottom:16px;background:linear-gradient(90deg,#eef1f5 25%,#e2e7ee 37%,#eef1f5 63%);background-size:400% 100%;animation:fswShim 1.3s ease infinite;}
    @keyframes fswShim{0%{background-position:100% 0;}100%{background-position:0 0;}}
    .fsw-toast{bottom:26px;right:26px;z-index:1075;display:flex;align-items:center;gap:10px;background:#1f2a37;color:#fff;
        padding:12px 20px;border-radius:11px;box-shadow:0 8px 30px rgba(0,0,0,.25);font-size:14px;font-weight:500;
        transform:translateY(14px);transition:opacity .2s,transform .2s;}
    .fsw-toast.show{opacity:1;transform:none;}
    .fsw-toast.ok{background:#127a53;} .fsw-toast.err{background:#b23b3b;}
    .fsw-alert{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:10px;padding:11px 14px;margin-bottom:16px;font-size:13.5px;}
    .fsw-alert ul{margin:6px 0 0;padding-left:18px;}

    /* ---- wizard body (shared by drawer + full page) ---- */
    .fw-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 2px 6px rgba(0,0,0,.04);margin-bottom:20px;}
    .fw-head{padding:16px 20px;border-bottom:1px solid #eef2f7;}
    .fw-head .step-num{display:inline-flex;width:26px;height:26px;border-radius:50%;background:var(--tpl-primary);color:#fff;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;margin-right:9px;}
    .fw-head .step-title{font-weight:700;color:#0f172a;font-size:1rem;}
    .fw-head .step-sub{color:#64748b;font-size:.8rem;margin-top:2px;margin-left:35px;}
    .fw-body{padding:20px;}
    .freq-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:11px;}
    .freq-opt{cursor:pointer;margin:0;}
    .freq-opt input{position:absolute;opacity:0;}
    .freq-box{border:2px solid #e2e8f0;border-radius:12px;padding:16px 12px;text-align:center;transition:all .12s;}
    .freq-opt:hover .freq-box{border-color:var(--tpl-primary-border);background:#f5f7ff;}
    .freq-opt input:checked + .freq-box{border-color:var(--tpl-primary);background:var(--tpl-primary-soft);box-shadow:0 0 0 3px color-mix(in srgb, var(--tpl-primary) 12%, transparent);}
    .freq-box .ic{font-size:1.4rem;color:var(--tpl-primary);margin-bottom:5px;}
    .freq-box .t{font-weight:700;color:#0f172a;font-size:.92rem;}
    .freq-box .n{font-size:.74rem;color:#64748b;margin-top:2px;}
    .fw-preview-table{width:100%;border-collapse:collapse;}
    .fw-preview-table th{text-align:left;font-size:.72rem;text-transform:uppercase;letter-spacing:.4px;color:#94a3b8;padding:8px 10px;border-bottom:2px solid #eef2f7;}
    .fw-preview-table td{padding:9px 10px;border-bottom:1px solid #f1f5f9;font-size:.9rem;color:#334155;}
    .fw-preview-table tr:last-child td{border-bottom:none;}
    .fw-preview-total{display:flex;justify-content:space-between;align-items:center;padding:12px 14px;margin-top:6px;background:#f8fafc;border-radius:10px;font-weight:700;color:#0f172a;}
    .fw-muted{color:#64748b;font-size:.85rem;}
    .fw-hint{background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;padding:10px 14px;font-size:.84rem;margin-top:14px;}
    .fw-form-actions{position:sticky;bottom:-22px;margin:20px -26px -22px;padding:14px 26px;background:#fff;border-top:1px solid #eef1f5;display:flex;justify-content:flex-end;}

    @media (max-width:768px){ .fsw-drawer{width:100vw;max-width:100vw;} .fsw-pane{padding:18px;} .fw-form-actions{margin:16px -18px -18px;padding:12px 18px;} }
</style>

<script>
(function(){
    /* ---------- shared: wire live preview onto a wizard form ---------- */
    window.fswWirePreview = function(form){
        if (!form || form.__fswWired) return;
        form.__fswWired = true;

        var previewUrl = form.dataset.previewUrl,
            currency   = form.dataset.currency || '',
            csrf       = form.querySelector('input[name=_token]').value,
            totalEl    = form.querySelector('#fswTotal'),
            startEl    = form.querySelector('#fswStart'),
            leadEl     = form.querySelector('#fswLeadDays'),
            fineType   = form.querySelector('#fswFineType'),
            fineAmt    = form.querySelector('#fswFineAmount'),
            area       = form.querySelector('#fswPreviewArea'),
            submit     = form.querySelector('#fswSubmit'),
            timer      = null;

        fineType.addEventListener('change', function(){
            var on = this.value !== 'none';
            fineAmt.disabled = !on;
            if (!on) fineAmt.value = 0;
        });

        function frequency(){
            var el = form.querySelector('input[name=frequency]:checked');
            return el ? el.value : null;
        }
        function schedule(){ clearTimeout(timer); timer = setTimeout(refresh, 250); }

        function refresh(){
            var total = parseFloat(totalEl.value), start = startEl.value, freq = frequency();
            if (!total || total <= 0 || !start || !freq){
                area.innerHTML = '<p class="fw-muted mb-0">Enter a total amount above to see the schedule.</p>';
                submit.disabled = true;
                return;
            }
            var lead = leadEl ? parseInt(leadEl.value, 10) || 0 : 0;
            fetch(previewUrl, {
                method:'POST',
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
                credentials:'same-origin',
                body: JSON.stringify({frequency:freq, total_amount:total, start_date:start, lead_days:lead})
            })
            .then(function(r){ return r.ok ? r.json() : Promise.reject(r); })
            .then(function(data){
                var rows = data.schedule.map(function(r, i){
                    return '<tr><td>' + (i+1) + '</td><td>' + r.label + '</td><td>' + r.demand_date + '</td><td>' + r.due_date +
                           '</td><td style="text-align:right;">' + currency + ' ' + Number(r.amount).toLocaleString() + '</td></tr>';
                }).join('');
                area.innerHTML =
                    '<table class="fw-preview-table"><thead><tr><th>#</th><th>Installment</th>' +
                    '<th>Shows from</th><th>Due date</th><th style="text-align:right;">Amount</th></tr></thead><tbody>' + rows + '</tbody></table>' +
                    '<div class="fw-preview-total"><span>' + data.schedule.length + ' installment(s)</span>' +
                    '<span>Total: ' + currency + ' ' + Number(data.total).toLocaleString() + '</span></div>';
                submit.disabled = false;
            })
            .catch(function(){
                area.innerHTML = '<p class="text-danger mb-0">Could not build the preview. Check the values above.</p>';
                submit.disabled = true;
            });
        }

        form.querySelectorAll('input[name=frequency]').forEach(function(el){ el.addEventListener('change', schedule); });
        totalEl.addEventListener('input', schedule);
        startEl.addEventListener('change', schedule);
        if (leadEl) leadEl.addEventListener('input', schedule);
        refresh();
    };

    /* ---------- drawer shell ---------- */
    var drawer = document.getElementById('fswDrawer');
    if (!drawer) return;
    var overlay = document.getElementById('fswOverlay'),
        pane    = document.getElementById('fswPane'),
        toastEl = document.getElementById('fswToast'),
        url     = drawer.getAttribute('data-url'),
        toastTimer = null;

    function open(){ drawer.classList.add('open'); overlay.classList.add('open'); drawer.setAttribute('aria-hidden','false'); document.body.classList.add('fsw-open'); }
    function close(){ drawer.classList.remove('open'); overlay.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); document.body.classList.remove('fsw-open'); }

    function toast(msg, kind){
        toastEl.className = 'fsw-toast show ' + (kind || 'ok');
        toastEl.innerHTML = '<i class="fas ' + (kind === 'err' ? 'fa-exclamation-circle' : 'fa-check-circle') + '"></i> ' + msg;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function(){ toastEl.classList.remove('show'); }, 2800);
    }

    function load(){
        pane.innerHTML = '<div class="fsw-skel"></div><div class="fsw-skel"></div>';
        fetch(url, {headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
            .then(function(r){ if(!r.ok) throw new Error(r.status); return r.text(); })
            .then(function(html){
                pane.innerHTML = html;
                pane.classList.remove('fsw-fade'); void pane.offsetWidth; pane.classList.add('fsw-fade');
                window.fswWirePreview(pane.querySelector('#fswForm'));
            })
            .catch(function(){ pane.innerHTML = '<div class="fsw-alert">Could not load the wizard. <a href="javascript:void(0)" onclick="location.reload()">Reload the page</a>.</div>'; });
    }

    function showErrors(form, data){
        var old = form.querySelector('.fsw-alert'); if (old) old.remove();
        var msgs = [];
        if (data && data.errors){ Object.keys(data.errors).forEach(function(k){ msgs.push(data.errors[k][0]); }); }
        else if (data && data.message){ msgs.push(data.message); }
        if (!msgs.length) msgs.push('Please check the form and try again.');
        var box = document.createElement('div');
        box.className = 'fsw-alert';
        box.innerHTML = '<strong><i class="fas fa-exclamation-circle mr-1"></i>Could not create</strong><ul>' +
            msgs.map(function(m){ return '<li>' + m + '</li>'; }).join('') + '</ul>';
        form.prepend(box);
        pane.scrollTop = 0;
    }

    pane.addEventListener('submit', function(e){
        var form = e.target.closest('#fswForm'); if (!form) return;
        e.preventDefault();
        var btn = form.querySelector('[type=submit]'), orig = btn ? btn.innerHTML : '';
        if (btn){ btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating…'; }

        fetch(form.getAttribute('action'), {
            method:'POST', body:new FormData(form),
            headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}, credentials:'same-origin'
        })
        .then(function(r){ return r.json().then(function(d){ return {status:r.status, ok:r.ok, d:d}; }).catch(function(){ return {status:r.status, ok:r.ok, d:{}}; }); })
        .then(function(res){
            if (res.status === 422){ showErrors(form, res.d); if (btn){ btn.disabled = false; btn.innerHTML = orig; } return; }
            if (!res.ok){ throw new Error(); }
            close();
            toast(res.d.message || 'Fee structure created');
            setTimeout(function(){ window.location = res.d.redirect || window.location.href; }, 700);
        })
        .catch(function(){
            toast('Something went wrong. Please try again.', 'err');
            if (btn){ btn.disabled = false; btn.innerHTML = orig; }
        });
    });

    document.addEventListener('click', function(e){
        if (e.target.closest('[data-fsw-open]')){ e.preventDefault(); open(); load(); return; }
        if (e.target.closest('[data-fsw-close]') || e.target === overlay){ close(); }
    });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && drawer.classList.contains('open')) close(); });
})();
</script>
