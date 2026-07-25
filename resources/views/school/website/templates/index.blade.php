@extends('adminlte::page')
@section('title', 'Website Templates')

@section('content_header')
    <div class="swb-page-head d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <h1><i class="fas fa-magic mr-2" style="color:var(--tpl-primary)"></i> Choose a Template</h1>
            <p>Pick a ready-made design — a complete, multi-page website appears instantly. Customise anything afterwards.</p>
        </div>
        <a href="{{ route('school.website.dashboard') }}" class="btn swb-btn-ghost"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>
@stop

@section('content')
@include('school.website._flash')

<div class="row">
    @foreach($blueprints as $key => $bp)
        @php
            $theme = $bp->theme();
            $c = $theme['colors'];
            $pairing = \App\Services\SchoolWebsite\FontPairings::resolve($theme['typography']['pairing'] ?? null);
        @endphp
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="swb-card h-100 d-flex flex-column">
                {{-- Live theme mini-preview --}}
                <div class="swtpl-preview" style="background:linear-gradient(135deg,{{ $c['primary'] }},{{ $c['secondary'] }})">
                    <div class="swtpl-window">
                        <div class="swtpl-bar"><span></span><span></span><span></span></div>
                        <div class="swtpl-body" style="background:#fff">
                            <div class="swtpl-hd" style="color:{{ $c['primary'] }};font-family:{!! $pairing['heading'] !!}">{{ auth()->user()->school->name ?? 'Your School' }}</div>
                            <div class="swtpl-eyebrow" style="color:{{ $c['accent'] }}">ADMISSIONS OPEN</div>
                            <div class="swtpl-line" style="width:80%"></div>
                            <div class="swtpl-line" style="width:60%"></div>
                            <div class="swtpl-btn" style="background:{{ $c['accent'] }}">Apply Now</div>
                            <div class="swtpl-cards">
                                <span style="border-top:3px solid {{ $c['primary'] }}"></span>
                                <span style="border-top:3px solid {{ $c['primary'] }}"></span>
                                <span style="border-top:3px solid {{ $c['primary'] }}"></span>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- Meta --}}
                <div class="swb-card-pad d-flex flex-column" style="flex:1">
                    <div class="d-flex align-items-center justify-content-between">
                        <h3 style="margin:0;font-weight:700;color:#111827">{{ $bp->name() }}</h3>
                        <div class="swtpl-swatches">
                            <span style="background:{{ $c['primary'] }}"></span>
                            <span style="background:{{ $c['secondary'] }}"></span>
                            <span style="background:{{ $c['accent'] }}"></span>
                        </div>
                    </div>
                    <p class="text-muted small mb-1">{{ $bp->tagline() }}</p>
                    <p class="text-muted mb-3" style="flex:1">{{ $bp->description() }}</p>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="swb-chip swb-chip-indigo"><i class="fas fa-font mr-1"></i> {{ $pairing['label'] }}</span>
                        <button type="button" class="btn swb-btn swtpl-use" data-key="{{ $key }}" data-name="{{ $bp->name() }}">
                            <i class="fas fa-check"></i> Use This Template
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Apply wizard: quick facts + photos, then apply --}}
<div class="modal fade" id="applyWizard" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border:none;border-radius:16px;overflow:hidden">
            <form id="wizForm" method="POST" action="" enctype="multipart/form-data">
                @csrf
                <div class="modal-header" style="border-bottom:1px solid #f3f4f6;align-items:center">
                    <div>
                        <h5 class="modal-title" style="font-weight:700;color:#111827"><i class="fas fa-magic mr-1" style="color:var(--tpl-primary)"></i> Set up <span id="wizName">template</span></h5>
                        <small class="text-muted" id="wizStepLabel">Step 1 of 2 — About your school</small>
                    </div>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" style="background:#f9fafb">
                    <div class="wiz-step" data-step="1">
                        <p class="text-muted small mb-3">These details are woven into your website's text so it reads like it was written for your school. Everything is optional.</p>
                        <div class="form-group">
                            <label>Year the school was established</label>
                            <input type="number" name="established_year" class="form-control" min="1800" max="{{ date('Y') }}" placeholder="e.g. 1998" value="{{ $prefill['established_year'] }}">
                            <small class="text-muted">Also fills "Year of Establishment" in your CBSE Mandatory Disclosure.</small>
                        </div>
                        <div class="form-group">
                            <label>City / locality</label>
                            <input type="text" name="city" class="form-control" maxlength="40" placeholder="e.g. Raipur" value="{{ $prefill['city'] }}">
                            <small class="text-muted">Used in lines like "quality education in <em>your city</em>".</small>
                        </div>
                        <div class="form-group mb-0">
                            <label>Affiliation line (shown under the school name)</label>
                            <input type="text" name="affiliation" class="form-control" maxlength="80" value="{{ $prefill['affiliation'] }}">
                        </div>
                    </div>
                    <div class="wiz-step" data-step="2" style="display:none">
                        <p class="text-muted small mb-3">Add up to 3 school photos — they become your homepage hero slides. You can skip this: elegant built-in artwork is used until you add photos later.</p>
                        <div class="form-group">
                            <label>Hero photos (optional, up to 3)</label>
                            <input type="file" name="photos[]" class="form-control-file" accept="image/png,image/jpeg,image/webp" multiple>
                            <small class="text-muted">Wide landscape photos work best — assembly, campus, classrooms.</small>
                        </div>
                        <div class="alert mb-0" style="background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;font-size:.86rem">
                            <i class="fas fa-info-circle mr-1"></i> Applying replaces your current website pages and sections with this template. Your school data — notices, gallery, students, fees — is untouched.
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid #f3f4f6">
                    <button type="button" id="wizBack" class="btn swb-btn-ghost" style="display:none"><i class="fas fa-arrow-left"></i> Back</button>
                    <button type="button" id="wizNext" class="btn swb-btn">Next <i class="fas fa-arrow-right"></i></button>
                    <button type="submit" id="wizApply" class="btn swb-btn" style="display:none"><i class="fas fa-magic"></i> Apply Template</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
