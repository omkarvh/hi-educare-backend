@php
    /**
     * Live exam results — announced exams straight from the ERP + a secure
     * inline lookup form (posts to the throttled public result portal).
     * Hidden until at least one exam has published public results.
     */
    $exams = data_get($erp, 'resultExams', collect());
    $isPreview = app()->bound('school-website.base');
    $portalUrl = $isPreview ? route('public.results.slug', $school->slug) : route('public.results');
    $lookupUrl = $isPreview ? route('public.results.lookup.slug', $school->slug) : route('public.results.lookup');
@endphp
@if($exams->count())
<section class="sw-section sw-section-alt swres">
    <div class="sw-container">
        <div class="sw-head-center">
            <span class="sw-eyebrow">{{ data_get($content, 'eyebrow', 'Results Announced') }}</span>
            <h2 class="sw-title">{{ data_get($content, 'title', 'Check Your Result Online') }}</h2>
        </div>
        <div class="swres-grid">
            <div class="swres-exams">
                @foreach($exams->take(5) as $exam)
                    <a class="swres-exam" href="{{ $portalUrl }}">
                        <span class="swres-exam-ic">{!! \App\Services\SchoolWebsite\SwIcons::svg('award', 20) !!}</span>
                        <span class="swres-exam-body">
                            <strong>{{ $exam->name }}</strong>
                            <small>Result published — check online</small>
                        </span>
                        <i class="swres-exam-arrow">&#8594;</i>
                    </a>
                @endforeach
                <a class="sw-btn sw-btn-outline" style="margin-top:6px" href="{{ $portalUrl }}">Open Result Portal &#8594;</a>
            </div>
            <div class="swres-card">
                <h3 class="swres-card-title">{!! \App\Services\SchoolWebsite\SwIcons::svg('graduation-cap', 20) !!} Find a Result</h3>
                @if(session('lookup_error'))
                    <div class="swres-err">{{ session('lookup_error') }}</div>
                @endif
                <form method="POST" action="{{ $lookupUrl }}">
                    @csrf
                    <label>Examination</label>
                    <select name="exam_id" required>
                        @foreach($exams as $exam)
                            <option value="{{ $exam->id }}" @selected(old('exam_id') == $exam->id)>{{ $exam->name }}</option>
                        @endforeach
                    </select>
                    <label>Admission Number</label>
                    <input type="text" name="admission_no" required maxlength="100" value="{{ old('admission_no') }}" placeholder="e.g. ADM-2024-001">
                    <label>Date of Birth</label>
                    <input type="date" name="dob" required value="{{ old('dob') }}">
                    <button class="sw-btn" type="submit" style="width:100%;justify-content:center;margin-top:14px">View Result</button>
                </form>
                <p class="swres-note">{!! \App\Services\SchoolWebsite\SwIcons::svg('shield-check', 13) !!} Verified with admission number + date of birth. Results are shown only after the school publishes them.</p>
            </div>
        </div>
    </div>
</section>
@endif
@push('styles')
<style>
    .swres-grid{display:grid;grid-template-columns:1.2fr 1fr;gap:36px;align-items:start}
    .swres-exams{display:flex;flex-direction:column;gap:12px;align-items:flex-start}
    .swres-exam{display:flex;align-items:center;gap:16px;width:100%;background:var(--sw-bg);border:1px solid var(--sw-border);border-radius:14px;padding:16px 20px;transition:.18s}
    .swres-exam:hover{transform:translateX(4px);box-shadow:0 10px 26px rgba(17,24,39,.08)}
    .swres-exam-ic{flex-shrink:0;width:46px;height:46px;border-radius:12px;display:grid;place-items:center;background:color-mix(in srgb,var(--sw-accent) 16%,transparent);color:var(--sw-accent)}
    .swres-exam-body{flex:1}
    .swres-exam-body strong{display:block;color:var(--sw-fg)}
    .swres-exam-body small{color:var(--sw-muted)}
    .swres-exam-arrow{color:var(--sw-primary);opacity:0;transition:.18s}
    .swres-exam:hover .swres-exam-arrow{opacity:1}
    .swres-card{background:var(--sw-bg);border:1px solid var(--sw-border);border-top:4px solid var(--sw-primary);border-radius:var(--sw-radius);padding:28px;box-shadow:0 16px 40px rgba(17,24,39,.07)}
    .swres-card-title{display:flex;align-items:center;gap:10px;font-family:var(--sw-serif);margin:0 0 18px;color:var(--sw-fg)}
    .swres-card label{display:block;font-weight:600;font-size:.85rem;margin:12px 0 5px;color:var(--sw-fg)}
    .swres-card input,.swres-card select{width:100%;border:1px solid var(--sw-border);border-radius:10px;padding:11px 14px;font-family:var(--sw-sans);font-size:.95rem;background:var(--sw-bg);color:var(--sw-fg)}
    .swres-card input:focus,.swres-card select:focus{outline:2px solid color-mix(in srgb,var(--sw-primary) 35%,transparent);border-color:var(--sw-primary)}
    .swres-note{display:flex;gap:8px;align-items:flex-start;color:var(--sw-muted);font-size:.8rem;margin:14px 0 0}
    .swres-note svg{flex-shrink:0;margin-top:2px;color:var(--sw-primary)}
    .swres-err{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:10px;padding:10px 14px;font-size:.88rem;margin-bottom:6px}
    @media(max-width:860px){.swres-grid{grid-template-columns:1fr}}
</style>
@endpush
