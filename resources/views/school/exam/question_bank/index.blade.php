@extends('adminlte::page')

@section('title', 'Question Bank')

{{-- Enable the Datatables plugin --}}
@section('plugins.Datatables', true)

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Question Bank</h3>
    <small class="text-muted">All questions available for online exams</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

{{-- Display bulk errors if any --}}
@if(session('bulk_errors'))
<div class="alert alert-warning alert-dismissible fade show" role="alert">
    <p><strong><i class="fas fa-exclamation-triangle"></i> Some questions could not be uploaded.</strong></p>
    <p>Successfully processed {{ session('success_count') }} out of {{ session('total_rows') }} rows.</p>
    <p>Details for failed rows:</p>
    <ul class="list-unstyled">
        @foreach(session('bulk_errors') as $error)
        <li>
            <strong>Line {{ $error['line'] }}:</strong>
            <ul>
                @foreach($error['messages'] as $msg)
                <li>{{ $msg }}</li>
                @endforeach
            </ul>
        </li>
        @endforeach
    </ul>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
@endif

<div class="d-flex flex-wrap justify-content-end align-items-center mb-3" style="gap: 8px;">
    <a href="{{ route('school.online-exam.question-bank.bulk-upload.create') }}" class="btn tpl-btn-ghost">
        <i class="fas fa-upload mr-1"></i> Bulk Upload Questions
    </a>
    <a href="{{ route('school.online-exam.question-bank.create') }}" class="btn tpl-btn-primary">
        <i class="fas fa-plus mr-1"></i> Add New Question
    </a>
</div>

<table id="questions-table" class="table tpl-table" style="width:100%">
    <thead>
        <tr>
            <th class="tpl-td-num">#</th>
            <th>Question (Preview)</th>
            <th>@term('class')</th>
            <th>@term('subject')</th>
            <th class="text-right">Marks</th>
            <th class="text-right">Actions</th>
        </tr>
    </thead>
    <tbody>
        {{-- Data will be loaded via AJAX --}}
    </tbody>
</table>
@stop

@section('js')
<script>
    $(document).ready(function() {
        tplDataTable('#questions-table', {
            tplTitle: '<i class="fas fa-question-circle"></i> All Questions',
            tplView: false,
            processing: true,
            serverSide: true,
            responsive: true,
            ajax: "{{ route('school.online-exam.question-bank.data') }}",
            columns: [
                { data: null, name: 'index', orderable: false, searchable: false, className: 'tpl-td-num', defaultContent: '' },
                { data: 'question_preview', name: 'question' },
                { data: 'class_name', name: 'schoolClass.name' },
                { data: 'subject_name', name: 'subject.name' },
                { data: 'marks', name: 'marks', className: 'text-right' },
                { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-right' }
            ],
            autoWidth: false,
            order: [],
            language: { searchPlaceholder: 'Search questions…' }
        });
    });
</script>
@stop
