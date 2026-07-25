@extends('adminlte::page')

@section('title', 'Digital Whiteboards')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0 text-dark">
            <i class="fas fa-chalkboard text-indigo mr-2"></i> My Whiteboards
        </h1>
        <ol class="breadcrumb mt-2 mt-md-0">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.index') }}">Apps Center</a></li>
            <li class="breadcrumb-item active">Whiteboards</li>
        </ol>
    </div>
@stop

@section('content')
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <form action="{{ route('school.apps.whiteboard.create') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus mr-1"></i> Create New Whiteboard
                    </button>
                </form>
            </div>
            <div class="card-body bg-light">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                
                <div class="row">
                    @forelse($boards as $board)
                        <div class="col-md-4 col-lg-3">
                            <div class="card shadow-sm h-100 border-top border-indigo">
                                <div class="whiteboard-preview" style="height: 160px; background: #fff; display: flex; align-items: center; justify-content: center; overflow: hidden; border-bottom: 1px solid #eee;">
                                    @if($board->thumbnail)
                                        <img src="{{ $board->thumbnail }}" style="width: 100%; height: 100%; object-fit: contain; padding: 10px;" alt="Preview">
                                    @else
                                        <div class="text-center text-muted opacity-50">
                                            <i class="fas fa-chalkboard fa-3x mb-2"></i>
                                            <div class="small">No preview available</div>
                                        </div>
                                    @endif
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title text-bold mb-2 text-truncate" style="max-width: 100%;" title="{{ $board->name }}">
                                        {{ $board->name }}
                                    </h5>
                                    <p class="card-text text-muted small mb-3">
                                        <i class="far fa-clock mr-1"></i> Last updated: {{ $board->updated_at->diffForHumans() }}
                                    </p>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <a href="{{ route('school.apps.whiteboard.editor', $board->id) }}" class="btn btn-sm btn-outline-indigo">
                                            <i class="fas fa-edit"></i> Open
                                        </a>
                                        
                                        <div class="btn-group">
                                            @if($board->is_public)
                                                <button type="button" class="btn btn-sm btn-success mr-1" data-toggle="modal" data-target="#shareModal{{ $board->id }}" title="Share Link">
                                                    <i class="fas fa-share-alt"></i>
                                                </button>
                                            @endif
                                            
                                            <form action="{{ route('school.apps.whiteboard.delete', $board->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this whiteboard?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Share Modal -->
                        @if($board->is_public)
                        <div class="modal fade" id="shareModal{{ $board->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header bg-indigo">
                                        <h5 class="modal-title"><i class="fas fa-link mr-2"></i> Share Whiteboard</h5>
                                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Share this link with students or colleagues for read-only access:</p>
                                        <div class="input-group mb-3">
                                            <input type="text" class="form-control" value="{{ route('school.apps.whiteboard.share', $board->uuid) }}" id="shareLink{{ $board->id }}" readonly>
                                            <div class="input-group-append">
                                                <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('shareLink{{ $board->id }}')"><i class="fas fa-copy"></i> Copy</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                    @empty
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-chalkboard fa-4x text-muted mb-3"></i>
                            <h4 class="text-muted">No Whiteboards Found</h4>
                            <p class="text-muted">You haven't created any digital whiteboards yet. Click the button above to get started!</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@push('js')
<script>
    function copyToClipboard(elementId) {
        var copyText = document.getElementById(elementId);
        copyText.select();
        copyText.setSelectionRange(0, 99999); /* For mobile devices */
        document.execCommand("copy");
        toastr.success('Link copied to clipboard!');
    }
</script>
@endpush
