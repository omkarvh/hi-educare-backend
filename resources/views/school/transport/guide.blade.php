@extends('adminlte::page')

@section('title', 'Transport — Module Guide')

@section('content_header')@stop

@section('css')
<style>
    .g-card { font-family:'Inter',sans-serif; background:#fff; border:1px solid var(--tpl-border); border-radius:12px; box-shadow:0 2px 5px rgba(0,0,0,0.04); margin-bottom:22px; }
    .g-head { padding:16px 20px; border-bottom:1px solid #e2e8f0; font-weight:700; color:var(--tpl-text); font-size:1.05rem; }
    .g-head .num { display:inline-flex; width:26px; height:26px; border-radius:50%; background:var(--tpl-primary); color:#fff; align-items:center; justify-content:center; font-size:0.8rem; margin-right:8px; }
    .g-body { padding:20px; color:#334155; font-size:0.92rem; }
    .g-flow { display:flex; flex-wrap:wrap; align-items:stretch; gap:0; }
    .g-step { flex:1; min-width:130px; background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:14px; text-align:center; }
    .g-step .ic { width:42px; height:42px; border-radius:9px; margin:0 auto 8px; display:flex; align-items:center; justify-content:center; font-size:1.1rem; }
    .g-step .t { font-weight:700; color:var(--tpl-text); font-size:0.85rem; }
    .g-step .d { font-size:0.74rem; color:#64748b; margin-top:3px; }
    .g-arrow { display:flex; align-items:center; color:#cbd5e1; font-size:1.2rem; padding:0 6px; }
    .g-bg-sky{background:#e0f2fe;color:#0284c7;} .g-bg-amber{background:#fef3c7;color:#d97706;}
    .g-bg-emerald{background:#d1fae5;color:#059669;} .g-bg-indigo{background:var(--tpl-primary-soft);color:var(--tpl-primary);}
    .g-bg-rose{background:#ffe4e6;color:#e11d48;} .g-bg-slate{background:#f1f5f9;color:#64748b;}
    .text-indigo{color:var(--tpl-primary);}
    .g-table { width:100%; font-size:0.88rem; }
    .g-table th { background:var(--tpl-primary); color:#fff; font-size:0.72rem; text-transform:uppercase; padding:9px 14px; letter-spacing:0.5px; }
    .g-table td { padding:9px 14px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
    .g-pill { display:inline-block; padding:2px 9px; border-radius:20px; font-size:0.72rem; font-weight:600; background:var(--tpl-primary-soft); color:var(--tpl-primary); }
    .g-note { background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:8px; padding:10px 14px; font-size:0.85rem; }
    @media (max-width: 768px){ .g-arrow{ transform:rotate(90deg); width:100%; padding:4px 0; } .g-step{ width:100%; } }
</style>
@stop

@section('content')
@include('school.transport.partials.header', ['activeTab' => 'guide'])

<div class="pt-2 pb-4">
    <div class="g-card">
        <div class="g-body">
            <h4 style="font-weight:800; color:var(--tpl-text);">How the Transport module works</h4>
            <p class="mb-0 text-muted">This module runs your bus fleet end to end: <strong>vehicles</strong> carry <strong>routes</strong>, routes have ordered <strong>stops</strong>, and students are assigned to a stop. That single assignment does two things at once — it puts the child on the bus list <em>and</em> raises their transport fee. On top of that sits <strong>live GPS tracking</strong>, fed by the driver app, which parents can follow from their own app.</p>
        </div>
    </div>

    {{-- The big picture --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-project-diagram mr-2 text-indigo"></i> The big picture</div>
        <div class="g-body">
            <div class="g-flow">
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-bus"></i></div><div class="t">Vehicles</div><div class="d">bus + driver</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-road"></i></div><div class="t">Routes</div><div class="d">assigned a vehicle</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-map-pin"></i></div><div class="t">Stops</div><div class="d">ordered, with fares</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-user-check"></i></div><div class="t">Assign Students</div><div class="d">fee auto-raised</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-satellite-dish"></i></div><div class="t">Track</div><div class="d">live map + history</div></div>
            </div>
        </div>
    </div>

    {{-- Stage 1 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">1</span> Vehicles &amp; drivers</div>
        <div class="g-body">
            <p>A vehicle record is the bus <em>and</em> its driver. Add the registration number, model, seating capacity and driver contact details.</p>
            <ul>
                <li><strong>Capacity</strong> is what you check assignments against — keep it accurate or you'll overfill a bus on paper.</li>
                <li><strong>Driver login is not on this form.</strong> Drivers are their own records under <strong>Transport &rarr; Drivers</strong>, and sign in to the driver app with a <strong>Driver ID and PIN</strong> — never the school email or a shared bus password. Assign each driver a bus there; a driver with no bus cannot track.</li>
                <li><strong>Tracking enabled</strong> plus an <strong>API token</strong> are what switch GPS on for that bus. Generate the token from the vehicle form. The token is for <em>hardware</em> GPS units; a driver signing in with a Driver ID does not need it.</li>
                <li>A <strong>GPS device IMEI</strong> can be recorded if you use a hardware tracker rather than the driver's phone.</li>
            </ul>
            <div class="g-note mb-0">
                <strong><i class="fas fa-key mr-1"></i> No token, no tracking.</strong>
                The driver app and any GPS device authenticate with the vehicle's API token, and location pings are rejected unless <strong>tracking is enabled</strong> on that vehicle. If a bus never appears on the map, check these two fields first.
            </div>
        </div>
    </div>

    {{-- Stage 2 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">2</span> Routes &amp; stops</div>
        <div class="g-body">
            <p>A <strong>route</strong> is a named run (e.g. "Raipur") with a vehicle, a start and end time, and a default fare. Inside it you add the <strong>stops</strong> in the order the bus visits them.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-road"></i></div><div class="t">Create route</div><div class="d">name, times, fare</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-bus"></i></div><div class="t">Attach vehicle</div><div class="d">which bus runs it</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-map-pin"></i></div><div class="t">Add stops</div><div class="d">order + coordinates</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-clock"></i></div><div class="t">Pickup / drop times</div><div class="d">per stop</div></div>
            </div>
            <ul class="mb-0">
                <li><strong>Stop order</strong> defines the sequence of the run and drives the trip timeline's arrival checks.</li>
                <li><strong>Latitude / longitude</strong> on a stop is what lets the system detect the bus arriving there — fill them in if you want stop-arrival tracking.</li>
                <li><strong>Fares are two-level:</strong> a stop can carry its own fare, and the route fare is the fallback. A stop fare greater than zero always wins.</li>
            </ul>
        </div>
    </div>

    {{-- Stage 3 --}}
    <div class="g-card">
        <div class="g-head"><span class="num">3</span> Assigning students — and the fee that follows</div>
        <div class="g-body">
            <p>Assign a student to a route <em>and</em> a specific stop from the route's page. This is the step that connects transport to fees.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-user"></i></div><div class="t">Pick student</div><div class="d">one route each</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-slate"><i class="fas fa-map-pin"></i></div><div class="t">Pick stop</div><div class="d">sets the fare</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-file-invoice-dollar"></i></div><div class="t">Fee raised</div><div class="d">monthly instalments</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-bell"></i></div><div class="t">Parent notified</div><div class="d">route, stop &amp; fare</div></div>
            </div>
            <ul class="mb-0">
                <li>A student can be on <strong>only one transport route at a time</strong> — reassigning means removing the existing assignment first.</li>
                <li>The fee is generated as <strong>instalments</strong>: effective fare × billing months, due on your configured day of each month.</li>
                <li>Duplicate protection stops the same student being billed twice for the same route.</li>
                <li>The parent is notified with the route, stop and amount. A notification failure never blocks the assignment itself.</li>
            </ul>
        </div>
    </div>

    {{-- Fee settings --}}
    <div class="g-card">
        <div class="g-head"><i class="fas fa-cog mr-2 text-indigo"></i> Transport fee settings — configure this first</div>
        <div class="g-body">
            <p>Automatic fee generation only works once the <strong>transport fee profile</strong> is set up. It lives on the transport <strong>Fee Settings</strong> screen and needs:</p>
            <ul>
                <li>A <strong>fee type</strong> and <strong>fee group</strong> the transport charge belongs to (created under Finance &amp; Fees).</li>
                <li><strong>Billing months</strong> (1–12) — how many monthly instalments to raise.</li>
                <li><strong>Session start date</strong> and <strong>due day of month</strong> (1–28) — when each instalment falls due.</li>
                <li><strong>Auto-assign on route</strong> and <strong>Active</strong> toggles.</li>
            </ul>
            <div class="g-note mb-0">
                <strong><i class="fas fa-exclamation-triangle mr-1"></i> Silent skips are by design.</strong>
                If the profile isn't configured, isn't active, or auto-assign is off, students are still assigned to the route but <strong>no fee is created</strong> — quietly. The same happens when the effective fare is zero, which is how you model free transport. If you expected a fee and don't see one, check the profile before assuming a bug.
            </div>
        </div>
    </div>

    {{-- Tracking --}}
    <div class="g-card">
        <div class="g-head"><span class="num">4</span> Live tracking &amp; trip history</div>
        <div class="g-body">
            <p>The driver opens the <strong>driver app</strong>, logs in with their phone number and password, and starts the trip. From that moment the bus streams its position.</p>
            <div class="g-flow mb-3">
                <div class="g-step"><div class="ic g-bg-sky"><i class="fas fa-mobile-alt"></i></div><div class="t">Driver logs in</div><div class="d">phone + password</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-emerald"><i class="fas fa-play"></i></div><div class="t">Start trip</div><div class="d">bus goes live</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-indigo"><i class="fas fa-map-marked-alt"></i></div><div class="t">Live map</div><div class="d">fleet + per vehicle</div></div>
                <div class="g-arrow"><i class="fas fa-arrow-right"></i></div>
                <div class="g-step"><div class="ic g-bg-amber"><i class="fas fa-history"></i></div><div class="t">Trip timeline</div><div class="d">replay any day</div></div>
            </div>
            <ul class="mb-0">
                <li>The dashboard's <strong>Live Fleet Tracking</strong> map shows every tracked bus at once with an online count; <strong>Live Tracking</strong> drills into one vehicle.</li>
                <li>Starting and stopping a trip flips the vehicle's active-trip flag — that's what "online" means on the map.</li>
                <li>The <strong>trip timeline</strong> replays a chosen vehicle on a chosen date, including stop arrivals and proximity alerts, which is what you use when a parent asks what time the bus actually reached their stop.</li>
                <li>Parents follow the same live position from the parent app, so accurate stop coordinates matter to them too.</li>
            </ul>
        </div>
    </div>

    {{-- The driver app --}}
    <div class="g-card">
        <div class="g-head"><span class="num">5</span> The driver app &amp; the daily run</div>
        <div class="g-body">
            <p>Drivers install a separate app and sign in with the <strong>Driver ID and PIN</strong> issued under <strong>Transport &rarr; Drivers</strong>. Everything the school sees during the day comes from it.</p>
            <ul>
                <li><strong>Starting a trip</strong> is what opens a run and switches GPS on. Until a driver presses START, parents see nothing — there is no automatic start.</li>
                <li><strong>Runs come from the route timetable.</strong> Add a schedule to a route (pickup or drop, with a start time) and the app knows what is due, reminds the driver beforehand and escalates to you if it is not started.</li>
                <li><strong>Live Operations</strong> shows today's runs, late starts and buses that have gone quiet.</li>
                <li><strong>Trip Timeline</strong> replays any past day on the map from the GPS breadcrumbs.</li>
            </ul>

            <table class="g-table mb-3">
                <thead><tr><th>App mode</th><th>What the driver gets</th></tr></thead>
                <tbody>
                    <tr><td><span class="g-pill">simple</span></td><td>One START/STOP button and nothing else. The route is worked out for them. Best where drivers are not confident with phones.</td></tr>
                    <tr><td><span class="g-pill">standard</span></td><td>Adds the list of today's runs and trip history.</td></tr>
                    <tr><td><span class="g-pill">full</span></td><td>Adds the <strong>student list</strong>, so the driver marks who boarded at each stop. This is what feeds the Boarding Register.</td></tr>
                </tbody>
            </table>

            <div class="g-note">
                <strong>Boarding marks need <span class="g-pill">full</span> mode.</strong> On simple or standard the run still records perfectly — trip times, GPS trail, distance — but nobody is marked on or off the bus, so the Boarding Register will show the run with an empty student list.
            </div>
        </div>
    </div>

    {{-- Drivers --}}
    <div class="g-card">
        <div class="g-head"><span class="num">6</span> Drivers &mdash; credentials and devices</div>
        <div class="g-body">
            <p>A driver is their own record, not a field on the bus. <strong>Transport &rarr; Drivers</strong> is where you create them, give them a bus, and control who can sign in to the driver app.</p>

            <table class="g-table mb-3">
                <thead><tr><th>Action</th><th>What it does</th></tr></thead>
                <tbody>
                    <tr><td><strong>Add a driver</strong></td><td>Creates the record and issues a <strong>setup QR</strong>. The driver scans it in the app and chooses their own PIN — nobody reads a PIN out to them.</td></tr>
                    <tr><td><strong>Assign a bus</strong></td><td>Required. A driver with no bus can sign in but cannot track anything, because the tracking endpoints resolve a <em>vehicle</em>.</td></tr>
                    <tr><td><strong>New setup QR</strong></td><td>Issues a fresh code and <strong>invalidates the previous one</strong>. Use it if a code was shared or photographed.</td></tr>
                    <tr><td><strong>Reset PIN</strong></td><td>Clears the PIN. The driver must scan a new setup QR and choose another — you never see or set their PIN.</td></tr>
                    <tr><td><strong>Sign out a device</strong></td><td>Revokes one handset, with a reason. Use this the day a phone is lost or a driver leaves. Their other phones keep working.</td></tr>
                </tbody>
            </table>

            <div class="g-note">
                <strong>Drivers has its own permission: <code>transport.drivers.manage</code>.</strong> Issuing and revoking bus credentials is a different job from editing routes and fares, so it is separate from <code>transport.manage</code> and can be taken away on its own. Everyone who already had <code>transport.manage</code> was granted it, so nobody lost access.
            </div>
        </div>
    </div>

    {{-- Live Operations --}}
    <div class="g-card">
        <div class="g-head"><span class="num">7</span> Live Operations &mdash; the morning watch</div>
        <div class="g-body">
            <p><strong>Transport &rarr; Live Operations</strong> is the screen to have open during the run. Live Tracking answers <em>where is that bus</em>; this answers <em>is anything going wrong</em>. It refreshes itself and can be pointed at a past date.</p>

            <table class="g-table mb-3">
                <thead><tr><th>What it flags</th><th>What it means</th></tr></thead>
                <tbody>
                    <tr><td><strong>Not started</strong></td><td>A run was due and no trip was opened. The app has already reminded the driver before this reaches you.</td></tr>
                    <tr><td><strong>Declined</strong></td><td>The driver actively told you the run is not happening, with a reason. Shown <em>separately</em> from &ldquo;not started&rdquo; on purpose — merging the two trains everyone to ignore the alert that matters.</td></tr>
                    <tr><td><strong>Silent bus</strong></td><td>A trip is open but no GPS has arrived for over ten minutes. Usually the driver's phone killed the app in the background, sometimes signal. Parents are seeing a stale marker.</td></tr>
                    <tr><td><strong>Escalated</strong></td><td>How far up the reminder chain a late run has already gone, so you can see the school was told before anyone asks why nobody warned them.</td></tr>
                </tbody>
            </table>

            <div class="g-note">
                <strong>A silent bus is nearly always the handset, not the app.</strong> Have the driver open <strong>Phone setup</strong> in the driver app menu — it checks location permission, battery optimisation, exact alarms and autostart, and says which one is blocking. Battery optimisation is the usual culprit.
            </div>
        </div>
    </div>

    {{-- Boarding register + attendance --}}
    <div class="g-card">
        <div class="g-head"><span class="num">8</span> Boarding Register &amp; using it as attendance</div>
        <div class="g-body">
            <p>The <strong>Boarding Register</strong> tab is the record of what actually happened on the buses on a given day: which runs went out, and who the driver marked on board, at which stop and at what time. Filter by date, route or vehicle, and export to CSV.</p>

            <p class="mb-2">From that page you can also turn a day's boarding into class attendance. It exists for one situation: <strong>a teacher did not take the register</strong>, and you would rather have the bus's evidence than a blank day.</p>

            <table class="g-table mb-3">
                <thead><tr><th>It does</th><th>It never does</th></tr></thead>
                <tbody>
                    <tr>
                        <td>Marks <strong>Present</strong> the students a driver recorded as boarded.</td>
                        <td>Marks anybody <strong>Absent</strong> — for any reason.</td>
                    </tr>
                    <tr>
                        <td>Records the source as <strong>method = transport</strong>, so you can always tell these apart later.</td>
                        <td>Changes attendance a teacher, biometric device or QR scan already saved for that date.</td>
                    </tr>
                    <tr>
                        <td>Can be re-run safely — a second click writes nothing new.</td>
                        <td>Touches students who do not travel by bus. They are not in this data at all.</td>
                    </tr>
                </tbody>
            </table>

            <div class="g-note">
                <strong>This can never complete a class register on its own.</strong> Typically only a small minority of a school travels by bus, so it fills in the bus children and leaves everyone else exactly as they were. Treat it as a partial recovery for a missed day, not as a way of taking attendance.
            </div>

            <p class="mt-3 mb-0 text-muted" style="font-size:0.85rem;">
                A student the driver marked <em>absent</em> or <em>did not board</em> is deliberately left alone rather than marked absent at school — a child who missed the bus is often dropped off by car.
                The shortcut also appears on <strong>Reports &rarr; Attendance Submission Report</strong> whenever a class has not submitted.
            </p>
        </div>
    </div>

    {{-- Tab reference + permissions --}}
    <div class="row">
        <div class="col-lg-7">
            <div class="g-card">
                <div class="g-head"><i class="fas fa-compass mr-2 text-indigo"></i> Screens at a glance</div>
                <table class="g-table">
                    <thead><tr><th>Screen</th><th>What you do there</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Dashboard</strong></td><td>Fleet counts, students using transport, vehicle inventory &amp; status, live fleet map.</td></tr>
                        <tr><td><strong>Manage Vehicles</strong></td><td>Add buses, driver details &amp; login, capacity, tracking toggle and API token.</td></tr>
                        <tr><td><strong>Manage Routes</strong></td><td>Create routes, attach a vehicle, add ordered stops with fares and times, assign students.</td></tr>
                        <tr><td><strong>Live Tracking</strong></td><td>Follow a vehicle on the map; trip timeline replays a past day.</td></tr>
                        <tr><td><strong>Boarding Register</strong></td><td>What happened on the buses on a chosen day — runs, who boarded, where and when. CSV export, and the one-click attendance shortcut.</td></tr>
                        <tr><td><strong>Drivers</strong></td><td>Driver records, Driver ID &amp; PIN, bus assignment, QR enrolment and device revoke.</td></tr>
                        <tr><td><strong>Live Operations</strong></td><td>Today's runs — late starts, declined runs and buses that have stopped reporting.</td></tr>
                        <tr><td><strong>Documents</strong></td><td>Insurance, fitness, permit and PUC expiry across the fleet, with reminders.</td></tr>
                        <tr><td><strong>Fee Settings</strong></td><td>The transport fee profile that drives automatic fee generation.</td></tr>
                        <tr><td><strong>Student Transport Report</strong></td><td>Under <strong>Reports</strong> — who travels on which route/stop, with PDF and Excel export.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="g-card">
                <div class="g-head"><i class="fas fa-user-shield mr-2 text-indigo"></i> Access &amp; related pieces</div>
                <table class="g-table">
                    <thead><tr><th>Item</th><th>Notes</th></tr></thead>
                    <tbody>
                        <tr><td><code>transport.manage</code></td><td>Fleet, routes, assignments, tracking, Live Operations and the Boarding Register.</td></tr>
                        <tr><td><code>transport.drivers.manage</code></td><td><strong>Separate.</strong> Only this grants the Drivers page — creating drivers, reissuing setup QRs, resetting PINs and signing devices out.</td></tr>
                        <tr><td>Transport module</td><td>Must be enabled for your school, or the menu is hidden entirely.</td></tr>
                        <tr><td>Driver app</td><td>Separate app; signs in with the <strong>Driver ID and PIN</strong> from <strong>Transport &rarr; Drivers</strong>. Never the school email.</td></tr>
                        <tr><td>Parent app</td><td>Shows the child's route, stop and the bus's live position.</td></tr>
                        <tr><td>Attendance</td><td>Boarding can be turned into <strong>Present</strong> marks for a day nobody took the register. Additive only — see section 6.</td></tr>
                        <tr><td>Finance &amp; Fees</td><td>Transport fees appear there like any other fee — collect them on the normal fee screens.</td></tr>
                    </tbody>
                </table>
                <div class="g-body" style="padding-top:0;">
                    <p class="text-muted mb-0" style="font-size:0.82rem;">Grant both to your transport in-charge under <strong>Settings → Roles &amp; Permissions</strong>. Give a clerk who only maintains routes and fares <strong>transport.manage</strong> alone — the Drivers tab then disappears for them rather than 403ing. There is no separate read-only transport role.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
