{{-- Cross-module engagement: PTM, certificates, library. Expects: $lifecycle, $currency. --}}
@php $mods = $lifecycle['modules']; @endphp
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white">
        <strong><i class="fas fa-layer-group mr-1 text-info"></i> Engagement &amp; Records</strong>
    </div>
    <div class="card-body">
        <div class="row">
            {{-- PTM history --}}
            <div class="col-md-4">
                <h6 class="text-muted small mb-1"><i class="fas fa-comments mr-1"></i> PTM ({{ $mods['ptm']->count() }})</h6>
                @forelse($mods['ptm']->take(6) as $inv)
                    <div class="small text-muted">
                        {{ optional(optional($inv->meeting)->meeting_date)->format('d M Y') ?? '—' }}
                        — {{ optional($inv->meeting)->title ?? 'Meeting' }}
                    </div>
                @empty
                    <div class="small text-muted">No PTM invitations.</div>
                @endforelse
            </div>

            {{-- Certificates --}}
            <div class="col-md-4">
                <h6 class="text-muted small mb-1"><i class="fas fa-certificate mr-1"></i> Certificates ({{ $mods['certificates']->count() }})</h6>
                @forelse($mods['certificates']->take(6) as $doc)
                    <div class="small text-muted d-flex justify-content-between align-items-center">
                        <span>
                            {{ optional($doc->certificate)->name ?? ($doc->document_type ?: 'Certificate') }}
                            <span class="text-muted">· {{ optional($doc->created_at)->format('d M Y') }}</span>
                        </span>
                        @if($doc->html_content)
                            <a href="{{ route('school.apps.s360.certificate.print', $doc) }}" target="_blank"
                               class="btn btn-sm btn-link text-success p-0 ml-2" title="Print / view certificate">
                                <i class="fas fa-print"></i>
                            </a>
                        @endif
                    </div>
                @empty
                    <div class="small text-muted">No certificates issued.</div>
                @endforelse
            </div>

            {{-- Library --}}
            <div class="col-md-4">
                <h6 class="text-muted small mb-1"><i class="fas fa-book mr-1"></i> Library ({{ $mods['library']->count() }})</h6>
                @forelse($mods['library']->take(6) as $iss)
                    <div class="small text-muted">
                        {{ optional($iss->book)->title ?? 'Book' }}
                        <span class="badge {{ $iss->status === 'returned' ? 'badge-light' : ($iss->is_overdue ? 'badge-danger' : 'badge-warning') }}">
                            {{ $iss->is_overdue && $iss->status !== 'returned' ? 'overdue' : $iss->status }}
                        </span>
                    </div>
                @empty
                    <div class="small text-muted">No book issues.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
