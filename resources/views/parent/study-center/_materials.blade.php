@if($materials->isNotEmpty())
    <div class="list-group list-group-flush ml-3 mt-2">
        @foreach($materials as $material)
            <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3 mb-2 searchable-material border" style="border-radius: 8px; background-color: #fcfcfd; transition: all 0.2s;" data-title="{{ strtolower($material->title) }}">
                <div class="d-flex align-items-center">
                    @if($material->type == 'file')
                        <div class="icon-wrapper mr-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: #fff0f0; border-radius: 8px;">
                            <i class="fas fa-file-pdf text-danger" style="font-size: 1.2rem;"></i>
                        </div>
                    @else
                        <div class="icon-wrapper mr-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: #e8f4fd; border-radius: 8px;">
                            <i class="fas fa-link text-primary" style="font-size: 1.2rem;"></i>
                        </div>
                    @endif
                    <div>
                        <span class="font-weight-bold text-dark d-block">{{ $material->title }}</span>
                        <small class="text-muted text-uppercase" style="font-size: 0.75rem; letter-spacing: 0.5px;">
                            @if($material->type == 'file')
                                <span class="badge badge-light border text-danger">PDF Document</span>
                            @else
                                <span class="badge badge-light border text-primary">Web Resource</span>
                            @endif
                            <span class="mx-1">•</span> Added {{ $material->created_at->diffForHumans() }}
                        </small>
                    </div>
                </div>
                <div>
                    @php
                        $docUrl = $material->type == 'file' ? \App\Support\Media::url($material->content) : $material->content;
                        $docData = json_encode([['name' => $material->title, 'url' => $docUrl, 'ext' => $material->type == 'file' ? pathinfo($material->content, PATHINFO_EXTENSION) : '']]);
                    @endphp
                    @if($material->type == 'file')
                        <button type="button" class="btn btn-sm btn-danger px-3 py-1 font-weight-bold" style="border-radius: 20px; box-shadow: 0 2px 4px rgba(220,53,69,0.15);" @click="$dispatch('open-document-viewer', { documents: {{ $docData }} })">
                            <i class="fas fa-eye mr-1"></i> View / Download
                        </button>
                    @else
                        <button type="button" class="btn btn-sm btn-primary px-3 py-1 font-weight-bold" style="border-radius: 20px; box-shadow: 0 2px 4px rgba(0,123,255,0.15);" @click="$dispatch('open-document-viewer', { documents: {{ $docData }} })">
                            <i class="fas fa-external-link-alt mr-1"></i> Open Link
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="ml-3 mt-2 pl-2">
        <span class="text-muted font-italic" style="font-size: 0.9rem;">
            <i class="fas fa-info-circle mr-1"></i> No study materials uploaded under this topic.
        </span>
    </div>
@endif