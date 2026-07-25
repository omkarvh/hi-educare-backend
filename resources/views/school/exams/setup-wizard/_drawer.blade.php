{{-- Exam Quick Setup slide-in drawer. Same contract as the Fee wizard drawer:
     [data-esw-open] opens an 80vw panel that AJAX-loads the wizard body, wires
     the live preview, and submits over AJAX. window.eswWirePreview() is shared
     with the full-page fallback. --}}

<style>
    .esw-overlay{position:fixed;inset:0;opacity:0;visibility:hidden;z-index:1055;}
    .esw-drawer{position:fixed;top:0;right:0;height:100%;width:80vw;max-width:960px;transform:translateX(100%);z-index:1060;}
    .esw-toast{position:fixed;opacity:0;pointer-events:none;}
</style>

<div id="eswOverlay" class="esw-overlay"></div>

<aside id="eswDrawer" class="esw-drawer" aria-hidden="true" data-url="{{ route('school.exam-setup-wizard.index') }}">
    <header class="esw-head">
        <div class="esw-head-brand">
            <span class="esw-head-ico"><i class="fas fa-magic"></i></span>
            <div>
                <h4>Quick Exam Setup</h4>
                <span class="esw-head-sub">Exam + mark distribution</span>
            </div>
        </div>
        <button type="button" class="esw-close" data-esw-close aria-label="Close">&times;</button>
    </header>
    <div class="esw-pane" id="eswPane"></div>
</aside>

<div id="eswToast" class="esw-toast" role="status" aria-live="polite"></div>

