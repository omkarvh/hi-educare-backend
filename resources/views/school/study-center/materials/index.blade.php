@extends('adminlte::page')

@section('title', 'Manage Study Materials')



@section('content')
    @include('school.study-center._study-center-styles')
    @include('school.study-center.partials.header', ['activeTab' => 'materials'])
    @include('school.partials._alerts')

    <div class="row">
        {{-- Left Form Panel --}}
        <div class="col-md-4">
            {{-- Class and Subject Filter Card --}}
            <div class="card card-primary shadow-sm mb-4">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">Select @term('class') & @term('subject')</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="class_id">@term('class')</label>
                        <select name="class_id" id="class_id" class="form-control">
                            <option value="">Select @term('class')</option>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>
                                    {{ $class->name }}
                                </option>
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

            {{-- Upload New Material Card --}}
            <div class="card card-success shadow-sm" id="upload-card" style="display: none;">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold">Upload New Material</h3>
                </div>
                <form action="{{ route('school.study-center.materials.store') }}" method="POST" enctype="multipart/form-data" id="upload-material-form">
                    @csrf
                    <input type="hidden" name="school_class_id" id="form-class-id">
                    <input type="hidden" name="subject_id" id="form-subject-id">
                    
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                                            
                        <div class="form-group">
                            <label for="syllabus_id">Syllabus Topic (Optional)</label>
                            <select name="syllabus_id" id="syllabus_id" class="form-control">
                                <option value="">-- No Topic --</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="title">Title</label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g. Lecture Notes - Unit 1">
                        </div>
                        <div class="form-group">
                            <label for="type">Type</label>
                            <select name="type" id="type" class="form-control" required>
                                <option value="file">File (PDF, Doc, Image)</option>
                                <option value="video_link">Video Link (YouTube, Vimeo)</option>
                                <option value="other_link">Other Link</option>
                            </select>
                        </div>
                        <div class="form-group" id="file-input-group">
                            <label for="content_file">Upload File</label>
                            <input type="file" name="content_file" class="form-control">
                        </div>
                        <div class="form-group" id="link-input-group" style="display: none;">
                            <label for="content_link">Paste Link (URL)</label>
                            <input type="url" name="content_link" class="form-control" placeholder="https://...">
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-success btn-block font-weight-bold">
                            <i class="fas fa-upload mr-1"></i> Upload Material
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Right Content Panel --}}
        <div class="col-md-8">
            <div class="card card-outline card-info shadow-sm">
                <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap">
                    <h3 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-folder-open mr-1 text-info"></i> Uploaded Materials
                    </h3>
                    <div class="card-tools ml-auto" id="search-container" style="display: none;">
                        <div class="input-group input-group-sm" style="width: 250px;">
                            <input type="text" id="material-search" class="form-control" placeholder="Search materials by title...">
                            <div class="input-group-append">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body position-relative" style="min-height: 300px;">
                    {{-- Spinner Overlay --}}
                    <div id="materials-loading" class="sc-loader">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>

                    {{-- Dynamic Materials list --}}
                    <div id="materials-list-container" x-data>
                        <div class="empty-state text-center py-5">
                            <i class="fas fa-search fa-3x text-muted mb-3"></i>
                            <h5>Select @term('class') & @term('subject')</h5>
                            <p class="text-muted mb-0">Please select a class and subject from the filters to view materials.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- EDIT MATERIAL MODAL -->
    <div class="modal fade" id="editMaterialModal" tabindex="-1" role="dialog" aria-labelledby="editMaterialModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title font-weight-bold" id="editMaterialModalLabel">Edit Study Material</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editMaterialForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="modal-body position-relative" style="min-height: 250px;">
                        {{-- Loading Spinner inside edit modal --}}
                        <div id="modal-loader" class="sc-loader" style="border-radius: 5px;">
                            <div class="spinner-border text-info" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                        </div>

                        <div id="modal-form-content">
                            <div class="form-group">
                                <label for="edit_syllabus_id">Syllabus Topic (Optional)</label>
                                <select name="syllabus_id" id="edit_syllabus_id" class="form-control">
                                    <option value="">-- No Topic --</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="edit_title">Title</label>
                                <input type="text" name="title" id="edit_title" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_type">Type</label>
                                <select name="type" id="edit_type" class="form-control" required>
                                    <option value="file">File (PDF, Doc, Image)</option>
                                    <option value="video_link">Video Link (YouTube, Vimeo)</option>
                                    <option value="other_link">Other Link</option>
                                </select>
                            </div>
                            <div class="form-group" id="edit-file-input-group">
                                <label for="edit_content_file">Upload New File (Optional)</label>
                                <input type="file" name="content_file" id="edit_content_file" class="form-control">
                                <small class="form-text text-muted" id="edit-current-file"></small>
                            </div>
                            <div class="form-group" id="edit-link-input-group" style="display: none;">
                                <label for="edit_content_link">Paste Link (URL)</label>
                                <input type="url" name="content_link" id="edit_content_link" class="form-control" placeholder="https://...">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-info font-weight-bold">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <x-document-viewer />
@stop

