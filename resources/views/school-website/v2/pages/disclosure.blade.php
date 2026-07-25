@extends('school-website.v2.layouts.master', ['seoTitle' => $seoTitle ?? null])

@section('content')
    <div class="swpage-banner swdisc-banner">
        <div class="sw-container">
            <span class="sw-eyebrow" style="color:#fff">CBSE Affiliation Bye-Laws</span>
            <div class="swdisc-banner-row">
                <div>
                    <h1 class="swpage-title">Mandatory Public Disclosure</h1>
                    <p class="swpage-sub">All statutory information and documents of {{ $school->name }}, published as required by the Central Board of Secondary Education.</p>
                </div>
                <button class="swdisc-print" onclick="window.print()" title="Print or save as PDF">
                    {!! \App\Services\SchoolWebsite\SwIcons::svg('printer', 16) !!} Print / Save PDF
                </button>
            </div>
            <div class="swdisc-meta">
                @if($meta['affiliation_no'])<span><small>Affiliation No.</small><strong>{{ $meta['affiliation_no'] }}</strong></span>@endif
                @if($meta['school_code'])<span><small>School Code</small><strong>{{ $meta['school_code'] }}</strong></span>@endif
                @if($meta['updated'])<span><small>Last Updated</small><strong>{{ \Illuminate\Support\Carbon::parse($meta['updated'])->format('d M Y') }}</strong></span>@endif
            </div>
        </div>
    </div>

    {{-- Section jump pills --}}
    <div class="swdisc-jump">
        <div class="sw-container swdisc-jump-in">
            @foreach($sections as $category => $section)
                <a href="#disc-{{ $category }}"><b>{{ $category }}</b> {{ $section['label'] }}</a>
            @endforeach
        </div>
    </div>

    <section class="sw-section" style="padding-top:26px">
        <div class="sw-container">
            @foreach($sections as $category => $section)
                <div class="swdisc-block" id="disc-{{ $category }}">
                    <div class="swdisc-head">
                        <span class="swdisc-badge">{{ $category }}</span>
                        <h2 class="swdisc-cat">{{ $section['label'] }}</h2>
                        <span class="swdisc-count">{{ count($section['rows']) }} items</span>
                    </div>
                    <div class="swdisc-table">
                        @foreach($section['rows'] as $row)
                            <div class="swdisc-row">
                                <div class="swdisc-label">{{ $row['label'] }}</div>
                                <div class="swdisc-value">
                                    @if($row['is_document'])
                                        <a href="{{ \App\Support\Media::url($row['value']) }}" target="_blank" class="swdisc-doc">
                                            {!! \App\Services\SchoolWebsite\SwIcons::svg('file-text', 15) !!} View Document
                                        </a>
                                    @elseif($row['value'] !== null && $row['value'] !== '')
                                        {{ $row['value'] }}
                                    @else
                                        <span class="swdisc-na">To be updated</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <p class="swdisc-note">This page is maintained by {{ $school->name }} in compliance with the CBSE Affiliation Bye-Laws. For queries or verification, contact the school office{{ $school->phone ? ' at '.$school->phone : '' }}.</p>
        </div>
    </section>
@endsection

