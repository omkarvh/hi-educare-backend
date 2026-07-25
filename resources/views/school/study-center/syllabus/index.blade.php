@extends('adminlte::page')

@section('title', 'Syllabus Management')



@section('content')
    @include('school.study-center._study-center-styles')
    @include('school.study-center.partials.header', ['activeTab' => 'syllabus'])
    @include('school.partials._alerts')

    <div class="row">
        {{-- Filters & Creation Column --}}
        <div class="col-md-4">
            {{-- Filter Card --}}
            <div class="card card-primary shadow-sm mb-4">
                <div class="card-header"><h3 class="card-title font-weight-bold">Select @term('class') & @term('subject')</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="class_id">@term('class')</label>
                        <select name="class_id" id="class_id" class="form-control" required>
                            <option value="">Select @term('class')</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" id="subject-group" style="display: none;">
                        <label for="subject_id">@term('subject')</label>
                        <select name="subject_id" id="subject_id" class="form-control">
                            <option value="">Select @term('subject')</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Creation Card (Shown when Class and Subject are selected) --}}
            <div class="card card-success shadow-sm" id="add-item-card" style="display: none;">
                <div class="card-header"><h3 class="card-title font-weight-bold">Add New Syllabus Item</h3></div>
                <form action="{{ route('school.study-center.syllabus.store') }}" method="POST" id="add-syllabus-form">
                    @csrf
                    <input type="hidden" name="school_class_id" id="form-class-id">
                    <input type="hidden" name="subject_id" id="form-subject-id">
                    
                    <div class="card-body">
                        <div class="form-group">
                            <label for="parent_id">Parent Chapter (Optional)</label>
                            <select name="parent_id" id="parent_id" class="form-control">
                                <option value="">None (This is a Chapter/Unit)</option>
                            </select>
                            <small class="form-text text-muted">Select a parent to add a Topic inside a Chapter.</small>
                        </div>
                        <div class="form-group">
                            <label for="title">Title</label>
                            <input type="text" name="title" id="title" class="form-control" required placeholder="e.g., Introduction to Algebra">
                        </div>
                        <div class="form-group">
                            <label for="description">Description (Optional)</label>
                            <textarea name="description" id="description" class="form-control" rows="3" placeholder="Topic overview or summary..."></textarea>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-success btn-block font-weight-bold">
                            <i class="fas fa-plus-circle mr-1"></i> Add Item
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Syllabus Display Column --}}
        <div class="col-md-8">
            <div class="card card-outline card-info shadow-sm">
                <div class="card-header"><h3 class="card-title font-weight-bold">Syllabus Structure</h3></div>
                <div class="card-body position-relative" style="min-height: 300px;">
                    {{-- Spinner Overlay --}}
                    <div id="syllabus-loading" class="sc-loader">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>

                    {{-- Dynamic Syllabus Container --}}
                    <div id="syllabus-structure-container">
                        <div class="empty-state text-center py-5">
                            <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                            <h5>Select @term('class') & @term('subject')</h5>
                            <p class="text-muted mb-0">Please select a class and subject from the filters to load the syllabus structure.</p>
                        </div>
                    </div>
                </div>
        </div>
    </div>
    
    <x-document-viewer />
@stop

@section('js')
<script>
    $(document).ready(function() {
        const urlParams = new URLSearchParams(window.location.search);
        const classParam = urlParams.get('class_id');
        const subjectParam = urlParams.get('subject_id');

        // Toggle arrow icon on accordion collapse
        $(document).on('show.bs.collapse', '.collapse', function () {
            $(this).parent().find('.fa-chevron-right').addClass('fa-rotate-90');
        });
        $(document).on('hide.bs.collapse', '.collapse', function () {
            $(this).parent().find('.fa-chevron-right').removeClass('fa-rotate-90');
        });

        // Populate parent dropdown options from loaded chapters
        function syncParentChapters() {
            const parentSelect = $('#parent_id');
            // Keep default option
            parentSelect.html('<option value="">None (This is a Chapter/Unit)</option>');

            $('.syllabus-chapter').each(function() {
                const btn = $(this).find('button.collapsed, button:not(.collapsed)');
                // Extract chapter name and ID
                const idAttr = btn.attr('data-target');
                if (idAttr) {
                    const id = idAttr.replace('#collapse-', '');
                    let text = btn.text().trim();
                    // Clean up icon spaces
                    text = text.replace(/\s+/g, ' ');
                    parentSelect.append(`<option value="${id}">${text}</option>`);
                }
            });
        }

        // Fetch subjects on class change
        $('#class_id').change(function() {
            const classId = $(this).val();
            const subjectSelect = $('#subject_id');
            const subjectGroup = $('#subject-group');
            const addItemCard = $('#add-item-card');
            
            // Clear current selection
            subjectSelect.val('');
            $('#form-class-id').val(classId);

            if (!classId) {
                subjectGroup.hide();
                addItemCard.hide();
                $('#syllabus-structure-container').html(`
                    <div class="empty-state text-center py-5">
                        <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                        <h5>Select @term('class') & @term('subject')</h5>
                        <p class="text-muted mb-0">Please select a class and subject from the filters to load the syllabus structure.</p>
                    </div>
                `);
                return;
            }

            // Fetch Subjects via AJAX
            const url = `{{ route('school.get-subjects-by-class', ['school_class' => ':classId']) }}`.replace(':classId', classId);
            $.get(url, function(data) {
                subjectSelect.html('<option value="">Select @term('subject')</option>');
                $.each(data, function(key, value) {
                    subjectSelect.append(`<option value="${value.id}">${value.name}</option>`);
                });
                subjectGroup.show();

                // Select subject if query param exists
                if (subjectParam) {
                    subjectSelect.val(subjectParam).trigger('change');
                }
            }).fail(function() {
                alert('Failed to load subjects for selected class.');
            });
        });

        // Load syllabus structure on subject change
        $('#subject_id').change(function() {
            const classId = $('#class_id').val();
            const subjectId = $(this).val();
            const addItemCard = $('#add-item-card');
            const loader = $('#syllabus-loading');

            $('#form-subject-id').val(subjectId);

            if (!subjectId) {
                addItemCard.hide();
                $('#syllabus-structure-container').html(`
                    <div class="empty-state text-center py-5">
                        <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                        <h5>Select a @term('subject')</h5>
                        <p class="text-muted mb-0">Please select a subject to load the syllabus structure.</p>
                    </div>
                `);
                return;
            }

            loader.css('display', 'flex');

            // Fetch Syllabus structure view dynamically
            const url = `{{ route('school.study-center.syllabus.index') }}?class_id=${classId}&subject_id=${subjectId}`;
            $.get(url, function(html) {
                $('#syllabus-structure-container').html(html);
                addItemCard.show();
                syncParentChapters();
            }).fail(function() {
                $('#syllabus-structure-container').html(`
                    <div class="text-center text-danger py-5">
                        <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                        <p>Error loading syllabus structure. Please try again.</p>
                    </div>
                `);
            }).always(function() {
                loader.css('display', 'none');
            });
        });

        // Trigger initialization if classParam exists
        if (classParam) {
            $('#class_id').val(classParam).trigger('change');
        }
    });
</script>
@stop