@section('js')
<script>
    $(document).ready(function() {
        // Toggle file/link input fields for ADD form
        $('#type').change(function() {
            if ($(this).val() === 'file') {
                $('#file-input-group').show();
                $('#link-input-group').hide();
            } else {
                $('#file-input-group').hide();
                $('#link-input-group').show();
            }
        }).trigger('change');

        // Toggle file/link input fields for EDIT form
        $('#edit_type').change(function() {
            if ($(this).val() === 'file') {
                $('#edit-file-input-group').show();
                $('#edit-link-input-group').hide();
            } else {
                $('#edit-file-input-group').hide();
                $('#edit-link-input-group').show();
            }
        });

        // Function to load syllabus topics for dropdown options
        function loadSyllabusTopics(subjectId, callback = null) {
            const syllabusSelect = $('#syllabus_id');
            const editSyllabusSelect = $('#edit_syllabus_id');

            if (!subjectId) {
                const msg = '<option value="">-- No Topic --</option>';
                syllabusSelect.html(msg);
                editSyllabusSelect.html(msg);
                if (callback) callback();
                return;
            }

            const url = `{{ route('school.study-center.syllabus.topics-by-subject', ['subject' => ':subjectId']) }}`.replace(':subjectId', subjectId);
            
            $.ajax({
                url: url,
                type: 'GET',
                success: function(data) {
                    let options = '<option value="">-- No Topic --</option>';
                    $.each(data, function(key, topic) {
                        options += `<option value="${topic.id}">${topic.title}</option>`;
                    });
                    syllabusSelect.html(options);
                    editSyllabusSelect.html(options);
                    if (callback) callback();
                },
                error: function(err) {
                    console.error("Failed to load topics", err);
                    const errorMsg = '<option value="">Failed to load topics</option>';
                    syllabusSelect.html(errorMsg);
                    editSyllabusSelect.html(errorMsg);
                    if (callback) callback();
                }
            });
        }

        // Fetch subjects on Class change
        $('#class_id').change(function() {
            const classId = $(this).val();
            const subjectSelect = $('#subject_id');
            const subjectGroup = $('#subject-group');
            const uploadCard = $('#upload-card');
            const searchContainer = $('#search-container');

            subjectSelect.val('');
            $('#form-class-id').val(classId);

            if (!classId) {
                subjectGroup.hide();
                uploadCard.hide();
                searchContainer.hide();
                $('#materials-list-container').html(`
                    <div class="empty-state text-center py-5">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <h5>Select @term('class') & @term('subject')</h5>
                        <p class="text-muted mb-0">Please select a class and subject from the filters to view materials.</p>
                    </div>
                `);
                return;
            }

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
                alert('Failed to load subjects for class.');
            });
        });

        // Load Materials on Subject change
        $('#subject_id').change(function() {
            const classId = $('#class_id').val();
            const subjectId = $(this).val();
            const uploadCard = $('#upload-card');
            const loader = $('#materials-loading');
            const searchContainer = $('#search-container');

            $('#form-subject-id').val(subjectId);

            if (!subjectId) {
                uploadCard.hide();
                searchContainer.hide();
                $('#materials-list-container').html(`
                    <div class="empty-state text-center py-5">
                        <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                        <h5>Select a @term('subject')</h5>
                        <p class="text-muted mb-0">Please select a subject to view its study materials.</p>
                    </div>
                `);
                return;
            }

            loader.css('display', 'flex');

            const url = `{{ route('school.study-center.materials.index') }}?class_id=${classId}&subject_id=${subjectId}`;
            $.get(url, function(html) {
                $('#materials-list-container').html(html);
                uploadCard.show();
                searchContainer.show();
                // Load topics dropdown matching this subject
                loadSyllabusTopics(subjectId);
            }).fail(function() {
                $('#materials-list-container').html(`
                    <div class="text-center text-danger py-5">
                        <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                        <p>Error loading study materials. Please try again.</p>
                    </div>
                `);
            }).always(function() {
                loader.css('display', 'none');
            });
        });

        // Search materials in real-time
        $('#material-search').on('keyup', function() {
            const query = $(this).val().toLowerCase().trim();
            
            $('.material-topic-section').each(function() {
                let matchCount = 0;
                const items = $(this).find('.material-item');
                
                items.each(function() {
                    const title = $(this).data('title');
                    if (title.indexOf(query) !== -1) {
                        $(this).show();
                        matchCount++;
                    } else {
                        $(this).hide();
                    }
                });

                // Show/hide entire section group if no items match
                if (matchCount > 0) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // Handle Edit button click with loading spinner UX inside modal
        $(document).on('click', '.edit-material-btn', function() {
            const materialId = $(this).data('id');
            const subjectId = $('#subject_id').val();
            const showUrl = `{{ url('school/study-center/materials') }}/${materialId}`;
            const updateUrl = `{{ url('school/study-center/materials') }}/${materialId}`;
            
            $('#editMaterialForm').attr('action', updateUrl);
            $('#modal-form-content').css('display', 'none');
            $('#modal-loader').css('display', 'flex');

            // First fetch syllabus topics to populate options, then fetch material details
            loadSyllabusTopics(subjectId, function() {
                $.ajax({
                    url: showUrl,
                    type: 'GET',
                    success: function(material) {
                        $('#edit_title').val(material.title);
                        $('#edit_syllabus_id').val(material.syllabus_id || '');
                        $('#edit_type').val(material.type).trigger('change');
                        
                        if (material.type === 'file') {
                            const filename = material.content.split('/').pop();
                            $('#edit-current-file').html(`Current file: <a href="/storage/${material.content}" target="_blank" class="font-weight-bold text-info">${filename}</a>`);
                            $('#edit_content_link').val('');
                        } else {
                            $('#edit-current-file').html('');
                            $('#edit_content_link').val(material.content);
                        }
                        
                        $('#modal-loader').css('display', 'none');
                        $('#modal-form-content').css('display', 'block');
                    },
                    error: function() {
                        alert('Could not retrieve study material information.');
                        $('#editMaterialModal').modal('hide');
                    }
                });
            });
        });

        // Trigger initialization if classParam exists
        const urlParams = new URLSearchParams(window.location.search);
        const classParam = urlParams.get('class_id');
        const subjectParam = urlParams.get('subject_id');
        if (classParam) {
            $('#class_id').val(classParam).trigger('change');
        }
    });
</script>
@stop