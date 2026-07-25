@extends('adminlte::page')

@section('title', 'Study Center')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3 class="font-weight-bold mb-0">Syllabus & Study Materials</h3>
            <p class="text-muted mb-0">Access academic syllabus, chapter notes, and study resources for {{ $student->user->name }}</p>
        </div>
        <div>
            <span class="badge badge-primary px-3 py-2 font-weight-bold" style="border-radius: 30px; font-size: 0.9rem;">
                <i class="fas fa-graduation-cap mr-2"></i>{{ optional($student->currentSession->schoolClass)->name ?? term('class') }} - {{ optional($student->currentSession->section)->name ?? term('section') }}
            </span>
        </div>
    </div>
@stop

@section('content')
    <div x-data>
    {{-- Quick Stat Banner --}}
    <div class="row mb-4 mt-2">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-white" style="background: linear-gradient(135deg, var(--tpl-primary) 0%, #7c3aed 100%); border-radius: 12px;">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="d-block text-white-50 text-uppercase font-weight-bold" style="font-size: 0.8rem; letter-spacing: 0.5px;">Syllabus @terms('subject')</span>
                            <h2 class="font-weight-bold mb-0 mt-1">{{ $syllabuses->groupBy('subject.name')->count() }}</h2>
                        </div>
                        <div class="icon-wrapper d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background-color: rgba(255,255,255,0.2); border-radius: 12px;">
                            <i class="fas fa-book-open" style="font-size: 1.5rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-white" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 12px;">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="d-block text-white-50 text-uppercase font-weight-bold" style="font-size: 0.8rem; letter-spacing: 0.5px;">Total Topics</span>
                            <h2 class="font-weight-bold mb-0 mt-1">
                                {{ $syllabuses->count() + $syllabuses->sum(fn($s) => $s->children->count()) }}
                            </h2>
                        </div>
                        <div class="icon-wrapper d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background-color: rgba(255,255,255,0.2); border-radius: 12px;">
                            <i class="fas fa-sitemap" style="font-size: 1.5rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-white" style="background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 100%); border-radius: 12px;">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="d-block text-white-50 text-uppercase font-weight-bold" style="font-size: 0.8rem; letter-spacing: 0.5px;">General Resources</span>
                            <h2 class="font-weight-bold mb-0 mt-1">{{ $generalMaterials->flatten()->count() }}</h2>
                        </div>
                        <div class="icon-wrapper d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background-color: rgba(255,255,255,0.2); border-radius: 12px;">
                            <i class="fas fa-folder-open" style="font-size: 1.5rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Interactive Search Block --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-body p-3">
            <div class="input-group search-input-group">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-white border-right-0" style="border-radius: 30px 0 0 30px; border-color: #e2e8f0;">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                </div>
                <input type="text" id="studyMaterialSearch" class="form-control border-left-0 py-4" style="border-radius: 0 30px 30px 0; border-color: #e2e8f0; font-size: 1.05rem;" placeholder="Search syllabus chapters, topic titles or resource names...">
            </div>
        </div>
    </div>

    {{-- Tab Toggles --}}
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body p-2 bg-light d-flex justify-content-between align-items-center" style="border-radius: 8px;">
            <ul class="nav nav-pills" id="studyCenterTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold" id="syllabus-view-tab" data-toggle="pill" href="#syllabus-view" role="tab" aria-controls="syllabus-view" aria-selected="true">
                        <i class="fas fa-book mr-2"></i> Syllabus View
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" id="general-resources-tab" data-toggle="pill" href="#general-resources" role="tab" aria-controls="general-resources" aria-selected="false">
                        <i class="fas fa-folder-open mr-2"></i> General Resources
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <div class="tab-content" id="studyCenterTabsContent">
        {{-- Tab 1: Syllabus View --}}
        <div class="tab-pane fade show active" id="syllabus-view" role="tabpanel" aria-labelledby="syllabus-view-tab">
            @if($syllabuses->isEmpty())
                <div class="card card-body text-center py-5 shadow-sm border-0" style="border-radius: 12px;">
                    <i class="fas fa-book-reader fa-3x text-muted mb-3"></i>
                    <p class="text-muted mb-0 font-weight-bold">The syllabus for your class has not been configured yet.</p>
                </div>
            @else
                <div class="row">
                    @php
                        $subjectColors = ['#4f46e5', '#10b981', '#0ea5e9', '#f59e0b', '#ef4444', '#ec4899'];
                    @endphp
                    @foreach($syllabuses->groupBy('subject.name') as $subjectName => $subjectSyllabuses)
                        @php
                            $color = $subjectColors[$loop->index % count($subjectColors)];
                        @endphp
                        <div class="col-md-12 searchable-subject-card mb-4" data-title="{{ strtolower($subjectName) }}">
                            <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 12px; border-left: 5px solid {{ $color }} !important;">
                                <div class="card-header bg-white py-3 border-0">
                                    <h3 class="card-title font-weight-bold text-dark mb-0 d-flex align-items-center" style="font-size: 1.2rem;">
                                        <i class="fas fa-book-open mr-3" style="color: {{ $color }};"></i>
                                        {{ $subjectName }}
                                    </h3>
                                </div>
                                <div class="card-body pt-0">
                                    <div class="accordion syllabus-accordion" id="subjectAccordion{{ $loop->iteration }}">
                                        @foreach($subjectSyllabuses as $chapter)
                                            <div class="card mb-3 border searchable-chapter shadow-none" style="border-radius: 8px; overflow: hidden;" data-title="{{ strtolower($chapter->title) }}">
                                                <div class="card-header bg-light border-0 py-3" id="headingChapter{{ $chapter->id }}">
                                                    <h5 class="mb-0">
                                                        <a href="#collapseChapter{{ $chapter->id }}" class="d-flex justify-content-between align-items-center text-dark font-weight-bold text-decoration-none collapsed" data-toggle="collapse" aria-expanded="false" aria-controls="collapseChapter{{ $chapter->id }}">
                                                            <span>
                                                                <i class="fas fa-sitemap mr-2" style="color: {{ $color }}; opacity: 0.8;"></i>
                                                                {{ $chapter->title }}
                                                            </span>
                                                            <i class="fas fa-chevron-down accordion-arrow" style="transition: transform 0.2s;"></i>
                                                        </a>
                                                    </h5>
                                                </div>
                                                <div id="collapseChapter{{ $chapter->id }}" class="collapse" data-parent="#subjectAccordion{{ $loop->parent->iteration }}">
                                                    <div class="card-body bg-white border-top">
                                                        @if($chapter->description)
                                                            <div class="topic-description mb-4 p-3 bg-light" style="border-radius: 6px; font-size: 0.95rem; line-height: 1.6;">
                                                                {!! $chapter->description !!}
                                                            </div>
                                                        @endif

                                                        {{-- Chapter Level Materials --}}
                                                        @include('parent.study-center._materials', ['materials' => $chapter->studyMaterials])

                                                        {{-- Subtopics List --}}
                                                        @if($chapter->children->isNotEmpty())
                                                            <div class="subtopics-list mt-4 pt-3 border-top">
                                                                <h6 class="font-weight-bold text-muted mb-3 text-uppercase" style="font-size: 0.8rem; letter-spacing: 0.5px;">Subtopics / Topics</h6>
                                                                @foreach($chapter->children as $topic)
                                                                    <div class="topic-group ml-3 mb-4 searchable-chapter" data-title="{{ strtolower($topic->title) }}">
                                                                        <h6 class="font-weight-bold text-dark d-flex align-items-center">
                                                                            <i class="fas fa-check-circle text-success mr-2"></i> 
                                                                            {{ $topic->title }}
                                                                        </h6>

                                                                        @if($topic->description)
                                                                            <div class="topic-description ml-4 mb-2 p-2 bg-light text-muted" style="border-radius: 6px; font-size: 0.9rem;">
                                                                                {!! $topic->description !!}
                                                                            </div>
                                                                        @endif

                                                                        @include('parent.study-center._materials', ['materials' => $topic->studyMaterials])
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Tab 2: General Resources --}}
        <div class="tab-pane fade" id="general-resources" role="tabpanel" aria-labelledby="general-resources-tab">
            @if($generalMaterials->isEmpty())
                <div class="card card-body text-center py-5 shadow-sm border-0" style="border-radius: 12px;">
                    <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                    <p class="text-muted mb-0 font-weight-bold">No general study materials have been uploaded yet.</p>
                </div>
            @else
                <div class="row">
                    @foreach($generalMaterials as $subjectName => $materials)
                        <div class="col-md-12 searchable-subject-card mb-4" data-title="{{ strtolower($subjectName) }}">
                            <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 12px;">
                                <div class="card-header bg-white py-3 border-0">
                                    <h3 class="card-title font-weight-bold text-dark mb-0 d-flex align-items-center" style="font-size: 1.2rem;">
                                        <i class="fas fa-folder-open text-info mr-3"></i>
                                        {{ $subjectName }}
                                    </h3>
                                </div>
                                <div class="card-body pt-0">
                                    @include('parent.study-center._materials', ['materials' => $materials])
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    
    <x-document-viewer />
    </div>
