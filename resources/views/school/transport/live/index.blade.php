@extends('adminlte::page')

@section('title', 'Live Operations')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
        <div>
            <h3 class="mb-0">Live Operations</h3>
            <small class="text-muted">Today's runs, delays and silent buses</small>
        </div>
        <div class="tpl-head-actions">
            <input type="date" id="lo-date" class="form-control" value="{{ $date }}" style="max-width:180px;">
            <a href="{{ route('school.transport.tracking.index') }}" class="btn tpl-btn-ghost">
                <i class="fas fa-map-marked-alt mr-1"></i> Fleet map
            </a>
        </div>
    </div>
@stop

@section('content')
@include('school.transport.partials.header', ['activeTab' => 'live'])
@include('school.partials._alerts')

{{-- Inlined, not @push('css'): @stack('css') sits in <head> and is captured
     before the body renders, so a push from here silently vanishes.
     Layout only — colours come from tpl tokens. --}}
<style>
    .lo-stats { display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; margin-bottom: 14px; }
    @media (max-width: 767.98px) { .lo-stats { grid-template-columns: repeat(2, 1fr); } }
    .lo-stat { border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius); padding: 12px 14px; background: #fff; }
    .lo-stat-n { font-size: 1.6rem; font-weight: 700; line-height: 1.1; color: var(--tpl-text); }
    .lo-stat-l { font-size: 12px; color: var(--tpl-text-3); }
    .lo-sub { font-size: 12px; color: var(--tpl-text-3); }
    .lo-bus { font-weight: 600; color: var(--tpl-text); }
    #lo-spinner { color: var(--tpl-text-muted); font-size: 13px; }
</style>

<div id="lo-alert-wrap"></div>

<div class="lo-stats" id="lo-stats"></div>

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-bus"></i> Buses</h5>
        <span id="lo-spinner">Loading…</span>
    </div>
    <div class="table-responsive">
        <table class="table tpl-table mb-0">
            <thead>
                <tr>
                    <th>Bus</th>
                    <th>Run</th>
                    <th>Driver</th>
                    <th>Started</th>
                    <th>Delay</th>
                    <th>Last ping</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="lo-rows"></tbody>
        </table>
    </div>
</div>
@stop