(function () {
    var applyUrl = @json(route('school.website.templates.apply', ['key' => '__KEY__']));
    var step = 1;

    function showStep(n) {
        step = n;
        document.querySelectorAll('.wiz-step').forEach(function (el) {
            el.style.display = el.dataset.step == n ? '' : 'none';
        });
        document.getElementById('wizBack').style.display = n === 1 ? 'none' : '';
        document.getElementById('wizNext').style.display = n === 2 ? 'none' : '';
        document.getElementById('wizApply').style.display = n === 2 ? '' : 'none';
        document.getElementById('wizStepLabel').textContent =
            n === 1 ? 'Step 1 of 2 — About your school' : 'Step 2 of 2 — Photos & apply';
    }

    document.querySelectorAll('.swtpl-use').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('wizForm').action = applyUrl.replace('__KEY__', btn.dataset.key);
            document.getElementById('wizName').textContent = '“' + btn.dataset.name + '”';
            showStep(1);
            $('#applyWizard').modal('show');
        });
    });

    document.getElementById('wizNext').addEventListener('click', function () { showStep(2); });
    document.getElementById('wizBack').addEventListener('click', function () { showStep(1); });

    document.getElementById('wizForm').addEventListener('submit', function () {
        var apply = document.getElementById('wizApply');
        apply.disabled = true;
        apply.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Building your website…';
    });
})();
</script>
@stop

@section('css')
    @include('school.website._styles')
<style>
    .swtpl-preview{padding:22px 22px 0;height:230px;overflow:hidden}
    .swtpl-window{background:#fff;border-radius:10px 10px 0 0;box-shadow:0 -6px 24px rgba(0,0,0,.18);height:100%;overflow:hidden}
    .swtpl-bar{background:#f1f1f1;padding:8px 12px;display:flex;gap:6px}
    .swtpl-bar span{width:9px;height:9px;border-radius:50%;background:#cbd5e1}
    .swtpl-body{padding:20px}
    .swtpl-hd{font-size:1.15rem;font-weight:700;margin-bottom:10px}
    .swtpl-eyebrow{font-size:.6rem;letter-spacing:.14em;font-weight:700;margin-bottom:8px}
    .swtpl-line{height:8px;border-radius:4px;background:#e5e7eb;margin-bottom:7px}
    .swtpl-btn{display:inline-block;color:#fff;font-size:.7rem;font-weight:700;padding:5px 14px;border-radius:999px;margin-top:6px}
    .swtpl-cards{display:flex;gap:8px;margin-top:16px}
    .swtpl-cards span{flex:1;height:34px;background:#f8fafc;border:1px solid #eef2f7;border-radius:6px}
    .swtpl-swatches{display:flex;gap:5px}
    .swtpl-swatches span{width:18px;height:18px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 1px #e5e7eb}
</style>
@stop
