{{-- App-owned staff observations (the tool's write surface). Expects: $student, $appNotes. --}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-pen-alt mr-1 text-success"></i> Staff Observations</strong>
        <span class="badge badge-light">{{ $appNotes->count() }}</span>
    </div>
    <div class="card-body">
        {{-- Add form --}}
        <form method="POST" action="{{ route('school.apps.s360.notes.store', $student) }}" class="mb-3">
            @csrf
            <div class="form-group mb-2">
                <textarea name="body" rows="2" maxlength="2000" required
                          class="form-control @error('body') is-invalid @enderror"
                          placeholder="Add an observation about this student…">{{ old('body') }}</textarea>
                @error('body')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <button type="submit" class="btn btn-sm btn-success">
                <i class="fas fa-plus mr-1"></i> Add Observation
            </button>
        </form>

        {{-- List --}}
        @if($appNotes->isEmpty())
            <p class="text-muted small mb-0">No observations yet.</p>
        @else
            <ul class="list-group list-group-flush">
                @foreach($appNotes as $note)
                    <li class="list-group-item px-0 py-2">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="small" style="white-space: pre-line;">{{ $note->body }}</div>
                            <form method="POST" action="{{ route('school.apps.s360.notes.destroy', $note) }}"
                                  onsubmit="return confirm('Remove this observation?');" class="ml-2">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Remove">
                                    <i class="fas fa-times"></i>
                                </button>
                            </form>
                        </div>
                        <div class="text-muted small mt-1">
                            {{ optional($note->author)->name ?? 'Staff' }} · {{ $note->created_at->format('d M Y, H:i') }}
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
