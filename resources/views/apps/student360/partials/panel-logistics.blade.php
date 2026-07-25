{{-- Logistics — transport + hostel. Expects: $lifecycle, $currency. --}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white">
        <strong><i class="fas fa-bus mr-1 text-warning"></i> Logistics</strong>
    </div>
    <div class="card-body">
        {{-- Transport --}}
        <h6 class="text-muted small mb-1"><i class="fas fa-route mr-1"></i> Transport</h6>
        @if($lifecycle['transport'])
            @php $t = $lifecycle['transport']; @endphp
            <p class="mb-3 small">
                Route <strong>{{ optional($t->route)->name ?? '—' }}</strong>
                · Stop <strong>{{ optional($t->stop)->name ?? '—' }}</strong>
                @if(optional($t->stop)->fare)<span class="text-muted">· {{ $currency }}{{ number_format($t->stop->fare, 2) }}</span>@endif
                <span class="badge badge-light text-uppercase ml-1">{{ $t->status ?? 'assigned' }}</span>
            </p>
        @else
            <p class="mb-3 small text-muted">Not using school transport.</p>
        @endif

        {{-- Hostel --}}
        <h6 class="text-muted small mb-1"><i class="fas fa-bed mr-1"></i> Hostel</h6>
        @if($lifecycle['hostel'])
            @php $h = $lifecycle['hostel']; @endphp
            <p class="mb-0 small">
                {{ optional(optional($h->hostelRoom)->hostel)->name ?? '—' }}
                · Room <strong>{{ optional($h->hostelRoom)->room_number ?? '—' }}</strong>
                @if($h->allocated_at)<span class="text-muted">· since {{ \Carbon\Carbon::parse($h->allocated_at)->format('d M Y') }}</span>@endif
            </p>
        @else
            <p class="mb-0 small text-muted">Day scholar (no hostel allocation).</p>
        @endif
    </div>
</div>
