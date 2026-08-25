@php
    // Platform branding (same sources as the login page).
    $__appName = 'ProjectWorlds';
    $__guestFavicon = null;
    try {
        $dbAppName = \App\Models\Setting::where('key', 'app_name')->value('value');
        if ($dbAppName) $__appName = $dbAppName;
        $__guestFavicon = \App\Models\Setting::where('key', 'favicon')->value('value');
    } catch (\Exception $e) {}

    try {
        $primaryColor = \App\Models\Setting::where('key', 'front_primary_color')->value('value') ?: '#f26a0f';
    } catch (\Exception $e) {
        $primaryColor = '#f26a0f';
    }
    $pColor = str_starts_with($primaryColor, '#') ? $primaryColor : '#f26a0f';

    $doneSteps = [
        1 => $state['hasSession'],
        2 => (bool) $school->logo,
        3 => $state['hasClasses'],
        4 => $state['hasSubjects'],
        5 => $state['hasEssentials'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<meta name="csrf-token" content="{{ csrf_token() }}"/>
<title>{{ $school->name }} - Setup Wizard</title>
<link rel="icon" type="image/png" href="{{ $__guestFavicon ? \App\Support\Media::url($__guestFavicon) : asset('favicon.ico') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='screen'"/>
<noscript><link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet"/></noscript>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --orange:{{ $pColor }};--op:{{ $pColor }}15;--ob:{{ $pColor }}33;
  --dark:#1a1a2e;--text:#2d2d2d;--muted:#6b7280;
  --border:#e5e7eb;--white:#fff;--ok:#16a34a;--okbg:#f0fdf4;
  --err:#b91c1c;--errbg:#fef2f2;
}
html{height:100%}
/* overflow-x:clip (not hidden) — kills any stray horizontal scroll on huge/zoomed
   displays without creating a scroll container, so position:sticky keeps working */
html,body{max-width:100%;overflow-x:clip}
body{font-family:'Nunito',sans-serif;min-height:100vh;background:#fcf9f7;color:var(--text);display:flex}
body::before{content:'';position:fixed;top:-20%;right:-10%;width:70vw;height:120vh;
  background:radial-gradient(circle at 70% 30%, var(--op) 0%, transparent 60%);pointer-events:none;z-index:0}
h1,h2,h3{font-family:'Poppins',sans-serif;color:var(--dark)}

/* ── SIDEBAR ── */
.side{width:320px;min-height:100vh;background:var(--white);border-right:1px solid var(--border);
  padding:34px 28px;display:flex;flex-direction:column;position:sticky;top:0;z-index:2}
.brand{display:flex;align-items:center;gap:12px;margin-bottom:6px}
.brand .logo{width:44px;height:44px;border-radius:12px;background:var(--op);display:flex;align-items:center;justify-content:center;
  color:var(--orange);font-size:1.2rem;overflow:hidden;flex:none}
.brand .logo img{width:100%;height:100%;object-fit:cover}
.brand h1{font-size:1rem;line-height:1.3;word-break:break-word}
.side .tag{color:var(--muted);font-size:.8rem;margin-bottom:26px}
.steps{display:flex;flex-direction:column;gap:4px;flex:1}
.stp{display:flex;align-items:flex-start;gap:12px;padding:11px 12px;border-radius:12px;cursor:pointer;border:1px solid transparent;transition:.15s}
.stp:hover{background:#faf7f4}
.stp.active{background:var(--op);border-color:var(--ob)}
.stp .n{width:30px;height:30px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;
  font-weight:800;font-size:.8rem;color:var(--muted);flex:none;background:var(--white);transition:.15s}
.stp.active .n{border-color:var(--orange);color:var(--orange)}
.stp.done .n{border-color:var(--ok);background:var(--ok);color:#fff}
.stp .t b{display:block;font-size:.86rem;color:var(--dark)}
.stp .t span{font-size:.72rem;color:var(--muted)}
.side .skip{margin-top:18px}
.skipbtn{width:100%;background:none;border:1px dashed var(--border);border-radius:12px;padding:11px;
  color:var(--muted);font-family:'Nunito',sans-serif;font-weight:700;font-size:.82rem;cursor:pointer;transition:.15s}
.skipbtn:hover{border-color:var(--orange);color:var(--orange)}
.whoami{margin-top:14px;padding-top:14px;border-top:1px solid var(--border);display:flex;align-items:center;gap:10px}
.whoami .av{width:34px;height:34px;border-radius:50%;background:var(--op);color:var(--orange);display:flex;align-items:center;justify-content:center;font-weight:900;font-size:.82rem;flex:none}
.whoami .who{flex:1;min-width:0}
.whoami .who b{display:block;font-size:.78rem;color:var(--dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.whoami .who span{font-size:.68rem;color:var(--muted)}
.outbtn{background:none;border:1px solid var(--border);border-radius:10px;padding:8px 10px;color:var(--muted);cursor:pointer;font-size:.8rem;transition:.15s;flex:none}
.outbtn:hover{border-color:#fca5a5;color:var(--err);background:var(--errbg)}

/* ── MAIN ── */
/* margin-left:auto here + margin-right:auto on .help center the content+rail
   pair inside whatever width is left of the sidebar, instead of letting all
   the spare width of a big monitor pile up as a dead zone on the far right */
.main{flex:1;padding:44px 56px;max-width:920px;min-width:0;position:relative;z-index:1;margin-left:auto}
.pane{display:none;animation:fade .25s ease}
.pane.show{display:block}
@keyframes fade{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
.ph h2{font-size:1.5rem;margin-bottom:6px}
.ph p{color:var(--muted);font-size:.92rem;margin-bottom:26px;max-width:620px}
.donebadge{display:inline-flex;align-items:center;gap:6px;background:var(--okbg);color:var(--ok);
  border:1px solid #bbf7d0;border-radius:999px;padding:4px 12px;font-size:.75rem;font-weight:800;margin-bottom:14px}
.card{background:var(--white);border:1px solid var(--border);border-radius:18px;padding:26px;box-shadow:0 1px 3px rgba(26,26,46,.04)}
.card + .card{margin-top:18px}
.card h3{font-size:1rem;margin-bottom:14px}

label.fl{display:block;font-weight:800;font-size:.82rem;color:var(--dark);margin-bottom:7px}
.fin{width:100%;border:1.5px solid var(--border);border-radius:12px;padding:12px 14px;font-family:'Nunito',sans-serif;
  font-size:.92rem;outline:none;transition:.15s;background:#fff;color:var(--text)}
.fin:focus{border-color:var(--orange);box-shadow:0 0 0 3px var(--op)}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.fgrp{margin-bottom:16px}
.hint{font-size:.75rem;color:var(--muted);margin-top:5px}

.chips{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:6px}
.chip{border:1.5px solid var(--border);background:#fff;border-radius:12px;padding:10px 14px;cursor:pointer;
  font-family:'Nunito',sans-serif;font-weight:700;font-size:.83rem;color:var(--text);display:flex;align-items:center;gap:8px;transition:.15s}
.chip i{color:var(--orange)}
.chip:hover{border-color:var(--ob)}
.chip.on{background:var(--op);border-color:var(--orange);color:var(--dark)}
.chip.on::after{content:'✓';color:var(--orange);font-weight:900}

.tags{display:flex;flex-wrap:wrap;gap:8px;min-height:38px;border:1.5px dashed var(--border);border-radius:12px;padding:9px;margin-top:12px}
.tag-i{background:var(--op);border:1px solid var(--ob);color:var(--dark);border-radius:999px;padding:4px 12px;font-size:.8rem;font-weight:700;display:flex;align-items:center;gap:7px}
.tag-i b{cursor:pointer;color:var(--muted);font-weight:900}
.tag-i b:hover{color:var(--err)}
.addrow{display:flex;gap:10px;margin-top:12px}
.addrow .fin{flex:1}

.clist{display:flex;flex-direction:column;gap:10px;margin-top:14px}
.crow{display:flex;align-items:center;gap:12px;border:1.5px solid var(--border);border-radius:12px;padding:10px 14px;background:#fff}
.crow .cname{font-weight:800;font-size:.88rem;min-width:110px}
.crow .secs{flex:1;font-size:.8rem;color:var(--muted)}
.crow .secs input{border:1px solid var(--border);border-radius:8px;padding:5px 9px;font-size:.8rem;width:180px;font-family:'Nunito',sans-serif}
.crow .del{background:none;border:none;color:var(--muted);cursor:pointer;font-size:.9rem;padding:6px}
.crow .del:hover{color:var(--err)}

table.bands{width:100%;border-collapse:collapse;font-size:.84rem;margin-top:10px}
table.bands th{text-align:left;color:var(--muted);font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;padding:8px 10px;border-bottom:1px solid var(--border)}
table.bands td{padding:8px 10px;border-bottom:1px solid #f3f4f6;font-weight:700}
table.bands td.mm{color:var(--muted);font-weight:600}

.check{display:flex;align-items:flex-start;gap:12px;padding:13px 14px;border:1px solid var(--border);border-radius:12px;background:#fff}
.check + .check{margin-top:10px}
.check .ic{width:26px;height:26px;border-radius:50%;flex:none;display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:900}
.check.ok .ic{background:var(--ok);color:#fff}
.check.no .ic{background:#f3f4f6;color:var(--muted);border:1.5px dashed var(--border)}
.check b{display:block;font-size:.86rem;color:var(--dark)}
.check span{font-size:.76rem;color:var(--muted)}
.check .req{margin-left:auto;font-size:.68rem;font-weight:800;color:var(--orange);background:var(--op);border-radius:999px;padding:3px 10px;align-self:center;flex:none}

.nav{display:flex;align-items:center;gap:14px;margin-top:26px}
.btn{background:var(--orange);color:#fff;border:none;border-radius:14px;padding:14px 28px;font-family:'Poppins',sans-serif;
  font-weight:700;font-size:.92rem;cursor:pointer;display:inline-flex;align-items:center;gap:10px;transition:.15s;box-shadow:0 6px 18px -6px var(--orange)}
.btn:hover{filter:brightness(1.06);transform:translateY(-1px)}
.btn:disabled{opacity:.6;cursor:wait;transform:none}
.btn.ghost{background:#fff;color:var(--muted);border:1.5px solid var(--border);box-shadow:none}
.btn.ghost:hover{color:var(--dark);border-color:#d1d5db}
.msg{border-radius:12px;padding:12px 14px;font-size:.84rem;font-weight:700;margin-bottom:16px;display:none}
.msg.err{display:block;background:var(--errbg);border:1px solid #f87171;color:var(--err)}
.msg.ok{display:block;background:var(--okbg);border:1px solid #4ade80;color:#15803d}

.logoprev{width:88px;height:88px;border-radius:16px;border:1.5px dashed var(--border);display:flex;align-items:center;justify-content:center;
  color:var(--muted);overflow:hidden;background:#fff;flex:none}
.logoprev img{width:100%;height:100%;object-fit:cover}
.logorow{display:flex;align-items:center;gap:18px}

/* ── RIGHT HELPER RAIL ── */
.help{width:320px;flex:none;padding:44px 32px 44px 0;position:sticky;top:0;align-self:flex-start;z-index:1;margin-right:auto}
.hcard{background:var(--white);border:1px solid var(--border);border-radius:18px;padding:20px 22px;box-shadow:0 1px 3px rgba(26,26,46,.04);position:relative;overflow:hidden}
.hcard + .hcard{margin-top:16px}
.hcard::before{content:'';position:absolute;top:-40px;right:-40px;width:110px;height:110px;border-radius:50%;background:var(--op)}
.hcard h4{font-family:'Poppins',sans-serif;font-size:.86rem;color:var(--dark);display:flex;align-items:center;gap:9px;margin-bottom:12px;position:relative}
.hcard h4 i{color:var(--orange)}
.hcard ul{list-style:none;position:relative}
.hcard ul li{font-size:.8rem;color:var(--muted);padding:5px 0 5px 22px;position:relative;line-height:1.45}
.hcard ul li::before{content:'\f058';font-family:'Font Awesome 6 Free';font-weight:900;color:var(--orange);opacity:.75;position:absolute;left:0;top:6px;font-size:.72rem}
.hstat{display:flex;align-items:center;justify-content:space-between;font-size:.8rem;padding:7px 0;border-bottom:1px dashed #f3f4f6;position:relative}
.hstat:last-child{border-bottom:none}
.hstat span{color:var(--muted);font-weight:700}
.hstat b{color:var(--dark);font-weight:800;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.hstat b.empty{color:#d1d5db;font-weight:700}
/* gentle floaters behind the rail */
.help .floaters{position:absolute;inset:0;pointer-events:none;overflow:visible}
.help .fl-dot{position:absolute;border-radius:50%;opacity:.5;animation:floaty 12s ease-in-out infinite}
.help .fl-dot.sq{border-radius:4px;transform:rotate(15deg)}
@keyframes floaty{0%,100%{transform:translateY(0)}50%{transform:translateY(-22px)}}
@media(prefers-reduced-motion:reduce){.help .fl-dot{animation:none}}
@media(max-width:1250px){.help{display:none}.main{margin:0 auto}}

@media(max-width:860px){
  body{flex-direction:column}
  .side{width:100%;min-height:0;position:static;padding:20px}
  .steps{flex-direction:row;overflow-x:auto;gap:8px}
  .stp{flex:none}
  .stp .t span{display:none}
  .main{padding:24px 18px}
  .grid2{grid-template-columns:1fr}
}
</style>
</head>
<body>

<aside class="side">
  <div class="brand">
    <div class="logo">
      @if($school->logo)
        <img src="{{ \App\Support\Media::url($school->logo) }}" alt="logo" id="sideLogo">
      @else
        <i class="fas fa-school" id="sideLogoIcon"></i>
      @endif
    </div>
    <h1>{{ $school->name }}</h1>
  </div>
  <div class="tag">Let's get your school ready — takes about 3 minutes.</div>

  <nav class="steps" id="stepNav">
    <div class="stp {{ $doneSteps[1] ? 'done' : '' }}" data-goto="1"><div class="n">{!! $doneSteps[1] ? '<i class="fas fa-check"></i>' : '1' !!}</div>
      <div class="t"><b>Academic Session</b><span>The year everything hangs off</span></div></div>
    <div class="stp {{ $doneSteps[2] ? 'done' : '' }}" data-goto="2"><div class="n">{!! $doneSteps[2] ? '<i class="fas fa-check"></i>' : '2' !!}</div>
      <div class="t"><b>School Profile</b><span>Logo, contact & currency</span></div></div>
    <div class="stp {{ $doneSteps[3] ? 'done' : '' }}" data-goto="3"><div class="n">{!! $doneSteps[3] ? '<i class="fas fa-check"></i>' : '3' !!}</div>
      <div class="t"><b>Classes &amp; Sections</b><span>Where students will live</span></div></div>
    <div class="stp {{ $doneSteps[4] ? 'done' : '' }}" data-goto="4"><div class="n">{!! $doneSteps[4] ? '<i class="fas fa-check"></i>' : '4' !!}</div>
      <div class="t"><b>Subjects</b><span>For timetables & marks</span></div></div>
    <div class="stp {{ $doneSteps[5] ? 'done' : '' }}" data-goto="5"><div class="n">{!! $doneSteps[5] ? '<i class="fas fa-check"></i>' : '5' !!}</div>
      <div class="t"><b>Grading &amp; Fees</b><span>Report cards & fee heads</span></div></div>
    <div class="stp" data-goto="6"><div class="n">6</div>
      <div class="t"><b>Finish</b><span>Review & launch</span></div></div>
  </nav>

  <div class="skip">
    <form method="POST" action="{{ route('school.onboarding.skip') }}">
      @csrf
      <button type="submit" class="skipbtn"><i class="far fa-clock"></i> Skip for now — I'll set up later</button>
    </form>
  </div>

  <div class="whoami">
    <div class="av">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'U', 0, 1)) }}</div>
    <div class="who">
      <b>{{ auth()->user()->name }}</b>
      <span>School Admin</span>
    </div>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="outbtn" title="Sign out"><i class="fas fa-sign-out-alt"></i></button>
    </form>
  </div>
</aside>

<main class="main">
  <div class="msg" id="flash"></div>

  {{-- STEP 1: Academic Session --}}
  <section class="pane" data-pane="1">
    <div class="ph">
      @if($state['hasSession'])<div class="donebadge"><i class="fas fa-check"></i> Current session: {{ $currentSession?->name }}</div>@endif
      <h2>Create your academic session</h2>
      <p>Attendance, exams, fees and reports are all recorded against the current academic session. You can add future sessions any time.</p>
    </div>
    <div class="card">
      <div class="fgrp">
        <label class="fl" for="sessionName">Session name</label>
        <input class="fin" id="sessionName" placeholder="e.g. {{ now()->format('Y') }}-{{ now()->copy()->addYear()->format('y') }}"
               value="{{ $currentSession?->name }}">
        <div class="hint">Most schools use the format "{{ now()->format('Y') }}-{{ now()->copy()->addYear()->format('y') }}".</div>
      </div>
      <div class="chips" id="sessionSuggest"></div>
    </div>
    <div class="nav">
      <button class="btn" data-save="session">Save &amp; Continue <i class="fas fa-arrow-right"></i></button>
      @if($state['hasSession'])<button class="btn ghost" data-next>Keep "{{ $currentSession?->name }}" &amp; continue</button>@endif
    </div>
  </section>

  {{-- STEP 2: Profile --}}
  <section class="pane" data-pane="2">
    <div class="ph">
      <h2>School profile</h2>
      <p>Your logo and details appear on fee receipts, ID cards, report cards and the parent app. All fields are optional — you can finish this later.</p>
    </div>
    <div class="card">
      <div class="logorow" style="margin-bottom:18px">
        <div class="logoprev" id="logoPrev">
          @if($school->logo)<img src="{{ \App\Support\Media::url($school->logo) }}" alt="logo">@else<i class="fas fa-image fa-lg"></i>@endif
        </div>
        <div>
          <label class="fl">School logo</label>
          <input type="file" id="logoFile" accept="image/*" style="font-size:.82rem">
          <div class="hint">PNG / JPG / SVG / WebP, up to 2&nbsp;MB.</div>
        </div>
      </div>
      <div class="grid2">
        <div class="fgrp"><label class="fl">Address</label>
          <input class="fin" id="pAddress" value="{{ $school->address }}" placeholder="Street, city, state"></div>
        <div class="fgrp"><label class="fl">Phone</label>
          <input class="fin" id="pPhone" value="{{ $school->phone }}" placeholder="Office contact number"></div>
        <div class="fgrp"><label class="fl">Principal's name</label>
          <input class="fin" id="pPrincipal" value="{{ $school->principal_name }}" placeholder="e.g. Dr. A. Sharma"></div>
        <div class="fgrp"><label class="fl">Currency</label>
          <div style="display:flex;gap:10px">
            <input class="fin" id="pCurSym" value="{{ $school->currency_symbol }}" placeholder="₹" style="width:90px">
            <input class="fin" id="pCurCode" value="{{ $school->currency_code }}" placeholder="INR">
          </div></div>
      </div>
    </div>
    <div class="nav">
      <button class="btn" data-save="profile">Save &amp; Continue <i class="fas fa-arrow-right"></i></button>
      <button class="btn ghost" data-next>Skip this step</button>
    </div>
  </section>

  {{-- STEP 3: Classes --}}
  <section class="pane" data-pane="3">
    <div class="ph">
      @if($state['hasClasses'])<div class="donebadge"><i class="fas fa-check"></i> {{ $existingClasses->count() }} class(es) already created</div>@endif
      <h2>Add your classes &amp; sections</h2>
      <p>Pick a preset to add a whole group at once, then fine-tune. Sections are comma-separated (e.g. "A, B, C"). Classes you already have are never duplicated.</p>
    </div>
    <div class="card">
      <h3>Quick presets</h3>
      <div class="chips" id="classPresets"></div>
      <div class="addrow">
        <input class="fin" id="classCustom" placeholder="Add a single class, e.g. Class 4">
        <button class="btn ghost" type="button" id="classAddBtn"><i class="fas fa-plus"></i> Add</button>
      </div>
      <div class="clist" id="classList"></div>
    </div>
    <div class="nav">
      <button class="btn" data-save="classes">Save &amp; Continue <i class="fas fa-arrow-right"></i></button>
      @if($state['hasClasses'])<button class="btn ghost" data-next>Continue without changes</button>@endif
    </div>
  </section>

  {{-- STEP 4: Subjects --}}
  <section class="pane" data-pane="4">
    <div class="ph">
      @if($state['hasSubjects'])<div class="donebadge"><i class="fas fa-check"></i> {{ $existingSubjects->count() }} subject(s) already created</div>@endif
      <h2>Add your subjects</h2>
      <p>Choose a preset bundle and remove anything you don't teach, or add your own. Existing subjects are never duplicated.</p>
    </div>
    <div class="card">
      <h3>Quick presets</h3>
      <div class="chips" id="subjectPresets"></div>
      <div class="tags" id="subjectTags"></div>
      <div class="addrow">
        <input class="fin" id="subjectCustom" placeholder="Add a subject, e.g. Robotics">
        <button class="btn ghost" type="button" id="subjectAddBtn"><i class="fas fa-plus"></i> Add</button>
      </div>
    </div>
    <div class="nav">
      <button class="btn" data-save="subjects">Save &amp; Continue <i class="fas fa-arrow-right"></i></button>
      @if($state['hasSubjects'])<button class="btn ghost" data-next>Continue without changes</button>@endif
    </div>
  </section>

  {{-- STEP 5: Grading & Fees --}}
  <section class="pane" data-pane="5">
    <div class="ph">
      @if($state['hasEssentials'])<div class="donebadge"><i class="fas fa-check"></i> Grading / fee heads already configured</div>@endif
      <h2>Grading scale &amp; fee heads</h2>
      <p>Without a grading scale, marks can't become grades on a report card. Without fee heads, you can't raise an invoice. Pick what fits — both are optional here.</p>
    </div>
    <div class="card">
      <h3><i class="fas fa-award" style="color:var(--orange)"></i> Grading scale</h3>
      <div class="chips" id="gradePresets"></div>
      <div id="gradeTableWrap"></div>
    </div>
    <div class="card">
      <h3><i class="fas fa-receipt" style="color:var(--orange)"></i> Fee heads</h3>
      <div class="chips" id="feePresets"></div>
      <div class="tags" id="feeTags"></div>
      <div class="addrow">
        <input class="fin" id="feeCustom" placeholder="Add a fee head, e.g. Hostel Fee">
        <button class="btn ghost" type="button" id="feeAddBtn"><i class="fas fa-plus"></i> Add</button>
      </div>
    </div>
    <div class="nav">
      <button class="btn" data-save="essentials">Save &amp; Continue <i class="fas fa-arrow-right"></i></button>
      <button class="btn ghost" data-next>Skip this step</button>
    </div>
  </section>

  {{-- STEP 6: Summary --}}
  <section class="pane" data-pane="6">
    <div class="ph">
      <h2>You're almost there 🎉</h2>
      <p>Here's where your school stands. Required items must be done before finishing — everything else can be completed later from the dashboard checklist.</p>
    </div>
    <div class="card">
      @foreach($checklist as $item)
        <div class="check {{ $item['done'] ? 'ok' : 'no' }}">
          <div class="ic">{!! $item['done'] ? '<i class="fas fa-check"></i>' : '·' !!}</div>
          <div><b>{{ $item['label'] }}</b><span>{{ $item['hint'] }}</span></div>
          @if($item['required'] && !$item['done'])<div class="req">Required</div>@endif
        </div>
      @endforeach
    </div>
    <div class="nav">
      <button class="btn" id="finishBtn"><i class="fas fa-rocket"></i> Finish setup &amp; open dashboard</button>
      <button class="btn ghost" data-prev>Back</button>
    </div>
  </section>
</main>

<aside class="help">
  <div class="floaters">
    <span class="fl-dot" style="width:10px;height:10px;background:#3b82f6;top:8%;left:8%;animation-delay:-2s"></span>
    <span class="fl-dot sq" style="width:9px;height:9px;background:var(--orange);top:16%;left:78%;animation-delay:-6s"></span>
    <span class="fl-dot" style="width:7px;height:7px;background:#16a34a;top:55%;left:88%;animation-delay:-4s"></span>
    <span class="fl-dot sq" style="width:8px;height:8px;background:#8b5cf6;top:72%;left:6%;animation-delay:-9s"></span>
    <span class="fl-dot" style="width:6px;height:6px;background:#ec4899;top:88%;left:60%;animation-delay:-1s"></span>
  </div>

  <div class="hcard">
    <h4><i class="fas fa-lightbulb"></i> <span id="tipTitle">Tips</span></h4>
    <ul id="tipList"></ul>
  </div>

  <div class="hcard">
    <h4><i class="fas fa-clipboard-check"></i> Your setup so far</h4>
    <div class="hstat"><span>Academic session</span><b id="hsSession" class="empty">—</b></div>
    <div class="hstat"><span>Classes</span><b id="hsClasses" class="empty">—</b></div>
    <div class="hstat"><span>Subjects</span><b id="hsSubjects" class="empty">—</b></div>
    <div class="hstat"><span>Grading scale</span><b id="hsGrades" class="empty">—</b></div>
    <div class="hstat"><span>Fee heads</span><b id="hsFees" class="empty">—</b></div>
  </div>

  <div class="hcard">
    <h4><i class="fas fa-life-ring"></i> Don't worry</h4>
    <ul>
      <li>Nothing here is final — everything can be changed later from the dashboard.</li>
      <li>Your progress is saved step by step, so you can leave and come back any time.</li>
    </ul>
  </div>
</aside>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
const SAVE_URL = @json(route('school.onboarding.save-step'));
const COMPLETE_URL = @json(route('school.onboarding.complete'));
const CLASS_PRESETS = @json($classPresets);
const SUBJECT_PRESETS = @json($subjectPresets);
const GRADE_PRESETS = @json($gradePresets);
const FEE_PRESETS = @json($feePresets);
const EXISTING_CLASSES = @json($existingClasses->map(fn($c) => ['name' => $c->name, 'sections' => $c->sections->pluck('name')->values()])->values());
const EXISTING_SUBJECTS = @json($existingSubjects->pluck('name')->values());

let step = {{ (int) $startStep }};
const LAST = 6;

/* ── helper rail: contextual tips per step ── */
const TIPS = {
  1: {title:'About sessions', points:[
      'One session = one academic year. Attendance, exams and fees are all recorded inside it.',
      'When the year ends, use Academic Rollover to promote students into the next session.',
      'You can rename or add sessions later under Academics → Sessions.']},
  2: {title:'Why this matters', points:[
      'Your logo prints on fee receipts, ID cards, report cards and the parent app.',
      'The currency symbol is used everywhere amounts appear.',
      'Skip freely — you can finish this from Settings any time.']},
  3: {title:'Classes & sections', points:[
      'Click a preset to add the whole group in one go, then delete what you don\'t need.',
      'Type sections comma-separated — "A, B, C" creates three sections.',
      'Classes you already have are never duplicated, so presets are safe to click.']},
  4: {title:'Subjects', points:[
      'Add the master list here — you\'ll map subjects to specific classes later under Academics.',
      'Click × on a tag to remove it before saving.',
      'Elective and optional subjects can be configured after setup.']},
  5: {title:'Grading & fees', points:[
      'The grading scale converts marks into grades on report cards.',
      'Fee heads are the "types" of fees (tuition, transport…) — amounts are assigned later.',
      'Both can be edited under Exams → Grades and Fees → Fee Types.']},
  6: {title:'Before you finish', points:[
      'Only the items marked "Required" block finishing.',
      'Everything else stays on your dashboard checklist until it\'s done.',
      'Next steps after launch: admit students, add staff, build the timetable.']},
};
function updateHelp(){
  const tip = TIPS[step] || TIPS[1];
  document.getElementById('tipTitle').textContent = tip.title;
  document.getElementById('tipList').innerHTML = tip.points.map(p => '<li>' + p + '</li>').join('');

  const set = (id, val) => {
    const el = document.getElementById(id);
    el.textContent = val || '—';
    el.classList.toggle('empty', !val);
  };
  const sName = (document.getElementById('sessionName').value || '').trim();
  set('hsSession', sName);
  const nCls = classState.length, nSec = classState.reduce((a,c) => a + c.sections.length, 0);
  set('hsClasses', nCls ? nCls + ' classes · ' + nSec + ' sections' : '');
  const nSub = subjects.all().length;
  set('hsSubjects', nSub ? nSub + ' selected' : '');
  set('hsGrades', selectedGrade && selectedGrade.length ? selectedGrade.length + ' grade bands' : '');
  const nFee = fees.all().length;
  set('hsFees', nFee ? nFee + ' selected' : '');
}

/* ── navigation ── */
function show(n){
  step = Math.min(Math.max(n,1), LAST);
  document.querySelectorAll('.pane').forEach(p => p.classList.toggle('show', +p.dataset.pane === step));
  document.querySelectorAll('#stepNav .stp').forEach(s => s.classList.toggle('active', +s.dataset.goto === step));
  flash('');
  updateHelp();
  window.scrollTo({top:0});
}
document.querySelectorAll('#stepNav .stp').forEach(s => s.addEventListener('click', () => show(+s.dataset.goto)));
document.querySelectorAll('[data-next]').forEach(b => b.addEventListener('click', () => show(step+1)));
document.querySelectorAll('[data-prev]').forEach(b => b.addEventListener('click', () => show(step-1)));

function flash(text, kind){
  const el = document.getElementById('flash');
  el.className = 'msg' + (text ? ' ' + (kind || 'err') : '');
  el.textContent = text || '';
  if (text) window.scrollTo({top:0, behavior:'smooth'});
}
function markDone(n){
  const s = document.querySelector('#stepNav .stp[data-goto="'+n+'"]');
  if (s && !s.classList.contains('done')) { s.classList.add('done'); s.querySelector('.n').innerHTML = '<i class="fas fa-check"></i>'; }
}
async function post(body, isForm){
  const opts = {
    method:'POST',
    headers: isForm
      ? {'X-CSRF-TOKEN':CSRF,'Accept':'application/json'}
      : {'X-CSRF-TOKEN':CSRF,'Accept':'application/json','Content-Type':'application/json'},
    body: isForm ? body : JSON.stringify(body)
  };
  const res = await fetch(SAVE_URL, opts);
  const data = await res.json().catch(() => ({success:false, message:'Unexpected server response.'}));
  if (!res.ok || !data.success) {
    const msg = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Something went wrong. Please try again.');
    throw new Error(msg);
  }
  return data;
}
async function saveStep(btn, fn, stepNo){
  const old = btn.innerHTML;
  btn.disabled = true; btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Saving…';
  try {
    const data = await fn();
    flash(data.message || 'Saved.', 'ok');
    markDone(stepNo);
    setTimeout(() => show(stepNo + 1), 450);
  } catch (e) {
    flash(e.message, 'err');
  } finally {
    btn.disabled = false; btn.innerHTML = old;
  }
}

/* ── step 1: session ── */
(function(){
  const y = new Date().getFullYear();
  const sug = [ y + '-' + String(y+1).slice(-2), y + '-' + (y+1), String(y) ];
  const wrap = document.getElementById('sessionSuggest');
  sug.forEach(name => {
    const c = document.createElement('button');
    c.type = 'button'; c.className = 'chip'; c.textContent = name;
    c.onclick = () => { document.getElementById('sessionName').value = name; };
    wrap.appendChild(c);
  });
})();
document.querySelector('[data-save="session"]').addEventListener('click', function(){
  const name = document.getElementById('sessionName').value.trim();
  if (!name) return flash('Please enter a session name, e.g. "' + new Date().getFullYear() + '-' + String(new Date().getFullYear()+1).slice(-2) + '".');
  saveStep(this, () => post({step:'session', session_name:name}), 1);
});

/* ── step 2: profile ── */
document.getElementById('logoFile').addEventListener('change', function(){
  const f = this.files[0]; if (!f) return;
  const img = document.createElement('img'); img.src = URL.createObjectURL(f);
  const prev = document.getElementById('logoPrev'); prev.innerHTML = ''; prev.appendChild(img);
});
document.querySelector('[data-save="profile"]').addEventListener('click', function(){
  const fd = new FormData();
  fd.append('step','profile');
  fd.append('address', document.getElementById('pAddress').value);
  fd.append('phone', document.getElementById('pPhone').value);
  fd.append('principal_name', document.getElementById('pPrincipal').value);
  fd.append('currency_symbol', document.getElementById('pCurSym').value);
  fd.append('currency_code', document.getElementById('pCurCode').value);
  const f = document.getElementById('logoFile').files[0];
  if (f) fd.append('logo', f);
  saveStep(this, async () => {
    const data = await post(fd, true);
    if (data.logo_url) {
      const side = document.querySelector('.brand .logo');
      side.innerHTML = '<img src="' + data.logo_url + '" alt="logo">';
    }
    return data;
  }, 2);
});

/* ── step 3: classes ── */
const classState = EXISTING_CLASSES.map(c => ({name:c.name, sections:(c.sections && c.sections.length ? c.sections : ['A']), existing:true, sources:new Set(['existing'])}));
function renderClasses(){
  const wrap = document.getElementById('classList');
  wrap.innerHTML = '';
  classState.forEach((c, i) => {
    const row = document.createElement('div'); row.className = 'crow';
    const nm = document.createElement('div'); nm.className = 'cname';
    nm.textContent = c.name + (c.existing ? ' ✓' : '');
    const secs = document.createElement('div'); secs.className = 'secs';
    const inp = document.createElement('input');
    inp.value = c.sections.join(', ');
    inp.placeholder = 'Sections, e.g. A, B';
    inp.addEventListener('input', () => {
      c.sections = inp.value.split(',').map(s => s.trim()).filter(Boolean);
    });
    secs.append('Sections: ', inp);
    const del = document.createElement('button'); del.className = 'del'; del.type = 'button';
    del.innerHTML = '<i class="fas fa-trash-alt"></i>';
    del.onclick = () => { classState.splice(i,1); renderClasses(); };
    row.append(nm, secs, del);
    wrap.appendChild(row);
  });
}
function findClass(name){
  const k = name.trim().toLowerCase();
  return classState.find(c => c.name.trim().toLowerCase() === k);
}
/* every class remembers who put it there ('manual', 'existing' or a preset key),
   so turning a preset off only removes what that preset alone contributed */
function addClass(name, source){
  name = (name || '').trim();
  if (!name) return;
  const hit = findClass(name);
  if (hit) { hit.sources.add(source || 'manual'); return; }
  classState.push({name, sections:['A'], sources:new Set([source || 'manual'])});
}
function removeClasses(list, source){
  (list || []).forEach(name => {
    const hit = findClass(name);
    if (!hit) return;
    hit.sources.delete(source);
    if (!hit.sources.size) classState.splice(classState.indexOf(hit), 1);
  });
}
(function(){
  const wrap = document.getElementById('classPresets');
  Object.entries(CLASS_PRESETS).forEach(([key, p]) => {
    const c = document.createElement('button');
    c.type = 'button'; c.className = 'chip';
    c.innerHTML = '<i class="fas ' + (p.icon || 'fa-layer-group') + '"></i> ' + p.label;
    c.onclick = () => {
      const on = c.classList.toggle('on');
      if (on) (p.classes || []).forEach(n => addClass(n, key));
      else removeClasses(p.classes, key);
      renderClasses();
    };
    wrap.appendChild(c);
  });
  renderClasses();
})();
document.getElementById('classAddBtn').addEventListener('click', () => {
  addClass(document.getElementById('classCustom').value, 'manual');
  document.getElementById('classCustom').value = '';
  renderClasses();
});
document.querySelector('[data-save="classes"]').addEventListener('click', function(){
  const payload = classState
    .filter(c => c.name && c.sections.length)
    .map(c => ({name:c.name, sections:c.sections}));
  if (!payload.length) return flash('Add at least one class (each needs at least one section).');
  saveStep(this, () => post({step:'classes', classes:payload}), 3);
});

/* ── generic tag list (subjects & fees) ── */
function tagList(tagsEl, initial){
  /* each entry keeps the set of sources that contributed it ('manual', 'existing'
     or a preset key) so a preset can be switched off again without wiping
     entries the user typed, that already exist, or that another preset shares */
  const items = (initial || []).map(n => ({name:n, sources:new Set(['existing'])}));
  const key = n => (n || '').trim().toLowerCase();
  function find(name){ const k = key(name); return items.find(x => key(x.name) === k); }
  function render(){
    tagsEl.innerHTML = '';
    if (!items.length) {
      const e = document.createElement('span'); e.style.cssText = 'color:var(--muted);font-size:.8rem;padding:4px';
      e.textContent = 'Nothing selected yet — pick a preset above or add your own.';
      tagsEl.appendChild(e);
      return;
    }
    items.forEach((it, i) => {
      const t = document.createElement('span'); t.className = 'tag-i';
      t.textContent = it.name;
      const x = document.createElement('b'); x.textContent = '×';
      x.onclick = () => { items.splice(i,1); render(); };
      t.appendChild(x);
      tagsEl.appendChild(t);
    });
  }
  render();
  return {
    add(name, source){
      name = (name || '').trim();
      if (!name) return;
      const hit = find(name);
      if (hit) { hit.sources.add(source || 'manual'); return; }
      items.push({name, sources:new Set([source || 'manual'])});
      render();
    },
    addMany(list, source){ (list || []).forEach(n => this.add(n, source)); },
    removeMany(list, source){
      let changed = false;
      (list || []).forEach(name => {
        const hit = find(name);
        if (!hit) return;
        hit.sources.delete(source);
        if (!hit.sources.size) { items.splice(items.indexOf(hit), 1); changed = true; }
      });
      if (changed) render();
    },
    all(){ return items.map(x => x.name); }
  };
}

/* ── step 4: subjects ── */
const subjects = tagList(document.getElementById('subjectTags'), EXISTING_SUBJECTS);
(function(){
  const wrap = document.getElementById('subjectPresets');
  Object.entries(SUBJECT_PRESETS).forEach(([key, p]) => {
    const c = document.createElement('button');
    c.type = 'button'; c.className = 'chip';
    c.innerHTML = '<i class="fas ' + (p.icon || 'fa-book') + '"></i> ' + p.label;
    c.onclick = () => {
      const on = c.classList.toggle('on');
      if (on) subjects.addMany(p.subjects, key);
      else subjects.removeMany(p.subjects, key);
    };
    wrap.appendChild(c);
  });
})();
document.getElementById('subjectAddBtn').addEventListener('click', () => {
  subjects.add(document.getElementById('subjectCustom').value, 'manual');
  document.getElementById('subjectCustom').value = '';
});
document.querySelector('[data-save="subjects"]').addEventListener('click', function(){
  const list = subjects.all();
  if (!list.length) return flash('Add at least one subject, or use "Continue without changes".');
  saveStep(this, () => post({step:'subjects', subjects:list}), 4);
});

/* ── step 5: essentials ── */
let selectedGrade = null;
(function(){
  const wrap = document.getElementById('gradePresets');
  const tbl = document.getElementById('gradeTableWrap');
  Object.entries(GRADE_PRESETS).forEach(([key, p]) => {
    const c = document.createElement('button');
    c.type = 'button'; c.className = 'chip';
    c.innerHTML = '<i class="fas ' + (p.icon || 'fa-award') + '"></i> ' + p.label;
    c.onclick = () => {
      const wasOn = c.classList.contains('on');
      wrap.querySelectorAll('.chip').forEach(x => x.classList.remove('on'));
      /* clicking the active scale again clears it — only one scale can be on */
      if (wasOn) { selectedGrade = null; tbl.innerHTML = ''; return; }
      c.classList.add('on');
      selectedGrade = p.bands || [];
      let html = '<table class="bands"><tr><th>Grade</th><th>Marks range</th><th>Meaning</th></tr>';
      selectedGrade.forEach(b => {
        html += '<tr><td>' + b.name + '</td><td class="mm">' + b.min + ' – ' + b.max + '</td><td class="mm">' + (b.description || '') + '</td></tr>';
      });
      tbl.innerHTML = html + '</table>';
    };
    wrap.appendChild(c);
  });
})();
const fees = tagList(document.getElementById('feeTags'), []);
(function(){
  const wrap = document.getElementById('feePresets');
  Object.entries(FEE_PRESETS).forEach(([key, p]) => {
    const c = document.createElement('button');
    c.type = 'button'; c.className = 'chip';
    c.innerHTML = '<i class="fas ' + (p.icon || 'fa-receipt') + '"></i> ' + p.label;
    c.onclick = () => {
      const on = c.classList.toggle('on');
      if (on) fees.addMany(p.types, key);
      else fees.removeMany(p.types, key);
    };
    wrap.appendChild(c);
  });
})();
document.getElementById('feeAddBtn').addEventListener('click', () => {
  fees.add(document.getElementById('feeCustom').value, 'manual');
  document.getElementById('feeCustom').value = '';
});
document.querySelector('[data-save="essentials"]').addEventListener('click', function(){
  const grades = selectedGrade || [];
  const feeTypes = fees.all();
  if (!grades.length && !feeTypes.length) return flash('Pick a grading scale or some fee heads — or use "Skip this step".');
  saveStep(this, () => post({step:'essentials', grades:grades, fee_types:feeTypes}), 5);
});

/* ── step 6: finish ── */
document.getElementById('finishBtn').addEventListener('click', async function(){
  const old = this.innerHTML;
  this.disabled = true; this.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Finishing…';
  try {
    const res = await fetch(COMPLETE_URL, {method:'POST', headers:{'X-CSRF-TOKEN':CSRF,'Accept':'application/json'}});
    const data = await res.json().catch(() => ({}));
    if (res.ok && data.success) { window.location.href = data.redirect; return; }
    flash(data.message || 'Could not finish setup. Please complete the required items first.');
  } catch (e) {
    flash('Network error — please try again.');
  }
  this.disabled = false; this.innerHTML = old;
});

/* enter-to-add on the small inputs */
[['classCustom','classAddBtn'],['subjectCustom','subjectAddBtn'],['feeCustom','feeAddBtn']].forEach(([i,b]) => {
  document.getElementById(i).addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); document.getElementById(b).click(); }
  });
});

/* keep the helper-rail summary in sync with anything the user does */
document.addEventListener('input', () => requestAnimationFrame(updateHelp));
document.addEventListener('click', () => requestAnimationFrame(updateHelp));

show(step);
</script>
</body>
</html>
