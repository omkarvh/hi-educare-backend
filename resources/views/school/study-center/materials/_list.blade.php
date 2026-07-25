@if($materials->isEmpty() && $selected_subject_id)
    <div class="empty-state text-center py-5">
        <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
        <h5>No Materials Found</h5>
        <p class="text-muted mb-0">No study materials have been uploaded for this subject yet.</p>
    </div>
@elseif(!$selected_subject_id)
    <div class="empty-state text-center py-5">
        <i class="fas fa-search fa-3x text-muted mb-3"></i>
        <h5>Select @term('class') & @term('subject')</h5>
        <p class="text-muted mb-0">Please select a class and subject from the filters to view materials.</p>
    </div>
@else
    @foreach($materials as $topic => $topicMaterials)
        <div class="card card-outline card-secondary mb-4 shadow-xs material-topic-section">
            <div class="card-header bg-light py-2">
                <h5 class="card-title text-secondary font-weight-bold mb-0">
                    <i class="fas fa-sitemap mr-1"></i> {{ $topic ?: 'General (No Topic)' }}
                </h5>
                <div class="card-tools">
                    <span class="badge badge-secondary">{{ $topicMaterials->count() }} items</span>
                </div>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @foreach($topicMaterials as $material)
                        @php
                            $fileSizeStr = '';
                            $icon = '<i class="fas fa-file-alt text-secondary mr-2"></i>';
                            
                            if ($material->type === 'file') {
                                if (\Illuminate\Support\Facades\Storage::disk('public')->exists($material->content)) {
                                    $bytes = \Illuminate\Support\Facades\Storage::disk('public')->size($material->content);
                                    if ($bytes >= 1048576) {
                                        $fileSizeStr = ' | ' . number_format($bytes / 1048576, 2) . ' MB';
                                    } else {
                                        $fileSizeStr = ' | ' . number_format($bytes / 1024, 1) . ' KB';
                                    }
                                }
                                
                                $ext = strtolower(pathinfo($material->content, PATHINFO_EXTENSION));
                                if ($ext === 'pdf') {
                                    $icon = '<i class="fas fa-file-pdf text-danger mr-2" style="font-size:1.1rem;" title="PDF Document"></i>';
                                } elseif (in_array($ext, ['doc', 'docx'])) {
                                    $icon = '<i class="fas fa-file-word text-primary mr-2" style="font-size:1.1rem;" title="Word Document"></i>';
                                } elseif (in_array($ext, ['ppt', 'pptx'])) {
                                    $icon = '<i class="fas fa-file-powerpoint text-warning mr-2" style="font-size:1.1rem;" title="PowerPoint Presentation"></i>';
                                } elseif (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                                    $icon = '<i class="fas fa-file-image text-purple mr-2" style="font-size:1.1rem;" title="Image File"></i>';
                                } else {
                                    $icon = '<i class="fas fa-file-alt text-dark mr-2" style="font-size:1.1rem;" title="File Document"></i>';
                                }
                            } else {
                                if ($material->type === 'video_link') {
                                    $icon = '<i class="fas fa-file-video text-success mr-2" style="font-size:1.1rem;" title="Video Lesson"></i>';
                                } else {
                                    $icon = '<i class="fas fa-link text-info mr-2" style="font-size:1.1rem;" title="Web Link"></i>';
                                }
                            }
                        @endphp
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 material-item" data-title="{{ strtolower($material->title) }}">
                            <div>
                                <div class="d-flex align-items-center mb-1">
                                    {!! $icon !!}
                                    <strong class="text-dark">{{ $material->title }}</strong>
                                </div>
                                <div class="text-muted" style="font-size: 0.85rem; margin-left: 26px;">
                                    <i class="far fa-calendar-alt mr-1"></i> Uploaded: {{ $material->created_at->format('d M Y') }}
                                    <span class="text-secondary">{{ $fileSizeStr }}</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center" style="gap: 5px;">
                                @php
                                    $materialUrl = $material->type === 'file' ? \App\Support\Media::url($material->content) : $material->content;
                                    $docData = json_encode([['name' => $material->title, 'url' => $materialUrl, 'ext' => $material->type === 'file' ? pathinfo($material->content, PATHINFO_EXTENSION) : '']]);
                                @endphp
                                @if($material->type === 'file')
                                    <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" @click="$dispatch('open-document-viewer', { documents: {{ $docData }} })">
                                        <i class="fas fa-eye mr-1"></i> View
                                    </button>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-success font-weight-bold" @click="$dispatch('open-document-viewer', { documents: {{ $docData }} })">
                                        <i class="fas fa-external-link-square-alt mr-1"></i> Open
                                    </button>
                                @endif
                                
                                <button type="button" class="btn btn-sm btn-outline-info edit-material-btn" 
                                        data-id="{{ $material->id }}" 
                                        data-toggle="modal" 
                                        data-target="#editMaterialModal">
                                    <i class="fas fa-edit"></i>
                                </button>
                                
                                <form action="{{ route('school.study-center.materials.destroy', $material) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this study material?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endforeach
@endif
