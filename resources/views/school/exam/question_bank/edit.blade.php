@extends('adminlte::page')

@section('title', 'Edit Question')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Question</h3>
    <small class="text-muted">Update this question and its options</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-card no-hover tpl-form">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-question-circle"></i> Edit Question</h5>
    </div>
    <form action="{{ route('school.online-exam.question-bank.update', $question) }}" method="POST">
        @method('PUT')
        @include('school.exam.question_bank._form', ['buttonText' => 'Update Question'])
    </form>
</div>
@stop

@section('css')
<link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-summernote-bs4.min.css') }}" rel="stylesheet">
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-summernote-bs4.min.js') }}"></script>
<script>
    $(document).ready(function() {
        $('#question_editor').summernote({
            height: 250,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });

        $('#class_id').on('change', function() {
            var classId = $(this).val();
            if (classId) {
                $('#subject_id').html('<option value="">-- Loading... --</option>');
                $.ajax({
                    url: `/school/get-subjects-by-class/${classId}`,
                    success: function(data) {
                        var currentSubjectId = '{{ $question->subject_id }}';
                        $('#subject_id').html('<option value="">-- Select @term('subject') --</option>');
                        data.forEach(subject => {
                            var selected = subject.id == currentSubjectId ? 'selected' : '';
                            let name = subject.name;
                            if (subject.subject_code) name += ` (${subject.subject_code})`;
                            $('#subject_id').append(`<option value="${subject.id}" ${selected}>${name}</option>`);
                        });
                    }
                });
            } else {
                $('#subject_id').html('<option value="">-- Select @term('class') First --</option>');
            }
        });
    });
</script>
@stop