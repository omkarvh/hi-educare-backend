{{-- Health — profile + checkups + vaccinations. Expects: $lifecycle, $student. --}}
@php $health = $lifecycle['health']; @endphp
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white">
        <strong><i class="fas fa-heartbeat mr-1 text-danger"></i> Health</strong>
    </div>
    <div class="card-body">
        {{-- Profile --}}
        <div class="small mb-2">
            <span class="badge badge-light">Blood: {{ $student->blood_group ?: '—' }}</span>
            @if($student->height)<span class="badge badge-light">Ht: {{ $student->height }}</span>@endif
            @if($student->weight)<span class="badge badge-light">Wt: {{ $student->weight }}</span>@endif
        </div>
        @if($health['profile'])
            @php $p = $health['profile']; @endphp
            @if($p->allergies)<div class="small"><strong>Allergies:</strong> {{ $p->allergies }}</div>@endif
            @if($p->chronic_conditions)<div class="small"><strong>Chronic:</strong> {{ $p->chronic_conditions }}</div>@endif
            @if($p->special_needs)<div class="small"><strong>Special needs:</strong> {{ $p->special_needs }}</div>@endif
        @endif

        {{-- Checkups --}}
        <h6 class="text-muted small mt-3 mb-1">Recent checkups ({{ $health['checkups']->count() }})</h6>
        @forelse($health['checkups']->take(3) as $c)
            <div class="small text-muted">
                {{ optional($c->checkup_date)->format('d M Y') ?? '—' }} —
                {{ $c->general_health_status ?: 'recorded' }}
                @if($c->height || $c->weight)({{ $c->height ?: '—' }}/{{ $c->weight ?: '—' }})@endif
            </div>
        @empty
            <div class="small text-muted">No checkups recorded.</div>
        @endforelse

        {{-- Vaccinations --}}
        <h6 class="text-muted small mt-3 mb-1">Vaccinations ({{ $health['vaccinations']->count() }})</h6>
        @forelse($health['vaccinations']->take(4) as $v)
            <div class="small text-muted">
                {{ $v->vaccine_name }}@if($v->dose_number) (dose {{ $v->dose_number }})@endif —
                {{ optional($v->administered_date)->format('d M Y') ?? '—' }}
            </div>
        @empty
            <div class="small text-muted">No vaccinations recorded.</div>
        @endforelse
    </div>
</div>
