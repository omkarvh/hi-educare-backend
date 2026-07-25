{{-- Behaviour & notes — across all sessions. Expects: $notes. --}}
<div class="card shadow-sm border-0 mb-4 h-100">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-sticky-note mr-1 text-info"></i> Behaviour &amp; Notes</strong>
        <span class="badge badge-light">{{ $notes->count() }}</span>
    </div>
    <div class="card-body p-0">
        @if($notes->isEmpty())
            <p class="text-muted small text-center py-4 mb-0">No behaviour records.</p>
        @else
            <ul class="list-group list-group-flush">
                @foreach($notes as $note)
                    <li class="list-group-item py-2">
                        <div class="d-flex justify-content-between">
                            <strong class="small">{{ $note->title ?: ucfirst((string) $note->type) }}</strong>
                            <span class="text-muted small">{{ optional($note->record_date)->format('d M Y') }}</span>
                        </div>
                        @if($note->description)
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($note->description, 90) }}</div>
                        @endif
                        <div class="small text-muted mt-1">
                            @if(optional($note->academicSession)->name)
                                <span class="badge badge-light">{{ $note->academicSession->name }}</span>
                            @endif
                            @if(optional(optional($note->staff)->user)->name)
                                · by {{ $note->staff->user->name }}
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