<style>
    .esw-overlay{background:rgba(18,23,33,.5);transition:opacity .22s;}
    .esw-overlay.open{opacity:1;visibility:visible;}
    .esw-drawer{background:#f6f8fb;box-shadow:-8px 0 40px rgba(0,0,0,.18);
        transition:transform .28s cubic-bezier(.4,0,.2,1);display:flex;flex-direction:column;overflow:hidden;}
    .esw-drawer.open{transform:translateX(0);}
    body.esw-open{overflow:hidden;}
    body.esw-open .chatbot-fab, body.esw-open .chatbot-widget-container{display:none !important;}
    .esw-head{display:flex;align-items:center;justify-content:space-between;padding:15px 22px;background:#fff;border-bottom:1px solid #eef1f5;flex-shrink:0;}
    .esw-head-brand{display:flex;align-items:center;gap:13px;}
    .esw-head-ico{width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,var(--tpl-primary-2),var(--tpl-primary));color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;}
    .esw-head h4{margin:0;font-size:18px;font-weight:700;color:#1f2430;line-height:1.1;}
    .esw-head-sub{font-size:12px;color:#8a95a5;text-transform:uppercase;letter-spacing:.04em;}
    .esw-close{background:none;border:none;font-size:30px;line-height:1;color:#adb5bd;cursor:pointer;transition:color .15s;}
    .esw-close:hover{color:#1f2430;}
    .esw-pane{flex:1;overflow-y:auto;padding:22px 26px;min-width:0;}
    .esw-fade{animation:eswFade .22s ease;}
    @keyframes eswFade{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:none;}}
    .esw-skel{height:150px;border-radius:14px;margin-bottom:16px;background:linear-gradient(90deg,#eef1f5 25%,#e2e7ee 37%,#eef1f5 63%);background-size:400% 100%;animation:eswShim 1.3s ease infinite;}
    @keyframes eswShim{0%{background-position:100% 0;}100%{background-position:0 0;}}
    .esw-toast{bottom:26px;right:26px;z-index:1075;display:flex;align-items:center;gap:10px;background:#1f2a37;color:#fff;
        padding:12px 20px;border-radius:11px;box-shadow:0 8px 30px rgba(0,0,0,.25);font-size:14px;font-weight:500;
        transform:translateY(14px);transition:opacity .2s,transform .2s;}
    .esw-toast.show{opacity:1;transform:none;}
    .esw-toast.ok{background:#127a53;} .esw-toast.err{background:#b23b3b;}
    .esw-alert{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:10px;padding:11px 14px;margin-bottom:16px;font-size:13.5px;}
    .esw-alert ul{margin:6px 0 0;padding-left:18px;}

    /* ---- wizard body (shared) ---- */
    .ew-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 2px 6px rgba(0,0,0,.04);margin-bottom:20px;}
    .ew-head{padding:16px 20px;border-bottom:1px solid #eef2f7;}
    .ew-head .step-num{display:inline-flex;width:26px;height:26px;border-radius:50%;background:var(--tpl-primary);color:#fff;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;margin-right:9px;}
    .ew-head .step-title{font-weight:700;color:#0f172a;font-size:1rem;}
    .ew-head .step-sub{color:#64748b;font-size:.8rem;margin-top:2px;margin-left:35px;}
    .ew-body{padding:20px;}
    .ew-muted{color:#64748b;font-size:.85rem;}
    /* component builder */
    .ew-presets{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;}
    .ew-preset-btn{background:#f1f5f9;border:1px solid #e2e8f0;border-radius:9px;padding:7px 13px;font-size:.84rem;font-weight:600;color:#334155;cursor:pointer;transition:all .12s;}
    .ew-preset-btn:hover{background:var(--tpl-primary-soft);border-color:var(--tpl-primary-border);color:var(--tpl-primary-deep);}
    .ew-preset-sub{display:block;font-size:.72rem;font-weight:400;color:#94a3b8;margin-top:1px;}
    .ew-comp-table{width:100%;border-collapse:collapse;}
    .ew-comp-table th{text-align:left;font-size:.72rem;text-transform:uppercase;letter-spacing:.4px;color:#94a3b8;padding:6px 8px;}
    .ew-comp-table td{padding:4px 8px;vertical-align:middle;}
    .ew-comp-table tfoot td{padding-top:10px;border-top:1px solid #eef2f7;}
    .ew-row-del{background:none;border:none;color:#cbd5e1;font-size:22px;line-height:1;cursor:pointer;transition:color .12s;}
    .ew-row-del:hover{color:#ef4444;}
    .ew-add-btn{margin-top:12px;background:var(--tpl-primary-soft);border:1px dashed var(--tpl-primary-border);color:var(--tpl-primary-deep);font-weight:600;border-radius:9px;padding:8px 16px;font-size:.85rem;cursor:pointer;}
    .ew-add-btn:hover{background:var(--tpl-primary-soft);}
    .ew-checkall{display:inline-flex;align-items:center;gap:7px;font-weight:600;color:#334155;font-size:.86rem;margin-bottom:12px;cursor:pointer;}
    .class-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:9px;}
    .class-opt{display:flex;flex-direction:column;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;cursor:pointer;margin:0;position:relative;}
    .class-opt input{position:absolute;top:10px;right:10px;}
    .class-opt .class-name{font-weight:600;color:#0f172a;font-size:.9rem;}
    .class-opt .class-sub{font-size:.74rem;color:#64748b;margin-top:2px;}
    .class-opt.is-empty{opacity:.5;cursor:not-allowed;background:#f8fafc;}
    .class-opt:has(input:checked){border-color:var(--tpl-primary);background:var(--tpl-primary-soft);}
    .ew-preview-table{width:100%;border-collapse:collapse;}
    .ew-preview-table th{text-align:left;font-size:.72rem;text-transform:uppercase;letter-spacing:.4px;color:#94a3b8;padding:8px 10px;border-bottom:2px solid #eef2f7;}
    .ew-preview-table td{padding:9px 10px;border-bottom:1px solid #f1f5f9;font-size:.9rem;color:#334155;}
    .ew-preview-table tr:last-child td{border-bottom:none;}
    .ew-chips{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px;}
    .ew-chip{background:var(--tpl-primary-soft);color:var(--tpl-primary-deep);border-radius:20px;padding:4px 12px;font-size:.8rem;font-weight:600;}
    .ew-summary{display:flex;justify-content:space-between;align-items:center;padding:12px 14px;margin-top:8px;background:#f8fafc;border-radius:10px;font-weight:700;color:#0f172a;}
    .ew-note{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;border-radius:10px;padding:9px 13px;font-size:.82rem;margin-top:10px;}
    .ew-form-actions{position:sticky;bottom:-22px;margin:20px -26px -22px;padding:14px 26px;background:#fff;border-top:1px solid #eef1f5;display:flex;justify-content:flex-end;}

    @media (max-width:768px){ .esw-drawer{width:100vw;max-width:100vw;} .esw-pane{padding:18px;} .ew-form-actions{margin:16px -18px -18px;padding:12px 18px;} }
</style>

<script>
(function(){
    /* ---------- shared: wire the component builder + live preview ---------- */
    window.eswWirePreview = function(form){
        if (!form || form.__eswWired) return;
        form.__eswWired = true;

        var previewUrl = form.dataset.previewUrl,
            csrf       = form.querySelector('input[name=_token]').value,
            area       = form.querySelector('#eswPreviewArea'),
            submit     = form.querySelector('#eswSubmit'),
            selectAll  = form.querySelector('#eswSelectAll'),
            rowsEl     = form.querySelector('#eswCompRows'),
            totalEl    = form.querySelector('#eswCompTotal'),
            presetsWrap= form.querySelector('#eswPresets'),
            presets    = presetsWrap ? JSON.parse(presetsWrap.dataset.presets) : {},
            timer      = null;

        function esc(s){ return String(s == null ? '' : s).replace(/"/g, '&quot;'); }

        function addRow(c){
            c = c || {name:'', abbr:'', max:'', pass:''};
            var tr = document.createElement('tr');
            tr.className = 'ew-comp-row';
            tr.innerHTML =
                '<td><input type="text" class="form-control form-control-sm ew-c-name" value="' + esc(c.name) + '" placeholder="e.g. Theory"></td>' +
                '<td><input type="text" class="form-control form-control-sm ew-c-abbr" value="' + esc(c.abbr) + '" placeholder="TH"></td>' +
                '<td><input type="number" class="form-control form-control-sm ew-c-max" min="1" step="0.01" value="' + esc(c.max) + '"></td>' +
                '<td><input type="number" class="form-control form-control-sm ew-c-pass" min="0" step="0.01" value="' + esc(c.pass) + '"></td>' +
                '<td style="text-align:center;"><button type="button" class="ew-row-del" title="Remove">&times;</button></td>';
            rowsEl.appendChild(tr);
        }

        function collect(){
            return Array.prototype.slice.call(rowsEl.querySelectorAll('.ew-comp-row')).map(function(tr){
                return {
                    name: tr.querySelector('.ew-c-name').value.trim(),
                    abbr: tr.querySelector('.ew-c-abbr').value.trim(),
                    max:  tr.querySelector('.ew-c-max').value,
                    pass: tr.querySelector('.ew-c-pass').value
                };
            });
        }
        function validComponents(){
            return collect().filter(function(c){ return c.name && c.max !== '' && Number(c.max) > 0 && c.pass !== ''; });
        }
        function classIds(){ return Array.prototype.slice.call(form.querySelectorAll('input[name="class_ids[]"]:checked')).map(function(el){ return el.value; }); }

        function updateTotal(){
            var t = collect().reduce(function(s, c){ return s + (parseFloat(c.max) || 0); }, 0);
            totalEl.textContent = (Math.round(t * 100) / 100).toLocaleString();
        }
        function sched(){ updateTotal(); clearTimeout(timer); timer = setTimeout(refresh, 300); }

        function refresh(){
            var comps = validComponents(), ids = classIds();
            if (comps.length === 0 || ids.length === 0){
                area.innerHTML = '<p class="ew-muted mb-0">Add at least one component and pick one or more classes to see what will be created.</p>';
                submit.disabled = true;
                return;
            }
            fetch(previewUrl, {
                method:'POST',
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
                credentials:'same-origin', body: JSON.stringify({components: comps, class_ids: ids})
            })
            .then(function(r){ return r.ok ? r.json() : Promise.reject(r); })
            .then(function(data){
                var chips = data.components.map(function(c){ return '<span class="ew-chip">' + c + '</span>'; }).join('');
                var rows = data.breakdown.map(function(b){
                    return '<tr><td>' + b.class + '</td><td>' + b.subjects + '</td><td style="text-align:right;">' + b.rows + '</td></tr>';
                }).join('');
                var note = data.grades_seed > 0
                    ? '<div class="ew-note"><i class="fas fa-check-circle mr-1"></i>No grades set up yet — a standard ' + data.grades_seed + '-band grade scale (A1–E) will be created too.</div>'
                    : '';
                area.innerHTML =
                    '<div class="ew-muted mb-1">' + data.components.length + ' component(s) per subject · total max ' + data.components_total + ':</div>' +
                    '<div class="ew-chips">' + chips + '</div>' +
                    '<table class="ew-preview-table"><thead><tr><th>@term('class')</th><th>Subjects</th>' +
                    '<th style="text-align:right;">Mark rows</th></tr></thead><tbody>' + rows + '</tbody></table>' +
                    '<div class="ew-summary"><span>' + data.breakdown.length + ' class(es) · ' + data.total_subjects + ' subject(s)</span>' +
                    '<span>' + data.total_rows + ' mark row(s)</span></div>' + note;
                submit.disabled = data.total_rows === 0;
            })
            .catch(function(){ area.innerHTML = '<p class="text-danger mb-0">Could not build the preview. Check the component values above.</p>'; submit.disabled = true; });
        }

        function fillPreset(key){
            var p = presets[key]; if (!p) return;
            rowsEl.innerHTML = '';
            p.components.forEach(addRow);
            sched();
        }

        // Builder events (delegated so injected rows work).
        form.querySelector('#eswAddComp').addEventListener('click', function(){ addRow(); });
        rowsEl.addEventListener('click', function(e){
            if (e.target.closest('.ew-row-del')){ e.target.closest('tr').remove(); sched(); }
        });
        rowsEl.addEventListener('input', sched);
        if (presetsWrap){
            presetsWrap.addEventListener('click', function(e){
                var btn = e.target.closest('[data-preset]'); if (btn) fillPreset(btn.getAttribute('data-preset'));
            });
        }
        if (selectAll){
            selectAll.addEventListener('change', function(){
                form.querySelectorAll('input[name="class_ids[]"]:not([disabled])').forEach(function(el){ el.checked = selectAll.checked; });
                refresh();
            });
        }
        form.querySelectorAll('input[name="class_ids[]"]').forEach(function(el){ el.addEventListener('change', refresh); });

        // Start from the first preset so the builder is never empty.
        var firstKey = Object.keys(presets)[0];
        if (firstKey) fillPreset(firstKey); else addRow();
    };

    /* Build the components[] payload from the builder just before submit. */
    function injectComponents(form){
        form.querySelectorAll('.ew-hidden-comp').forEach(function(el){ el.remove(); });
        var rows = form.querySelectorAll('#eswCompRows .ew-comp-row'), i = 0;
        rows.forEach(function(tr){
            var name = tr.querySelector('.ew-c-name').value.trim();
            if (!name) return;
            [['name',name],['abbr',tr.querySelector('.ew-c-abbr').value.trim()],
             ['max',tr.querySelector('.ew-c-max').value],['pass',tr.querySelector('.ew-c-pass').value]]
            .forEach(function(pair){
                var h = document.createElement('input');
                h.type = 'hidden'; h.className = 'ew-hidden-comp';
                h.name = 'components[' + i + '][' + pair[0] + ']'; h.value = pair[1];
                form.appendChild(h);
            });
            i++;
        });
    }
    window.eswInjectComponents = injectComponents;

    /* ---------- drawer shell ---------- */
    var drawer = document.getElementById('eswDrawer');
    if (!drawer) return;
    var overlay = document.getElementById('eswOverlay'),
        pane    = document.getElementById('eswPane'),
        toastEl = document.getElementById('eswToast'),
        url     = drawer.getAttribute('data-url'),
        toastTimer = null;

    function open(){ drawer.classList.add('open'); overlay.classList.add('open'); drawer.setAttribute('aria-hidden','false'); document.body.classList.add('esw-open'); }
    function close(){ drawer.classList.remove('open'); overlay.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); document.body.classList.remove('esw-open'); }

    function toast(msg, kind){
        toastEl.className = 'esw-toast show ' + (kind || 'ok');
        toastEl.innerHTML = '<i class="fas ' + (kind === 'err' ? 'fa-exclamation-circle' : 'fa-check-circle') + '"></i> ' + msg;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function(){ toastEl.classList.remove('show'); }, 3000);
    }

    function load(){
        pane.innerHTML = '<div class="esw-skel"></div><div class="esw-skel"></div>';
        fetch(url, {headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'})
            .then(function(r){ if(!r.ok) throw new Error(r.status); return r.text(); })
            .then(function(html){
                pane.innerHTML = html;
                pane.classList.remove('esw-fade'); void pane.offsetWidth; pane.classList.add('esw-fade');
                window.eswWirePreview(pane.querySelector('#eswForm'));
            })
            .catch(function(){ pane.innerHTML = '<div class="esw-alert">Could not load the wizard. <a href="javascript:void(0)" onclick="location.reload()">Reload the page</a>.</div>'; });
    }

    function showErrors(form, data){
        var old = form.querySelector('.esw-alert'); if (old) old.remove();
        var msgs = [];
        if (data && data.errors){ Object.keys(data.errors).forEach(function(k){ msgs.push(data.errors[k][0]); }); }
        else if (data && data.message){ msgs.push(data.message); }
        if (!msgs.length) msgs.push('Please check the form and try again.');
        var box = document.createElement('div');
        box.className = 'esw-alert';
        box.innerHTML = '<strong><i class="fas fa-exclamation-circle mr-1"></i>Could not create</strong><ul>' +
            msgs.map(function(m){ return '<li>' + m + '</li>'; }).join('') + '</ul>';
        form.prepend(box);
        pane.scrollTop = 0;
    }

    pane.addEventListener('submit', function(e){
        var form = e.target.closest('#eswForm'); if (!form) return;
        e.preventDefault();
        injectComponents(form); // turn builder rows into components[] fields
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
            toast(res.d.message || 'Exam created');
            setTimeout(function(){ window.location = res.d.redirect || window.location.href; }, 800);
        })
        .catch(function(){ toast('Something went wrong. Please try again.', 'err'); if (btn){ btn.disabled = false; btn.innerHTML = orig; } });
    });

    document.addEventListener('click', function(e){
        if (e.target.closest('[data-esw-open]')){ e.preventDefault(); open(); load(); return; }
        if (e.target.closest('[data-esw-close]') || e.target === overlay){ close(); }
    });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && drawer.classList.contains('open')) close(); });
})();
</script>
