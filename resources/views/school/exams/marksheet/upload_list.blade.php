@extends('adminlte::page')
@section('title', 'Manage Uploaded Marksheets')
@section('content_header')<h3>Manage Uploaded Marksheets</h3>@stop
@section('content')
<div class="card">
    <div class="card-body">
        <table class="table table-hover">
            <thead><tr><th>Student</th><th>Title</th><th>Exam</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @foreach($uploadedMarksheets as $marksheet)
                <tr>
                    <td>{{ $marksheet->student->full_name }} ({{ $marksheet->student->currentSession?->section?->name ?? 'No active section' }})</td>
                    <td>{{ $marksheet->title }}</td>
                    <td>{{ $marksheet->exam?->name ?? 'Unknown Exam' }}</td>
                    <td><span class="badge badge-{{ $marksheet->is_published ? 'success' : 'warning' }}">{{ $marksheet->is_published ? 'Published' : 'Not Published' }}</span></td>
                    <td>
                        <a href="{{ \App\Support\Media::url($marksheet->file_path) }}" target="_blank" class="btn btn-xs btn-info">View</a>
                        <form action="{{ route('school.marksheet.upload.toggle-publish', $marksheet) }}" method="POST" class="d-inline"> @csrf
                            <button type="submit" class="btn btn-xs btn-{{ $marksheet->is_published ? 'secondary' : 'success' }}">{{ $marksheet->is_published ? 'Unpublish' : 'Publish' }}</button>
                        </form>
                        <form action="{{ route('school.marksheet.upload.destroy', $marksheet) }}" method="POST" class="d-inline"> @csrf @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@stop