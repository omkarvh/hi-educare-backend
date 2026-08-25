{{--
    The whole module in one picture: enquiry → application → admitted student.

    Optional in scope: $stages + $stageCounts (the dashboard has both). When
    present each phase shows how many leads are sitting in it right now, so the
    diagram doubles as a live overview instead of being decoration.

    Icons are Font Awesome 5 names only — FA6-only names render as blank boxes.
--}}
@php
    $phaseKinds = [
        'capture' => ['lead'],
        'work'    => ['contact'],
        'collect' => ['application', 'documents', 'entrance', 'counselling'],
        'admit'   => ['offer', 'won'],
    ];

    $phaseCounts = ['capture' => null, 'work' => null, 'collect' => null, 'admit' => null];

    if (isset($stages, $stageCounts)) {
        foreach ($phaseKinds as $phase => $kinds) {
            $sum = 0;
            foreach ($stages as $stage) {
                if (in_array($stage->kind, $kinds, true)) {
                    $sum += (int) ($stageCounts[$stage->id] ?? 0);
                }
            }
            $phaseCounts[$phase] = $sum;
        }
    }

    $applyUrl = optional(auth()->user()->school)->slug
        ? route('public.admission.complete', auth()->user()->school->slug)
        : null;
@endphp

<style>
    .lfd-wrap { background:linear-gradient(135deg,#fbfbff 0%,#f5f6ff 100%); border:1px solid #e6e8f5; border-radius:14px; padding:26px 22px 22px; }
    .lfd-title { font-weight:700; color:#0f172a; font-size:1rem; margin:0; }
    .lfd-sub { color:#64748b; font-size:.83rem; margin:4px 0 0; }

    .lfd-grid { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:0; margin-top:22px; }
    .lfd-step { position:relative; padding:0 16px; }
    .lfd-step + .lfd-step { border-left:1px dashed #d9ddf0; }

    .lfd-arrow { position:absolute; top:26px; left:-11px; width:22px; height:22px; border-radius:50%;
                 background:#fff; border:1px solid #e2e8f0; color:#94a3b8; font-size:.6rem;
                 display:flex; align-items:center; justify-content:center; z-index:2; }

    .lfd-num { font-size:.68rem; font-weight:700; letter-spacing:.09em; text-transform:uppercase; color:#94a3b8; }
    .lfd-icon { width:52px; height:52px; border-radius:15px; display:flex; align-items:center; justify-content:center;
                color:#fff; font-size:1.25rem; margin:8px 0 12px; box-shadow:0 6px 16px rgba(79,70,229,.16); }
    .lfd-head { font-weight:700; color:#0f172a; font-size:.95rem; margin-bottom:3px; }
    .lfd-desc { color:#64748b; font-size:.8rem; line-height:1.45; margin-bottom:12px; }

    .lfd-chip { display:flex; align-items:flex-start; gap:8px; font-size:.79rem; color:#334155; padding:4px 0; }
    .lfd-chip i { color:#6366f1; font-size:.72rem; margin-top:4px; flex:0 0 12px; }

    .lfd-live { display:inline-block; background:#fff; border:1px solid #e2e8f0; border-radius:20px;
                padding:1px 10px; font-size:.7rem; font-weight:700; color:#4f46e5; margin-left:6px; vertical-align:middle; }

    .lfd-out { margin-top:24px; background:#fff; border:1px solid #e6e8f5; border-radius:12px; padding:16px 18px; }
    .lfd-out-title { font-weight:700; color:#0f172a; font-size:.86rem; margin-bottom:12px; }
    .lfd-out-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(158px,1fr)); gap:10px; }
    .lfd-out-item { display:flex; align-items:center; gap:9px; font-size:.8rem; color:#334155;
                    background:#f8fafc; border:1px solid #eef2f7; border-radius:9px; padding:9px 11px; }
    .lfd-out-item i { color:#16a34a; font-size:.85rem; }

    @media (max-width: 991.98px) {
        .lfd-grid { grid-template-columns:1fr; gap:22px; }
        .lfd-step { padding:0; }
        .lfd-step + .lfd-step { border-left:none; border-top:1px dashed #d9ddf0; padding-top:22px; }
        .lfd-arrow { top:-12px; left:18px; transform:rotate(90deg); }
    }
</style>

<div class="lfd-wrap">
    <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:10px">
        <div>
            <h6 class="lfd-title"><i class="fas fa-route mr-2" style="color:#4f46e5"></i>From enquiry to admitted student</h6>
            <p class="lfd-sub">Every enquiry is captured once and travels this path. Nothing is re-typed on the way — the child is admitted from what was already collected.</p>
        </div>
        <a href="{{ route('school.leads.guide') }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-book-open mr-1"></i> Read the guide</a>
    </div>

    <div class="lfd-grid">
        {{-- 1 — CAPTURE --}}
        <div class="lfd-step">
            <span class="lfd-num">Step 1</span>
            <div class="lfd-icon" style="background:linear-gradient(135deg,#64748b,#94a3b8)"><i class="fas fa-inbox"></i></div>
            <div class="lfd-head">
                Enquiries arrive
                @if(!is_null($phaseCounts['capture']))<span class="lfd-live">{{ $phaseCounts['capture'] }} here</span>@endif
            </div>
            <p class="lfd-desc">From every direction, into one list — with the source recorded so you can see what actually works.</p>
            <div class="lfd-chip"><i class="fas fa-walking"></i><span>Walk-in logged at the front desk</span></div>
            <div class="lfd-chip"><i class="fas fa-globe"></i><span>Your website &amp; the public application form</span></div>
            <div class="lfd-chip"><i class="fas fa-file-import"></i><span>Bulk import from a spreadsheet</span></div>
            <div class="lfd-chip"><i class="fas fa-bullseye"></i><span>Source &amp; campaign attribution</span></div>
        </div>

        {{-- 2 — WORK --}}
        <div class="lfd-step">
            <span class="lfd-arrow"><i class="fas fa-chevron-right"></i></span>
            <span class="lfd-num">Step 2</span>
            <div class="lfd-icon" style="background:linear-gradient(135deg,#0ea5e9,#38bdf8)"><i class="fas fa-columns"></i></div>
            <div class="lfd-head">
                You work the lead
                @if(!is_null($phaseCounts['work']))<span class="lfd-live">{{ $phaseCounts['work'] }} here</span>@endif
            </div>
            <p class="lfd-desc">A pipeline you can rename and reorder, with every conversation on one timeline.</p>
            <div class="lfd-chip"><i class="fas fa-arrows-alt-h"></i><span>Drag cards across your own stages</span></div>
            <div class="lfd-chip"><i class="fas fa-stream"></i><span>Calls, WhatsApp, visits &amp; notes logged</span></div>
            <div class="lfd-chip"><i class="fas fa-bell"></i><span>Follow-up tasks + daily reminders</span></div>
            <div class="lfd-chip"><i class="fas fa-user-check"></i><span>Owned by a counsellor, never dropped</span></div>
        </div>

        {{-- 3 — COLLECT --}}
        <div class="lfd-step">
            <span class="lfd-arrow"><i class="fas fa-chevron-right"></i></span>
            <span class="lfd-num">Step 3</span>
            <div class="lfd-icon" style="background:linear-gradient(135deg,#8b5cf6,#a78bfa)"><i class="fas fa-clipboard-list"></i></div>
            <div class="lfd-head">
                The application fills up
                @if(!is_null($phaseCounts['collect']))<span class="lfd-live">{{ $phaseCounts['collect'] }} here</span>@endif
            </div>
            <p class="lfd-desc">Everything an admission needs — captured a bit at a time, mostly by the family themselves.</p>
            <div class="lfd-chip"><i class="fas fa-paper-plane"></i><span><strong>Parents fill it in online</strong> — no login</span></div>
            <div class="lfd-chip"><i class="fas fa-folder-open"></i><span>Documents uploaded &amp; verified</span></div>
            <div class="lfd-chip"><i class="fas fa-file-signature"></i><span>Entrance test scores &amp; merit list</span></div>
            <div class="lfd-chip"><i class="fas fa-comments"></i><span>Counselling notes &amp; recommendation</span></div>
        </div>

        {{-- 4 — ADMIT --}}
        <div class="lfd-step">
            <span class="lfd-arrow"><i class="fas fa-chevron-right"></i></span>
            <span class="lfd-num">Step 4</span>
            <div class="lfd-icon" style="background:linear-gradient(135deg,#16a34a,#4ade80)"><i class="fas fa-bolt"></i></div>
            <div class="lfd-head">
                One click admits
                @if(!is_null($phaseCounts['admit']))<span class="lfd-live">{{ $phaseCounts['admit'] }} here</span>@endif
            </div>
            <p class="lfd-desc">When the application is complete, you confirm three things and the student exists. No form to re-type.</p>
            <div class="lfd-chip"><i class="fas fa-tachometer-alt"></i><span>Readiness meter says when it's ready</span></div>
            <div class="lfd-chip"><i class="fas fa-check"></i><span>Confirm admission no., roll no. &amp; @term('section')</span></div>
            <div class="lfd-chip"><i class="fas fa-user-graduate"></i><span>Admitted — the lead closes itself</span></div>
            <div class="lfd-chip"><i class="fas fa-clone"></i><span>Siblings linked, never duplicated</span></div>
        </div>
    </div>

    {{-- What the single click actually produces --}}
    <div class="lfd-out">
        <div class="lfd-out-title"><i class="fas fa-magic mr-1" style="color:#16a34a"></i> That one click creates all of this</div>
        <div class="lfd-out-grid">
            <div class="lfd-out-item"><i class="fas fa-check-circle"></i> Student record</div>
            <div class="lfd-out-item"><i class="fas fa-check-circle"></i> @term('class') enrolment</div>
            <div class="lfd-out-item"><i class="fas fa-check-circle"></i> Parent &amp; student logins</div>
            <div class="lfd-out-item"><i class="fas fa-check-circle"></i> Verified documents carried over</div>
            <div class="lfd-out-item"><i class="fas fa-check-circle"></i> Applicant photo carried over</div>
            <div class="lfd-out-item"><i class="fas fa-check-circle"></i> Fee groups assigned</div>
            <div class="lfd-out-item">
                <i class="fas {{ optional(auth()->user()->school)->lead_post_admission_fee ? 'fa-check-circle' : 'fa-circle' }}" style="{{ optional(auth()->user()->school)->lead_post_admission_fee ? '' : 'color:#cbd5e1' }}"></i>
                Admission-fee receipt
                @unless(optional(auth()->user()->school)->lead_post_admission_fee)<span class="text-muted" style="font-size:.7rem">(off)</span>@endunless
            </div>
            <div class="lfd-out-item"><i class="fas fa-check-circle"></i> Login sent to the parent</div>
        </div>
    </div>

    <div class="d-flex flex-wrap mt-3" style="gap:8px">
        <a href="{{ route('school.leads.board') }}" class="btn tpl-btn-primary btn-sm"><i class="fas fa-columns mr-1"></i> Open the pipeline board</a>
        <a href="{{ route('school.leads.index') }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-list mr-1"></i> All leads</a>
        @if($applyUrl)
            <a href="{{ $applyUrl }}" target="_blank" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-external-link-alt mr-1"></i> The page parents fill in</a>
        @endif
        @can('lead.settings.manage')
            <a href="{{ route('school.leads.settings.index') }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-sliders-h mr-1"></i> Configure stages, forms &amp; documents</a>
        @endcan
    </div>
</div>
