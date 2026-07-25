{{-- Documents — person-level uploads. Expects: $documents. --}}
<div class="card shadow-sm border-0 mb-4 h-100">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-folder-open mr-1 text-warning"></i> Documents</strong>
        <span class="badge badge-light">{{ $documents->count() }}</span>
    </div>
    <div class="card-body p-0">
        @if($documents->isEmpty())
            <p class="text-muted small text-center py-4 mb-0">No documents uploaded.</p>
        @else
            <ul class="list-group list-group-flush">
                @foreach($documents as $doc)
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                        <span class="small text-truncate" style="max-width: 75%;">
                            <i class="fas fa-file-alt text-muted mr-1"></i> {{ $doc->name ?: 'Document' }}
                        </span>
                        @if($doc->file_path)
                            <a href="{{ \App\Support\Media::url($doc->file_path) }}" target="_blank"
                               class="btn btn-sm btn-outline-secondary py-0">
                                <i class="fas fa-download"></i>
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