@stop

@section('css')
<style>
.search-input-group:focus-within {
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--tpl-primary) 15%, transparent);
    border-radius: 30px;
    transition: all 0.2s ease-in-out;
}
.search-input-group input:focus {
    box-shadow: none !important;
}
.syllabus-accordion .card-header a:not(.collapsed) .accordion-arrow {
    transform: rotate(180deg);
}
.searchable-chapter {
    transition: all 0.2s ease-in-out;
}
.searchable-chapter:hover {
    border-color: #cbd5e1 !important;
}
.nav-pills .nav-link.active {
    background-color: var(--tpl-primary) !important;
    box-shadow: 0 4px 6px color-mix(in srgb, var(--tpl-primary) 20%, transparent);
}
</style>
@stop

@push('js')
<script>
$(document).ready(function() {
    $('#studyMaterialSearch').on('keyup', function() {
        var searchTerm = $(this).val().toLowerCase();

        // Search both tabs
        $('#syllabus-view, #general-resources').find('.searchable-subject-card').each(function() {
            var subjectCard = $(this);
            var subjectTitle = subjectCard.data('title');
            var foundInSubject = false;

            // Search chapters and materials within this subject
            subjectCard.find('.searchable-chapter, .searchable-material').each(function() {
                var item = $(this);
                var itemTitle = item.data('title');
                
                if (itemTitle.includes(searchTerm)) {
                    item.show();
                    foundInSubject = true; // Mark that we found something in this subject
                } else {
                    item.hide();
                }
            });
            
            // If search term is in subject title OR we found a match inside, show the card
            if (subjectTitle.includes(searchTerm) || foundInSubject) {
                subjectCard.show();
                // If the subject matched, show all its children too
                if (subjectTitle.includes(searchTerm) && !foundInSubject) {
                     subjectCard.find('.searchable-chapter, .searchable-material').show();
                }
            } else {
                subjectCard.hide();
            }
        });
    });
});
</script>
@endpush