@push('styles')
<style>
    /* Banner — slim, with an accent seam so it separates from a colored nav bar */
    .swdisc-banner{background:linear-gradient(120deg,var(--sw-secondary),var(--sw-primary));color:#fff;padding:44px 0 30px;border-top:3px solid var(--sw-accent)}
    .swpage-title{font-family:var(--sw-serif);font-size:clamp(1.9rem,3.6vw,2.5rem);font-weight:700;margin:.15em 0 0;color:#fff}
    .swpage-sub{margin:.7em 0 0;max-width:60ch;opacity:.85;font-size:.96rem}
    .swdisc-banner-row{display:flex;align-items:flex-start;justify-content:space-between;gap:24px;flex-wrap:wrap}
    .swdisc-print{display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.12);border:1.5px solid rgba(255,255,255,.45);color:#fff;font-weight:600;font-size:.85rem;padding:10px 20px;border-radius:999px;cursor:pointer;transition:.15s;margin-top:6px;white-space:nowrap}
    .swdisc-print:hover{background:#fff;color:var(--sw-primary)}
    .swdisc-meta{display:flex;gap:14px;flex-wrap:wrap;margin-top:22px}
    .swdisc-meta span{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.22);border-radius:10px;padding:8px 16px}
    .swdisc-meta small{display:block;font-size:.66rem;text-transform:uppercase;letter-spacing:.1em;opacity:.75}
    .swdisc-meta strong{font-size:.92rem}

    /* Jump pills */
    .swdisc-jump{background:var(--sw-bg);border-bottom:1px solid var(--sw-border)}
    .swdisc-jump-in{display:flex;gap:8px;overflow-x:auto;padding-top:12px;padding-bottom:12px}
    .swdisc-jump a{flex-shrink:0;display:inline-flex;align-items:center;gap:7px;border:1px solid var(--sw-border);border-radius:999px;padding:7px 15px;font-size:.82rem;font-weight:600;color:var(--sw-muted);transition:.15s;white-space:nowrap}
    .swdisc-jump a b{color:var(--sw-primary)}
    .swdisc-jump a:hover{border-color:var(--sw-primary);color:var(--sw-primary);background:color-mix(in srgb,var(--sw-primary) 5%,transparent)}

    /* Sections — document feel */
    .swdisc-block{margin-bottom:34px;scroll-margin-top:150px}
    .swdisc-head{display:flex;align-items:center;gap:12px;background:var(--sw-primary);color:#fff;border-radius:10px 10px 0 0;padding:11px 18px}
    .swdisc-badge{background:var(--sw-accent);color:#fff;width:30px;height:30px;border-radius:50%;display:grid;place-items:center;font-weight:800;font-size:.88rem;flex-shrink:0}
    .swdisc-cat{font-family:var(--sw-serif);font-size:1.05rem;letter-spacing:.05em;text-transform:uppercase;margin:0;color:#fff;font-weight:700;flex:1}
    .swdisc-count{font-size:.72rem;opacity:.75;white-space:nowrap}
    .swdisc-table{border:1px solid var(--sw-border);border-top:none;border-radius:0 0 10px 10px;overflow:hidden;background:var(--sw-bg)}
    .swdisc-row{display:grid;grid-template-columns:46% 54%;border-bottom:1px solid var(--sw-border);transition:.12s}
    .swdisc-row:last-child{border-bottom:none}
    .swdisc-row:hover{background:color-mix(in srgb,var(--sw-primary) 4%,var(--sw-bg))}
    .swdisc-label{padding:12px 18px;font-weight:600;color:var(--sw-fg);font-size:.88rem;border-right:1px solid var(--sw-border)}
    .swdisc-value{padding:12px 18px;font-size:.92rem;color:var(--sw-fg);display:flex;align-items:center}
    .swdisc-doc{display:inline-flex;align-items:center;gap:8px;background:color-mix(in srgb,var(--sw-primary) 10%,transparent);color:var(--sw-primary);font-weight:700;font-size:.83rem;padding:7px 15px;border-radius:999px;transition:.15s}
    .swdisc-doc:hover{background:var(--sw-primary);color:#fff}
    .swdisc-na{color:var(--sw-muted);font-size:.84rem;font-style:italic}
    .swdisc-note{color:var(--sw-muted);font-size:.85rem;text-align:center;max-width:70ch;margin:10px auto 0}

    @media(max-width:640px){
        .swdisc-row{grid-template-columns:1fr}
        .swdisc-label{border-right:none;border-bottom:1px dashed var(--sw-border);padding-bottom:7px}
        .swdisc-value{padding-top:7px}
    }
    @media print{
        .sw-topbar,.sw-header,.swdisc-jump,.swdisc-print,.sw-fab,.sw-footer{display:none !important}
        .swdisc-banner{padding:20px 0;border:none}
        .swdisc-block{break-inside:avoid;scroll-margin-top:0}
    }
</style>
@endpush