@section('js')
<script>
(function () {
    const dataUrl = @json(route('school.transport.live.data'));
    const dateInput = document.getElementById('lo-date');
    const rowsEl = document.getElementById('lo-rows');
    const statsEl = document.getElementById('lo-stats');
    const alertWrap = document.getElementById('lo-alert-wrap');
    const spinner = document.getElementById('lo-spinner');
    let timer = null;

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => (
        {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]
    ));

    function stat(n, label) {
        return `<div class="lo-stat"><div class="lo-stat-n">${n}</div><div class="lo-stat-l">${esc(label)}</div></div>`;
    }

    function chip(text, kind) {
        return `<span class="tpl-chip ${kind}">${esc(text)}</span>`;
    }

    function statusChip(row) {
        if (row.is_silent) return chip('No signal', 'is-red');
        if (row.active_trip) return chip('On trip', 'is-green');
        if (!row.tracking_enabled) return chip('Tracking off', 'is-muted');
        return chip('Idle', 'is-muted');
    }

    function render(d) {
        statsEl.innerHTML =
            stat(d.summary.buses, 'Buses') +
            stat(d.summary.running, 'Running now') +
            stat(d.summary.completed, 'Completed') +
            stat(d.summary.not_started, 'Not started') +
            stat(d.summary.silent, 'No signal') +
            stat(d.summary.declined ?? 0, 'Not running') +
            stat(d.summary.open_incidents ?? 0, 'Open incidents');

        // The two things a transport manager acts on, surfaced above the table
        // rather than buried in a column.
        let alerts = '';

        // SOS goes FIRST and on its own, above every other banner. A late run
        // and a driver in trouble must never sit in the same visual bucket.
        const openIncidents = (d.incidents || []).filter(i => !i.resolved_at);
        const sos = openIncidents.filter(i => i.is_sos);

        sos.forEach(i => {
            alerts += `<div class="tpl-banner is-danger" style="border-width:2px;">
                <i class="fas fa-triangle-exclamation"></i>
                <strong>SOS — ${esc(i.vehicle_number || 'bus')}</strong>
                ${esc(i.driver_name || 'Driver')} at ${esc(i.reported_at)}.
                ${i.driver_phone ? `<a href="tel:${esc(i.driver_phone)}" class="btn btn-sm btn-danger ml-2">
                    <i class="fas fa-phone"></i> Call ${esc(i.driver_phone)}</a>` : ''}
                ${i.lat && i.lng ? `<a class="btn btn-sm btn-outline-secondary ml-1" target="_blank"
                    href="https://maps.google.com/?q=${i.lat},${i.lng}"><i class="fas fa-map-marker-alt"></i> Map</a>` : ''}
                ${i.acknowledged_at
                    ? `<span class="ml-2 text-muted">Seen ${esc(i.acknowledged_at)}</span>`
                    : `<button class="btn btn-sm btn-light ml-1" data-incident="${i.id}" data-action="acknowledge">I'm on it</button>`}
                <button class="btn btn-sm btn-light ml-1" data-incident="${i.id}" data-action="resolve">Resolved</button>
            </div>`;
        });

        const otherIncidents = openIncidents.filter(i => !i.is_sos);
        if (otherIncidents.length) {
            alerts += `<div class="tpl-banner is-warning"><i class="fas fa-bus"></i>
                <strong>${otherIncidents.length} open incident(s).</strong> ` +
                otherIncidents.map(i =>
                    `${esc(i.vehicle_number || '—')} — ${esc(i.label)}${i.note ? ': ' + esc(i.note) : ''} (${esc(i.reported_at)})` +
                    ` <button class="btn btn-xs btn-light" data-incident="${i.id}" data-action="resolve">Done</button>`
                ).join(' · ') +
                `</div>`;
        }

        // Declined runs are deliberately EXCLUDED from the alarm banner: the
        // driver already told the school, so surfacing them as failures trains
        // the office to ignore the banner that matters.
        const overdue = (d.not_started || []).filter(r => r.overdue_minutes !== null && !r.declined_reason);
        if (overdue.length) {
            alerts += `<div class="tpl-banner is-warning"><i class="fas fa-exclamation-triangle"></i>
                <strong>${overdue.length} run(s) not started.</strong> ` +
                overdue.map(r => `${esc(r.vehicle_number)} — ${esc(r.label)} (due ${esc(r.planned_start_time)}, ${r.overdue_minutes} min late${r.escalated_to ? ', escalated' : ''})`).join(' · ') +
                `</div>`;
        }

        const declined = (d.not_started || []).filter(r => r.declined_reason);
        if (declined.length) {
            alerts += `<div class="tpl-banner"><i class="fas fa-info-circle"></i>
                <strong>${declined.length} run(s) reported as not running.</strong> ` +
                declined.map(r => `${esc(r.vehicle_number)} — ${esc(r.label)} (${esc(r.declined_reason)}${r.declined_note ? ': ' + esc(r.declined_note) : ''})`).join(' · ') +
                `</div>`;
        }
        const silent = (d.rows || []).filter(r => r.is_silent);
        if (silent.length) {
            alerts += `<div class="tpl-banner is-warning"><i class="fas fa-satellite-dish"></i>
                <strong>${silent.length} bus(es) on a trip with no recent signal.</strong>
                The driver's phone may have stopped tracking.</div>`;
        }
        alertWrap.innerHTML = alerts;

        if (!d.rows.length) {
            rowsEl.innerHTML = `<tr><td colspan="7" class="text-center text-muted py-4">No buses configured.</td></tr>`;
            return;
        }

        rowsEl.innerHTML = d.rows.map(row => {
            const t = row.active_trip || (row.trips.length ? row.trips[row.trips.length - 1] : null);
            const delay = t && t.delay_minutes !== null
                ? (t.delay_minutes > 0 ? chip(t.delay_minutes + ' min late', 'is-amber')
                                       : chip('On time', 'is-green'))
                : '—';
            const ping = row.last_ping_minutes === null ? '—'
                : (row.last_ping_minutes < 2 ? 'just now' : row.last_ping_minutes + ' min ago');

            return `<tr>
                <td class="lo-bus">${esc(row.vehicle_number)}</td>
                <td>${t ? esc(t.label || '') + (t.route_name ? `<div class="lo-sub">${esc(t.route_name)}</div>` : '') : '<span class="text-muted">—</span>'}</td>
                <td>${t && t.driver_name ? esc(t.driver_name) + (t.driver_phone ? `<div class="lo-sub">${esc(t.driver_phone)}</div>` : '') : '<span class="text-muted">—</span>'}</td>
                <td>${t && t.started_at ? esc(t.started_at) : '—'}${t && t.ended_at ? `<div class="lo-sub">ended ${esc(t.ended_at)}</div>` : ''}</td>
                <td>${delay}</td>
                <td>${esc(ping)}</td>
                <td>${statusChip(row)}</td>
            </tr>`;
        }).join('');
    }

    async function load() {
        spinner.textContent = 'Refreshing…';
        try {
            const res = await fetch(dataUrl + '?date=' + encodeURIComponent(dateInput.value), {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const d = await res.json();
            render(d);
            spinner.textContent = 'Updated ' + new Date().toLocaleTimeString();

            // Only poll for TODAY — a historic date cannot change, so refreshing
            // it would be pure load on the server for no new information.
            clearTimeout(timer);
            if (d.is_today) timer = setTimeout(load, 20000);
        } catch (e) {
            spinner.textContent = 'Could not refresh';
            clearTimeout(timer);
            timer = setTimeout(load, 30000);
        }
    }

    // Acknowledge / resolve, delegated because the banners are re-rendered on
    // every 20s poll and a bound handler would not survive it.
    const incidentUrl = @json(route('school.transport.live.incident.update', ['incident' => '__ID__']));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

    alertWrap.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-incident]');
        if (!btn) return;

        btn.disabled = true;
        try {
            await fetch(incidentUrl.replace('__ID__', btn.dataset.incident), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ action: btn.dataset.action }),
            });
        } catch (err) {
            // Leave the banner up. An SOS that silently disappears because the
            // network blipped is far worse than one acknowledged twice.
        }
        clearTimeout(timer);
        load();
    });

    dateInput.addEventListener('change', () => { clearTimeout(timer); load(); });
    load();
})();
</script>
@stop
