@if($syllabuses->isEmpty() && $selected_subject_id)
    <div class="empty-state text-center py-5">
        <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
        <h5>No Syllabus Found</h5>
        <p class="text-muted">No chapters or topics have been added to this subject yet.</p>
    </div>
@elseif(!$selected_subject_id)
    <div class="empty-state text-center py-5">
        <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
        <h5>Select @term('class') & @term('subject')</h5>
        <p class="text-muted">Please select a class and subject from the filters to load the syllabus structure.</p>
    </div>
@else
    <div id="syllabus-accordion" x-data>
        @foreach($syllabuses as $index => $item)
            @php
                $chapterNum = $index + 1;
                $topicCount = $item->children->count();
                $materials = $item->studyMaterials->map(function($m) {
                    return [
                        'name' => $m->title,
                        'url' => str_starts_with($m->content, 'http') ? $m->content : \App\Support\Media::url($m->content),
                        'ext' => $m->type === 'file' ? pathinfo($m->content, PATHINFO_EXTENSION) : '',
                    ];
                });
                foreach($item->children as $child) {
                    $childMaterials = $child->studyMaterials->map(function($m) {
                        return [
                            'name' => $m->title,
                            'url' => str_starts_with($m->content, 'http') ? $m->content : \App\Support\Media::url($m->content),
                            'ext' => $m->type === 'file' ? pathinfo($m->content, PATHINFO_EXTENSION) : '',
                        ];
                    });
                    $materials = $materials->concat($childMaterials);
                }
                $materialCount = $materials->count();
            @endphp
            <div class="card syllabus-chapter shadow-sm mb-3">
                <div class="card-header bg-light d-flex justify-content-between align-items-center" id="heading-{{ $item->id }}">
                    <h5 class="mb-0 flex-grow-1">
                        <button class="btn btn-link text-left font-weight-bold text-dark text-decoration-none w-100 p-0 collapsed" 
                                data-toggle="collapse" 
                                data-target="#collapse-{{ $item->id }}" 
                                aria-expanded="false" 
                                aria-controls="collapse-{{ $item->id }}">
                            <i class="fas fa-chevron-right mr-2 transition-icon"></i>
                            Chapter {{ $chapterNum }}: {{ $item->title }}
                        </button>
                    </h5>
                    
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <span class="badge badge-info">{{ $topicCount }} {{ Str::plural('topic', $topicCount) }}</span>
                        @if($materialCount > 0)
                            <button type="button" class="btn btn-xs btn-success badge" @click="$dispatch('open-document-viewer', { documents: {{ $materials->toJson() }} })" style="cursor: pointer; border: none; font-size: 0.75rem;"><i class="fas fa-paperclip mr-1"></i> {{ $materialCount }}</button>
                        @endif
                        
                        <a href="{{ route('school.study-center.syllabus.edit', $item) }}" class="btn btn-xs btn-outline-info"><i class="fas fa-edit"></i></a>
                        <form action="{{ route('school.study-center.syllabus.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this chapter and all its sub-topics?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-outline-danger"><i class="fas fa-trash-alt"></i></button>
                        </form>
                    </div>
                </div>

                <div id="collapse-{{ $item->id }}" class="collapse" aria-labelledby="heading-{{ $item->id }}" data-parent="#syllabus-accordion">
                    <div class="card-body bg-white p-3">
                        @if($item->description)
                            <p class="text-muted border-bottom pb-2">{{ $item->description }}</p>
                        @endif

                        @if($item->children->isEmpty())
                            <p class="text-muted text-center py-2 mb-0">No topics added to this chapter yet.</p>
                        @else
                            <div class="list-group">
                                @foreach($item->children as $childIndex => $child)
                                    @php
                                        $topicNum = $childIndex + 1;
                                        $topicMaterials = $child->studyMaterials->map(function($m) {
                                            return [
                                                'name' => $m->title,
                                                'url' => str_starts_with($m->content, 'http') ? $m->content : \App\Support\Media::url($m->content),
                                                'ext' => $m->type === 'file' ? pathinfo($m->content, PATHINFO_EXTENSION) : '',
                                            ];
                                        });
                                        $childMaterialCount = $topicMaterials->count();
                                    @endphp
                                    <div class="list-group-item d-flex justify-content-between align-items-center syllabus-topic py-2 px-3 mb-2 shadow-xs">
                                        <div>
                                            <span class="font-weight-bold text-secondary">Topic {{ $chapterNum }}.{{ $topicNum }}:</span>
                                            <span class="ml-1 text-dark">{{ $child->title }}</span>
                                            @if($child->description)
                                                <small class="d-block text-muted">{{ $child->description }}</small>
                                            @endif
                                        </div>
                                        <div class="d-flex align-items-center" style="gap: 8px;">
                                            @if($childMaterialCount > 0)
                                                <button type="button" class="btn btn-xs btn-secondary badge badge-pill" @click="$dispatch('open-document-viewer', { documents: {{ $topicMaterials->toJson() }} })" style="cursor: pointer; border: none; font-size: 0.75rem;"><i class="fas fa-paperclip mr-1"></i> {{ $childMaterialCount }}</button>
                                            @endif
                                            <a href="{{ route('school.study-center.syllabus.edit', $child) }}" class="btn btn-xs btn-link text-info"><i class="fas fa-edit"></i></a>
                                            <form action="{{ route('school.study-center.syllabus.destroy', $child) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this topic?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-link text-danger"><i class="fas fa-trash-alt"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
