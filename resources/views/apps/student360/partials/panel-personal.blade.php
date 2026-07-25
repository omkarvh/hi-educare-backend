{{-- Personal & family. Expects: $lifecycle, $student. --}}
@php $personal = $lifecycle['personal']; @endphp
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white">
        <strong><i class="fas fa-users mr-1 text-secondary"></i> Personal &amp; Family</strong>
    </div>
    <div class="card-body">
        <div class="small mb-2">
            <span class="badge badge-light">Category: {{ optional($personal['category'])->name ?? '—' }}</span>
            <span class="badge badge-light">House: {{ optional($personal['house'])->name ?? '—' }}</span>
            @if($student->religion)<span class="badge badge-light">Religion: {{ $student->religion }}</span>@endif
        </div>
        @if($student->current_address)
            <div class="small text-muted mb-2"><i class="fas fa-map-marker-alt mr-1"></i> {{ \Illuminate\Support\Str::limit($student->current_address, 80) }}</div>
        @endif

        {{-- Siblings --}}
        <h6 class="text-muted small mt-2 mb-1">Siblings ({{ $personal['siblings']->count() }})</h6>
        @forelse($personal['siblings']->take(5) as $sib)
            <div class="small">
                <a href="{{ route('school.apps.s360.show', $sib) }}">{{ $sib->full_name }}</a>
                <span class="text-muted">({{ $sib->admission_no ?: '—' }})</span>
            </div>
        @empty
            <div class="small text-muted">No siblings on record.</div>
        @endforelse

        {{-- Custom fields --}}
        @if($personal['custom']->isNotEmpty())
            <h6 class="text-muted small mt-3 mb-1">Custom fields</h6>
            @foreach($personal['custom']->take(8) as $cv)
                @if(optional($cv->customField)->name && $cv->value)
                    <div class="small"><span class="text-muted">{{ $cv->customField->name }}:</span> {{ $cv->value }}</div>
                @endif
            @endforeach
        @endif
    </div>
</div>
