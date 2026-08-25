<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Gate Terminal — {{ auth()->user()->school->name ?? '' }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
    <style>
        :root {
            --bg: #0d1117; --panel: #161b22; --line: #262d36;
            --ink: #e6edf3; --muted: #8b949e;
            --allow: #2ea043; --deny: #d13232; --wait: #b58900;
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0; background: var(--bg); color: var(--ink);
            font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            display: flex; flex-direction: column; overflow: hidden;
        }

        header {
            display: flex; align-items: center; gap: 16px;
            padding: 12px 20px; border-bottom: 1px solid var(--line); background: var(--panel);
            flex: 0 0 auto;
        }
        header .title { font-size: 17px; font-weight: 700; letter-spacing: .3px; }
        header .title small { display: block; font-weight: 400; font-size: 11.5px; color: var(--muted); }
        header .spacer { flex: 1; }
        header select, header a {
            background: var(--bg); color: var(--ink); border: 1px solid var(--line);
            border-radius: 7px; padding: 8px 12px; font: inherit; font-size: 13px; text-decoration: none;
        }
        .counter { text-align: right; font-size: 12px; color: var(--muted); }
        .counter b { display: block; font-size: 22px; color: var(--ink); line-height: 1.1; }

        main { flex: 1 1 auto; display: flex; gap: 16px; padding: 16px; min-height: 0; }
        .left { flex: 0 0 40%; display: flex; flex-direction: column; gap: 12px; min-width: 0; }
        .right { flex: 1 1 auto; min-width: 0; display: flex; }

        .card { background: var(--panel); border: 1px solid var(--line); border-radius: 12px; }

        #reader { width: 100%; border-radius: 12px; overflow: hidden; background: #000; }
        #reader video { width: 100% !important; height: auto !important; display: block; }

        .wedge { padding: 12px; }
        .wedge label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); margin-bottom: 6px; }
        .wedge input {
            width: 100%; background: var(--bg); border: 1px solid var(--line); border-radius: 8px;
            color: var(--ink); font: inherit; font-size: 16px; padding: 11px 12px;
            font-family: Consolas, Menlo, monospace;
        }
        .wedge input:focus { outline: 2px solid #2f6feb; border-color: #2f6feb; }
        .wedge .hint { font-size: 11.5px; color: var(--muted); margin-top: 7px; }

        /* ------------------------------------------------------- decision panel */
        .decision { flex: 1; display: flex; flex-direction: column; border-radius: 14px; overflow: hidden; border: 1px solid var(--line); }
        .decision .banner {
            padding: 22px 24px; display: flex; align-items: center; gap: 18px;
            background: var(--panel); border-bottom: 1px solid var(--line);
        }
        .decision .banner .glyph { font-size: 44px; }
        .decision .banner .verdict { font-size: 40px; font-weight: 800; letter-spacing: 3px; line-height: 1; }
        .decision .banner .say { font-size: 15px; color: var(--muted); margin-top: 7px; }

        .decision.is-allow { border-color: var(--allow); }
        .decision.is-allow .banner { background: rgba(46, 160, 67, .14); }
        .decision.is-allow .verdict, .decision.is-allow .glyph { color: var(--allow); }
        .decision.is-deny { border-color: var(--deny); }
        .decision.is-deny .banner { background: rgba(209, 50, 50, .14); }
        .decision.is-deny .verdict, .decision.is-deny .glyph { color: var(--deny); }
        .decision.is-idle .verdict, .decision.is-idle .glyph { color: var(--muted); }

        .decision .body { flex: 1; padding: 20px 24px; overflow: auto; }
        .who { display: flex; gap: 18px; align-items: flex-start; }
        .who .portrait {
            width: 132px; height: 156px; flex: 0 0 132px; border-radius: 10px; overflow: hidden;
            background: #0a0d12; border: 1px solid var(--line);
            display: flex; align-items: center; justify-content: center; color: var(--muted); font-size: 12px;
        }
        .who .portrait img { width: 100%; height: 100%; object-fit: cover; }
        .who .name { font-size: 30px; font-weight: 700; line-height: 1.15; }
        .who .sub { color: var(--muted); font-size: 15px; margin-top: 3px; }
        .facts { display: flex; flex-wrap: wrap; margin-top: 14px; }
        .facts > div { width: 50%; padding: 6px 0; }
        .facts dt { font-size: 10.5px; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); }
        .facts dd { margin: 2px 0 0; font-size: 16px; font-weight: 600; }

        .escort {
            margin-top: 16px; border: 1px solid #7a4b12; background: rgba(180, 105, 20, .12);
            border-radius: 10px; padding: 14px 16px; display: flex; gap: 14px; align-items: flex-start;
        }
        .escort .portrait { width: 76px; height: 90px; flex: 0 0 76px; border-radius: 8px; overflow: hidden; background: #0a0d12; border: 1px solid var(--line); display:flex; align-items:center; justify-content:center; color: var(--muted); font-size: 11px; }
        .escort .portrait img { width: 100%; height: 100%; object-fit: cover; }
        .escort h4 { margin: 0 0 6px; font-size: 11px; text-transform: uppercase; letter-spacing: 1.2px; color: #e3a857; }

        .actions { padding: 16px 24px; border-top: 1px solid var(--line); background: var(--panel); display: flex; gap: 12px; }
        .btn {
            font: inherit; font-size: 17px; font-weight: 700; cursor: pointer;
            border: 1px solid var(--line); background: var(--bg); color: var(--ink);
            border-radius: 10px; padding: 15px 26px;
        }
        .btn.go { background: var(--allow); border-color: var(--allow); color: #fff; flex: 1; }
        .btn.go:disabled { opacity: .35; cursor: not-allowed; }
        .btn[hidden] { display: none; }

        .placeholder { text-align: center; color: var(--muted); padding: 60px 20px; }
        .placeholder i { font-size: 72px; opacity: .35; display: block; margin-bottom: 18px; }

        @media (max-width: 1100px) {
            main { flex-direction: column; }
            .left { flex: 0 0 auto; }
        }
    </style>
</head>
<body>

<header>
    <div class="title">
        Gate Terminal
        <small>{{ auth()->user()->school->name ?? '' }} · signed in as {{ auth()->user()->name }}</small>
    </div>
    <div class="spacer"></div>
    <select id="gate-select" title="Which gate this terminal is standing at">
        @foreach($gates as $gate)
            <option value="{{ $gate }}" {{ $selectedGate === $gate ? 'selected' : '' }}>{{ $gate }}</option>
        @endforeach
    </select>
    <div class="counter">Students out<b id="out-now">{{ $outNow }}</b></div>
    <div class="counter" title="Contract workers signed in and not yet out">Workers in<b id="workers-in">{{ $workersIn }}</b></div>
    <a href="{{ route('school.front-office.gate-passes.index') }}"><i class="fas fa-times"></i> Exit</a>
</header>

<main>
    <div class="left">
        <div class="card" style="padding:10px;">
            <div id="reader"></div>
        </div>
        <div class="card wedge">
            <label for="code">Or scan / type the code</label>
            <input id="code" autocomplete="off" autofocus placeholder="Pass QR, or the student's ID card">
            <div class="hint">
                A USB scanner types the code and presses Enter. Works with the printed pass QR
                <em>or</em> the person's existing ID card.
            </div>
        </div>
    </div>

    <div class="right">
        <div class="decision is-idle" id="decision">
            <div class="banner">
                <div class="glyph"><i class="fas fa-id-badge" id="glyph"></i></div>
                <div>
                    <div class="verdict" id="verdict">READY</div>
                    <div class="say" id="say">Scan a gate pass or an ID card.</div>
                </div>
            </div>
            <div class="body" id="body">
                <div class="placeholder">
                    <i class="fas fa-qrcode"></i>
                    Waiting for a scan.
                </div>
            </div>
            <div class="actions">
                <button class="btn go" id="confirm" hidden></button>
                <button class="btn" id="clear">Clear</button>
            </div>
        </div>
    </div>
</main>

<audio id="beep" src="{{ asset('vendor/qr-attendance/success.mp3') }}" preload="auto"></audio>
<script src="{{ asset('vendor/qr-attendance/html5-qrcode.min.js') }}"></script>
<script>
(function () {
    const SCAN_URL = @json(route('school.front-office.gate-passes.gate.scan'));
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    const el = {
        decision: document.getElementById('decision'),
        verdict: document.getElementById('verdict'),
        say: document.getElementById('say'),
        glyph: document.getElementById('glyph'),
        body: document.getElementById('body'),
        confirm: document.getElementById('confirm'),
        clear: document.getElementById('clear'),
        code: document.getElementById('code'),
        gate: document.getElementById('gate-select'),
        outNow: document.getElementById('out-now'),
        workersIn: document.getElementById('workers-in'),
        beep: document.getElementById('beep'),
    };

    let pending = null;   // the code awaiting confirmation
    let busy = false;
    let lastCode = null;
    let lastAt = 0;

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[c]);

    async function send(code, mode) {
        const res = await fetch(SCAN_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: JSON.stringify({ code, mode, gate: el.gate.value })
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    }

    async function handleScan(code, mode = 'preview') {
        if (busy) return;

        // Guard the camera firing the same frame repeatedly. This is a UI-level
        // duplicate filter only — the real re-arm rule lives server-side on the pass's
        // own state, so a genuine return is never swallowed.
        const now = Date.now();
        if (mode === 'preview' && code === lastCode && now - lastAt < 2500) return;
        lastCode = code; lastAt = now;

        busy = true;
        try {
            render(await send(code, mode), code);
        } catch (e) {
            render({ decision: 'deny', reason: 'error', message: 'Could not reach the server. Try again.' }, code);
        } finally {
            busy = false;
        }
    }

    function render(r, code) {
        const allow = r.decision === 'allow';
        el.decision.className = 'decision ' + (allow ? 'is-allow' : 'is-deny');
        el.glyph.className = 'fas ' + (allow ? 'fa-check-circle' : 'fa-times-circle');
        el.say.textContent = r.message || '';

        if (typeof r.out_now === 'number') el.outNow.textContent = r.out_now;
        if (typeof r.workers_in === 'number') el.workersIn.textContent = r.workers_in;

        if (allow && r.committed) {
            el.verdict.textContent = r.action === 'out' ? 'RECORDED — OUT' : 'RECORDED — IN';
            el.confirm.hidden = true;
            pending = null;
            try { el.beep.currentTime = 0; el.beep.play(); } catch (_) {}
        } else if (allow) {
            el.verdict.textContent = r.action === 'out' ? 'ALLOW — GOING OUT' : 'ALLOW — COMING BACK';
            el.confirm.hidden = false;
            el.confirm.textContent = r.action === 'out' ? 'Confirm exit' : 'Confirm return';
            pending = code;
        } else {
            el.verdict.textContent = 'DO NOT ALLOW';
            el.confirm.hidden = true;
            pending = null;
        }

        el.body.innerHTML = r.pass ? passHtml(r.pass, allow) : emptyHtml(r);
    }

    function passHtml(p, allow) {
        const portrait = p.photo_url
            ? `<img src="${esc(p.photo_url)}" alt="">`
            : 'No photo';

        const escort = p.escort && p.escort.name ? `
            <div class="escort">
                <div class="portrait">${p.escort.photo_url ? `<img src="${esc(p.escort.photo_url)}" alt="">` : 'No photo'}</div>
                <div style="flex:1">
                    <h4>Hand the child only to this person</h4>
                    <div style="font-size:20px;font-weight:700">${esc(p.escort.name)}</div>
                    <div style="color:var(--muted);font-size:14px">${esc(p.escort.relation || '')} · ${esc(p.escort.phone || '')}</div>
                    ${p.escort.id_proof ? `<div style="color:var(--muted);font-size:13px;margin-top:4px">ID shown: ${esc(p.escort.id_proof)}</div>` : ''}
                </div>
            </div>` : '';

        return `
            <div class="who">
                <div class="portrait">${portrait}</div>
                <div style="flex:1;min-width:0">
                    <div class="name">${esc(p.name)}</div>
                    <div class="sub">${esc(p.sub || '')} ${p.identifier ? '· ' + esc(p.identifier) : ''}</div>
                    <dl class="facts">
                        <div><dt>Pass</dt><dd>${esc(p.pass_no)}</dd></div>
                        <div><dt>Status</dt><dd>${esc(p.status_label)}</dd></div>
                        <div><dt>Reason</dt><dd>${esc(p.reason)}</dd></div>
                        <div><dt>Gate</dt><dd>${esc(p.gate || '—')}</dd></div>
                        <div><dt>Out at</dt><dd>${esc(p.gate_out_at || p.expected_out || '—')}</dd></div>
                        <div><dt>Returning</dt><dd>${p.returning ? 'Yes, today' : 'Not today'}</dd></div>
                    </dl>
                </div>
            </div>
            ${allow ? escort : ''}`;
    }

    function emptyHtml(r) {
        return `<div class="placeholder">
            <i class="fas fa-ban"></i>
            ${esc(r.message || 'No match.')}
        </div>`;
    }

    function reset() {
        pending = null; lastCode = null;
        el.decision.className = 'decision is-idle';
        el.glyph.className = 'fas fa-id-badge';
        el.verdict.textContent = 'READY';
        el.say.textContent = 'Scan a gate pass or an ID card.';
        el.confirm.hidden = true;
        el.body.innerHTML = '<div class="placeholder"><i class="fas fa-qrcode"></i>Waiting for a scan.</div>';
        el.code.value = '';
        el.code.focus();
    }

    el.confirm.addEventListener('click', () => { if (pending) handleScan(pending, 'commit'); });
    el.clear.addEventListener('click', reset);

    el.code.addEventListener('keydown', e => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const v = el.code.value.trim();
        el.code.value = '';
        if (v) handleScan(v);
    });

    // Keep the wedge input focused — a USB scanner types into whatever has focus.
    document.addEventListener('click', e => {
        if (!e.target.closest('button, select, a, input')) el.code.focus();
    });

    // ── Camera ──────────────────────────────────────────────────────────────
    try {
        const reader = new Html5Qrcode('reader');
        reader.start(
            { facingMode: 'environment' },
            { fps: 12, qrbox: { width: 280, height: 280 } },
            text => handleScan(text.trim()),
            () => {}
        ).catch(() => {
            document.getElementById('reader').innerHTML =
                '<div style="padding:26px;color:var(--muted);text-align:center">' +
                'Camera unavailable — needs HTTPS and permission.<br>The scan box below still works.</div>';
        });
    } catch (_) {
        document.getElementById('reader').innerHTML =
            '<div style="padding:26px;color:var(--muted);text-align:center">Camera not supported on this browser.</div>';
    }

    el.code.focus();
})();
</script>

</body>
</html>
