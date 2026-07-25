{{-- Extended academics. Expects: $lifecycle. --}}
@php $ac = $lifecycle['academics']; @endphp
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white">
        <strong><i class="fas fa-book-reader mr-1 text-primary"></i> Extended Academics</strong>
    </div>
    <div class="card-body">
        {{-- Electives / CBC --}}
        <h6 class="text-muted small mb-1">Electives &amp; track</h6>
        @if($ac['electives']->isNotEmpty())
            <div class="small mb-2">
                @foreach($ac['electives'] as $sub)
                    <span class="badge badge-info">{{ $sub->name }}</span>
                @endforeach
            </div>
        @else
            <div class="small text-muted mb-2">No elective subjects assigned.</div>
        @endif
        @if($ac['cbc'])
            <div class="small mb-2">CBC track: <strong>{{ optional($ac['cbc']->track)->name ?? '—' }}</strong></div>
        @endif

        {{-- Co-curricular --}}
        <h6 class="text-muted small mt-2 mb-1">Co-curricular ({{ $ac['cocurricular']->count() }})</h6>
        @forelse($ac['cocurricular']->take(5) as $cc)
            <div class="small text-muted">
                {{ optional($cc->cocurricularArea)->name ?? 'Area' }}: <strong>{{ $cc->grade ?: '—' }}</strong>
                @if(optional($cc->exam)->name)<span class="text-muted">· {{ $cc->exam->name }}</span>@endif
            </div>
        @empty
            <div class="small text-muted">No co-curricular grades.</div>
        @endforelse

        {{-- Competency (CBC) --}}
        @if($ac['competency']->isNotEmpty())
            <h6 class="text-muted small mt-2 mb-1">Competency ratings ({{ $ac['competency']->count() }})</h6>
            @foreach($ac['competency']->take(5) as $comp)
                <div class="small text-muted">{{ optional($comp->competency)->name ?? 'Competency' }}: <strong>{{ $comp->rating ?: '—' }}</strong></div>
            @endforeach
        @endif

        {{-- Uploaded marksheets + homework --}}
        <h6 class="text-muted small mt-2 mb-1">Uploaded marksheets ({{ $ac['marksheets']->count() }})</h6>
        @forelse($ac['marksheets']->take(4) as $ms)
            <div class="small">
                @if($ms->file_path)
                    <a href="{{ \App\Support\Media::url($ms->file_path) }}" target="_blank">{{ $ms->title ?: 'Marksheet' }}</a>
                @else
                    {{ $ms->title ?: 'Marksheet' }}
                @endif
                @if(optional($ms->exam)->name)<span class="text-muted">· {{ $ms->exam->name }}</span>@endif
            </div>
        @empty
            <div class="small text-muted">No uploaded marksheets.</div>
        @endforelse

        {{-- System-generated report cards (archived HTML trace, printable) --}}
        <h6 class="text-muted small mt-2 mb-1">Generated report cards ({{ $ac['generated_marksheets']->count() }})</h6>
        @forelse($ac['generated_marksheets']->take(6) as $rc)
            <div class="small d-flex justify-content-between align-items-center">
                <span>
                    {{ \Illuminate\Support\Str::after($rc->document_type, 'Report Card — ') ?: 'Report Card' }}
                    <span class="text-muted">· {{ optional($rc->created_at)->format('d M Y') }}</span>
                </span>
                @if($rc->html_content)
                    <a href="{{ route('school.apps.s360.certificate.print', $rc) }}" target="_blank"
                       class="btn btn-sm btn-link text-success p-0 ml-2" title="Print / view report card">
                        <i class="fas fa-print"></i>
                    </a>
                @endif
            </div>
        @empty
            <div class="small text-muted">No archived report cards.</div>
        @endforelse

        <div class="small text-muted mt-2">
            <i class="fas fa-tasks mr-1"></i> Homework submissions: <strong>{{ $ac['homework'] }}</strong>
        </div>
    </div>
</div>
